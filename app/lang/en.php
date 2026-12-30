<?php
/** All user-facing messages and labels in one place, so wording is easy to change. */
return [
    // Validation (section 10). %s is the field name.
    'invalid'            => 'Enter a valid %s.',
    'invalid_email'      => 'Enter a valid email.',
    'invalid_phone'      => 'Enter a valid phone number.',
    'invalid_password'   => 'Enter a valid password.',
    'invalid_confirm'    => 'Enter a valid confirm password.',
    'invalid_otp'        => 'Enter a valid OTP.',
    'experience_age'     => 'Experience should be less than age.',
    'ticket_required'    => 'Please enter at least one ticket value.',
    'picture_required'   => 'Upload your picture.',
    'logo_required'      => 'Upload your logo.',
    'cv_required'        => 'Upload your CV.',
    'image_rules'        => 'Use a JPG or PNG image of at most 1 MB.',
    'pdf_rules'          => 'Use a PDF file of at most 5 MB.',
    'char_limit'         => 'Character limit reached.',
    'pin_required'       => 'Pin the place on the map.',
    'email_taken'        => 'This email already has an account. Sign in instead.',
    'upload_too_big'     => 'That upload is too large. Choose smaller files and try again.',

    // General
    'error'              => 'Something went wrong please try again later.',
    'no_data'            => 'No data found',
    'user_not_found'     => 'User not found',
    'page_not_found'     => 'This page does not exist.',
    'session_expired'    => 'This page was open for too long. Please try again.',
    'db_down'            => 'HireSwipe cannot reach its database right now. If you are setting it up, check that MySQL is running and that the port in config/config.php is correct.',

    // Account
    'login_failed'       => 'Email or password is incorrect.',
    'account_created'    => 'Account created. Sign in to continue.',
    'signed_out'         => 'You are signed out.',
    'phone_verified'     => 'Phone number verified.',
    'google_off'         => 'Google sign-in is not set up yet. Use your email and password.',
    'google_failed'      => 'Google sign-in did not finish. Please try again.',

    // Jobs, swipes, invitations
    'job_created'        => 'Job created successfully!',
    'job_updated'        => 'Job updated successfully!',
    'job_deleted'        => 'Job deleted successfully!',
    'job_delete_confirm' => 'Are you sure you want to delete this job?',
    'job_gone'           => 'This job is no longer available.',
    'interest_saved'     => 'Interest sent',
    'rejected'           => 'You will not see this again',
    'applied'            => 'Applied successfully!',
    'already_applied'    => 'You already applied to this job.',
    'invite_accepted'    => 'Congratulations! Job accepted!',
    'invite_declined'    => 'Application rejected',
    'invite_sent'        => 'Invitation sent.',
    'invite_twice'       => 'You already invited this person to this job.',
    'invite_answered'    => 'You already answered this invitation.',
    'invite_no_jobs'     => 'Post a job first, then invite people to it.',
    'match_title'        => 'It is a match!',
    'match_text'         => 'You both showed interest. Your interview link is ready in the Interview tab.',

    // Profile
    'picture_updated'    => 'Profile picture updated successfully',
    'profile_updated'    => 'Profile updated successfully',
    'cv_updated'         => 'CV updated successfully',
    'create_employer'    => 'Please create employer',
    'create_employee'    => 'Please create employee',
    'settings_saved'     => 'Notification settings saved',

    // Plans
    'trial_expired'      => 'Your free 14 days trial has expired. Please choose a paid plan to continue.',
    'plan_expired'       => 'Your plan has ended. Please choose a plan to continue.',
    'plan_saved'         => 'Your plan is active.',

    // Notifications: title and message
    'n_match'            => ['New match', 'You and %s are interested in each other for %s.'],
    'n_interview'        => ['Interview scheduled', 'Your video call with %s for %s is ready to open.'],
    'n_invitation'       => ['New invitation', '%s invited you to %s.'],
    'n_applicant'        => ['New applicant', '%s applied to %s.'],
    'n_job'              => ['New job for you', '%s posted %s.'],

    // Notification switches (J2)
    'settings' => [
        'seeker' => [
            'relevant_jobs'      => 'Relevant job notifications',
            'match_found'        => 'Match found',
            'invitations'        => 'Invitation notifications',
            'meetings'           => 'Meeting notifications',
            'meeting_reminders'  => 'Meeting reminders',
            'pending_invitation' => 'Pending invitation reminders',
            'promotional'        => 'Promotional notifications',
            'plan_renewal'       => 'Plan renewal reminders',
        ],
        'employer' => [
            'applicants'         => 'Someone applied to my job',
            'match_found'        => 'Match found',
            'meetings'           => 'Meeting notifications',
            'meeting_reminders'  => 'Meeting reminders',
            'pending_applicants' => 'Pending applicants reminders',
            'promotional'        => 'Promotional notifications',
            'plan_renewal'       => 'Plan renewal reminders',
        ],
    ],

    // Setup wizard: question, short label (used in "Enter a valid <label>."), hint
    'questions' => [
        'employer' => ['location' => 'Where is your company?', 'employment_type' => 'What kind of work do you offer?', 'salary' => 'What salary do you usually offer?'],
        'seeker'   => ['location' => 'Where do you live?', 'employment_type' => 'How much do you want to work?', 'salary' => 'What salary do you expect?'],
    ],
    // Labels on the edit and job forms, where they differ from the short label
    'labels' => [
        'name' => 'Full name', 'industries' => 'Industries', 'tickets' => 'Tickets', 'about' => 'About you',
        'traits' => 'What I look for in a company', 'company_email' => 'Company email', 'contact_number' => 'Contact number',
        'job' => ['location' => 'Job location', 'experience' => 'Experience required (years)', 'salary' => 'Expected salary'],
        'seeker' => ['experience' => 'Experience (years)', 'salary' => 'Expected salary'],
    ],
    'fields' => [
        'company_name'    => ['What is your company called?', 'company name', ''],
        'location'        => ['Where are you based?', 'location', 'Type an address, then pin the place on the map.'],
        'industry_id'     => ['Which industry are you in?', 'industry', ''],
        'position'        => ['What is your position in the company?', 'position', 'For example HR Manager.'],
        'employment_type' => ['What kind of work?', 'employment type', ''],
        'salary'          => ['What is the salary?', 'salary', 'Numbers only.'],
        'job_detail'      => ['What do you hire for?', 'job detail', 'A few lines about the roles you usually fill.'],
        'logo'            => ['Add your company logo', 'logo', 'JPG or PNG. We crop it square for you.'],
        'name'            => ['What is your name?', 'name', ''],
        'age'             => ['How old are you?', 'age', ''],
        'nationality'     => ['What is your nationality?', 'nationality', ''],
        'qualification'   => ['What is your highest qualification?', 'qualification', 'For example Bachelor of Commerce.'],
        'tickets'         => ['Which tickets do you hold?', 'ticket', 'Tickets are licences or certificates, such as a forklift licence. Add at least one. You can attach a PDF to each.'],
        'experience'      => ['How many years have you worked?', 'experience', 'Whole years. Enter 0 if you are just starting.'],
        'industries'      => ['Which industries interest you?', 'industry', 'Choose one or more.'],
        'picture'         => ['Add your profile picture', 'picture', 'JPG or PNG. We crop it square for you.'],
        'cv'              => ['Upload your CV', 'CV', 'PDF, up to 5 MB.'],
        'about'           => ['About you', 'about text', ''],
        'work_type'       => ['Work type', 'work type', ''],
        'traits'          => ['What I look for in a company', 'choice', ''],
        'contact_number'  => ['Contact number', 'phone number', ''],
        'company_email'   => ['Company email', 'email', ''],
        'title'           => ['Job title', 'job title', ''],
        'description'     => ['Description', 'description', ''],
        'job_type'        => ['Job type', 'job type', ''],
        'workplace_type'  => ['Workplace type', 'workplace type', ''],
    ],
];
