<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\AdminContentDeleteController;
use App\Http\Controllers\AiTutorController;
use App\Http\Controllers\AtlasController;
use App\Http\Controllers\BookmarkController;
use App\Http\Controllers\ChallengeController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\ContactMessageController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeviceLimitController;
use App\Http\Controllers\ExamDateController;
use App\Http\Controllers\ExamDemoController;
use App\Http\Controllers\ExamPageController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\FlashcardController;
use App\Http\Controllers\HelpChatController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\KnowledgeTutorController;
use App\Http\Controllers\LabValuesController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\LlmsTxtController;
use App\Http\Controllers\McqOfTheDayController;
use App\Http\Controllers\MistakeCoachController;
use App\Http\Controllers\MockCertificateController;
use App\Http\Controllers\MockExamController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentReminderController;
use App\Http\Controllers\PerformanceController;
use App\Http\Controllers\PracticeController;
use App\Http\Controllers\ProtectionEventController;
use App\Http\Controllers\QuestionPreviewController;
use App\Http\Controllers\QuestionTemplateController;
use App\Http\Controllers\QuickSearchController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SampleQuestionsController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SelectExamController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\StudentTableController;
use App\Http\Controllers\StudyPlanController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\SubscriptionCheckoutController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\TextbookController;
use App\Http\Controllers\TutorChatController;
use App\Http\Controllers\WelcomePreviewController;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Exam;
use App\Support\CardPayments;
use App\Support\ContactDetails;
use App\Support\LegalText;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', [LandingController::class, 'index'])->name('home');
Route::get('/exams/{slug}/demo', [ExamDemoController::class, 'show'])->name('landing.demo');
// The demo answer is fetched only after a choice, so the page never holds it.
Route::post('/exams/{slug}/demo/{question}/answer', [ExamDemoController::class, 'answer'])->whereNumber('question')->middleware('throttle:40,1')->name('landing.demo.answer');
// Texts in config/terms.php and config/privacy.php, owner details in config/legal.php.
Route::get('/terms', fn () => Inertia::render('Legal/Terms', ['appName' => (string) config('app.name'), ...LegalText::document('terms')]))->name('legal.terms');
Route::get('/privacy', fn () => Inertia::render('Legal/Privacy', ['appName' => (string) config('app.name'), ...LegalText::document('privacy')]))->name('legal.privacy');
Route::get('/refund-policy', fn () => Inertia::render('Legal/Refunds', ['appName' => (string) config('app.name'), ...LegalText::document('refunds')]))->name('legal.refunds');
Route::get('/contact', fn () => Inertia::render('Legal/Contact', [
    'appName' => (string) config('app.name'),
    'email' => (string) config('legal.email'),
    'address' => HandleInertiaRequests::officeAddress() ?? '',
    'whatsapp' => config('services.community.whatsapp_url') ?: null,
    'phone' => (string) ContactDetails::internationalPhone((string) config('legal.phone')),
]))->name('contact');
// One page per exam, for its own searches ("mrcp part 1 questions"): App\Support\ExamPage.
Route::get('/{page}', ExamPageController::class)->where('page', 'mrcp-part-1|mrcp-part-2')->name('exam-page');
// Free sample questions with answers of each exam, for the "MRCP Part 1 sample questions" searches.
Route::get('/{page}/sample-questions', SampleQuestionsController::class)->where('page', 'mrcp-part-1|mrcp-part-2')->name('sample-questions');
Route::get('/{page}/mcq-of-the-day', McqOfTheDayController::class)->where('page', 'mrcp-part-1|mrcp-part-2')->name('mcq-of-the-day');
// "Stop these reminders" in a payment reminder email (App\Mail\PaymentReminder).
Route::get('/reminders/stop/{user}', [PaymentReminderController::class, 'stop'])->whereNumber('user')->middleware(['signed', 'throttle:20,1'])->name('reminders.stop');
// Check a mock certificate by its number (App\Support\MockCertificate); shows the name, so not indexed.
Route::get('/certificates/{code}', [MockCertificateController::class, 'verify'])->middleware('throttle:30,1')->name('certificates.verify');
// About us: what the site is, who it is for, real totals and how to reach the team.
Route::get('/about', AboutController::class)->name('about');
// How to subscribe: the four real steps (sign up and choose, pay by card, confirm the email, start), with drawings.
Route::get('/how-to-subscribe', fn () => Inertia::render('Legal/HowToSubscribe', [
    'appName' => (string) config('app.name'),
    'plans' => LandingController::plans(),
    'demoSlug' => LandingController::demoSlug(),
    'card' => CardPayments::provider() !== null,
]))->name('how-to-subscribe');
// Paying safely: where the card details go, how to spot Stripe's real page, what to do when a card does not work.
Route::get('/secure-payment', fn () => Inertia::render('Legal/SecurePayment', [
    'appName' => (string) config('app.name'),
    'plans' => LandingController::plans(),
    'card' => CardPayments::provider() !== null,
]))->name('secure-payment');
// The Contact page form (public; a few messages a minute per visitor).
Route::post('/contact', [ContactMessageController::class, 'store'])->middleware('throttle:5,1')->name('contact.store');
Route::get('/cookie-settings', fn () => Inertia::render('Legal/Cookies', ['appName' => (string) config('app.name'), ...LegalText::document('cookies')]))->name('cookie-settings');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
// A Markdown summary of the site for AI search engines (the llms.txt convention).
Route::get('/llms.txt', LlmsTxtController::class)->name('llms');
// Subscribing and paying (manual or by card on Stripe Checkout). Logged in, but
// no email check yet: a new student pays straight after creating the account.
Route::middleware('auth')->group(function () {
    Route::get('/subscription', [SubscriptionController::class, 'index'])->name('subscription.index');
    Route::post('/subscription', [SubscriptionController::class, 'store'])->middleware('throttle:5,1')->name('subscription.store');
    Route::post('/subscription/checkout', [SubscriptionCheckoutController::class, 'store'])->middleware('throttle:10,1')->name('subscription.checkout');
    Route::get('/subscription/checkout/success', [SubscriptionCheckoutController::class, 'success'])->name('subscription.checkout.success');
    // An admin's "View as student" visit: started by a signed link from the admin panel's Users list, ended from the yellow bar.
    Route::get('/impersonation/start/{user}', [ImpersonationController::class, 'start'])->middleware('signed')->name('impersonation.start');
    Route::post('/impersonation/stop', [ImpersonationController::class, 'stop'])->name('impersonation.stop');
    // The bell works before a package is bought too (it says when the subscription is active).
    Route::get('/notifications', [NotificationController::class, 'index'])->middleware('throttle:60,1')->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->whereUuid('id')->name('notifications.read');
});
// Opened in a browser: say what this address is instead of a "method not allowed" error.
Route::get('/stripe/webhook', fn () => response(
    '<!doctype html><meta charset="utf-8"><title>Stripe webhook</title>'
    .'<body style="font-family:sans-serif;max-width:40rem;margin:4rem auto;padding:0 1rem;line-height:1.5">'
    .'<h1 style="font-size:1.25rem">Stripe webhook</h1>'
    .'<p>This address receives payment events from Stripe. Stripe sends them as POST requests, so opening it in a browser does nothing.</p>'
    .'<p>To test payments, buy a plan with a Stripe test card, or run <code>stripe listen --forward-to '.e(url('/stripe/webhook')).'</code>.</p>'
    .'<p><a href="'.e(url('/')).'">Back to the home page</a></p></body>',
))->name('stripe.webhook.info');
// A challenge link is public: visitors and students without a package get an invitation page.
Route::get('/challenges/{token}', [ChallengeController::class, 'show'])->where('token', '[a-z0-9]{20}')->middleware('throttle:60,1')->name('challenges.show');
// The visitor help chat on the public pages (App\Services\HelpChat); its own daily limits apply too.
Route::post('/help-chat', [HelpChatController::class, 'store'])->middleware('throttle:12,1')->name('help-chat.store');
// Signed by Stripe (checked in the controller); exempt from CSRF in bootstrap/app.php.
Route::post('/stripe/webhook', StripeWebhookController::class)->middleware('throttle:120,1')->name('stripe.webhook');
// The student app: logged in, email verified and a package bought (staff always get in).
// Suspicious actions reported by the content protection script (logged per student, read in the admin panel).
Route::post('/protection/events', [ProtectionEventController::class, 'store'])->middleware(['auth', 'throttle:20,1'])->name('protection.event');

