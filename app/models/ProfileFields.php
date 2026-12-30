<?php
/**
 * Validation for every profile field. The setup wizards, the edit page and
 * the job form all use it, so a rule is written only once.
 */
class ProfileFields
{
    // Wizard order (B2 and C1)
    const STEPS = [
        'employer' => ['company_name', 'location', 'industry_id', 'position', 'employment_type', 'salary', 'job_detail', 'logo'],
        'seeker'   => ['name', 'age', 'location', 'nationality', 'qualification', 'tickets', 'experience', 'salary',
                       'employment_type', 'industries', 'picture', 'cv'],
    ];
    // Edit Basic Details: setup fields without picture and CV (they have their own forms), plus extras
    const EDIT = [
        'employer' => ['company_name', 'contact_number', 'company_email', 'location', 'industry_id', 'position', 'employment_type', 'salary', 'job_detail'],
        'seeker'   => ['name', 'age', 'location', 'nationality', 'qualification', 'tickets', 'experience', 'salary',
                       'employment_type', 'industries', 'about', 'work_type', 'traits'],
    ];
    const JOB = ['title', 'employment_type', 'experience', 'salary', 'location', 'job_type', 'workplace_type', 'description'];

    const LONG_TEXT = 2000;

    /**
     * Check one posted field.
     * $known holds values that are already saved (needed for "experience < age" and kept files).
     * Returns [value, error]. error is null when the value is fine.
     */
    public static function check(string $role, string $key, array $known): array
    {
        $label   = t('fields')[$key][1];
        $invalid = t('invalid', $label);

        switch ($key) {
            case 'company_name': case 'name': case 'position': case 'nationality': case 'qualification': case 'title':
                $v = post($key);
                return [$v, self::isPlainText($v) ? null : $invalid];

            case 'job_detail':
            case 'about':
            case 'description':
                $v = str_replace("\r\n", "\n", post($key));
                if (mb_strlen($v) > self::LONG_TEXT) {
                    return [$v, t('char_limit')];
                }
                return [$v, $key === 'job_detail' && $v === '' ? $invalid : null];

            case 'age':
                $v = post($key);
                return [$v, self::isNumber($v, 15, 100) ? null : $invalid];

            case 'experience':
                $v = post($key);
                if (!self::isNumber($v, 0, 99)) {
                    return [$v, $invalid];
                }
                if (isset($known['age']) && (int) $v >= (int) $known['age']) {
                    return [$v, t('experience_age')];
                }
                return [$v, null];

            case 'salary':
                $v = str_replace(',', '', post($key)); // the box shows 30,000
                return [$v, self::isNumber($v, 1, 999999999) ? null : $invalid];

            case 'employment_type':
                $v = post($key);
                return [$v, in_array($v, $role === 'seeker' ? Lists::SEEKER_TYPES : Lists::EMPLOYER_TYPES, true) ? null : $invalid];

            case 'job_type':
                $v = post($key);
                return [$v, in_array($v, Lists::JOB_TYPES, true) ? null : $invalid];

            case 'workplace_type':
                $v = post($key);
                return [$v, isset(Lists::WORKPLACE_TYPES[$v]) ? null : $invalid];

            case 'work_type': // optional extra
                $v = post($key);
                return [isset(Lists::WORKPLACE_TYPES[$v]) ? $v : null, null];

            case 'contact_number':
                $v = post($key);
                return [$v, self::isPhone($v) ? null : t('invalid_phone')];

            case 'company_email':
                $v = post($key);
                return [$v, self::isEmail($v) ? null : t('invalid_email')];

            case 'industry_id':
                $v = (int) post($key);
                return [$v, in_array($v, array_column(Lists::industries(), 'id')) ? null : $invalid];

            case 'industries':
                $v = self::ids($key, Lists::industries());
                return [$v, $v ? null : $invalid];

            case 'traits':
                return [self::ids($key, Lists::traits()), null];

            case 'location':
                $lat = post('latitude');
                $lng = post('longitude');
                $v   = ['address' => mb_substr(post('address'), 0, 500), 'latitude' => $lat, 'longitude' => $lng];
                if ($v['address'] === '') {
                    return [$v, $invalid];
                }
                $ok = is_numeric($lat) && is_numeric($lng) && abs((float) $lat) <= 90 && abs((float) $lng) <= 180;
                return [$v, $ok ? null : t('pin_required')];

            case 'tickets':
                return self::tickets($known['tickets'] ?? []);

            case 'logo':
            case 'picture':
                $f = Upload::get($key);
                if (!$f) {
                    return [$known[$key] ?? null, isset($known[$key]) ? null : t($key . '_required')];
                }
                $path = Upload::image($f);
                return [$path ?? $known[$key] ?? null, $path ? null : t('image_rules')];

            case 'cv':
                $f = Upload::get('cv');
                if (!$f) {
                    return [$known['cv'] ?? null, isset($known['cv']) ? null : t('cv_required')];
                }
                $pdf = Upload::pdf($f);
                return [$pdf ?? $known['cv'] ?? null, $pdf ? null : t('pdf_rules')];
        }
        throw new InvalidArgumentException("Unknown field $key");
    }

