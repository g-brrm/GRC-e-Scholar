@extends('layouts.portal')

@section('title', 'Employee Dashboard | GRC Attendance')

@section('header')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-cyan-700">Employee Command Center</p>
            <h1 class="portal-title mt-1 text-2xl font-semibold text-slate-950 sm:text-3xl">Attendance Dashboard</h1>
            <p class="mt-1 text-sm text-slate-600">Track your attendance records and confirm your daily in/out status.</p>
        </div>
        <div class="rounded-full border border-cyan-200 bg-cyan-50 px-4 py-2 text-xs font-semibold uppercase tracking-wide text-cyan-700">
            Last refresh: {{ now()->format('M d, Y h:i A') }}
        </div>
    </div>
@endsection

@section('content')
    @include('portal.partials.dashboard-overview', [
        'roleLabel' => 'Employee',
        'roleDescription' => 'Use this dashboard to verify completed workday logs and monitor attendance consistency.',
    ])
@endsection
