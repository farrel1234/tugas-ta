<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Data Anggota Terdaftar</title>
    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10px;
            color: #1e293b;
            margin: 16px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header h1 {
            font-size: 16px;
            text-transform: uppercase;
            margin: 0 0 4px 0;
            color: #0f172a;
        }
        .header p {
            margin: 2px 0;
            color: #475569;
            font-size: 11px;
        }
        .meta-info {
            margin-bottom: 12px;
            width: 100%;
        }
        .meta-info table {
            width: 100%;
            border-collapse: collapse;
        }
        .meta-info td {
            font-size: 10px;
            padding: 2px 0;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }
        .data-table th {
            background-color: #0f172a;
            color: #ffffff;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 9px;
            padding: 7px 6px;
            border: 1px solid #0f172a;
            text-align: left;
        }
        .data-table td {
            padding: 6px;
            border: 1px solid #cbd5e1;
            font-size: 9.5px;
        }
        .data-table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .text-center {
            text-align: center;
        }
        .empty-row {
            text-align: center;
            color: #94a3b8;
            font-style: italic;
            padding: 20px !important;
        }
        .footer {
            margin-top: 16px;
            text-align: right;
            font-size: 9px;
            color: #64748b;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>REKAP DATA ANGGOTA TERDAFTAR</h1>
        <p>UPA Perpustakaan Politeknik Negeri Batam</p>
    </div>

    <div class="meta-info">
        <table>
            <tr>
                <td style="width: 22%;"><strong>Total Anggota Terdaftar</strong></td>
                <td style="width: 28%;">: {{ count($members) }} Orang</td>
                <td style="width: 25%; text-align: right;"><strong>Waktu Cetak</strong></td>
                <td style="width: 25%; text-align: right;">: {{ now()->translatedFormat('d F Y, H:i') }}</td>
            </tr>
        </table>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 4%; text-align: center;">No</th>
                <th style="width: 11%;">NIM</th>
                <th style="width: 20%;">Nama Anggota</th>
                <th style="width: 23%;">Prodi</th>
                <th style="width: 9%;">Gender</th>
                <th style="width: 7%;">Umur</th>
                <th style="width: 12%;">Wilayah</th>
                <th style="width: 14%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($members as $index => $member)
                @php
                    $age = $member->tanggal_lahir ? \Carbon\Carbon::parse($member->tanggal_lahir)->age . ' Thn' : '-';
                    $gender = $member->gender === 'L' ? 'Laki-laki' : ($member->gender === 'P' ? 'Perempuan' : '-');
                    $prodi = \App\Services\NimProdiMapper::resolve($member->nim, $member->prodi);
                    $eval = \App\Services\MembershipExpiryService::evaluateMember($member);
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td><strong>{{ $member->nim ?? '-' }}</strong></td>
                    <td>{{ $member->name }}</td>
                    <td>{{ $prodi }}</td>
                    <td>{{ $gender }}</td>
                    <td>{{ $age }}</td>
                    <td>{{ $member->kecamatan_domisili ?? '-' }}</td>
                    <td>
                        @if($eval['is_suspended'] ?? false)
                            <div style="color: #a21caf; font-weight: bold;">● {{ $eval['badge_label'] }}</div>
                            <div style="font-size: 8.5px; color: #701a75;">Tunda: Ya (Isi Tamu)</div>
                        @elseif($member->expired_at)
                            @if($eval['is_expired'])
                                <div style="color: #dc2626; font-weight: bold;">● Expired</div>
                                <div style="font-size: 8.5px; color: #991b1b;">exp: {{ \Carbon\Carbon::parse($member->expired_at)->format('d/m/Y') }}</div>
                            @elseif($eval['should_warn'])
                                <div style="color: #d97706; font-weight: bold;">● {{ $eval['badge_label'] }}</div>
                                <div style="font-size: 8.5px; color: #92400e;">s.d. {{ \Carbon\Carbon::parse($member->expired_at)->format('d/m/Y') }}</div>
                            @else
                                <div style="color: #059669; font-weight: bold;">● Aktif</div>
                                <div style="font-size: 8.5px; color: #065f46;">s.d. {{ \Carbon\Carbon::parse($member->expired_at)->format('d/m/Y') }}</div>
                            @endif
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="empty-row">Tidak ada data anggota terdaftar.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Dicetak secara otomatis oleh Sistem Admin pada {{ now()->format('d/m/Y H:i:s') }}
    </div>
</body>
</html>
