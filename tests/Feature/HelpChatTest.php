<?php

use App\Filament\Resources\HelpChatResource;
use App\Filament\Resources\HelpChatResource\Pages\ListHelpChats;
use App\Models\HelpChat;
use App\Models\User;
use App\Services\AiTutor;
use App\Services\AiTutorException;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

/** The help chat with the request to Claude replaced, so tests never call the API. */
class FakeHelpChatAi extends AiTutor
{
    /** @var list<array{messages: list<array{role: string, content: string}>, system: string|array<int, mixed>}> */
    public array $calls = [];

    public ?string $failWith = null;

    protected function sendMessages(array $messages, string|array $system): string
    {
        $this->calls[] = ['messages' => $messages, 'system' => $system];
        if ($this->failWith !== null) {
            throw new AiTutorException($this->failWith);
        }

        return "You can **try the free demo** first.\n\n<script>alert(1)</script>";
    }
}

beforeEach(function () {
    config(['services.anthropic.key' => 'test-key', 'student.help_chat.per_visitor_daily' => 3, 'legal.email' => 'help@example.test']);
    $this->ai = new FakeHelpChatAi;
    app()->instance(AiTutor::class, $this->ai);
});

it('answers a visitor from the site facts, keeps the conversation and sends its history', function () {
    $first = $this->postJson('/help-chat', ['message' => 'Can I try it first?', 'page' => '/'])->assertOk();
    expect($first->json('html'))->toContain('<strong>try the free demo</strong>')->not->toContain('<script>');
    $token = $first->json('token');

    $system = $this->ai->calls[0]['system'];
    expect($system)->toBeArray()->and($system[1]['cacheControl'])->toBe(['type' => 'ephemeral'])
        ->and($system[1]['text'])->toContain('help@example.test')->toContain('How to subscribe')->toContain('opens as soon as your email is confirmed')
        ->and($system[0]['text'])->toContain('Never invent');

    $this->postJson('/help-chat', ['message' => 'And the price?', 'token' => $token])->assertOk()->assertJson(['token' => $token]);
    expect($this->ai->calls[1]['messages'])->toHaveCount(3)
        ->and($this->ai->calls[1]['messages'][0])->toBe(['role' => 'user', 'content' => 'Can I try it first?'])
        ->and($this->ai->calls[1]['messages'][2]['content'])->toBe('And the price?');

    $chat = HelpChat::with('messages')->sole();
    expect($chat->messages_count)->toBe(4)->and($chat->page)->toBe('/')->and($chat->first_message)->toBe('Can I try it first?')
        ->and($chat->messages->pluck('role')->all())->toBe(['user', 'assistant', 'user', 'assistant']);
});

it('limits each visitor a day and saves nothing when Claude fails', function () {
    foreach (range(1, 3) as $index) {
        $this->postJson('/help-chat', ['message' => 'Question '.$index])->assertOk();
    }
    $this->postJson('/help-chat', ['message' => 'One more'])->assertUnprocessable()->assertJsonPath('error', fn ($error) => str_contains($error, 'limit'));
    expect($this->ai->calls)->toHaveCount(3);

    Cache::flush();
    $before = HelpChat::count();
    $this->ai->failWith = 'Busy';
    $this->postJson('/help-chat', ['message' => 'Hello there'], ['User-Agent' => 'Other browser'])->assertUnprocessable()->assertJson(['error' => 'Busy']);
    expect(HelpChat::count())->toBe($before);
});

it('validates the message and is off without an API key', function () {
    $this->postJson('/help-chat', ['message' => 'x'])->assertUnprocessable();
    $this->postJson('/help-chat', ['message' => str_repeat('a', 501)])->assertUnprocessable();
    $this->postJson('/help-chat', ['message' => 'Hello', 'token' => 'not-a-uuid'])->assertUnprocessable();
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('helpChat', true));

    config(['services.anthropic.key' => null]);
    $this->postJson('/help-chat', ['message' => 'Hello'])->assertNotFound();
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('helpChat', false));
});

it('shows the chats to admins only and deletes old ones', function () {
    $this->seed(RoleSeeder::class);
    $this->postJson('/help-chat', ['message' => 'Do you have <b>past papers</b>?'])->assertOk();
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $student = User::factory()->create();
    $student->assignRole('student');
    $this->actingAs($student)->get('/admin/help-chats')->assertForbidden();
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $this->actingAs($admin)->get('/admin/help-chats')->assertOk();
    expect(yajraHtml(ListHelpChats::class))->toContain('past papers')
        ->and((string) HelpChatResource::transcript(HelpChat::sole()))->toContain('&lt;b&gt;past papers&lt;/b&gt;');

    HelpChat::query()->update(['created_at' => now()->subMonths(13)]);
    expect(HelpChat::prune())->toBe(1)->and(HelpChat::count())->toBe(0);
});

it('shows only real https social links and lists them as sameAs', function () {
    config(['legal.social' => ['facebook' => 'https://facebook.com/mrcpworld', 'instagram' => 'http://insecure.example', 'linkedin' => '', 'youtube' => null]]);

    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('company.social', ['facebook' => 'https://facebook.com/mrcpworld']))
        ->assertSee('"sameAs":["https://facebook.com/mrcpworld"]', false);
});

it('links the Facebook and Instagram icons to the owner pages when no other link is set', function () {
    expect(config('legal.social.instagram'))->toBe('https://www.instagram.com/mrcp.world/')
        ->and(config('legal.social.facebook'))->toBe('https://www.facebook.com/profile.php?id=61598223686615');

    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('company.social.instagram', 'https://www.instagram.com/mrcp.world/')
        ->where('company.social.facebook', 'https://www.facebook.com/profile.php?id=61598223686615'));
});
