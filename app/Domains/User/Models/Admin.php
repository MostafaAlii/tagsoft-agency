<?php

declare(strict_types=1);

namespace Domains\User\Models;

use Core\Enums\{UserStatusEnum, AdminTypeEnum};
use Core\Traits\HasUuid;
use Domains\User\Contracts\HasProfileContract;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\{HasOne, BelongsTo};
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Tymon\JWTAuth\Contracts\JWTSubject;

class Admin extends Authenticatable implements HasProfileContract, JWTSubject
{
    use HasFactory, HasUuid, SoftDeletes;
    protected $table = 'admins';
    protected $fillable = [
        'name',
        'uuid',
        'email',
        'password',
        'status',
        'type',
        'company_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'status'            => UserStatusEnum::class,
            'type'              => AdminTypeEnum::class,
        ];
    }

    public function profile(): HasOne
    {
        return $this->hasOne(AdminProfile::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function profileModel(): string
    {
        return AdminProfile::class;
    }

    public function profileForeignKey(): string
    {
        return 'admin_id';
    }

    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims(): array
    {
        return ['guard' => 'admin', 'uuid'  => $this->uuid,];
    }
}
