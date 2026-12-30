<?php
class NotificationController
{
    /** The bell list, for the current role only (J1). */
    public function index(): void
    {
        $before = max(0, (int) query('before'));
        $items  = Notification::page(Auth::id(), Auth::role(), $before);
        Paging::respond('shared/row_notification', $items, $before);
        $list = Paging::html('shared/row_notification', $items);
        Notification::markRead(Auth::id(), Auth::role());
        View::page('shared/notifications', compact('list'), 'Notifications');
    }

    /** Notification Center: each switch is saved as soon as it is changed (J2, J4). */
    public function settings(): void
    {
        $role = Auth::role();
        if (isPost()) {
            $key = post('key');
            $on  = post('on') === '1';
            if ($key === 'all') {
                Database::update('users', ['notifications_on' => (int) $on], Auth::id());
            } elseif (isset(t('settings')[$role][$key])) {
                Notification::saveSetting(Auth::id(), $role, $key, $on);
            } else {
                finish(false, t('error'), ['notify-settings']);
            }
            finish(true, t('settings_saved'), ['notify-settings']);
        }
        View::page('shared/notify_settings', [
            'role' => $role, 'master' => (bool) Auth::user()['notifications_on'],
            'settings' => Notification::settings(Auth::id(), $role),
        ], 'Notification Center');
    }
}
