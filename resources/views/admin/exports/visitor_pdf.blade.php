<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Log Kunjungan Valid</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 18px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }
        .header h1 {
            margin: 0;
            font-size: 17px;
            text-transform: uppercase;
        }
        .header p {
            margin: 4px 0 0 0;
            font-size: 12px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            border: 1px solid #999;
            padding: 7px 6px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 10px;
        }
        .text-center {
            text-align: center;
        }
    </style>
</head>
<body>

    <div class="header">
        <h1>Laporan Log Kunjungan Valid Detail</h1>
        <p>UPA Perpustakaan Politeknik Negeri Batam</p>
        <p>
            <strong>Periode: {{ $monthName }} {{ $year }}</strong>
            @if(!empty($prodiFilter) && $prodiFilter !== 'all')
                &nbsp;|&nbsp; <strong>Prodi: {{ $prodiFilter }}</strong>
            @endif
        </p>
    </div>

    <table>
        <thead>
            <tr>
                <th width="4%" class="text-center">No</th>
                <th width="14%">Waktu Masuk</th>
                <th width="22%">Nama Pengunjung</th>
                <th width="12%">NIM</th>
                <th width="24%">Prodi</th>
                <th width="7%" class="text-center">Gender</th>
                <th width="7%" class="text-center">Umur</th>
                <th width="10%">Wilayah</th>
            </tr>
        </thead>
        <tbody>
            @forelse($logs as $index => $log)
                @php
                    $age = $log->user && $log->user->tanggal_lahir ? \Carbon\Carbon::parse($log->user->tanggal_lahir)->age . ' Thn' : '-';
                    $gender = '-';
                    if ($log->user) {
                        $gender = $log->user->gender === 'L' ? 'L' : ($log->user->gender === 'P' ? 'P' : '-');
                    }
                    $prodi = $log->prodi ?: ($log->user?->prodi ?? \App\Services\NimProdiMapper::resolve($log->user?->nim ?? $log->scanned_code));
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $log->created_at ? \Carbon\Carbon::parse($log->created_at)->format('d-m-Y H:i') : '-' }}</td>
                    <td>{{ $log->user->name ?? 'Unknown / Guest' }}</td>
                    <td>{{ $log->user->nim ?? '-' }}</td>
                    <td>{{ $prodi }}</td>
                    <td class="text-center">{{ $gender }}</td>
                    <td class="text-center">{{ $age }}</td>
                    <td>{{ $log->user->kecamatan_domisili ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center">Tidak ada data kunjungan pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

</body>
</html>
