<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Absensi</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #18181b; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        p { margin: 0 0 12px; color: #52525b; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #d4d4d8; padding: 5px 6px; text-align: left; }
        th { background: #f4f4f5; font-size: 9px; text-transform: uppercase; }
        tr:nth-child(even) td { background: #fafafa; }
    </style>
</head>
<body>
    <h1>Laporan Absensi</h1>
    <p>
        Periode: {{ $filters['start_date'] ?? $filters['date'] ?? 'Semua' }}
        s/d {{ $filters['end_date'] ?? $filters['date'] ?? 'Semua' }}
        · Dicetak {{ now()->format('d/m/Y H:i') }}
    </p>
    <table>
        <thead>
            <tr>
                <th>Nama</th>
                <th>Tanggal</th>
                <th>Jam</th>
                <th>Status</th>
                <th>Kelas</th>
                <th>Tipe</th>
                <th>Mapel</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>{{ $row->user?->name }}</td>
                    <td>{{ $row->scan_time?->format('d/m/Y') }}</td>
                    <td>{{ $row->scan_time?->format('H:i') }}</td>
                    <td>{{ $row->status?->label() }}</td>
                    <td>{{ $row->user?->student?->class?->name ?? $row->schedule?->class?->name }}</td>
                    <td>{{ $row->type?->label() }}</td>
                    <td>{{ $row->schedule?->subject?->name }}</td>
                </tr>
            @empty
                <tr><td colspan="7">Tidak ada data.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
