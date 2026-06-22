<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Equipment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'equipment_type_id',
        'office_id',
        'accountable_officer_id',
        'brand',
        'model',
        'serial_number',
        'property_number',
        'date_of_acquisition',
        'under_warranty',
        'warranty_expiry',
    ];

    protected $casts = [
        'date_of_acquisition' => 'date',
        'warranty_expiry'     => 'date',
        'under_warranty'      => 'boolean',
    ];

    // ── Relationships ─────────────────────────────────────

    public function type(): BelongsTo
    {
        return $this->belongsTo(EquipmentType::class, 'equipment_type_id');
    }

    public function office(): BelongsTo
    {
        return $this->belongsTo(Office::class);
    }

    public function accountableOfficer(): BelongsTo
    {
        return $this->belongsTo(AccountableOfficer::class, 'accountable_officer_id');
    }

    public function pmRecords(): HasMany
    {
        return $this->hasMany(PmRecord::class)->latest('date_conducted');
    }

    public function latestPmRecord(): HasMany
    {
        return $this->hasMany(PmRecord::class)->latestOfMany('date_conducted');
    }

    // ── Accessors ─────────────────────────────────────────

    public function getIsUnderWarrantyAttribute(): bool
    {
        return $this->under_warranty
            && ($this->warranty_expiry === null || $this->warranty_expiry->isFuture());
    }

    public function getNextDueDateAttribute(): ?\Carbon\Carbon
    {
        $interval = $this->type?->pm_interval_months ?? 3;
        $last     = $this->pmRecords()->latest('date_conducted')->value('date_conducted');

        return $last
            ? \Carbon\Carbon::parse($last)->addMonths($interval)
            : null;
    }

    public function getPmStatusAttribute(): string
    {
        $due = $this->next_due_date;

        if ($due === null)   return 'never_serviced';
        if ($due->isPast())  return 'overdue';
        if (now()->diffInDays($due) <= 30) return 'due_soon';

        return 'ok';
    }
}