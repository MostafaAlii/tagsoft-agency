<?php

declare(strict_types=1);

return [
    /*
    | Default idle time (in minutes) before the screen is locked.
    | Used when the company has no "lock_screen_timer" setting (or no company at all, e.g. the owner).
    */
    'timer' => (int) env('LOCK_SCREEN_TIMER', 3),

    // Any timer value (env or company setting) is clamped into this range.
    'min_timer' => 1,
    'max_timer' => 120,

    // Key read from the company settings provider.
    'setting_key' => 'lock_screen_timer',

    // Wrong-password attempts allowed on /unlock per user, per decay window.
    'max_attempts'  => 5,
    'decay_seconds' => 60,
];
