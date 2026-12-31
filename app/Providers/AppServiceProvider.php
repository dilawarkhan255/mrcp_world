<?php

namespace App\Providers;

use App\Http\Responses\Auth\LoginResponse;
use App\Http\Responses\Auth\LogoutResponse;
use App\Models\AtlasImage;
use App\Models\Category;
use App\Models\Exam;
use App\Models\PastPaper;
use App\Models\Plan;
use App\Models\Qbank;
use App\Models\Question;
use App\Models\TextbookChapter;
use App\Policies\RolePolicy;
use App\Support\ContactDetails;
use App\Support\PublicCache;
use Filament\Http\Responses\Auth\Contracts\LoginResponse as LoginResponseContract;
use Filament\Http\Responses\Auth\Contracts\LogoutResponse as LogoutResponseContract;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(LoginResponseContract::class, LoginResponse::class);
        $this->app->bind(LogoutResponseContract::class, LogoutResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Support email, phone and address saved in System → Contact details replace the .env values.
        ContactDetails::apply();

        // Spatie's Role model lives outside App\Models, so its policy is registered by hand.
        Gate::policy(Role::class, RolePolicy::class);

        // N+1 guard: outside production a relation read without eager loading throws, so tests catch it.
        Model::preventLazyLoading(! $this->app->isProduction());

        // Pages that show MCQs, chapters or facts: far more than a student reads in a minute,
        // but it stops a script from copying the bank page by page. One count per student.
        RateLimiter::for('content', fn (Request $request): Limit => Limit::perMinute(90)->by('content:'.($request->user()?->getAuthIdentifier() ?? $request->ip())));

        $this->flushPublicCacheOnChanges();
    }

    /**
     * The home page, exam pages and the sidebar's subjects are cached a few minutes (PublicCache):
     * a change an admin makes to what they show starts a fresh cache at once.
     */
    private function flushPublicCacheOnChanges(): void
    {
        $flush = function (): void {
            PublicCache::flush();
        };
        foreach ([Plan::class, Qbank::class, Exam::class, Category::class, PastPaper::class, TextbookChapter::class, AtlasImage::class] as $model) {
            $model::saved($flush);
            $model::deleted($flush);
        }
        // An MCQ only when something students see in those lists changes (re-uploading the same MCQs does not).
        Question::saved(function (Question $question): void {
            if ($question->wasRecentlyCreated || $question->wasChanged(['is_published', 'category_id', 'past_paper_id', 'exam_id', 'is_demo', 'is_sample', 'deleted_at', 'body', 'options', 'correct_option', 'explanation', 'references'])) {
                PublicCache::flush();
            }
        });
        Question::deleted($flush);
        Question::restored($flush);
    }
}
