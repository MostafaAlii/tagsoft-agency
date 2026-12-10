<?php

declare(strict_types=1);

return [
    // Login attempts allowed per email + IP, per decay window.
    'max_attempts' => (int) env('AUTH_LOGIN_MAX_ATTEMPTS', 5),

    // Login attempts allowed per IP (any email), per decay window. Stops one IP spraying many accounts.
    'ip_max_attempts' => (int) env('AUTH_LOGIN_IP_MAX_ATTEMPTS', 30),

    'decay_minutes' => (int) env('AUTH_LOGIN_DECAY_MINUTES', 1),
];