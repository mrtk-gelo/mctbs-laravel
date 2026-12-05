<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DamageReport extends Model
{
    public const APPROVAL_PENDING = 'Pending';

    public const APPROVAL_APPROVED = 'Approved';

    public const APPROVAL_REJECTED = 'Rejected';

    public const APPROVAL_WAIVED = 'Waived';

    public const CHARGE_INCLUDED = 'Included';

    public const SETTLEMENT_PROPOSED = 'Proposed';

    public const SETTLEMENT_AGREED = 'Agreed';

    public const SETTLEMENT_WAIVED = 'Waived';

    public const SETTLEMENT_DISPUTED = 'Disputed';

    public const APPROVAL_STATUSES = [
        self::APPROVAL_PENDING,
        self::APPROVAL_APPROVED,
        self::APPROVAL_REJECTED,
        self::APPROVAL_WAIVED,
    ];

    protected $table = 'damage_reports';

    protected $primaryKey = 'damage_id';

    public $timestamps = false;

    protected $fillable = [
        'booking_id',
        'unit_id',
        'unit_damage_item_id',
        'reported_by',
        'description',
        'condition_before',
        'condition_after',
        'item_name',
        'item_key',
        'severity',
        'assessment_explanation',
        'amount',
        'proposed_amount',
        'agreed_amount',
        'settlement_status',
        'settlement_recorded_by',
        'settlement_recorded_at',
        'quantity',
        'unit_price',
        'status',
        'approval_status',
        'approval_history',
        'reported_at',
        'resolved_at',
        'resolved_by',
        'resolution_notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'proposed_amount' => 'decimal:2',
        'agreed_amount' => 'decimal:2',
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'approval_history' => 'array',
        'reported_at' => 'datetime',
        'resolved_at' => 'datetime',
        'settlement_recorded_at' => 'datetime',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id', 'booking_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id', 'unit_id');
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by', 'user_id');
    }

    public function unitDamageItem(): BelongsTo
    {
        return $this->belongsTo(UnitDamageItem::class, 'unit_damage_item_id', 'unit_damage_item_id');
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by', 'user_id');
    }

    public function settlementRecordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'settlement_recorded_by', 'user_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(DamageReportEvent::class, 'damage_id', 'damage_id')
            ->orderBy('created_at')
            ->orderBy('damage_report_event_id');
    }

    public function evidence(): HasMany
    {
        return $this->hasMany(DamageReportEvidence::class, 'damage_id', 'damage_id')
            ->orderBy('evidence_id');
    }

    public function calculatedChargeTotal(): float
    {
        return round((float) ($this->agreed_amount ?? $this->proposed_amount ?? $this->amount), 2);
    }

    public function isIncludedInFinalAmount(): bool
    {
        return $this->settlement_status === self::SETTLEMENT_AGREED
            && $this->agreed_amount !== null
            && (float) $this->agreed_amount > 0;
    }

    public function displaySettlementStatus(float $bookingOutstandingBalance): string
    {
        if ($this->proposed_amount === null) {
            return 'Historical';
        }

        if ($this->settlement_status === self::SETTLEMENT_PROPOSED) {
            return 'Pending';
        }

        if ($this->isIncludedInFinalAmount() && $bookingOutstandingBalance <= 0) {
            return 'Paid';
        }

        return $this->settlement_status;
    }

    public function paymentStatusLabel(float $bookingOutstandingBalance): ?string
    {
        if (! $this->isIncludedInFinalAmount()) {
            return null;
        }

        return $bookingOutstandingBalance <= 0
            ? 'Paid through verified booking payments'
            : 'Pending with the booking balance';
    }
}
