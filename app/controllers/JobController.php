<?php
/** Post, edit and delete jobs (6.7). */
class JobController
{
    public function create(): void
    {
        $employer = Auth::profile('employer');
        $values = $errors = [];
        if (isPost()) {
            [$values, $errors] = ProfileFields::checkAll('employer', ProfileFields::JOB, []);
            if (!$errors) {
                Database::transaction(function () use ($employer, $values) {
                    Database::insert('jobs', ['employer_id' => $employer['id'], 'position' => $employer['position']] + $this->columns($values));
                    Notification::newJob($employer, $values['title']);
                });
                flash(t('job_created'));
                redirect('post-job'); // opens an empty form again (G5)
            }
        }
        View::page('employer/job_form', compact('values', 'errors', 'employer') + ['editing' => false], 'Post Job');
    }

    public function edit(): void
    {
        $employer = Auth::profile('employer');
        $job = Job::owned((int) query('id'), $employer['id']);
        if (!$job) {
            ErrorHandler::show(t('job_gone'), 404);
            return;
        }
        $values = Employer::values($job);
        $errors = [];
        if (isPost()) {
            [$values, $errors] = ProfileFields::checkAll('employer', ProfileFields::JOB, []);
            if (!$errors) {
                Database::update('jobs', $this->columns($values), $job['id']);
                flash(t('job_updated'));
                redirect('search', ['tab' => 'job']);
            }
        }
        View::page('employer/job_form', compact('values', 'errors', 'employer') + ['editing' => true], 'Edit Job Details');
    }

    /** Soft delete: the row stays for old applications and interviews (G7). */
    public function delete(): void
    {
        $job  = Job::owned((int) post('id'), Auth::profile('employer')['id']);
        $back = ['search', ['tab' => 'job']];
        if (!$job) {
            finish(false, t('job_gone'), $back, ['remove' => true]);
        }
        Database::update('jobs', ['is_deleted' => 1], $job['id']);
        finish(true, t('job_deleted'), $back, ['remove' => true]);
    }

    private function columns(array $v): array
    {
        $location = $v['location'];
        unset($v['location']);
        return $v + $location;
    }
}
