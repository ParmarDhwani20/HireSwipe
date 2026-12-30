<?php
class Application
{
    /** Jobs this person applied to (E3). Deleted jobs stay in the history. */
    public static function bySeeker(int $seekerId, int $before = 0): array
    {
        return Database::all(
            'SELECT a.*, j.title, j.employment_type, j.address, j.salary, j.is_deleted AS job_deleted, e.company_name, e.logo, n.id AS interview_id
             FROM applications a JOIN jobs j ON j.id = a.job_id JOIN employer_profiles e ON e.id = a.employer_id
             LEFT JOIN interviews n ON n.application_id = a.id
             WHERE a.seeker_id = ? AND a.applied = 1 AND (? = 0 OR a.id < ?) ORDER BY a.id DESC LIMIT ' . (config('page_size') + 1),
            [$seekerId, $before, $before]
        );
    }

    /** People who applied to this employer's jobs (H6). */
    public static function byEmployer(int $employerId, int $before = 0): array
    {
        return Database::all(
            'SELECT a.*, j.title, j.is_deleted AS job_deleted, s.name, s.picture, s.experience, n.id AS interview_id
             FROM applications a JOIN jobs j ON j.id = a.job_id JOIN seeker_profiles s ON s.id = a.seeker_id
             LEFT JOIN interviews n ON n.application_id = a.id
             WHERE a.employer_id = ? AND a.applied = 1 AND (? = 0 OR a.id < ?) ORDER BY a.id DESC LIMIT ' . (config('page_size') + 1),
            [$employerId, $before, $before]
        );
    }
}
