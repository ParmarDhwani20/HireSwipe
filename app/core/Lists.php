<?php
/** Fixed choice lists from section 9 of the requirements. */
class Lists
{
    const EMPLOYER_TYPES  = ['Full time', 'Part time', 'Internship'];
    const SEEKER_TYPES    = ['Full time', 'Half time', 'Casual'];
    const JOB_TYPES       = ['Full time', 'Part time', 'Casual', 'Contract', 'Temporary', 'Internship', 'Volunteer', 'Other'];
    const WORKPLACE_TYPES = [
        'On-site' => 'Employees come to work in person',
        'Hybrid'  => 'Employees work on-site and off-site',
        'Remote'  => 'Employees work off-site',
    ];

    public static function industries(): array
    {
        return Database::all('SELECT id, name, description FROM industries WHERE is_deleted = 0 ORDER BY name');
    }

    public static function traits(): array
    {
        return Database::all('SELECT id, name FROM company_traits WHERE is_deleted = 0 ORDER BY id');
    }
}
