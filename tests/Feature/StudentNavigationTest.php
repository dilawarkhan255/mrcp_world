<?php

use App\Models\Category;
use App\Models\Exam;
use App\Models\PastPaper;
use App\Models\Question;
use App\Models\User;
use App\Support\PublicCache;
use App\Support\StudentNavigation;
use Inertia\Testing\AssertableInertia as Assert;

function navQuestion(Exam $exam, Category $category, ?PastPaper $paper = null, array $overrides = []): Question
{
    return Question::create(array_merge([
        'exam_id' => $exam->id, 'category_id' => $category->id, 'past_paper_id' => $paper?->id,
        'code' => fake()->unique()->bothify('NAV-########'), 'body' => 'Navigation question',
        'options' => ['A' => 'First option', 'B' => 'Second option'], 'correct_option' => 'A',
        'explanation' => 'Explanation.', 'is_published' => true,
    ], $overrides));
}

function topLevelTitles(array $navigation): array
{
    return array_column($navigation, 'title');
}

it('lists the sidebar items in the agreed order', function () {
    // Grouped (audit 2026-12-31): Practise, Learn, Progress, Account.
    expect(topLevelTitles(StudentNavigation::for(null)))->toBe([
        'Dashboard',
        'Practise', 'Question Bank', 'Past Papers', 'Mock Tests', 'Review Questions', 'Search MCQs',
        'Learn', 'Extended Textbook', 'Image Atlas', 'Lab Values', 'Knowledge Tutor', 'My Notes',
        'Progress', 'Performance', 'Mistake Coach', 'AI Study Plan', 'Leaderboard', 'Challenge a Friend',
        'Account', 'Subscription', 'Feedback',
    ]);
    foreach (['Practise', 'Learn', 'Progress', 'Account'] as $section) {
        expect(collect(StudentNavigation::for(null))->firstWhere('title', $section))->toMatchArray(['section' => $section]);
    }
    expect(collect(StudentNavigation::for(null))->pluck('needs')->filter()->all())->toBe([]);
});

it('starts Question Bank with the main bank and keeps Past Papers as its own item', function () {
    $items = collect(StudentNavigation::for(null));
    $bank = $items->firstWhere('title', 'Question Bank');

    expect(array_column($bank['children'], 'title'))->toBe(['Main MCQ Bank'])
        ->and(array_column($bank['children'], 'href'))->toBe(['/questions/bank'])
        ->and($items->firstWhere('title', 'Past Papers')['href'])->toBe('/questions/past-papers');
});

it('adds only subjects with published questions, ordered by name', function () {
    $exam = Exam::factory()->create(['is_active' => true]);
    $other = Exam::factory()->create(['is_active' => true]);
    $zeta = Category::factory()->create(['exam_id' => $exam->id, 'name' => 'Zeta', 'slug' => 'zeta']);
    $alpha = Category::factory()->create(['exam_id' => $exam->id, 'name' => 'Alpha', 'slug' => 'alpha']);
    $hidden = Category::factory()->create(['exam_id' => $exam->id, 'name' => 'Hidden', 'slug' => 'hidden']);
    $draftOnly = Category::factory()->create(['exam_id' => $exam->id, 'name' => 'Draft only', 'slug' => 'draft-only']);
    $elsewhere = Category::factory()->create(['exam_id' => $other->id, 'name' => 'Elsewhere', 'slug' => 'elsewhere']);
    $draftPaper = PastPaper::create(['exam_id' => $exam->id, 'title' => 'Draft', 'slug' => 'draft', 'year' => 2025, 'is_published' => false]);

    navQuestion($exam, $zeta);
    navQuestion($exam, $alpha);
    navQuestion($exam, $alpha);
    navQuestion($exam, $hidden, null, ['is_published' => false]);
    navQuestion($exam, $draftOnly, $draftPaper);
    navQuestion($other, $elsewhere);

    $bank = collect(StudentNavigation::for($exam))->firstWhere('title', 'Question Bank');
    $subjects = array_slice($bank['children'], 1);

    expect(array_column($subjects, 'title'))->toBe(['Alpha', 'Zeta'])
        ->and($subjects[0])->toBe(['title' => 'Alpha', 'icon' => 'Folder', 'href' => '/questions/subjects/alpha', 'match' => ['/questions/subjects/alpha'], 'locked' => false, 'subject' => true, 'count' => 2])
        // The main bank count leaves out past paper MCQs; "Main MCQ Bank" shows the bank's total.
        ->and($subjects[1]['count'])->toBe(1)->and($bank['children'][0]['count'])->toBe(3);
});

it('shows "Main MCQ Bank" once, then each subject as a single link', function () {
    // Regression: every subject repeated "Main MCQ Bank" and "Past Paper MCQs" under itself,
    // so "Main MCQ Bank" appeared again just above Past Papers.
    $exam = Exam::factory()->create(['is_active' => true]);
    navQuestion($exam, Category::factory()->create(['exam_id' => $exam->id, 'name' => 'Neurology', 'slug' => 'neurology']));
    navQuestion($exam, Category::factory()->create(['exam_id' => $exam->id, 'name' => 'Cardiology', 'slug' => 'cardiology']));

    $titles = [];
    $walk = function (array $items) use (&$walk, &$titles): void {
        foreach ($items as $item) {
            $titles[] = $item['title'];
            $walk($item['children'] ?? []);
        }
    };
    $walk(StudentNavigation::for($exam));
    $bank = collect(StudentNavigation::for($exam))->firstWhere('title', 'Question Bank');

    expect(array_count_values($titles)['Main MCQ Bank'])->toBe(1)
        ->and($titles)->not->toContain('Past Paper MCQs')
        ->and(array_column($bank['children'], 'title'))->toBe(['Main MCQ Bank', 'Cardiology', 'Neurology'])
        ->and(collect($bank['children'])->every(fn (array $child): bool => ! isset($child['children'])))->toBeTrue();
});