    /** Check several fields. Returns [values, errors]. */
    public static function checkAll(string $role, array $keys, array $known): array
    {
        $values = $errors = [];
        foreach ($keys as $key) {
            // Use the age from this same form when it is there
            [$values[$key], $error] = self::check($role, $key, isset($values['age']) ? ['age' => $values['age']] + $known : $known);
            if ($error) {
                $errors[$key] = $error;
            }
        }
        return [$values, $errors];
    }

    /** Up to five tickets, each with a name and maybe a PDF (C4). */
    private static function tickets(array $known): array
    {
        $names   = is_array($_POST['ticket'] ?? null) ? $_POST['ticket'] : [];
        $tickets = [];
        $error   = null;
        for ($slot = 1; $slot <= 5; $slot++) {
            $name = is_string($names[$slot] ?? null) ? trim($names[$slot]) : '';
            $file = Upload::get('ticket_file', $slot);
            if ($name === '') {
                if ($file) {
                    $error = t('invalid', 'ticket');
                }
                continue;
            }
            $name   = mb_substr($name, 0, 255);
            $ticket = ['name' => $name, 'file' => $known[$slot]['file'] ?? null, 'file_name' => $known[$slot]['file_name'] ?? null];
            if (!empty($_POST['ticket_remove'][$slot])) {
                $ticket['file'] = $ticket['file_name'] = null;
            }
            if ($file) {
                $pdf = Upload::pdf($file);
                if ($pdf) {
                    $ticket['file']      = $pdf['path'];
                    $ticket['file_name'] = $pdf['name'];
                } else {
                    $error = t('pdf_rules');
                }
            }
            $tickets[$slot] = $ticket;
        }
        return [$tickets, $error ?? ($tickets ? null : t('ticket_required'))];
    }

    private static function ids(string $key, array $allowed): array
    {
        $sent = is_array($_POST[$key] ?? null) ? array_map('intval', array_filter($_POST[$key], 'is_scalar')) : [];
        return array_values(array_unique(array_intersect($sent, array_column($allowed, 'id'))));
    }

    /** Letters, digits, spaces, dot and underscore, up to 255 characters (section 10). */
    public static function isPlainText(string $v): bool
    {
        return mb_strlen($v) <= 255 && preg_match('/^[\p{L}\p{M}\p{N} ._]*[\p{L}\p{N}][\p{L}\p{M}\p{N} ._]*$/u', $v) === 1;
    }

    public static function isNumber(string $v, int $min, int $max): bool
    {
        return preg_match('/^\d{1,9}$/', $v) === 1 && (int) $v >= $min && (int) $v <= $max;
    }

    public static function isPhone(string $v): bool
    {
        return preg_match('/^\+?\d{8,15}$/', $v) === 1;
    }

    public static function isEmail(string $v): bool
    {
        return strlen($v) <= 190 && filter_var($v, FILTER_VALIDATE_EMAIL) !== false;
    }
}
