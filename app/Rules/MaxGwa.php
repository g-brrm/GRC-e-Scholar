<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class MaxGwa implements ValidationRule
{
    public function __construct(protected float $max = 2.50)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $value = (float) $value;

        if ($value > $this->max) {
            $fail(str_replace(':max', $this->max, 'Your GWA must be :max or better (lower is better).'));
        }
    }
}
