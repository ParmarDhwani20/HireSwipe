<?php
class Invitation
{
    /** Invited tab of the job seeker (E2). Invitations to deleted jobs are hidden. */
    public static function bySeeker(int $seekerId, int $before = 0): array
    {
        return Database::all(
            'SELECT v.*, j.title, j.employment_type, j.address, e.company_name, e.logo
             FROM invitations v JOIN jobs j ON j.id = v.job_id JOIN employer_profiles e ON e.id = v.employer_id
             WHERE v.seeker_id = ? AND j.is_deleted = 0 AND (? = 0 OR v.id < ?) ORDER BY v.id DESC LIMIT ' . (config('page_size') + 1),
            [$seekerId, $before, $before]
        );
    }

    /** Invited tab of the employer (H5). */
    public static function byEmployer(int $employerId, int $before = 0): array
    {
        return Database::all(
            'SELECT v.*, j.title, j.is_deleted AS job_deleted, s.name, s.picture, s.experience
             FROM invitations v JOIN jobs j ON j.id = v.job_id JOIN seeker_profiles s ON s.id = v.seeker_id
             WHERE v.employer_id = ? AND (? = 0 OR v.id < ?) ORDER BY v.id DESC LIMIT ' . (config('page_size') + 1),
            [$employerId, $before, $before]
        );
    }
}
