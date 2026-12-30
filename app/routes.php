<?php
/**
 * Page name => [controller, method, who may open it]
 *   guest    signed-out visitors only
 *   any      everybody
 *   user     signed in, with or without a profile
 *   member   signed in, with at least one profile
 *   seeker / employer   signed in and using that role
 */
const ROUTES = [
    'welcome'         => ['AuthController', 'welcome', 'guest'],
    'signin'          => ['AuthController', 'signIn', 'guest'],
    'signup'          => ['AuthController', 'signUp', 'guest'],
    'phone'           => ['AuthController', 'phone', 'any'],
    'otp'             => ['AuthController', 'otp', 'any'],
    'google'          => ['AuthController', 'google', 'guest'],
    'google-callback' => ['AuthController', 'googleCallback', 'guest'],
    'signout'         => ['AuthController', 'signOut', 'user'],

    'choose-role'     => ['SetupController', 'chooseRole', 'user'],
    'setup'           => ['SetupController', 'step', 'user'],
    'file'            => ['FileController', 'show', 'user'],

    'home'            => ['HomeController', 'index', 'member'],
    'job-swipe'       => ['HomeController', 'jobSwipe', 'seeker'],
    'candidate-swipe' => ['HomeController', 'candidateSwipe', 'employer'],
    'job'             => ['HomeController', 'job', 'member'],
    'candidate'       => ['HomeController', 'candidate', 'employer'],

    'apply'           => ['ApplyController', 'index', 'seeker'],
    'apply-job'       => ['ApplyController', 'apply', 'seeker'],
    'answer-invite'   => ['ApplyController', 'answer', 'seeker'],

    'post-job'        => ['JobController', 'create', 'employer'],
    'edit-job'        => ['JobController', 'edit', 'employer'],
    'delete-job'      => ['JobController', 'delete', 'employer'],

    'search'          => ['SearchController', 'index', 'employer'],
    'invite'          => ['SearchController', 'invite', 'employer'],
    'like-applicant'  => ['SearchController', 'likeApplicant', 'employer'],

    'interviews'      => ['InterviewController', 'index', 'member'],

    'notifications'   => ['NotificationController', 'index', 'member'],
    'notify-settings' => ['NotificationController', 'settings', 'member'],

    'profile'         => ['ProfileController', 'index', 'member'],
    'edit-profile'    => ['ProfileController', 'edit', 'member'],
    'profile-picture' => ['ProfileController', 'picture', 'member'],
    'profile-cv'      => ['ProfileController', 'cv', 'seeker'],
    'switch'          => ['ProfileController', 'switchUser', 'member'],

    'plans'           => ['PlanController', 'index', 'member'],
];

// Pages that still open after the trial or plan has ended
const FREE_PAGES = ['plans', 'profile', 'signout', 'file', 'choose-role', 'setup', 'switch', 'notify-settings', 'phone', 'otp'];

// Pages that only accept a POST request
const POST_ONLY = ['signout', 'job-swipe', 'candidate-swipe', 'apply-job', 'answer-invite', 'delete-job',
    'invite', 'like-applicant', 'profile-picture', 'profile-cv', 'switch'];
