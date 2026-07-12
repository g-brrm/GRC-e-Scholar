<?php

namespace App\Enums;

/**
 * Dashboard display statuses for student compliance requirements.
 *
 * These are the canonical status values used across the Student Dashboard
 * view layer. Each case provides the display label, Flux badge color,
 * and progress-bar color associated with that status.
 */
enum StudentStatus: string
{
    case NotStarted = 'not_started';
    case InProgress = 'in_progress';
    case PendingVerification = 'pending_verification';
    case Complete = 'complete';
    case Incomplete = 'incomplete';
    case Rejected = 'rejected';
    case Eligible = 'eligible';
    case Renewed = 'renewed';

    /**
     * Human-readable label for the status.
     */
    public function label(): string
    {
        return match ($this) {
            self::NotStarted => 'Not Started',
            self::InProgress => 'In Progress',
            self::PendingVerification => 'Pending Verification',
            self::Complete => 'Complete',
            self::Incomplete => 'Incomplete',
            self::Rejected => 'Rejected',
            self::Eligible => 'Eligible for Renewal',
            self::Renewed => 'Renewed',
        };
    }

    /**
     * Flux UI badge color name for this status.
     */
    public function badgeColor(): string
    {
        return match ($this) {
            self::NotStarted => 'zinc',
            self::InProgress => 'blue',
            self::PendingVerification => 'amber',
            self::Complete => 'emerald',
            self::Incomplete => 'rose',
            self::Rejected => 'red',
            self::Eligible => 'teal',
            self::Renewed => 'indigo',
        };
    }

    /**
     * Tailwind progress-bar colour class for this status.
     */
    public function progressColor(): string
    {
        return match ($this) {
            self::NotStarted => 'bg-zinc-500',
            self::InProgress => 'bg-blue-500',
            self::PendingVerification => 'bg-amber-500',
            self::Complete => 'bg-emerald-500',
            self::Incomplete => 'bg-rose-500',
            self::Rejected => 'bg-red-500',
            self::Eligible => 'bg-teal-500',
            self::Renewed => 'bg-indigo-500',
        };
    }

    /**
     * Safely resolve a raw status string to an enum case, defaulting to NotStarted.
     */
    public static function fromOrDefault(string $status): self
    {
        return self::tryFrom($status) ?? self::NotStarted;
    }
}
