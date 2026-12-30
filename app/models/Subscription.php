<?php
class Subscription
{
    const MONTHS = ['monthly' => 1, 'quarterly' => 3, 'yearly' => 12];

    public static function start(int $userId, string $plan): void
    {
        $utc  = new DateTimeZone('UTC');
        $from = new DateTime('now', $utc);
        $to   = clone $from;
        $to->modify($plan === 'trial' ? '+' . (int) config('trial_days') . ' days' : '+' . self::MONTHS[$plan] . ' months');
        Database::insert('subscriptions', [
            'user_id'    => $userId,
            'plan'       => $plan,
            'start_date' => $from->format('Y-m-d H:i:s'),
            'end_date'   => $to->format('Y-m-d H:i:s'),
        ]);
    }

    /** The newest choice is the current plan. */
    public static function current(int $userId): ?array
    {
        return Database::row(
            'SELECT *, end_date > UTC_TIMESTAMP() AS is_active FROM subscriptions WHERE user_id = ? ORDER BY id DESC LIMIT 1',
            [$userId]
        );
    }

    public static function isActive(int $userId): bool
    {
        return (bool) (self::current($userId)['is_active'] ?? false);
    }
}
