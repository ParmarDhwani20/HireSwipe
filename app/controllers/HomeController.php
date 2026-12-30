<?php
/** The card screens for both roles. */
class HomeController
{
    public function index(): void
    {
        $role = Auth::role();
        View::page('shared/home', ['role' => $role, 'cards' => $this->cards($role), 'waiting' => $this->waiting($role)], 'Home');
    }

    /** Short links beside the cards: [icon, label, count, link]. */
    private function waiting(string $role): array
    {
        $id = Auth::profile($role)['id'];
        $count = fn(string $sql) => (int) Database::value("SELECT COUNT(*) FROM $sql", [$id]);
        if ($role === 'seeker') {
            return [
                ['send', 'Invitations to answer', $count("invitations v JOIN jobs j ON j.id = v.job_id WHERE v.seeker_id = ? AND v.status = 'pending' AND j.is_deleted = 0"), url('apply', ['tab' => 'invited'])],
                ['briefcase', 'Jobs applied to', $count('applications WHERE seeker_id = ? AND applied = 1'), url('apply', ['tab' => 'applied'])],
                ['video', 'Interviews', $count('interviews n JOIN applications a ON a.id = n.application_id WHERE a.seeker_id = ? AND n.is_deleted = 0'), url('interviews')],
            ];
        }
        return [
            ['people', 'Applicants to review', $count('applications a JOIN jobs j ON j.id = a.job_id WHERE a.employer_id = ? AND a.applied = 1 AND a.employer_interested = 0 AND j.is_deleted = 0'), url('search', ['tab' => 'applied'])],
            ['briefcase', 'Open jobs', $count('jobs WHERE employer_id = ? AND is_deleted = 0'), url('search', ['tab' => 'job'])],
            ['video', 'Interviews', $count('interviews n JOIN applications a ON a.id = n.application_id WHERE a.employer_id = ? AND n.is_deleted = 0'), url('interviews')],
        ];
    }

    private function cards(string $role): string
    {
        $profile = Auth::profile($role);
        return $role === 'seeker'
            ? View::partial('seeker/deck', ['jobs' => Job::deck($profile)])
            : View::partial('employer/deck', ['people' => Seeker::deck($profile)]);
    }

    public function jobSwipe(): void
    {
        $seeker = Auth::profile('seeker');
        $job    = Job::find((int) post('id'));
        if (!$job || $job['is_deleted'] || $job['owner_id'] == Auth::id()) {
            finish(false, t('job_gone'), ['home'], ['html' => $this->cards('seeker')]);
        }
        $match = false;
        if (post('choice') === 'accept') {
            $match = MatchMaker::seekerLikes($seeker, $job, false);
        } elseif (!Database::value('SELECT 1 FROM applications WHERE seeker_id = ? AND job_id = ?', [$seeker['id'], $job['id']])) {
            Database::run('INSERT INTO job_rejections (seeker_id, job_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE updated_at = CURRENT_TIMESTAMP', [$seeker['id'], $job['id']]);
        }
        $this->swiped('seeker', $match);
    }

    public function candidateSwipe(): void
    {
        $employer = Auth::profile('employer');
        $person   = Seeker::find((int) post('id'));
        if (!$person || $person['user_id'] == Auth::id()) {
            finish(false, t('user_not_found'), ['home'], ['html' => $this->cards('employer')]);
        }
        $match = false;
        if (post('choice') === 'accept') {
            $match = MatchMaker::employerLikes($employer, $person['id']);
        } else {
            Database::run('INSERT INTO candidate_rejections (employer_id, seeker_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE updated_at = CURRENT_TIMESTAMP', [$employer['id'], $person['id']]);
        }
        $this->swiped('employer', $match);
    }

    private function swiped(string $role, bool $match): void
    {
        $message = $match ? t('match_title') . ' ' . t('match_text') : t(post('choice') === 'accept' ? 'interest_saved' : 'rejected');
        finish(true, $message, ['home'], ['match' => $match, 'html' => isAjax() ? $this->cards($role) : '']);
    }

    /** Full job details (D7). Deleted jobs open only for people who have history with them. */
    public function job(): void
    {
        $job    = Job::find((int) query('id'));
        $seeker = Auth::role() === 'seeker' ? Auth::profile('seeker') : null;
        $mine   = $job && $job['owner_id'] == Auth::id();
        $app    = $job && $seeker ? Database::row('SELECT * FROM applications WHERE seeker_id = ? AND job_id = ?', [$seeker['id'], $job['id']]) : null;
        if (!$job || ($job['is_deleted'] && !$app) || (!$seeker && !$mine)) {
            ErrorHandler::show(t('job_gone'), 404);
            return;
        }
        View::page('shared/job', compact('job', 'app', 'mine', 'seeker'), $job['title']);
    }

    /** Full candidate profile (F5). */
    public function candidate(): void
    {
        $person = Seeker::find((int) query('id'));
        if (!$person || $person['user_id'] == Auth::id()) {
            ErrorHandler::show(t('user_not_found'), 404);
            return;
        }
        View::page('employer/candidate', compact('person'), $person['name']);
    }
}
