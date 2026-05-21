@extends('layouts.portal')

@section('title', 'Employee Attendance | GRC Attendance')

@section('header')
    <div>
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-cyan-700">Employee Command Center</p>
            <h1 class="portal-title mt-1 text-2xl font-semibold text-slate-950 sm:text-3xl">My Attendance Logs</h1>
            <p class="mt-1 text-sm text-slate-600">Review time-in, time-out, duration, and attendance status history.</p>
        </div>
    </div>
@endsection

@section('content')
    @include('portal.partials.attendance-log-table', [
        'roleLabel' => 'Employee',
    ])
@endsection

