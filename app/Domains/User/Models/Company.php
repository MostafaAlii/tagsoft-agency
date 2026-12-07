<?php

declare(strict_types=1);

namespace Domains\User\Models;

use Core\Enums\{UserStatusEnum};
use Core\Traits\HasUuid;
use Domains\User\Contracts\HasProfileContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\{HasOne,HasMany};
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Tymon\JWTAuth\Contracts\JWTSubject;

class Company extends Authenticatable implements HasProfileContract, JWTSubject
{
    use HasFactory, HasUuid, SoftDeletes;
    protected $table = 'companies';
    protected $fillable = [
        'name',
        'uuid',
        'email',
        'password',
        'status',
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
        ];
    }

    public function profile(): HasOne
    {
        return $this->hasOne(CompanyProfile::class);
    }

    public function profileModel(): string
    {
        return CompanyProfile::class;
    }

    public function profileForeignKey(): string
    {
        return 'company_id';
    }

    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims(): array
    {
        return ['guard' => 'company', 'uuid'  => $this->uuid,];
    }

    public function admins(): HasMany
    {
        return $this->hasMany(Admin::class);
    }

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', UserStatusEnum::ACTIVE->value);
    }
}
