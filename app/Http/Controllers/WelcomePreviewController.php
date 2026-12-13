<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\Qbank;
use App\Models\Subscription;
use App\Support\PurchaseWelcome;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Staff only: opens the dashboard with the one-time welcome window a student sees after
 * paying, filled with a Qbank's real totals and its shortest plan. Nothing is saved.
 */
class WelcomePreviewController extends Controller
{
    public function __invoke(Request $request, ?int $qbank = null): RedirectResponse
    {
        abort_unless($request->user()?->isStaff(), 403);

        $model = $qbank === null ? Qbank::query()->orderBy('id')->firstOrFail() : Qbank::query()->findOrFail($qbank);
        $plan = Plan::query()->where('qbank_id', $model->id)->orderBy('duration_days')->first();

        // An unsaved subscription, only to build the window's text.
        $subscription = new Subscription(['qbank_id' => $model->id, 'plan_id' => $plan?->id]);
        $subscription->ends_at = now()->addDays($plan->duration_days ?? 90);
        $subscription->setRelation('qbank', $model);
        $subscription->setRelation('plan', $plan);

        return redirect()->route('dashboard')->with('welcome', PurchaseWelcome::props($subscription));
    }
}
