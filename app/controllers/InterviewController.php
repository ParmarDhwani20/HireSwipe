<?php
class InterviewController
{
    public function index(): void
    {
        $role = Auth::role();
        $id   = Auth::profile($role)['id'];
        $interviews = $role === 'seeker' ? Interview::bySeeker($id) : Interview::byEmployer($id);
        View::page('shared/interviews', compact('interviews', 'role'), 'Interview');
    }
}
