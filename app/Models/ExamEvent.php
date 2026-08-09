<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'ujian_peserta_id',
        'event_type',
        'occurred_at',
        'ip_address',
        'user_agent',
        'metadata',
    ];

    protected $casts = [
        'occurred_at' => 'datetime',
        'metadata'    => 'array',
    ];

    public function ujianPeserta(): BelongsTo
    {
        return $this->belongsTo(UjianPeserta::class, 'ujian_peserta_id');
    }
}
