<?php

declare(strict_types=1);

namespace Domains\User\Models;

use Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyProfile extends Model
{
    use HasFactory, HasUuid;
    protected $table = 'company_profiles';
    protected $fillable = [
        'uuid',
        'company_id',
        'phone',
        'bio',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
