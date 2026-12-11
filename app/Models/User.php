<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Services\MembershipExpiryService;
use App\Services\NimProdiMapper;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'role', 'email', 'password', 'nim', 'prodi', 'kode_kartu', 'expired_at', 'is_suspended', 'membership_note'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'role',
        'nim',
        'prodi',
        'email',
        'password',
        'gender',
        'tanggal_lahir',
        'kecamatan_domisili',
        'kode_kartu',
        'expired_at',
        'is_suspended',
        'membership_note',
    ];

    protected static function booted(): void
    {
        static::saving(function (User $user) {
            // Isi prodi otomatis dari NIM bila belum diset secara eksplisit
            if (($user->role ?? 'mahasiswa') !== 'admin' || !empty($user->nim)) {
                if (empty($user->prodi) || $user->isDirty('nim')) {
                    if ($user->isDirty('nim') && !$user->isDirty('prodi')) {
                        $user->prodi = NimProdiMapper::resolve($user->nim);
                    } elseif (empty($user->prodi)) {
                        $user->prodi = NimProdiMapper::resolve($user->nim);
                    }
                }
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'expired_at' => 'datetime',
            'is_suspended' => 'boolean',
            'password' => 'hashed',
        ];
    }

    /**
     * Riwayat scan kunjungan user.
     */
    public function visitorLogs(): HasMany
    {
        return $this->hasMany(VisitorLog::class);
    }

    /**
     * Daftar menu layanan kiosk yang dikelola oleh user / admin.
     */
    public function menus(): HasMany
    {
        return $this->hasMany(Menu::class);
    }

    /**
     * Mengembalikan evaluasi pengingat masa berlaku (H-30, H-14, H-7, Expired, Aktif).
     */
    public function evaluateExpiryReminder($referenceDate = null): array
    {
        return MembershipExpiryService::evaluate($this->expired_at, $referenceDate);
    }

    /**
     * Scope filter keanggotaan ditunda (aman lintas SQLite, MySQL, dan PostgreSQL).
     */
    public function scopeWhereSuspended(Builder $query, bool $suspended = true): Builder
    {
        if ($query->getConnection()->getDriverName() === 'pgsql') {
            return $query->whereRaw($suspended ? '"is_suspended" IS TRUE' : '"is_suspended" IS NOT TRUE');
        }

        return $query->where('is_suspended', $suspended);
    }
}
