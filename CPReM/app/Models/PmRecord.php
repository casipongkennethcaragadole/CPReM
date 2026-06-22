<?php

namespace App\Models;

use App\Enums\EquipmentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\PmChecklistItem;

class PmRecord extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'equipment_id',
        'performed_by_id',
        'technical_partner_id',
        'acknowledged_by_id',
        'acknowledged_at',
        'date_conducted',
        'diagnosis',
        'action_taken',
        'equipment_status',
    ];

    protected $casts = [
        'date_conducted'   => 'date',
        'acknowledged_at'  => 'datetime',
        'equipment_status' => EquipmentStatus::class,
    ];

    // ── Relationships ─────────────────────────────────────

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by_id');
    }

    public function technicalPartner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technical_partner_id');
    }

    public function acknowledgedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by_id');
    }

    public function checklistItems(): HasMany
    {
        return $this->hasMany(PmChecklistItem::class);
    }
    // ── Accessors ─────────────────────────────────────────

    public function getIsAcknowledgedAttribute(): bool
    {
        return $this->acknowledged_at !== null;
    }
}