// The account is already used on all its devices: remove one with the password (App\Services\DeviceGuard).
Route::get('/devices/limit', [DeviceLimitController::class, 'show'])->name('devices.limit');
Route::post('/devices/limit', [DeviceLimitController::class, 'update'])->middleware('throttle:5,1')->name('devices.limit.update');

Route::middleware(['auth', 'verified', 'subscribed', 'device'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::put('/exam-date', [ExamDateController::class, 'update'])->middleware('throttle:20,1')->name('exam-date.update');
    Route::post('/exam', SelectExamController::class)->name('exam.select');
    Route::get('/questions/bank', [PracticeController::class, 'bank'])->name('questions.bank');
    Route::get('/questions/past-papers', [PracticeController::class, 'papers'])->middleware('qbank')->name('questions.papers');
    Route::get('/questions/subjects/{slug}', [SubjectController::class, 'main'])->where('slug', '[a-z0-9-]+')->name('subjects.main');
    Route::post('/questions/subjects/{slug}/practise-one', [SubjectController::class, 'practiseOne'])->where('slug', '[a-z0-9-]+')->middleware('throttle:30,1')->name('subjects.practise-one');
    Route::get('/questions/subjects/{slug}/past-papers', [SubjectController::class, 'past'])->where('slug', '[a-z0-9-]+')->middleware('qbank')->name('subjects.past');
    Route::get('/questions/sessions', [PracticeController::class, 'index'])->name('practice.index');
    Route::post('/questions/sessions', [PracticeController::class, 'store'])->middleware('throttle:10,1')->name('practice.store');
    // Yajra data tables (registered before the {session} routes, so "data" is not read as a session id).
    Route::get('/questions/sessions/data', [StudentTableController::class, 'sessions'])->middleware('throttle:120,1')->name('tables.sessions');
    Route::get('/questions/mocks/data', [StudentTableController::class, 'mocks'])->middleware(['qbank', 'throttle:120,1'])->name('tables.mocks');
    Route::get('/questions/sessions/{session}', [PracticeController::class, 'show'])->middleware(['throttle:content', 'content.guard'])->name('practice.show');
    Route::post('/questions/sessions/{session}/answer/{position}', [PracticeController::class, 'answer'])->middleware('throttle:120,1')->whereNumber('position')->name('practice.answer');
    Route::post('/questions/sessions/{session}/read/{position}', [PracticeController::class, 'read'])->middleware('throttle:120,1')->whereNumber('position')->name('practice.read');
    Route::post('/questions/sessions/{session}/similar/{position}', [PracticeController::class, 'similar'])->middleware('throttle:20,1')->whereNumber('position')->name('practice.similar');
    Route::post('/questions/sessions/{session}/flag/{position}', [PracticeController::class, 'flag'])->middleware('throttle:120,1')->whereNumber('position')->name('practice.flag');
    Route::get('/questions/mocks', [MockExamController::class, 'index'])->middleware('qbank')->name('mocks.index');
    Route::post('/questions/mocks', [MockExamController::class, 'store'])->middleware('throttle:10,1')->middleware('qbank')->name('mocks.store');
    // The full exam (Paper 1 + Paper 2): {session} is Paper 1. Before /questions/mocks/{session}.
    Route::post('/questions/mocks/full', [MockExamController::class, 'storeFull'])->middleware(['throttle:10,1', 'qbank'])->name('mocks.full.store');
    Route::get('/questions/mocks/full/{session}', [MockExamController::class, 'showFull'])->middleware('qbank')->name('mocks.full.show');
    Route::post('/questions/mocks/full/{session}/start/{paper}', [MockExamController::class, 'startPaper'])->middleware('qbank')->whereNumber('paper')->name('mocks.full.start');
    Route::post('/questions/mocks/full/{session}/review', [MockExamController::class, 'reviewWrong'])->middleware(['throttle:10,1', 'qbank'])->name('mocks.full.review');
    Route::get('/questions/mocks/{session}', [MockExamController::class, 'show'])->middleware(['qbank', 'throttle:content', 'content.guard'])->name('mocks.show');
    Route::post('/questions/mocks/{session}/answer/{position}', [MockExamController::class, 'answer'])->middleware('throttle:120,1')->whereNumber('position')->middleware('qbank')->name('mocks.answer');
    Route::get('/questions/mocks/{session}/certificate', [MockCertificateController::class, 'download'])->middleware('throttle:20,1')->name('mocks.certificate');
    Route::post('/questions/mocks/{session}/left', [MockExamController::class, 'left'])->middleware('throttle:60,1')->name('mocks.left');
    Route::post('/questions/mocks/{session}/finish', [MockExamController::class, 'finish'])->middleware('qbank')->name('mocks.finish');
    Route::get('/questions/review', [ReviewController::class, 'index'])->middleware(['qbank', 'throttle:content', 'content.guard'])->name('review.index');
    Route::post('/questions/review/practice', [ReviewController::class, 'store'])->middleware('throttle:10,1')->middleware('qbank')->name('review.store');
    Route::get('/questions/performance', [PerformanceController::class, 'index'])->name('performance.index');
    Route::get('/leaderboard', [LeaderboardController::class, 'index'])->middleware(['qbank', 'throttle:60,1'])->name('leaderboard.index');
    Route::get('/coach', [MistakeCoachController::class, 'index'])->middleware('qbank')->name('coach.index');
    Route::post('/coach/ai', [MistakeCoachController::class, 'advice'])->middleware(['qbank', 'throttle:6,1'])->name('coach.ai');
    Route::get('/study-plan', [StudyPlanController::class, 'index'])->middleware('qbank')->name('study-plan.index');
    Route::post('/study-plan/ai', [AiTutorController::class, 'studyPlan'])->middleware(['qbank', 'throttle:6,1'])->name('ai.study-plan');
    Route::post('/questions/sessions/{session}/ask/{position}', [AiTutorController::class, 'ask'])->middleware(['qbank', 'throttle:10,1'])->whereNumber('position')->name('ai.ask');
    Route::get('/questions/comments', [CommentController::class, 'index'])->middleware('qbank')->name('comments.index');
    Route::post('/questions/comments', [CommentController::class, 'store'])->middleware('throttle:20,1')->middleware('qbank')->name('comments.store');
    Route::post('/questions/comments/{comment}/reply', [CommentController::class, 'reply'])->middleware('throttle:20,1')->middleware('qbank')->name('comments.reply');
    Route::post('/questions/comments/{comment}/moderate', [CommentController::class, 'moderate'])->middleware('throttle:30,1')->name('comments.moderate');
    Route::get('/questions/search', [SearchController::class, 'index'])->middleware('throttle:60,1')->middleware('qbank')->name('search.index');
    Route::post('/questions/search/practice', [SearchController::class, 'practice'])->middleware('throttle:10,1')->middleware('qbank')->name('search.practice');
    Route::get('/revision/notes', [BookmarkController::class, 'notes'])->middleware(['qbank', 'throttle:content', 'content.guard'])->name('bookmarks.notes');
    Route::get('/revision/bookmarks', [BookmarkController::class, 'index'])->middleware(['qbank', 'throttle:content', 'content.guard'])->name('bookmarks.index');
    Route::post('/revision/bookmarks', [BookmarkController::class, 'store'])->middleware('throttle:30,1')->name('bookmarks.store');
    Route::patch('/revision/bookmarks/{bookmark}', [BookmarkController::class, 'update'])->name('bookmarks.update');
    Route::delete('/revision/bookmarks/{bookmark}', [BookmarkController::class, 'destroy'])->name('bookmarks.destroy');
    Route::post('/revision/bookmarks/practice', [BookmarkController::class, 'practice'])->middleware('throttle:10,1')->middleware('qbank')->name('bookmarks.practice');
    // Challenge a friend (App\Services\Challenges): the same MCQs for everyone with the link, and a scoreboard.
    Route::get('/challenges', [ChallengeController::class, 'index'])->name('challenges.index');
    Route::post('/challenges', [ChallengeController::class, 'store'])->middleware(['qbank', 'throttle:10,60'])->name('challenges.store');
    Route::post('/challenges/{token}/take', [ChallengeController::class, 'take'])->where('token', '[a-z0-9]{20}')->middleware('throttle:20,1')->name('challenges.take');
    // Normal lab values for revision, edited in Content → Lab values (the MCQ screens open the same list in a pop-up).
    Route::get('/lab-values', [LabValuesController::class, 'show'])->name('lab-values');
    Route::get('/lab-values/data', [LabValuesController::class, 'data'])->middleware('throttle:60,1')->name('lab-values.data');
    Route::get('/image-atlas', [AtlasController::class, 'index'])->middleware('throttle:60,1')->middleware('qbank')->name('atlas.index');
    Route::get('/search/quick', QuickSearchController::class)->middleware('throttle:90,1')->name('search.quick');
    Route::get('/textbooks', [TextbookController::class, 'index'])->middleware('qbank')->name('textbooks.index');
    Route::get('/textbooks/{slug}', [TextbookController::class, 'show'])->where('slug', '[a-z0-9-]+')->middleware(['qbank', 'throttle:content', 'content.guard'])->name('textbooks.show');
    // The Knowledge Tutor: facts (the flashcards) with spaced repetition, Review facts, and the AI tutor with saved history.
    Route::redirect('/flashcards', '/tutor');
    Route::redirect('/flashcards/study', '/tutor');
    Route::post('/flashcards/{flashcard}/review', [FlashcardController::class, 'review'])->middleware(['qbank', 'throttle:120,1'])->name('flashcards.review');
    Route::middleware('qbank')->group(function () {
        Route::get('/tutor', [KnowledgeTutorController::class, 'index'])->name('tutor.index');
        Route::get('/tutor/count', [KnowledgeTutorController::class, 'count'])->middleware('throttle:120,1')->name('tutor.count');
        Route::post('/tutor/start', [KnowledgeTutorController::class, 'start'])->middleware('throttle:30,1')->name('tutor.start');
        Route::get('/tutor/study/{run}', [KnowledgeTutorController::class, 'study'])->whereNumber('run')->middleware(['throttle:content', 'content.guard'])->name('tutor.study');
        Route::post('/tutor/study/{run}/{flashcard}', [KnowledgeTutorController::class, 'answer'])->whereNumber(['run', 'flashcard'])->middleware('throttle:120,1')->name('tutor.answer');
        Route::get('/tutor/facts', [KnowledgeTutorController::class, 'facts'])->middleware(['throttle:content', 'content.guard'])->name('tutor.facts');
        Route::delete('/tutor/facts/{flashcard}', [KnowledgeTutorController::class, 'reset'])->whereNumber('flashcard')->name('tutor.facts.reset');
        Route::get('/tutor/ai', [TutorChatController::class, 'index'])->name('tutor.ai');
        Route::get('/tutor/ai/{conversation}', [TutorChatController::class, 'index'])->whereNumber('conversation')->name('tutor.ai.show');
        Route::post('/tutor/ai/send', [TutorChatController::class, 'send'])->middleware('throttle:10,1')->name('tutor.ai.send');
        Route::patch('/tutor/ai/{conversation}', [TutorChatController::class, 'rename'])->whereNumber('conversation')->name('tutor.ai.rename');
        Route::delete('/tutor/ai/{conversation}', [TutorChatController::class, 'destroy'])->whereNumber('conversation')->name('tutor.ai.destroy');
    });
    // "Preview as student" from the admin panel (staff who may view MCQs).
    Route::get('/staff/questions/{question}/preview', QuestionPreviewController::class)->whereNumber('question')->name('staff.question.preview');
    // Staff only: the welcome window a student sees after paying, opened on the dashboard (nothing is saved).
    Route::get('/staff/welcome-preview/{qbank?}', WelcomePreviewController::class)->whereNumber('qbank')->name('staff.welcome-preview');
    // Admin-only Delete buttons in the student app.
    Route::delete('/staff/questions/{question}', [AdminContentDeleteController::class, 'question'])->name('admin-delete.question');
    Route::delete('/staff/comments/{comment}', [AdminContentDeleteController::class, 'comment'])->name('admin-delete.comment');
    Route::delete('/staff/textbooks/{slug}', [AdminContentDeleteController::class, 'chapter'])->where('slug', '[a-z0-9-]+')->name('admin-delete.chapter');
    Route::delete('/staff/flashcards/{flashcard}', [AdminContentDeleteController::class, 'flashcard'])->name('admin-delete.flashcard');
    Route::delete('/staff/image-atlas/{image}', [AdminContentDeleteController::class, 'atlas'])->whereNumber('image')->name('admin-delete.atlas');
    // Ask AI next to every kind of material (textbook chapter, flashcard, atlas picture).
    Route::post('/textbooks/{slug}/ask', [AiTutorController::class, 'chapter'])->where('slug', '[a-z0-9-]+')->middleware(['qbank', 'throttle:10,1'])->name('ai.chapter');
    Route::post('/flashcards/{flashcard}/ask', [AiTutorController::class, 'flashcard'])->middleware(['qbank', 'throttle:10,1'])->name('ai.flashcard');
    Route::post('/image-atlas/{image}/ask', [AiTutorController::class, 'atlas'])->whereNumber('image')->middleware(['qbank', 'throttle:10,1'])->name('ai.atlas');
    Route::get('/feedback', [FeedbackController::class, 'index'])->name('feedback.index');
    Route::post('/feedback', [FeedbackController::class, 'store'])->middleware('throttle:5,1')->name('feedback.store');
    Route::get('/admin/mcq-template', QuestionTemplateController::class)->name('imports.template');
    foreach (config('student.placeholders') as $href => $title) {
        Route::get($href, fn () => Inertia::render('Placeholder', ['title' => $title, 'href' => $href]));
    }
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
