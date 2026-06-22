<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'position_title',
        'agency',
        'division',
        'unit',
        'email',
        'password',
        'role',
        'office_id',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = ['email_verified_at' => 'datetime'];

    // ── Relationships ─────────────────────────────────────

    public function office(): BelongsTo
    {
        return $this->belongsTo(Office::class);
    }

    /** Equipment this user is accountable for */
    public function accountableEquipment(): HasMany
    {
        return $this->hasMany(Equipment::class, 'accountable_officer_id');
    }

    /** PM sessions performed by this technician */
    public function pmRecordsPerformed(): HasMany
    {
        return $this->hasMany(PmRecord::class, 'performed_by_id');
    }

    /** PM sessions where this user was the technical partner */
    public function pmRecordsAsPartner(): HasMany
    {
        return $this->hasMany(PmRecord::class, 'technical_partner_id');
    }

    /** PM sessions acknowledged by this officer */
    public function pmRecordsAcknowledged(): HasMany
    {
        return $this->hasMany(PmRecord::class, 'acknowledged_by_id');
    }

    // ── Role helpers ──────────────────────────────────────

    public function isAdmin(): bool      { return $this->role === 'admin'; }
    public function isTechnician(): bool { return $this->role === 'technician'; }
    public function isOfficer(): bool    { return $this->role === 'officer'; }
}