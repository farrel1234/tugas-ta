<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\MembershipExpiryService;
use App\Services\NimProdiMapper;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

class MemberController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $filter = $request->input('filter', 'all');
        $selectedProdi = $request->input('prodi', 'all');

        $todayStart = Carbon::today('Asia/Jakarta')->startOfDay();
        $todayEnd = Carbon::today('Asia/Jakarta')->endOfDay();
        $thirtyDaysEnd = Carbon::today('Asia/Jakarta')->addDays(30)->endOfDay();

        $query = User::where('role', '!=', 'admin');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('nim', 'like', "%{$search}%")
                    ->orWhere('prodi', 'like', "%{$search}%")
                    ->orWhere('kecamatan_domisili', 'like', "%{$search}%");
            });
        }

        if ($selectedProdi && $selectedProdi !== 'all') {
            $query->where('prodi', $selectedProdi);
        }

        if ($filter === 'suspended') {
            $query->where('is_suspended', true);
        } elseif ($filter === 'expiring_soon') {
            $query->where('is_suspended', false)
                ->whereNotNull('expired_at')
                ->where('expired_at', '>', $todayEnd)
                ->where('expired_at', '<=', $thirtyDaysEnd);
        } elseif ($filter === 'expired') {
            $query->where('is_suspended', false)
                ->whereNotNull('expired_at')
                ->where('expired_at', '<=', $todayEnd);
        }

        $totalMembers = User::where('role', '!=', 'admin')->count();
        $suspendedMembers = User::where('role', '!=', 'admin')->where('is_suspended', true)->count();
        $activeMembers = User::where('role', '!=', 'admin')
            ->where('is_suspended', false)
            ->where(function ($q) use ($todayEnd) {
                $q->whereNull('expired_at')->orWhere('expired_at', '>', $todayEnd);
            })->count();
        $expiredMembers = User::where('role', '!=', 'admin')
            ->where('is_suspended', false)
            ->whereNotNull('expired_at')
            ->where('expired_at', '<=', $todayEnd)
            ->count();
        $expiringSoonMembers = User::where('role', '!=', 'admin')
            ->where('is_suspended', false)
            ->whereNotNull('expired_at')
            ->where('expired_at', '>', $todayEnd)
            ->where('expired_at', '<=', $thirtyDaysEnd)
            ->count();

        $prodiList = collect(array_merge(
            NimProdiMapper::allProdiNames(),
            User::where('role', '!=', 'admin')->whereNotNull('prodi')->distinct()->pluck('prodi')->all()
        ))->unique()->values()->all();

        $page = max(1, (int) $request->input('page', 1));
        $filteredTotal = (clone $query)->count();
        $maxPage = max(1, (int) ceil($filteredTotal / 15));
        if ($page > $maxPage) {
            $page = 1;
        }

        $members = $query->orderBy('name', 'asc')->paginate(15, ['*'], 'page', $page)->onEachSide(1);
        $members->appends($request->all());

        return view('admin.members', compact(
            'members',
            'search',
            'filter',
            'selectedProdi',
            'prodiList',
            'totalMembers',
            'activeMembers',
            'suspendedMembers',
            'expiredMembers',
            'expiringSoonMembers'
        ));
    }

    /**
     * Memperbarui status Tunda Keanggotaan (mis. LULUS/Alumni), Catatan, & Masa Berlaku anggota.
     */
    public function updateStatus(Request $request, User $member)
    {
        abort_if($member->role === 'admin', 403);

        $validated = $request->validate([
            'is_suspended' => ['nullable', 'boolean'],
            'membership_note' => ['nullable', 'string', 'max:255'],
            'expired_at' => ['nullable', 'date'],
        ]);

        $isSuspended = $request->boolean('is_suspended');
        $note = trim((string) ($validated['membership_note'] ?? ''));

        $member->update([
            'is_suspended' => $isSuspended,
            'membership_note' => $note !== '' ? $note : null,
            'expired_at' => !empty($validated['expired_at'])
                ? Carbon::parse($validated['expired_at'])->endOfDay()
                : $member->expired_at,
        ]);

        return redirect()
            ->route('admin.members.index', $request->only(['search', 'filter', 'prodi', 'page']))
            ->with('success', "Status keanggotaan {$member->name} berhasil diperbarui.");
    }

    public function export(Request $request)
    {
        $type = $request->input('type');

        $members = User::where('role', '!=', 'admin')
            ->orderBy('name', 'asc')
            ->get();

        if ($type === 'excel') {
            return $this->exportExcel($members);
        } elseif ($type === 'pdf') {
            return $this->exportPdf($members);
        }

        return back()->with('error', 'Tipe ekspor tidak valid.');
    }

    private function exportExcel($members)
    {
        $fileName = 'Rekap_Data_Anggota_Terdaftar.xlsx';
        $tempPath = tempnam(sys_get_temp_dir(), 'export_member_') . '.xlsx';

        $writer = new Writer();
        $writer->openToFile($tempPath);

        $headerStyle = (new Style())->withFontBold(true);

        $writer->addRow(Row::fromValuesWithStyle(['REKAP DATA ANGGOTA TERDAFTAR PERPUSTAKAAN'], $headerStyle));
        $writer->addRow(Row::fromValues([]));

        $headers = ['NO', 'NIM', 'NAMA ANGGOTA', 'PRODI', 'GENDER', 'UMUR', 'WILAYAH', 'TUNDA KEANGGOTAAN', 'CATATAN', 'STATUS / PENGINGAT'];
        $writer->addRow(Row::fromValuesWithStyle($headers, $headerStyle));

        if ($members->isEmpty()) {
            $writer->addRow(Row::fromValues(['-', '-', 'Tidak ada data anggota terdaftar.', '-', '-', '-', '-', '-', '-', '-']));
        } else {
            foreach ($members as $index => $member) {
                $age = $member->tanggal_lahir ? Carbon::parse($member->tanggal_lahir)->age . ' Thn' : '-';
                $gender = $member->gender === 'L' ? 'Laki-laki' : ($member->gender === 'P' ? 'Perempuan' : '-');
                $prodi = NimProdiMapper::resolve($member->nim, $member->prodi);
                $eval = MembershipExpiryService::evaluateMember($member);

                $statusKartu = '-';
                if ($eval['is_suspended'] ?? false) {
                    $statusKartu = $eval['badge_label'];
                } elseif ($member->expired_at) {
                    $exp = Carbon::parse($member->expired_at)->format('d/m/Y');
                    if ($eval['is_expired']) {
                        $statusKartu = "Expired (exp: {$exp})";
                    } elseif ($eval['should_warn']) {
                        $statusKartu = "{$eval['badge_label']} (s.d. {$exp})";
                    } else {
                        $statusKartu = "Aktif (s.d. {$exp})";
                    }
                }

                $writer->addRow(Row::fromValues([
                    $index + 1,
                    $member->nim ?? '-',
                    $member->name,
                    $prodi,
                    $gender,
                    $age,
                    $member->kecamatan_domisili ?? '-',
                    $member->is_suspended ? 'Ya' : 'Tidak',
                    $member->membership_note ?? '-',
                    $statusKartu,
                ]));
            }
        }

        $writer->close();

        return response()->download($tempPath, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    private function exportPdf($members)
    {
        $fileName = 'Rekap_Data_Anggota_Terdaftar.pdf';

        $pdf = Pdf::loadView('admin.exports.members_pdf', compact('members'))
            ->setPaper('a4', 'landscape');

        return $pdf->download($fileName);
    }
}
