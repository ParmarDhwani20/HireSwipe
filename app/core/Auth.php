<?php
/** Who is signed in, and which role they are using now. */
class Auth
{
    private static ?array $user = null;
    private static array $profiles = [];

    public static function user(): ?array
    {
        if (self::$user === null && !empty($_SESSION['user_id'])) {
            self::$user = Database::row('SELECT * FROM users WHERE id = ? AND is_deleted = 0', [$_SESSION['user_id']]);
        }
        return self::$user;
    }

    public static function id(): int
    {
        return (int) self::user()['id'];
    }

    public static function profile(string $role): ?array
    {
        if (!array_key_exists($role, self::$profiles)) {
            self::$profiles[$role] = $role === 'employer'
                ? Employer::byUser(self::id())
                : Seeker::byUser(self::id());
        }
        return self::$profiles[$role];
    }

    /** Current role, or null when no profile exists yet. */
    public static function role(): ?string
    {
        if (!self::user()) {
            return null;
        }
        $role = $_SESSION['role'] ?? null;
        if ($role && self::profile($role)) {
            return $role;
        }
        // Rule A4: both profiles or only employer -> employer; only seeker -> seeker
        $role = self::profile('employer') ? 'employer' : (self::profile('seeker') ? 'seeker' : null);
        $_SESSION['role'] = $role;
        return $role;
    }

    public static function setRole(string $role): void
    {
        $_SESSION['role'] = $role;
        self::$profiles = [];
    }

    public static function login(int $userId): void
    {
        session_regenerate_id(true); // stops session fixation
        $_SESSION['user_id'] = $userId;
        unset($_SESSION['role'], $_SESSION['otp'], $_SESSION['verify_user']);
        self::$user = null;
        self::$profiles = [];
    }

    public static function logout(): void
    {
        $_SESSION = ['csrf' => bin2hex(random_bytes(32))];
        session_regenerate_id(true);
        self::$user = null;
    }
}
