<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UjianPeserta extends Model
{
    use HasFactory;

    protected $fillable = [
        'ujian_id',
        'peserta_id',
        'status',
        'started_at',
        'expired_at',
        'submitted_at',
        'last_activity_at',
        'ip_address',
        'user_agent',
        'session_token',
        'fullscreen_exit_count',
        'tab_switch_count',
        'window_blur_count',
    ];

    protected $casts = [
        'started_at'       => 'datetime',
        'expired_at'       => 'datetime',
        'submitted_at'     => 'datetime',
        'last_activity_at' => 'datetime',
    ];

    public function ujian(): BelongsTo
    {
        return $this->belongsTo(Ujian::class, 'ujian_id');
    }

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(Peserta::class, 'peserta_id');
    }
}
