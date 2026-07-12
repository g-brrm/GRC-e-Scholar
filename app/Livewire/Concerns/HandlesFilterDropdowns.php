<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Str;

trait HandlesFilterDropdowns
{
    public function setFilter(string $property, string $value): void
    {
        if (! in_array($property, $this->filterDropdownProperties(), true)) {
            return;
        }

        $this->{$property} = $value;

        $updatedHook = 'updated'.Str::studly($property);

        if (method_exists($this, $updatedHook)) {
            $this->{$updatedHook}();

            return;
        }

        if (method_exists($this, 'resetPage')) {
            $this->resetPage();
        }
    }

    /**
     * @return array<int, string>
     */
    protected function filterDropdownProperties(): array
    {
        return [];
    }
}
