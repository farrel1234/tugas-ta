<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;

class MembershipExpiryService
{
    /**
     * Mengevaluasi status masa berlaku dan level pengingat (H-30, H-14, H-7)
     * berdasarkan tanggal kedaluwarsa terhadap tanggal hari ini (Asia/Jakarta).
     *
     * @param  mixed  $expiredAt
     * @param  \Carbon\CarbonInterface|null  $referenceDate
     * @return array{
     *     code: string,
     *     level: string,
     *     days_remaining: int|null,
     *     is_expired: bool,
     *     should_warn: bool,
     *     badge_label: string,
     *     message: string|null
     * }
     */
    public static function evaluate($expiredAt, $referenceDate = null): array
    {
        if (empty($expiredAt)) {
            return [
                'code' => 'active',
                'level' => 'none',
                'days_remaining' => null,
                'is_expired' => false,
                'should_warn' => false,
                'badge_label' => 'Aktif',
                'message' => null,
            ];
        }

        $today = ($referenceDate ? Carbon::parse($referenceDate) : Carbon::now('Asia/Jakarta'))
            ->timezone('Asia/Jakarta')
            ->startOfDay();

        $expiryDay = Carbon::parse($expiredAt)
            ->timezone('Asia/Jakarta')
            ->startOfDay();

        $daysRemaining = (int) $today->diffInDays($expiryDay, false);

        if ($daysRemaining <= 0) {
            return [
                'code' => 'expired',
                'level' => 'expired',
                'days_remaining' => $daysRemaining,
                'is_expired' => true,
                'should_warn' => false,
                'badge_label' => 'Expired',
                'message' => 'Masa aktif kartu telah habis. Silakan perpanjang di meja layanan.',
            ];
        }

        if ($daysRemaining <= 7) {
            return [
                'code' => 'H-7',
                'level' => 'danger',
                'days_remaining' => $daysRemaining,
                'is_expired' => false,
                'should_warn' => true,
                'badge_label' => 'H-7',
                'message' => "Masa aktif kartu berakhir dalam {$daysRemaining} hari — silakan perpanjang di meja layanan.",
            ];
        }

        if ($daysRemaining <= 14) {
            return [
                'code' => 'H-14',
                'level' => 'warning',
                'days_remaining' => $daysRemaining,
                'is_expired' => false,
                'should_warn' => true,
                'badge_label' => 'H-14',
                'message' => "Masa aktif kartu berakhir dalam {$daysRemaining} hari — silakan perpanjang di meja layanan.",
            ];
        }

        if ($daysRemaining <= 30) {
            return [
                'code' => 'H-30',
                'level' => 'info',
                'days_remaining' => $daysRemaining,
                'is_expired' => false,
                'should_warn' => true,
                'badge_label' => 'H-30',
                'message' => "Masa aktif kartu berakhir dalam {$daysRemaining} hari — silakan perpanjang di meja layanan.",
            ];
        }

        return [
            'code' => 'active',
            'level' => 'none',
            'days_remaining' => $daysRemaining,
            'is_expired' => false,
            'should_warn' => false,
            'badge_label' => 'Aktif',
            'message' => null,
        ];
    }

    /**
     * Mengevaluasi status lengkap anggota termasuk Tunda Keanggotaan (mis. LULUS / Alumni).
     */
    public static function evaluateMember(User $member, $referenceDate = null): array
    {
        if ($member->is_suspended) {
            $note = trim((string) ($member->membership_note ?? ''));
            $noteLabel = $note !== '' ? " ({$note})" : '';

            return [
                'code' => 'suspended',
                'level' => 'suspended',
                'days_remaining' => null,
                'is_expired' => false,
                'is_suspended' => true,
                'membership_note' => $note !== '' ? $note : null,
                'should_warn' => true,
                'badge_label' => $note !== '' ? "Ditunda • {$note}" : 'Ditunda',
                'message' => "Keanggotaan ditunda{$noteLabel}. Silakan mengisi daftar tamu.",
            ];
        }

        $eval = self::evaluate($member->expired_at, $referenceDate);
        $eval['is_suspended'] = false;
        $eval['membership_note'] = trim((string) ($member->membership_note ?? '')) ?: null;

        return $eval;
    }
}
