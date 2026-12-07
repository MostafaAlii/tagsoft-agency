<?php

declare(strict_types=1);

namespace Authentication\Http\Controllers;

use Authentication\Actions\{LockScreenAction, LockStatusAction, UnlockScreenAction};
use Authentication\DTOs\UnlockDTO;
use Authentication\Http\Requests\UnlockRequest;
use Core\Http\Controllers\BaseController;

/**
 * Shared by every guard: the guard comes from the route default (see routes/api.php),
 * never from user input.
 */
final class LockScreenController extends BaseController
{
    public function status(string $guard, LockStatusAction $action)
    {
        return $this->successResponse(
            $action->handle($guard),
            trans('authentication::dashboard/lock_screen.status_retrieved')
        );
    }

    public function lock(string $guard, LockScreenAction $action)
    {
        return $this->successResponse(
            $action->handle($guard),
            trans('authentication::dashboard/lock_screen.locked_successfully')
        );
    }

    public function unlock(string $guard, UnlockRequest $request, UnlockScreenAction $action)
    {
        $dto = UnlockDTO::fromArray($request->validated());

        return $this->successResponse(
            $action->handle($dto, $guard),
            trans('authentication::dashboard/lock_screen.unlocked_successfully')
        );
    }
}
