<?php
/** Job seeker's Apply tab: Invited, Applied, More jobs for you. */
class ApplyController
{
    const TABS = ['invited' => 'Invited', 'applied' => 'Applied', 'more' => 'More jobs for you'];

    public function index(): void
    {
        $seeker = Auth::profile('seeker');
        $tab    = isset(self::TABS[query('tab')]) ? query('tab') : 'invited';
        $before = max(0, (int) query('before'));
        $q      = mb_substr(query('q'), 0, 100);

        if ($tab === 'invited') {
            $items = Invitation::bySeeker($seeker['id'], $before);
        } elseif ($tab === 'applied') {
            $items = Application::bySeeker($seeker['id'], $before);
        } else {
            $items = Job::moreJobs($seeker, $q, $before);
        }
        Paging::respond("seeker/row_$tab", $items, $before);
        View::page('seeker/apply', compact('tab', 'q') + ['list' => Paging::html("seeker/row_$tab", $items)], 'Apply');
    }

    public function apply(): void
    {
        $seeker = Auth::profile('seeker');
        $job    = Job::find((int) post('id'));
        $back   = ['apply', ['tab' => 'more']];
        if (!$job || $job['is_deleted'] || $job['owner_id'] == Auth::id()) {
            finish(false, t('job_gone'), $back, ['remove' => true]);
        }
        if (Database::value('SELECT 1 FROM applications WHERE seeker_id = ? AND job_id = ? AND applied = 1', [$seeker['id'], $job['id']])) {
            finish(false, t('already_applied'), $back, ['remove' => true]);
        }
        $match = MatchMaker::seekerLikes($seeker, $job, true);
        finish(true, t('applied'), $back, ['match' => $match, 'remove' => true]);
    }

    public function answer(): void
    {
        $seeker = Auth::profile('seeker');
        $back   = ['apply', ['tab' => 'invited']];
        $invite = Database::row('SELECT * FROM invitations WHERE id = ? AND seeker_id = ?', [(int) post('id'), $seeker['id']]);
        $job    = $invite ? Job::find($invite['job_id']) : null;
        if (!$job || $job['is_deleted']) {
            finish(false, t('job_gone'), $back, ['remove' => true]);
        }
        $accept = post('choice') === 'accept';
        if (!MatchMaker::answerInvitation($invite, $job, $accept)) {
            finish(false, t('invite_answered'), $back);
        }
        finish(true, t($accept ? 'invite_accepted' : 'invite_declined'), $back, ['badge' => $accept ? 'accepted' : 'declined']);
    }
}
