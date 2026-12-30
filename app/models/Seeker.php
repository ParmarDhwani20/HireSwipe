<?php
class Seeker
{
    const INDUSTRIES = "(SELECT GROUP_CONCAT(i.name ORDER BY i.name SEPARATOR ', ') FROM seeker_industries si
                         JOIN industries i ON i.id = si.industry_id WHERE si.seeker_id = s.id)";

    public static function byUser(int $userId): ?array
    {
        return self::withLists(Database::row(
            'SELECT s.*, ' . self::INDUSTRIES . ' AS industry FROM seeker_profiles s WHERE s.user_id = ? AND s.is_deleted = 0', [$userId]));
    }

    public static function find(int $id): ?array
    {
        return self::withLists(Database::row(
            'SELECT s.*, ' . self::INDUSTRIES . ' AS industry FROM seeker_profiles s WHERE s.id = ? AND s.is_deleted = 0', [$id]));
    }

    private static function withLists(?array $s): ?array
    {
        if ($s) {
            $s['tickets'] = [];
            foreach (Database::all('SELECT * FROM seeker_tickets WHERE seeker_id = ? ORDER BY slot', [$s['id']]) as $t) {
                $s['tickets'][$t['slot']] = $t;
            }
            $s['industries'] = array_column(Database::all('SELECT industry_id FROM seeker_industries WHERE seeker_id = ?', [$s['id']]), 'industry_id');
            $traits = Database::all('SELECT t.id, t.name FROM seeker_traits st JOIN company_traits t ON t.id = st.trait_id WHERE st.seeker_id = ? ORDER BY t.id', [$s['id']]);
            $s['traits']      = array_column($traits, 'id');
            $s['trait_names'] = array_column($traits, 'name');
        }
        return $s;
    }

    public static function create(int $userId, array $v): int
    {
        return Database::transaction(function () use ($userId, $v) {
            $id = Database::insert('seeker_profiles', ['user_id' => $userId] + self::columns($v));
            self::saveLists($id, $v);
            return $id;
        });
    }

    public static function update(int $id, array $v): void
    {
        Database::transaction(function () use ($id, $v) {
            if ($row = self::columns($v)) {
                Database::update('seeker_profiles', $row, $id);
            }
            self::saveLists($id, $v);
        });
    }

    private static function columns(array $v): array
    {
        $row = [];
        foreach (['name', 'age', 'nationality', 'qualification', 'experience', 'salary', 'employment_type', 'about', 'work_type', 'picture'] as $key) {
            if (array_key_exists($key, $v)) {
                $row[$key] = $v[$key];
            }
        }
        if (isset($v['location'])) {
            $row += $v['location'];
        }
        if (isset($v['cv'])) {
            $row += ['cv_file' => $v['cv']['path'], 'cv_name' => $v['cv']['name'], 'cv_size' => $v['cv']['size']];
        }
        return $row;
    }

    private static function saveLists(int $id, array $v): void
    {
        if (isset($v['tickets'])) {
            Database::run('DELETE FROM seeker_tickets WHERE seeker_id = ?', [$id]);
            foreach ($v['tickets'] as $slot => $t) {
                Database::insert('seeker_tickets', ['seeker_id' => $id, 'slot' => $slot, 'name' => $t['name'], 'file' => $t['file'], 'file_name' => $t['file_name']]);
            }
        }
        foreach (['industries' => ['seeker_industries', 'industry_id'], 'traits' => ['seeker_traits', 'trait_id']] as $key => [$table, $column]) {
            if (isset($v[$key])) {
                Database::run("DELETE FROM $table WHERE seeker_id = ?", [$id]);
                foreach ($v[$key] as $value) {
                    Database::run("INSERT INTO $table (seeker_id, $column) VALUES (?, ?)", [$id, $value]);
                }
            }
        }
    }

    public static function values(array $p): array
    {
        return [
            'location' => ['address' => $p['address'], 'latitude' => $p['latitude'], 'longitude' => $p['longitude']],
            'cv'       => ['path' => $p['cv_file'], 'name' => $p['cv_name'], 'size' => $p['cv_size']],
        ] + $p;
    }

    /**
     * Candidate cards for an employer. Leaves out: people already accepted, rejected or
     * invited, people with an interview, and the employer's own job seeker profile.
     */
    public static function deck(array $employer, int $limit = 3): array
    {
        $e = $employer['id'];
        return Database::all(
            'SELECT s.*, ' . self::INDUSTRIES . " AS industry,
                    (SELECT GROUP_CONCAT(j.title SEPARATOR ', ') FROM applications a JOIN jobs j ON j.id = a.job_id
                      WHERE a.seeker_id = s.id AND a.employer_id = ? AND a.seeker_interested = 1 AND j.is_deleted = 0) AS liked_jobs
             FROM seeker_profiles s
             WHERE s.is_deleted = 0 AND s.user_id <> ?
               AND NOT EXISTS (SELECT 1 FROM candidate_rejections r WHERE r.seeker_id = s.id AND r.employer_id = ?)
               AND NOT EXISTS (SELECT 1 FROM candidate_interests ci WHERE ci.seeker_id = s.id AND ci.employer_id = ?)
               AND NOT EXISTS (SELECT 1 FROM invitations v WHERE v.seeker_id = s.id AND v.employer_id = ?)
               AND NOT EXISTS (SELECT 1 FROM applications a JOIN interviews n ON n.application_id = a.id
                                WHERE a.seeker_id = s.id AND a.employer_id = ?)
             ORDER BY liked_jobs IS NULL, s.id DESC LIMIT " . $limit,
            [$e, $employer['user_id'], $e, $e, $e, $e]
        );
    }

    /** People tab: search by name plus optional filters (H2, H8). $before = last id already shown. */
    public static function search(array $employer, array $f, int $before = 0): array
    {
        $where  = ['s.is_deleted = 0', 's.user_id <> ?'];
        $params = [$employer['id'], $employer['user_id']];
        if ($f['q'] !== '') {
            $where[] = 's.name LIKE ?';
            $params[] = likeTerm($f['q']);
        }
        if ($f['industry']) {
            $where[] = 'EXISTS (SELECT 1 FROM seeker_industries x WHERE x.seeker_id = s.id AND x.industry_id = ?)';
            $params[] = $f['industry'];
        }
        if ($f['experience']) {
            $where[] = 's.experience >= ?';
            $params[] = $f['experience'];
        }
        if ($f['location'] !== '') {
            $where[] = 's.address LIKE ?';
            $params[] = likeTerm($f['location']);
        }
        if ($before) {
            $where[] = 's.id < ?';
            $params[] = $before;
        }
        return Database::all(
            'SELECT s.*, ' . self::INDUSTRIES . ' AS industry,
                    (SELECT GROUP_CONCAT(v.job_id) FROM invitations v WHERE v.seeker_id = s.id AND v.employer_id = ?) AS invited_jobs
             FROM seeker_profiles s WHERE ' . implode(' AND ', $where) . ' ORDER BY s.id DESC LIMIT ' . (config('page_size') + 1),
            $params
        );
    }
}
