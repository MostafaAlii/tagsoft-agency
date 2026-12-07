<?php

declare(strict_types=1);

namespace Authentication\Exceptions;

final class InvalidUnlockPasswordException extends LockScreenException
{
    public function __construct()
    {
        parent::__construct(trans('authentication::dashboard/lock_screen.invalid_password'));
    }

    public function statusCode(): int
    {
        return 422;
    }
}
