<?php
class Job
{
    const SELECT = 'SELECT j.*, e.company_name, e.logo, e.user_id AS owner_id, e.job_detail
                    FROM jobs j JOIN employer_profiles e ON e.id = j.employer_id';

    public static function find(int $id): ?array
    {
        return Database::row(self::SELECT . ' WHERE j.id = ?', [$id]);
    }

    /** A live job that belongs to this employer. */
    public static function owned(int $id, int $employerId): ?array
    {
        return Database::row(self::SELECT . ' WHERE j.id = ? AND j.employer_id = ? AND j.is_deleted = 0', [$id, $employerId]);
    }

    public static function byEmployer(int $employerId, int $before = 0, ?int $limit = null): array
    {
        return Database::all(
            self::SELECT . ' WHERE j.employer_id = ? AND j.is_deleted = 0 AND (? = 0 OR j.id < ?) ORDER BY j.id DESC'
            . ($limit ? " LIMIT $limit" : ''),
            [$employerId, $before, $before]
        );
    }

    /** Job cards: not rejected, liked, applied, deleted or the person's own (D4). */
    public static function deck(array $seeker, int $limit = 3): array
    {
        return Database::all(
            self::SELECT . ' WHERE j.is_deleted = 0 AND e.is_deleted = 0 AND e.user_id <> ?
               AND NOT EXISTS (SELECT 1 FROM job_rejections r WHERE r.job_id = j.id AND r.seeker_id = ?)
               AND NOT EXISTS (SELECT 1 FROM applications a WHERE a.job_id = j.id AND a.seeker_id = ?)
             ORDER BY j.id DESC LIMIT ' . $limit,
            [$seeker['user_id'], $seeker['id'], $seeker['id']]
        );
    }

    /** More jobs for you: everything not applied to and not rejected (E4), with keyword search (E5). */
    public static function moreJobs(array $seeker, string $q, int $before = 0): array
    {
        $params = [$seeker['user_id'], $seeker['id'], $seeker['id'], $before, $before];
        $search = '';
        if ($q !== '') {
            $search = ' AND (j.title LIKE ? OR j.description LIKE ? OR e.company_name LIKE ? OR j.address LIKE ? OR j.job_type LIKE ? OR j.workplace_type LIKE ?)';
            $params = array_merge($params, array_fill(0, 6, likeTerm($q)));
        }
        return Database::all(
            self::SELECT . ' WHERE j.is_deleted = 0 AND e.is_deleted = 0 AND e.user_id <> ?
               AND NOT EXISTS (SELECT 1 FROM job_rejections r WHERE r.job_id = j.id AND r.seeker_id = ?)
               AND NOT EXISTS (SELECT 1 FROM applications a WHERE a.job_id = j.id AND a.seeker_id = ? AND a.applied = 1)
               AND (? = 0 OR j.id < ?)' . $search . ' ORDER BY j.id DESC LIMIT ' . (config('page_size') + 1),
            $params
        );
    }
}
