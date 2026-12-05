<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DamageReportEvent extends Model
{
    protected $table = 'damage_report_events';

    protected $primaryKey = 'damage_report_event_id';

    public $timestamps = false;

    protected $fillable = [
        'damage_id',
        'actor_id',
        'event_type',
        'before_state',
        'after_state',
        'notes',
        'created_at',
    ];

    protected $casts = [
        'before_state' => 'array',
        'after_state' => 'array',
        'created_at' => 'datetime',
    ];

    public function damageReport(): BelongsTo
    {
        return $this->belongsTo(DamageReport::class, 'damage_id', 'damage_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id', 'user_id');
    }
}
