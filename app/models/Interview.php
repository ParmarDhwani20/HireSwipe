<?php
class Interview
{
    public static function bySeeker(int $seekerId): array
    {
        return self::listBy('a.seeker_id', $seekerId);
    }

    public static function byEmployer(int $employerId): array
    {
        return self::listBy('a.employer_id', $employerId);
    }

    private static function listBy(string $column, int $id): array
    {
        return Database::all(
            "SELECT n.*, a.seeker_id, a.job_id, a.employer_id, j.title, j.is_deleted AS job_deleted, s.name, s.picture, e.company_name, e.logo
             FROM interviews n JOIN applications a ON a.id = n.application_id JOIN jobs j ON j.id = a.job_id
             JOIN seeker_profiles s ON s.id = a.seeker_id JOIN employer_profiles e ON e.id = a.employer_id
             WHERE $column = ? AND n.is_deleted = 0 ORDER BY n.id DESC",
            [$id]
        );
    }
}
