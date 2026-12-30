<?php
/** Profile tab, editing, picture, CV and Switch user (6.11). */
class ProfileController
{
    public function index(): void
    {
        $role = Auth::role();
        View::page('shared/profile', ['role' => $role, 'profile' => Auth::profile($role), 'user' => Auth::user(),
            'plan' => Subscription::current(Auth::id())], 'Profile');
    }

    public function edit(): void
    {
        $role    = Auth::role();
        $profile = Auth::profile($role);
        $model   = $role === 'employer' ? Employer::class : Seeker::class;
        $keys    = ProfileFields::EDIT[$role];
        $values  = $model::values($profile);
        $errors  = [];
        if (isPost()) {
            // Age is part of this form, so experience is checked against the new age
            [$values, $errors] = ProfileFields::checkAll($role, $keys, ['tickets' => $profile['tickets'] ?? []]);
            if (!$errors) {
                $model::update($profile['id'], $values);
                flash(t('profile_updated'));
                redirect('edit-profile');
            }
        }
        View::page('shared/edit_profile', compact('role', 'keys', 'values', 'errors'), 'Edit Basic Details');
    }

    public function picture(): void
    {
        $role = Auth::role();
        $key  = $role === 'employer' ? 'logo' : 'picture';
        [$path, $error] = ProfileFields::check($role, $key, []);
        if (!$error) {
            $table = $role === 'employer' ? 'employer_profiles' : 'seeker_profiles';
            Database::update($table, [$key => $path], Auth::profile($role)['id']);
        }
        finish(!$error, $error ?? t('picture_updated'), ['profile']);
    }

    public function cv(): void
    {
        [$cv, $error] = ProfileFields::check('seeker', 'cv', []);
        if (!$error) {
            Seeker::update(Auth::profile('seeker')['id'], ['cv' => $cv]);
        }
        finish(!$error, $error ?? t('cv_updated'), ['profile']);
    }

    /** Switch between employer and job seeker, or start the missing setup (K5). */
    public function switchUser(): void
    {
        $other = Auth::role() === 'employer' ? 'seeker' : 'employer';
        if (Auth::profile($other)) {
            Auth::setRole($other);
            redirect('home');
        }
        flash(t($other === 'employer' ? 'create_employer' : 'create_employee'), 'info');
        redirect('setup', ['role' => $other]);
    }
}
