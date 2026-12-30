<?php
/** Sends uploaded files after checking that this user may see them. */
class FileController
{
    public function show(): void
    {
        $id   = (int) query('id');
        $file = $name = null;
        switch (query('kind')) {
            case 'logo': // logos and pictures are shown on cards to every signed-in user
                $file = Database::value('SELECT logo FROM employer_profiles WHERE id = ?', [$id]);
                break;
            case 'picture':
                $s = Database::row('SELECT user_id, picture FROM seeker_profiles WHERE id = ?', [$id]);
                $file = $s && $this->maySee($s['user_id']) ? $s['picture'] : null;
                break;
            case 'cv':
                $s = Database::row('SELECT user_id, cv_file, cv_name FROM seeker_profiles WHERE id = ?', [$id]);
                if ($s && $this->maySee($s['user_id'])) {
                    [$file, $name] = [$s['cv_file'], $s['cv_name']];
                }
                break;
            case 'ticket':
                $s = Database::row('SELECT s.user_id, t.file, t.file_name FROM seeker_tickets t JOIN seeker_profiles s ON s.id = t.seeker_id WHERE t.id = ?', [$id]);
                if ($s && $this->maySee($s['user_id'])) {
                    [$file, $name] = [$s['file'], $s['file_name']];
                }
                break;
            case 'draft': // picture or logo chosen in an unfinished setup, own draft only
                $role = query('role') === 'employer' ? 'employer' : 'seeker';
                $json = Database::value('SELECT data FROM setup_drafts WHERE user_id = ? AND role = ?', [Auth::id(), $role]);
                $file = $json ? json_decode($json, true)[$role === 'employer' ? 'logo' : 'picture'] ?? null : null;
                break;
        }
        $path = $file ? ROOT . '/storage/uploads/' . $file : '';
        if (!$file || !is_file($path)) {
            http_response_code(404);
            return;
        }
        session_write_close(); // do not make other requests wait
        $type = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'pdf' => 'application/pdf'][pathinfo($path, PATHINFO_EXTENSION)] ?? 'application/octet-stream';
        header("Content-Type: $type");
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: private, max-age=86400');
        header('Pragma: private');
        header_remove('Expires');
        if ($name) {
            header("Content-Disposition: attachment; filename=\"file.pdf\"; filename*=UTF-8''" . rawurlencode($name));
        }
        readfile($path);
    }

    /** A job seeker's files: the owner, or anybody who has an employer profile. */
    private function maySee(int $ownerId): bool
    {
        return $ownerId === Auth::id() || Auth::profile('employer');
    }
}
