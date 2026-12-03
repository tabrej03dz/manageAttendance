<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Monthly Attendance Summary</title>
    <style>
        @page { margin: 24px 28px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; color: #0f172a; }
        h1 { margin: 0 0 4px; font-size: 18px; }
        p { margin: 0 0 10px; }
        table { width: 100%; border-collapse: collapse; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th, td { border: 1px solid #94a3b8; padding: 5px 6px; }
        th { background: #e2e8f0; text-align: left; }
        .serial { width: 6%; text-align: center; }
        .hours { width: 18%; text-align: right; white-space: nowrap; }
        .positive { color: #166534; }
        .negative { color: #991b1b; }
        .note { margin-top: 10px; color: #475569; }
    </style>
</head>
<body>
    <h1>Monthly Attendance Summary</h1>
    <p>{{ $monthLabel }} @if ($officeName) · {{ $officeName }} @endif</p>

    <table>
        <thead>
            <tr>
                <th class="serial">S.No.</th>
                <th>Employee Name</th>
                <th class="hours">Total Short</th>
                <th class="hours">Total Extra</th>
                <th class="hours">Net Balance</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                @php
                    $totals = $row['totals'];
                    $hasDays = $totals['days'] > 0;
                    $balanceClass = $totals['balance'] < 0
                        ? 'negative'
                        : ($totals['balance'] > 0 ? 'positive' : '');
                @endphp

                <tr>
                    <td class="serial">{{ $loop->iteration }}</td>
                    <td>{{ $row['name'] }}</td>
                    <td class="hours">
                        {{ $hasDays ? \App\Services\AttendanceHours::format($totals['short']) : '—' }}
                    </td>
                    <td class="hours">
                        {{ $hasDays ? \App\Services\AttendanceHours::format($totals['extra']) : '—' }}
                    </td>
                    <td class="hours {{ $balanceClass }}">
                        {{ $hasDays ? \App\Services\AttendanceHours::format($totals['balance'], true) : '—' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">No active employees in this office.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <p class="note">— No completed attendance days with valid shift timings.</p>
</body>
</html>