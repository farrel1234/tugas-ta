<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class KioskSetting extends Model
{
    public const GATE_MODE_NORMAL = 'normal';
    public const GATE_MODE_EVENT_FREE = 'event_free';
    public const GATE_MODE_LOCKED = 'locked';
    public const DEFAULT_EMERGENCY_MESSAGE = 'Perhatian: Layanan perpustakaan sedang ditangguhkan sementara. Harap mengikuti arahan petugas.';

    public const CACHE_KEY = 'kiosk_settings.current.v1';

    protected $fillable = [
        'ticker_messages',
        'max_tank_capacity',
        'cooldown_seconds',
        'gate_mode',
        'emergency_active',
        'emergency_message',
        'force_refresh_token',
        'refresh_requested_at',
    ];

    protected function casts(): array
    {
        return [
            'ticker_messages' => 'array',
            'max_tank_capacity' => 'integer',
            'cooldown_seconds' => 'integer',
            'emergency_active' => 'boolean',
            'refresh_requested_at' => 'datetime',
        ];
    }

    public static function defaultTickerMessages(): array
    {
        return [
            [
                'id' => 'default-1',
                'text' => 'Selamat datang di UPA Perpustakaan Politeknik Negeri Batam. Silakan tap KTP/KTM Anda pada Gate Scanner sebelum memasuki area perpustakaan.',
                'active' => true,
            ],
            [
                'id' => 'default-2',
                'text' => 'Jam Layanan: Senin - Kamis (08.00 - 22.00 WIB) & Jumat (09.00 - 22.00 WIB).',
                'active' => true,
            ],
            [
                'id' => 'default-3',
                'text' => 'INFO JEDA LAYANAN (Shift/Sholat): Pukul 17.00 - 18.30 WIB (Setiap Hari) & 11.30 - 13.30 WIB (Khusus Jumat).',
                'active' => true,
            ],
            [
                'id' => 'default-4',
                'text' => 'INFO AKSES GATE: Mohon keluarkan kartu KTP/KTM dari dompet sebelum di-tap pada scanner untuk menghindari bentrok sensor pembacaan ganda.',
                'active' => true,
            ],
        ];
    }

    public static function current(): self
    {
        if (!Schema::hasTable('kiosk_settings')) {
            return new self([
                'ticker_messages' => self::defaultTickerMessages(),
                'max_tank_capacity' => 400,
                'cooldown_seconds' => 30,
                'gate_mode' => self::GATE_MODE_NORMAL,
                'emergency_active' => false,
                'emergency_message' => null,
                'force_refresh_token' => null,
            ]);
        }

        $attributes = Cache::remember(self::CACHE_KEY, 60, function () {
            $setting = self::query()->first();
            if (!$setting) {
                $setting = self::create([
                    'ticker_messages' => self::defaultTickerMessages(),
                    'max_tank_capacity' => 400,
                    'cooldown_seconds' => 30,
                    'gate_mode' => self::GATE_MODE_NORMAL,
                    'emergency_active' => false,
                ]);
            }

            return $setting->getAttributes();
        });

        if (!is_array($attributes)) {
            Cache::forget(self::CACHE_KEY);
            $setting = self::query()->first();
            return $setting ?? new self();
        }

        $model = new self();
        $model->setRawAttributes($attributes, true);
        $model->exists = true;

        return $model;
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public function activeTickerTexts(): array
    {
        $items = $this->ticker_messages;
        if (!is_array($items) || empty($items)) {
            $items = self::defaultTickerMessages();
        }

        $active = [];
        foreach ($items as $item) {
            if (is_string($item) && trim($item) !== '') {
                $active[] = trim($item);
            } elseif (is_array($item) && ($item['active'] ?? true) && !empty(trim((string) ($item['text'] ?? '')))) {
                $active[] = trim((string) $item['text']);
            }
        }

        return !empty($active) ? $active : ['Selamat datang di UPA Perpustakaan Politeknik Negeri Batam.'];
    }

    public function toPublicPayload(): array
    {
        return [
            'ticker_messages' => $this->activeTickerTexts(),
            'raw_ticker_items' => is_array($this->ticker_messages) ? $this->ticker_messages : self::defaultTickerMessages(),
            'max_tank_capacity' => max(1, (int) ($this->max_tank_capacity ?: 400)),
            'cooldown_seconds' => max(0, (int) ($this->cooldown_seconds ?? 30)),
            'gate_mode' => in_array($this->gate_mode, [self::GATE_MODE_NORMAL, self::GATE_MODE_EVENT_FREE, self::GATE_MODE_LOCKED], true)
                ? $this->gate_mode
                : self::GATE_MODE_NORMAL,
            'emergency_active' => (bool) $this->emergency_active,
            'emergency_message' => ((bool) $this->emergency_active && trim((string) ($this->emergency_message ?? '')) === '')
                ? self::DEFAULT_EMERGENCY_MESSAGE
                : $this->emergency_message,
            'force_refresh_token' => $this->force_refresh_token,
            'refresh_requested_at' => $this->refresh_requested_at?->toIso8601String(),
        ];
    }
}
