<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Models and tables
    |--------------------------------------------------------------------------
    | Swap any model for your own subclass. The user model is used for
    | applicants who are signed in and for admins and approvers.
    */
    'user_model' => env('JOB_MODULE_USER_MODEL', 'App\\Models\\User'),

    'models' => [
        'listing' => Thinker\JobModule\Models\JobListing::class,
        'application' => Thinker\JobModule\Models\JobApplication::class,
        'document' => Thinker\JobModule\Models\ApplicationDocument::class,
        'interview_round' => Thinker\JobModule\Models\InterviewRound::class,
        'status_event' => Thinker\JobModule\Models\ApplicationStatusEvent::class,
    ],

    'tables' => [
        'listings' => 'job_listings',
        'applications' => 'job_applications',
        'documents' => 'job_application_documents',
        'interview_rounds' => 'job_interview_rounds',
        'status_events' => 'job_application_status_events',
    ],

    /*
    |--------------------------------------------------------------------------
    | Approval
    |--------------------------------------------------------------------------
    | When on, listings created or edited by non-admins wait in
    | "pending_review" until an admin approves them.
    */
    'require_approval' => true,

    // Repeat alerts for the same listing are sent at most once per this many minutes.
    'approval_alert_throttle_minutes' => 30,

    // Fallback inbox for approval alerts when no admin user can be found.
    'admin_email' => env('JOB_MODULE_ADMIN_EMAIL'),

    /*
    |--------------------------------------------------------------------------
    | Applications
    |--------------------------------------------------------------------------
    */
    'applications' => [
        // allow | warn | block — the same email applying twice to one listing.
        'duplicates' => 'block',

        // Rate limit per listing per IP address.
        'rate_limit' => ['max_attempts' => 5, 'decay_minutes' => 10],

        // Name of the hidden honeypot input. Filled => silently dropped.
        'honeypot_field' => 'website',
    ],

    'reference_prefix' => env('JOB_MODULE_REFERENCE_PREFIX', 'LIV'),

    'tracking' => [
        // Require the applicant's email alongside the reference code.
        'require_email' => true,
        // Public URL of the tracking page. {code} is replaced. Null = the package's API only.
        'url' => env('JOB_MODULE_TRACKING_URL'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Documents
    |--------------------------------------------------------------------------
    */
    'documents' => [
        'disk' => env('JOB_MODULE_DISK', 'local'),
        'path' => 'job-module/applications',
        'max_size_mb' => 20,
        'delete_with_application' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Notifications
    |--------------------------------------------------------------------------
    */
    'notifications' => [
        // Register the default listeners that send the notifications.
        'enabled' => true,
        // false = send immediately (with failover), true = queue them.
        'queue' => false,
        // Mailers tried in order when sending fails. Null = the default mailer only.
        'failover_mailers' => [],
        // Store in-app notifications in the database channel too.
        'database' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Vocabulary (labels only: keys are fixed)
    |--------------------------------------------------------------------------
    */
    'opportunity_types' => [
        'job' => 'Job',
        'internship' => 'Internship',
        'graduate_program' => 'Graduate Program',
        'fellowship' => 'Fellowship',
        'scholarship' => 'Scholarship / Bursary',
        'grant' => 'Grant / Funding',
        'event' => 'Hackathon / Event',
        'consultancy' => 'Consultancy / Contract',
        // LiVCCI's own post types, carried over from the earlier Opportunities section.
        'training' => 'Training',
        'tender' => 'Tender',
        'other' => 'Other',
    ],

    'timezones' => [
        'CAT' => 'Africa/Lusaka',
        'SAST' => 'Africa/Johannesburg',
        'EAT' => 'Africa/Nairobi',
        'WAT' => 'Africa/Lagos',
        'GMT' => 'UTC',
        'UTC' => 'UTC',
        'BST' => 'Europe/London',
        'CET' => 'Europe/Berlin',
        'EST' => 'America/New_York',
        'EDT' => 'America/New_York',
        'CST' => 'America/Chicago',
        'PST' => 'America/Los_Angeles',
        'IST' => 'Asia/Kolkata',
        'GST' => 'Asia/Dubai',
    ],

    'default_timezone' => 'CAT',

    /*
    |--------------------------------------------------------------------------
    | HTTP layers (each optional)
    |--------------------------------------------------------------------------
    */
    'api' => [
        'enabled' => true,
        'prefix' => 'api/job-module',
        'middleware' => ['api'],
        // Middleware for routes that need a signed-in user (for example ['auth:sanctum']).
        'auth_middleware' => ['auth'],
    ],

    // Session-authenticated download routes (documents, ZIP, CSV) used by the Filament plugin.
    'web' => [
        'enabled' => true,
        'prefix' => 'job-module',
        'middleware' => ['web', 'auth'],
    ],

    'livewire' => [
        'enabled' => true,
    ],

    // Public page for a listing. {slug} is replaced. Used in emails.
    'listing_url' => env('JOB_MODULE_LISTING_URL'),

    // Employer inbox page for a listing. {id} is replaced. Used in emails.
    'inbox_url' => env('JOB_MODULE_INBOX_URL'),

    // Admin review page for a listing. {id} is replaced. Used in approval alerts.
    'admin_url' => env('JOB_MODULE_ADMIN_URL'),

    // Employer edit page for a listing. {id} is replaced. Used when a listing is unpublished.
    'edit_url' => env('JOB_MODULE_EDIT_URL'),
];
