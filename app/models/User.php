<?php
class User
{
    public static function find(int $id): ?array
    {
        return Database::row('SELECT * FROM users WHERE id = ? AND is_deleted = 0', [$id]);
    }

    public static function byEmail(string $email): ?array
    {
        return Database::row('SELECT * FROM users WHERE email = ?', [$email]);
    }

    /** Creates the account together with its free trial (L1). */
    public static function create(array $data): int
    {
        return Database::transaction(function () use ($data) {
            $id = Database::insert('users', $data);
            Subscription::start($id, 'trial');
            return $id;
        });
    }
}
