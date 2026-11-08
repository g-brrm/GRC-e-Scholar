<?php

namespace App\Enums;

enum ScholarshipApplicationPurpose: string
{
    case UpdatingMidterm = 'updating_midterm';
    case UpdatingFinals = 'updating_finals';
    case Renewal = 'renewal';
}
