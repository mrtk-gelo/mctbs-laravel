<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DamageReportEvidence extends Model
{
    protected $table = 'damage_report_evidence';

    protected $primaryKey = 'evidence_id';

    protected $fillable = [
        'damage_id',
        'uploaded_by',
        'disk',
        'path',
        'original_name',
        'mime_type',
        'size',
    ];

    protected $casts = [
        'size' => 'integer',
    ];

    public function damageReport(): BelongsTo
    {
        return $this->belongsTo(DamageReport::class, 'damage_id', 'damage_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by', 'user_id');
    }
}
