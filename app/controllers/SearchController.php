<?php
/** Employer's Search tab: People, Job, Invited, Applied (6.8). */
class SearchController
{
    const TABS = ['people' => 'People', 'job' => 'Job', 'invited' => 'Invited', 'applied' => 'Applied'];

    public function index(): void
    {
        $employer = Auth::profile('employer');
        $tab      = isset(self::TABS[query('tab')]) ? query('tab') : 'people';
        $before   = max(0, (int) query('before'));
        $filters  = [
            'q'          => mb_substr(query('q'), 0, 100),
            'industry'   => (int) query('industry'),
            'experience' => min(99, max(0, (int) query('experience'))),
            'location'   => mb_substr(query('location'), 0, 100),
        ];
        switch ($tab) {
            case 'people':  $items = Seeker::search($employer, $filters, $before); break;
            case 'job':     $items = Job::byEmployer($employer['id'], $before, config('page_size') + 1); break;
            case 'invited': $items = Invitation::byEmployer($employer['id'], $before); break;
            default:        $items = Application::byEmployer($employer['id'], $before);
        }
        Paging::respond("employer/row_$tab", $items, $before);
        View::page('employer/search', compact('tab', 'filters') + [
            'list' => Paging::html("employer/row_$tab", $items),
            'jobs' => $tab === 'people' ? Job::byEmployer($employer['id']) : [],
        ], 'Search');
    }

    public function invite(): void
    {
        $employer = Auth::profile('employer');
        $back     = ['search', ['tab' => 'people']];
        $person   = Seeker::find((int) post('seeker_id'));
        $job      = Job::owned((int) post('job_id'), $employer['id']);
        if (!$person || $person['user_id'] == Auth::id()) {
            finish(false, t('user_not_found'), $back);
        }
        if (!$job) {
            finish(false, t('invite_no_jobs'), $back);
        }
        try {
            Database::transaction(function () use ($employer, $person, $job) {
                // The UNIQUE key (seeker_id, job_id) stops a second invitation (H3)
                Database::insert('invitations', ['employer_id' => $employer['id'], 'seeker_id' => $person['id'], 'job_id' => $job['id']]);
                Notification::send($person['user_id'], 'seeker', 'invitations', 'n_invitation', $employer['company_name'], $job['title']);
            });
        } catch (PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                finish(false, t('invite_twice'), $back);
            }
            throw $e;
        }
        finish(true, t('invite_sent'), $back);
    }

    /** Show interest in someone who applied (H6). Always makes a match. */
    public function likeApplicant(): void
    {
        $employer = Auth::profile('employer');
        $back     = ['search', ['tab' => 'applied']];
        $app = Database::row(
            'SELECT a.id FROM applications a JOIN jobs j ON j.id = a.job_id WHERE a.id = ? AND a.employer_id = ? AND a.applied = 1 AND j.is_deleted = 0',
            [(int) post('id'), $employer['id']]
        );
        if (!$app) {
            finish(false, t('job_gone'), $back);
        }
        $match = MatchMaker::employerLikesApplication($app['id']);
        finish(true, t('interest_saved'), $back, ['match' => $match, 'badge' => 'interview']);
    }
}
