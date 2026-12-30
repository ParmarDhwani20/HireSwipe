<?php
/** Role choice (B1) and the two step-by-step setup wizards (B2-B8, C1-C9). */
class SetupController
{
    /** The 3D picture shown for each question. */
    const ART = [
        'company_name' => 'building', 'location' => 'pin', 'industry_id' => 'people', 'position' => 'badge', 'employment_type' => 'clock',
        'salary' => 'coin', 'job_detail' => 'pencil', 'logo' => 'camera', 'name' => 'badge', 'age' => 'calendar', 'nationality' => 'globe',
        'qualification' => 'cap', 'tickets' => 'medal', 'experience' => 'briefcase', 'industries' => 'building', 'picture' => 'camera', 'cv' => 'cv',
    ];

    public function chooseRole(): void
    {
        if (Auth::role()) {
            redirect('home');
        }
        View::page('setup/choose', [], 'Choose role', 'auth');
    }

    public function step(): void
    {
        $role = query('role');
        if (!isset(ProfileFields::STEPS[$role])) {
            redirect('choose-role');
        }
        if (Auth::profile($role)) {
            redirect('home');
        }
        $steps = ProfileFields::STEPS[$role];
        $draft = $this->loadDraft($role);

        // Nobody can jump over a step: go to the first unanswered one at the latest
        $firstOpen = count($steps);
        foreach ($steps as $i => $key) {
            if (!array_key_exists($key, $draft)) {
                $firstOpen = $i;
                break;
            }
        }
        $index = array_search(query('step'), $steps, true);
        $last  = count($steps) - 1;
        if ($index === false || $index > $firstOpen) {
            redirect('setup', ['role' => $role, 'step' => $steps[min($firstOpen, $last)]]);
        }

        $key   = $steps[$index];
        $value = $draft[$key] ?? null;
        $error = null;
        if (isPost()) {
            [$value, $error] = ProfileFields::check($role, $key, $draft);
            if (!$error) {
                $draft[$key] = $value;
                if ($key === 'age' && isset($draft['experience']) && $draft['experience'] >= $value) {
                    unset($draft['experience']); // must be answered again
                }
                $this->saveDraft($role, $draft);
                if ($index < $last) {
                    redirect('setup', ['role' => $role, 'step' => $steps[$index + 1]]);
                }
                $missing = array_diff($steps, array_keys($draft));
                if ($missing) {
                    redirect('setup', ['role' => $role, 'step' => reset($missing)]);
                }
                $this->complete($role, $draft);
            }
        }
        View::page('setup/step', [
            'art' => self::ART[$key], 'role' => $role, 'key' => $key, 'value' => $value, 'error' => $error,
            'number' => $index + 1, 'total' => count($steps),
            'back' => $index ? url('setup', ['role' => $role, 'step' => $steps[$index - 1]])
                             : url(Auth::role() ? 'profile' : 'choose-role'),
        ], t('fields')[$key][0], 'auth');
    }

    private function complete(string $role, array $draft): void
    {
        $user = Auth::user();
        Database::transaction(function () use ($role, $draft, $user) {
            if ($role === 'employer') {
                Employer::create($user['id'], $draft + ['contact_number' => $user['phone'], 'company_email' => $user['email']]);
            } else {
                Seeker::create($user['id'], $draft);
            }
            Database::run('DELETE FROM setup_drafts WHERE user_id = ? AND role = ?', [$user['id'], $role]);
        });
        Auth::setRole($role);
        redirect('home');
    }

    private function loadDraft(string $role): array
    {
        $json = Database::value('SELECT data FROM setup_drafts WHERE user_id = ? AND role = ?', [Auth::id(), $role]);
        return $json ? json_decode($json, true) : [];
    }

    private function saveDraft(string $role, array $draft): void
    {
        Database::run(
            'INSERT INTO setup_drafts (user_id, role, data) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE data = VALUES(data)',
            [Auth::id(), $role, json_encode($draft, JSON_UNESCAPED_UNICODE)]
        );
    }
}
