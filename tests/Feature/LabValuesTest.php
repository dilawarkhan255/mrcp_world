<?php

use App\Filament\Resources\LabValueGroupResource\Pages\ManageLabValueGroups;
use App\Models\Exam;
use App\Models\LabValue;
use App\Models\LabValueGroup;
use App\Models\Subscription;
use App\Models\User;
use App\Services\SubscriptionService;
use App\Support\LabValues;
use Database\Seeders\ExamSeeder;
use Database\Seeders\PlanSeeder;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed([ExamSeeder::class, PlanSeeder::class, RoleSeeder::class]);
    $this->exam = Exam::where('slug', 'mrcp-part-1')->firstOrFail();
});

function labStudent(Exam $exam): User
{
    $user = User::factory()->create();
    $user->assignRole('student');
    $subscription = Subscription::create(['user_id' => $user->id, 'qbank_id' => $exam->qbank_id, 'status' => Subscription::STATUS_PENDING, 'amount' => '8.00', 'currency' => 'GBP']);
    app(SubscriptionService::class)->activate($subscription, null, 30);

    return $user;
}

it('copies the ranges shown until now into the database', function () {
    $file = json_decode((string) file_get_contents(database_path('data/lab-values.json')), true, flags: JSON_THROW_ON_ERROR);
    expect(LabValueGroup::count())->toBe(count($file['groups']))
        ->and(LabValue::count())->toBe(collect($file['groups'])->sum(fn (array $group): int => count($group['items'])))
        ->and(LabValues::all()[0]['title'])->toBe($file['groups'][0]['title'])
        ->and(LabValues::all()[0]['items'][0])->toBe($file['groups'][0]['items'][0]);
});

it('shows the values from the database on the page and to the pop-up, and an edit shows at once', function () {
    $student = labStudent($this->exam);
    $this->actingAs($student)->get('/lab-values')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('LabValues')->has('groups', LabValueGroup::count())->where('note', LabValues::NOTE));
    $this->getJson('/lab-values/data')->assertOk()->assertJsonPath('groups.0.title', 'Full blood count');

    // An admin's change clears the cache.
    LabValue::where('test', 'Sodium')->firstOrFail()->update(['range' => '135–145']);
    $group = LabValueGroup::create(['title' => 'Toxicology', 'sort_order' => 0]);
    $group->values()->create(['test' => 'Paracetamol', 'range' => 'under 10', 'unit' => 'mg/L']);
    $json = $this->getJson('/lab-values/data')->assertOk()->json('groups');
    expect($json[0]['title'])->toBe('Toxicology')
        ->and(collect($json)->flatMap(fn (array $g) => $g['items'])->firstWhere('test', 'Sodium')['range'])->toBe('135–145');

    // A group without tests is not shown; a deleted group goes away.
    LabValueGroup::create(['title' => 'Empty group']);
    $group->delete();
    $titles = array_column($this->getJson('/lab-values/data')->json('groups'), 'title');
    expect($titles)->not->toContain('Toxicology')->not->toContain('Empty group');
});

it('needs a signed-in subscriber for the lab values', function () {
    $this->getJson('/lab-values/data')->assertUnauthorized();
    $this->get('/lab-values')->assertRedirect('/login');
});

it('reads a CSV upload: updates tests in their group, adds new ones, skips bad rows', function () {
    $path = tempnam(sys_get_temp_dir(), 'lab');
    file_put_contents($path, "\xEF\xBB\xBFGroup,Test,Range,Unit\n"
        ."Urea and electrolytes,sodium,135–145,mmol/L\n"
        ."Toxicology,Lithium,0.4–1.0,mmol/L\n"
        ."Toxicology,Digoxin,1.0–2.0,nmol/L\n"
        ."Toxicology,,1,\n"
        ."\n");
    $before = LabValue::count();
    $result = LabValues::import($path);
    unlink($path);

    expect($result['updated'])->toBe(1)->and($result['added'])->toBe(2)->and($result['groups'])->toBe(1)
        ->and($result['errors'])->toHaveCount(1)
        ->and(LabValue::count())->toBe($before + 2)
        ->and(LabValue::where('test', 'Sodium')->value('range'))->toBe('135–145');
    $toxicology = collect(LabValues::all())->firstWhere('title', 'Toxicology');
    expect(array_column($toxicology['items'], 'test'))->toBe(['Lithium', 'Digoxin']);
});

it('lets content staff manage the lab values and keeps students out', function () {
    $editor = User::factory()->create(['email_verified_at' => now()]);
    $editor->assignRole('editor');
    $this->actingAs($editor)->get('/admin/lab-value-groups')->assertOk()->assertSee('Lab values');
    expect(yajraHtml(ManageLabValueGroups::class))->toContain('Liver function');

    $student = labStudent($this->exam);
    $this->actingAs($student)->get('/admin/lab-value-groups')->assertForbidden();
});
