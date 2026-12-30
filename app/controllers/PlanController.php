<?php
/** Subscription plans. No real payment in Phase 1 (6.12). */
class PlanController
{
    public function index(): void
    {
        if (isPost()) {
            $plan = post('plan');
            if (!isset(Subscription::MONTHS[$plan])) {
                finish(false, t('error'), ['plans']);
            }
            Subscription::start(Auth::id(), $plan);
            finish(true, t('plan_saved'), ['plans']);
        }
        View::page('shared/plans', ['current' => Subscription::current(Auth::id())], 'Update Plan');
    }
}
