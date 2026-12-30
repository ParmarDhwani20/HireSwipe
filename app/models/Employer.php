<?php
class Employer
{
    const SELECT = 'SELECT e.*, i.name AS industry FROM employer_profiles e JOIN industries i ON i.id = e.industry_id';

    public static function byUser(int $userId): ?array
    {
        return Database::row(self::SELECT . ' WHERE e.user_id = ? AND e.is_deleted = 0', [$userId]);
    }

    public static function find(int $id): ?array
    {
        return Database::row(self::SELECT . ' WHERE e.id = ? AND e.is_deleted = 0', [$id]);
    }

    /** Turn wizard / edit form values into table columns. */
    private static function columns(array $v): array
    {
        $row = [];
        foreach (['company_name', 'industry_id', 'position', 'employment_type', 'salary', 'job_detail', 'logo', 'contact_number', 'company_email'] as $key) {
            if (isset($v[$key])) {
                $row[$key] = $v[$key];
            }
        }
        if (isset($v['location'])) {
            $row += $v['location'];
        }
        return $row;
    }

    public static function create(int $userId, array $v): int
    {
        return Database::insert('employer_profiles', ['user_id' => $userId] + self::columns($v));
    }

    public static function update(int $id, array $v): void
    {
        Database::update('employer_profiles', self::columns($v), $id);
    }

    /** Profile row -> the same shape the wizard uses, to pre-fill the edit form. */
    public static function values(array $p): array
    {
        return ['location' => ['address' => $p['address'], 'latitude' => $p['latitude'], 'longitude' => $p['longitude']]] + $p;
    }
}
