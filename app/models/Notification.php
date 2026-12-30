<?php
class Notification
{
    /** Creates a notification unless the user switched this kind off (J2, J4). */
    public static function send(int $userId, string $role, string $setting, string $textKey, ...$args): void
    {
        if (!self::isOn($userId, $role, $setting)) {
            return;
        }
        [$title, $message] = t($textKey);
        Database::insert('notifications', [
            'user_id' => $userId,
            'role'    => $role,
            'title'   => $title,
            'message' => mb_substr(vsprintf($message, $args), 0, 500),
            'type'    => $setting,
        ]);
    }

    private static function isOn(int $userId, string $role, string $setting): bool
    {
        $master = Database::value('SELECT notifications_on FROM users WHERE id = ?', [$userId]);
        $switch = Database::value('SELECT is_on FROM notification_settings WHERE user_id = ? AND role = ? AND setting_key = ?', [$userId, $role, $setting]);
        return $master && ($switch === false || $switch);
    }

    /** Tell job seekers in the employer's industry about a new job. One query for everybody. */
    public static function newJob(array $employer, string $title): void
    {
        [$heading, $message] = t('n_job');
        Database::run(
            "INSERT INTO notifications (user_id, role, title, message, type)
             SELECT s.user_id, 'seeker', ?, ?, 'relevant_jobs'
             FROM seeker_profiles s
             JOIN seeker_industries si ON si.seeker_id = s.id AND si.industry_id = ?
             JOIN users u ON u.id = s.user_id AND u.notifications_on = 1 AND u.is_deleted = 0
             LEFT JOIN notification_settings ns ON ns.user_id = u.id AND ns.role = 'seeker' AND ns.setting_key = 'relevant_jobs'
             WHERE s.is_deleted = 0 AND s.user_id <> ? AND COALESCE(ns.is_on, 1) = 1",
            [$heading, mb_substr(sprintf($message, $employer['company_name'], $title), 0, 500), $employer['industry_id'], $employer['user_id']]
        );
    }

    public static function unread(int $userId, string $role): int
    {
        return (int) Database::value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND role = ? AND is_read = 0 AND is_deleted = 0', [$userId, $role]);
    }

    public static function page(int $userId, string $role, int $before = 0): array
    {
        return Database::all(
            'SELECT * FROM notifications WHERE user_id = ? AND role = ? AND is_deleted = 0 AND (? = 0 OR id < ?) ORDER BY id DESC LIMIT ' . (config('page_size') + 1),
            [$userId, $role, $before, $before]
        );
    }

    public static function markRead(int $userId, string $role): void
    {
        Database::run('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND role = ? AND is_read = 0', [$userId, $role]);
    }

    /** setting_key => bool for the settings page. */
    public static function settings(int $userId, string $role): array
    {
        $saved = array_column(Database::all('SELECT setting_key, is_on FROM notification_settings WHERE user_id = ? AND role = ?', [$userId, $role]), 'is_on', 'setting_key');
        $all = [];
        foreach (t('settings')[$role] as $key => $label) {
            $all[$key] = (bool) ($saved[$key] ?? true);
        }
        return $all;
    }

    public static function saveSetting(int $userId, string $role, string $key, bool $on): void
    {
        Database::run(
            'INSERT INTO notification_settings (user_id, role, setting_key, is_on) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE is_on = VALUES(is_on)',
            [$userId, $role, $key, (int) $on]
        );
    }
}
