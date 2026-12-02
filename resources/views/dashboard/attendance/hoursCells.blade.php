@php
    $worked = $dayHours['worked'] ?? null;
    $required = $dayHours['required'] ?? null;
    $balance = $dayHours['balance'] ?? null;
@endphp

<td>
    {{ $worked === null ? '—' : \App\Services\AttendanceHours::format($worked) }}
</td>

<td>
    {{ $required === null ? '—' : \App\Services\AttendanceHours::format($required) }}
</td>

<td>
    @if ($balance === null)
        <span class="text-slate-500">{{ $dayHours['status'] ?? '—' }}</span>
    @else
        <span @class([
            'font-semibold',
            'text-emerald-700' => $balance > 0,
            'text-red-700' => $balance < 0,
        ])>
            {{ \App\Services\AttendanceHours::format($balance, true) }}
        </span>
    @endif
</td>