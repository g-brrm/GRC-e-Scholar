<?php

use App\Models\User;

$count = User::where('password_decision_required', 0)
    ->whereHas('roles', function ($q) {
        $q->where('name', 'student');
    })
    ->count();
echo "Students completed: $count\n";

$students = User::where('password_decision_required', 0)
    ->whereHas('roles', function ($q) {
        $q->where('name', 'student');
    })
    ->whereNotNull('email')
    ->select('id', 'name', 'email', 'user_code')
    ->take(5)
    ->get();
echo 'Sample: '.$students->toJson()."\n";

$superadmins = User::where('password_decision_required', 0)
    ->whereHas('roles', function ($q) {
        $q->where('name', 'superadmin');
    })
    ->take(5)
    ->get();
echo 'Superadmins: '.$superadmins->toJson()."\n";
