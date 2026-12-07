<?php

declare(strict_types=1);

namespace Core\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Reads a setting of the company that owns the given user
 * (admin / client / employee via company_id, or the company itself).
 *
 * Implemented later by the Main Settings feature and bound in the container.
 * Until then consumers fall back to their own defaults.
 */
interface CompanySettingsProviderInterface
{
    public function get(string $key, mixed $default = null, ?Authenticatable $user = null): mixed;
}
