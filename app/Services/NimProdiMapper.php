<?php

namespace App\Services;

class NimProdiMapper
{
    /**
     * Memetakan NIM Polibatam (berdasarkan 3 digit awal) ke nama Program Studi.
     */
    public static function resolve(?string $nim, ?string $explicitProdi = null): string
    {
        $fallback = (string) config('polibatam_prodi.fallback', 'Lainnya / Non-Mahasiswa');

        if ($explicitProdi !== null) {
            $trimmedExplicit = trim($explicitProdi);
            if ($trimmedExplicit !== '' && $trimmedExplicit !== $fallback) {
                return $trimmedExplicit;
            }
        }

        if ($nim === null) {
            return $fallback;
        }

        $digitsOnly = preg_replace('/\D+/', '', trim($nim));
        if (strlen($digitsOnly) < 3) {
            return $fallback;
        }

        $prefix = substr($digitsOnly, 0, 3);
        $prefixes = config('polibatam_prodi.prefixes', []);

        return $prefixes[$prefix] ?? $fallback;
    }

    /**
     * Mengembalikan daftar seluruh nama Program Studi yang tersedia pada konfigurasi.
     *
     * @return array<int, string>
     */
    public static function allProdiNames(): array
    {
        $names = array_values(config('polibatam_prodi.prefixes', []));
        $names[] = (string) config('polibatam_prodi.fallback', 'Lainnya / Non-Mahasiswa');

        return array_values(array_unique($names));
    }
}