it('shares the navigation with signed-in students', function () {
    $this->actingAs(User::factory()->create());
    $exam = Exam::factory()->create(['is_active' => true]);
    $this->withSession(['exam_id' => $exam->id])->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page->has('navigation', 19)->where('navigation.0.title', 'Dashboard'));
});

it('shares no navigation with guests', function () {
    $this->get('/login')->assertInertia(fn (Assert $page) => $page->has('navigation', 0));
});

it('keeps the removed pages out of the sidebar while their routes still work', function () {
    $hrefs = StudentNavigation::staticHrefs();

    expect($hrefs)->not->toContain('/questions/sessions')
        ->and($hrefs)->not->toContain('/questions/comments')
        ->and($hrefs)->not->toContain('/textbooks/high-yield')
        ->and($hrefs)->not->toContain('/tutor/flashcards');

    $this->actingAs(User::factory()->create());
    $exam = Exam::factory()->create(['is_active' => true]);
    $this->withSession(['exam_id' => $exam->id]);
    $this->get('/questions/sessions')->assertOk();
    $this->get('/questions/comments')->assertOk();
    $this->get('/textbooks/high-yield')->assertNotFound();
    $this->get('/tutor/flashcards')->assertNotFound();
});

it('renders the textbook instead of a placeholder', function () {
    $this->actingAs(User::factory()->create());
    $exam = Exam::factory()->create(['is_active' => true]);
    $this->withSession(['exam_id' => $exam->id])->get('/textbooks')
        ->assertInertia(fn (Assert $page) => $page->component('textbooks/Index')->has('subjects', 0));
});

it('locks the subscription pages in the sidebar for a student without one', function () {
    $items = collect(StudentNavigation::for(null, locked: true))->keyBy('title');

    expect($items['Mock Tests']['locked'])->toBeTrue()
        ->and($items['Dashboard']['locked'])->toBeFalse()
        ->and($items['Question Bank']['children'][0]['locked'])->toBeFalse()
        ->and($items['Past Papers']['locked'])->toBeTrue()
        ->and(collect(StudentNavigation::for(null))->firstWhere('title', 'Mock Tests')['locked'])->toBeFalse();
});

it('has every sidebar icon registered in the front end, so no item shows without one', function () {
    $collect = function (array $items) use (&$collect): array {
        $names = [];
        foreach ($items as $item) {
            if (isset($item['icon'])) {
                $names[] = $item['icon'];
            }
            $names = [...$names, ...$collect($item['children'] ?? [])];
        }

        return $names;
    };
    // Icons added by StudentNavigation for each subject.
    $used = array_unique([...$collect(config('student.navigation')), 'Folder', 'Library', 'FileClock']);
    $source = (string) file_get_contents(resource_path('js/lib/nav-icons.ts'));
    preg_match('/const icons: Record<string, LucideIcon> = \{(.*?)\};/s', $source, $match);
    $registered = array_map('trim', array_filter(explode(',', $match[1] ?? '')));

    expect(array_values(array_diff($used, $registered)))->toBe([]);
});

it('highlights the question bank, not the dashboard, during a practice session', function () {
    $items = collect(StudentNavigation::for(null));
    $dashboard = $items->firstWhere('title', 'Dashboard');
    $bank = collect($items->firstWhere('title', 'Question Bank')['children'] ?? [])->firstWhere('title', 'Main MCQ Bank');

    expect($dashboard['match'] ?? [])->not->toContain('/questions/sessions')
        ->and($bank['match'] ?? [])->toContain('/questions/sessions');
});

it('keeps the dashboard free of a second menu and names the tutor group item once', function () {
    // The sidebar is the menu: the dashboard has no "Quick start" copy of it, and no filler lines.
    expect(file_get_contents(resource_path('js/pages/Dashboard.vue')))->not->toContain('Quick start')
        ->not->toContain('Your learning space')->not->toContain('A little progress, every day');

    $tutor = collect(config('student.navigation'))->firstWhere('title', 'Knowledge Tutor');
    expect($tutor)->not->toBeNull()
        ->and(collect($tutor['children'])->pluck('title')->all())->toContain('Overview')->not->toContain('Knowledge Tutor');
});

it('hides Past Papers, Extended Textbook and Image Atlas while the exam has no published content of that kind', function () {
    $exam = Exam::factory()->create();
    $titles = fn (): array => topLevelTitles(StudentNavigation::for($exam->fresh()));
    expect($titles())->not->toContain('Past Papers')->not->toContain('Extended Textbook')->not->toContain('Image Atlas');

    $category = Category::factory()->create(['exam_id' => $exam->id]);
    $paper = PastPaper::create(['exam_id' => $exam->id, 'year' => 2025, 'title' => 'Paper', 'slug' => 'paper', 'is_published' => true]);
    navQuestion($exam, $category, $paper);
    PublicCache::flush();
    expect($titles())->toContain('Past Papers')->not->toContain('Extended Textbook');
});
