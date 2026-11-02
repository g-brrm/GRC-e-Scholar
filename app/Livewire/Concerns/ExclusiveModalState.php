<?php

namespace App\Livewire\Concerns;

trait ExclusiveModalState
{
    protected function showOnlyModal(string $property): void
    {
        foreach (get_object_vars($this) as $name => $value) {
            if ($name !== $property && is_bool($value) && preg_match('/^show[A-Za-z0-9_]*Modal$/', $name) === 1) {
                $this->{$name} = false;
            }
        }

        $this->{$property} = true;
    }
}
