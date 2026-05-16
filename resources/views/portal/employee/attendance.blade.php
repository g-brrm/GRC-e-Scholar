@extends('layouts.portal')

@section('title', 'Employee Attendance | GRC Attendance')

@section('header')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-cyan-700">Employee Command Center</p>
            <h1 class="portal-title mt-1 text-2xl font-semibold text-slate-950 sm:text-3xl">My Attendance Logs</h1>
            <p class="mt-1 text-sm text-slate-600">Review time-in, time-out, duration, and attendance status history.</p>
        </div>
        <a
            href="{{ route('employee.dashboard') }}"
            class="inline-flex items-center rounded-lg border border-cyan-200 bg-cyan-50 px-3 py-2 text-sm font-semibold text-cyan-700 hover:bg-cyan-100"
        >
            Back to Dashboard
        </a>
    </div>
@endsection

@section('content')
    @include('portal.partials.attendance-log-table', [
        'roleLabel' => 'Employee',
    ])
@endsection

