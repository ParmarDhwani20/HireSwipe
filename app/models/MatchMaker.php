<?php
/**
 * The matching rules in one place.
 *
 * applications has two flags per job seeker + job: seeker_interested and employer_interested.
 * When both are 1 it is a match and an interview is created (I1 a).
 * An accepted invitation sets both flags at once (I1 b).
 */
class MatchMaker
{
    /** Job seeker swipes right or applies. Returns true when this made a match. */
    public static function seekerLikes(array $seeker, array $job, bool $applied): bool
    {
        return Database::transaction(function () use ($seeker, $job, $applied) {
            // The employer may have accepted this candidate's card earlier
            $liked = (bool) Database::value('SELECT 1 FROM candidate_interests WHERE employer_id = ? AND seeker_id = ?', [$job['employer_id'], $seeker['id']]);
            $id = self::save($seeker['id'], $job, ['applied' => $applied, 'seeker_interested' => 1, 'employer_interested' => $liked]);
            if ($applied) {
                Notification::send($job['owner_id'], 'employer', 'applicants', 'n_applicant', $seeker['name'], $job['title']);
            }
            return self::matchIfMutual($id);
        });
    }

    /** Employer accepts a candidate card. Matches every open job this person already liked. */
    public static function employerLikes(array $employer, int $seekerId): bool
    {
        return Database::transaction(function () use ($employer, $seekerId) {
            Database::run('INSERT INTO candidate_interests (employer_id, seeker_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE updated_at = CURRENT_TIMESTAMP', [$employer['id'], $seekerId]);
            Database::run('DELETE FROM candidate_rejections WHERE employer_id = ? AND seeker_id = ?', [$employer['id'], $seekerId]);
            $liked = Database::all(
                'SELECT a.id FROM applications a JOIN jobs j ON j.id = a.job_id
                 WHERE a.employer_id = ? AND a.seeker_id = ? AND a.seeker_interested = 1 AND j.is_deleted = 0',
                [$employer['id'], $seekerId]
            );
            $matched = false;
            foreach ($liked as $row) {
                $matched = self::employerLikesApplication($row['id']) || $matched;
            }
            return $matched;
        });
    }

    /** Employer shows interest in one application (H6). */
    public static function employerLikesApplication(int $applicationId): bool
    {
        return Database::transaction(function () use ($applicationId) {
            Database::update('applications', ['employer_interested' => 1], $applicationId);
            return self::matchIfMutual($applicationId);
        });
    }

    /** Job seeker answers an invitation. False when it was already answered. */
    public static function answerInvitation(array $invitation, array $job, bool $accept): bool
    {
        return Database::transaction(function () use ($invitation, $job, $accept) {
            // "AND status = pending" makes a double click harmless
            $changed = Database::run(
                "UPDATE invitations SET status = ? WHERE id = ? AND status = 'pending'",
                [$accept ? 'accepted' : 'declined', $invitation['id']]
            )->rowCount();
            if ($changed && $accept) {
                $id = self::save($invitation['seeker_id'], $job, ['applied' => 0, 'seeker_interested' => 1, 'employer_interested' => 1]);
                self::createInterview($id, 'invitation');
            }
            return (bool) $changed;
        });
    }

    /** Insert or update the row for this job seeker + job. Flags are only ever switched on. */
    private static function save(int $seekerId, array $job, array $flags): int
    {
        $applied = (int) $flags['applied'];
        Database::run(
            'INSERT INTO applications (seeker_id, employer_id, job_id, applied, applied_at, seeker_interested, employer_interested)
             VALUES (?, ?, ?, ?, IF(? = 1, CURRENT_TIMESTAMP, NULL), ?, ?)
             ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id),
                applied             = GREATEST(applied, VALUES(applied)),
                applied_at          = COALESCE(applied_at, VALUES(applied_at)),
                seeker_interested   = GREATEST(seeker_interested, VALUES(seeker_interested)),
                employer_interested = GREATEST(employer_interested, VALUES(employer_interested))',
            [$seekerId, $job['employer_id'], $job['id'], $applied, $applied, (int) $flags['seeker_interested'], (int) $flags['employer_interested']]
        );
        return (int) Database::pdo()->lastInsertId();
    }

    private static function matchIfMutual(int $applicationId): bool
    {
        // FOR UPDATE: if both sides click at the same moment, only one creates the interview
        $a = Database::row('SELECT * FROM applications WHERE id = ? FOR UPDATE', [$applicationId]);
        return $a['seeker_interested'] && $a['employer_interested'] && self::createInterview($applicationId, 'match');
    }

    /** One interview per application. Returns true only when a new one was made. */
    private static function createInterview(int $applicationId, string $source): bool
    {
        if (Database::value('SELECT 1 FROM interviews WHERE application_id = ?', [$applicationId])) {
            return false;
        }
        Database::insert('interviews', [
            'application_id' => $applicationId,
            'source'         => $source,
            'meeting_link'   => config('meeting_base_url') . 'HireSwipe-' . bin2hex(random_bytes(10)),
        ]);
        $x = Database::row(
            'SELECT j.title, s.name, s.user_id AS seeker_user, e.company_name, e.user_id AS employer_user
             FROM applications a JOIN jobs j ON j.id = a.job_id JOIN seeker_profiles s ON s.id = a.seeker_id
             JOIN employer_profiles e ON e.id = a.employer_id WHERE a.id = ?',
            [$applicationId]
        );
        foreach (['n_match' => 'match_found', 'n_interview' => 'meetings'] as $text => $setting) {
            Notification::send($x['seeker_user'], 'seeker', $setting, $text, $x['company_name'], $x['title']);
            Notification::send($x['employer_user'], 'employer', $setting, $text, $x['name'], $x['title']);
        }
        return true;
    }
}
