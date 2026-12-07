<?php

declare(strict_types=1);

namespace Authentication\Exceptions;

final class TooManyUnlockAttemptsException extends LockScreenException
{
    public function __construct(int $retryAfterSeconds)
    {
        parent::__construct(
            trans('authentication::dashboard/lock_screen.too_many_attempts', ['seconds' => $retryAfterSeconds])
        );
    }

    public function statusCode(): int
    {
        return 429;
    }
}
