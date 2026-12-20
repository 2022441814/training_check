<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organization extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'registration_no',
        'email',
        'phone',
        'address',
        'created_by',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function trainings(): HasMany
    {
        return $this->hasMany(Training::class);
    }

    /** Login accounts whose scope is this organization. */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** Participant records owned by this organization. */
    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class);
    }
}
