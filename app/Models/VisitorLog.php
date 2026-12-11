<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VisitorLog extends Model
{
    use HasFactory;

    public const STATUS_VALID = 'Bisa Masuk';
    public const STATUS_EXPIRED = 'Belum Perpanjang';
    public const STATUS_UNREGISTERED = 'Belum Daftar';
    public const STATUS_COOLDOWN = 'Ditolak (Cooldown)';
    public const STATUS_COOLDOWN_ALIAS = 'rejected_cooldown';
    public const STATUS_LOCKED = 'Ditolak (Gerbang Terkunci)';
    public const STATUS_SUSPENDED = 'Ditunda (Tamu/Alumni)';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_offline_sync' => 'boolean',
            'scanned_at' => 'datetime',
        ];
    }

    /**
     * Normalisasi status log (mendukung alias seperti rejected_cooldown dari klien offline).
     */
    public static function normalizeStatus(?string $status): string
    {
        $trimmed = trim((string) $status);
        if ($trimmed === self::STATUS_COOLDOWN_ALIAS) {
            return self::STATUS_COOLDOWN;
        }

        return $trimmed !== '' ? $trimmed : self::STATUS_UNREGISTERED;
    }

    /**
     * Scope khusus kunjungan yang sah / diizinkan masuk.
     */
    public function scopeValidVisits(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_VALID);
    }

    /**
     * Scope khusus log penolakan keamanan akibat Anti-Passback / Cooldown.
     */
    public function scopeCooldownRejections(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_COOLDOWN, self::STATUS_COOLDOWN_ALIAS]);
    }

    /**
     * Scope mengecualikan log cooldown & gerbang terkunci dari perhitungan lalu lintas kunjungan.
     */
    public function scopeExcludingSecurityRejections(Builder $query): Builder
    {
        return $query->whereNotIn('status', [
            self::STATUS_COOLDOWN,
            self::STATUS_COOLDOWN_ALIAS,
            self::STATUS_LOCKED,
            self::STATUS_SUSPENDED,
        ]);
    }

    /**
     * Scope khusus log penolakan anggota ditunda / lulus yang diarahkan ke bagian tamu.
     */
    public function scopeSuspendedRejections(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_SUSPENDED);
    }

    /**
     * Relasi ke data User / Anggota jika terdaftar.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
