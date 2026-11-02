@props([
    'label',
    'model' => null,
    'options' => [],
    'placeholder' => 'Select an option',
    'value' => null,
    'required' => false,
])

@php
    $normalizedOptions = collect($options)->mapWithKeys(function ($optionLabel, $optionValue) {
        return [(string) $optionValue => (string) $optionLabel];
    })->all();

    $selectedValue = (string) ($value ?? '');
    $hasExplicitEmptyOption = array_key_exists('', $normalizedOptions);
    $selectedLabel = $normalizedOptions[$selectedValue]
        ?? ($hasExplicitEmptyOption ? $normalizedOptions[''] : $placeholder);
@endphp

<div {{ $attributes->except('class') }} class="{{ $attributes->get('class') }}">
    <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">
        {{ $label }}
        @if ($required)
            <span class="text-rose-500" aria-hidden="true">*</span>
        @endif
    </label>

    <div
        class="grc-filter-dropdown mt-1"
        x-data="{
            open: false,
            model: @js($model),
            options: @js($normalizedOptions),
            placeholderLabel: @js($placeholder),
            hasExplicitEmptyOption: @js($hasExplicitEmptyOption),
            emptyOptionLabel: @js($normalizedOptions[''] ?? ''),
            selectedValue: @js($selectedValue),
            selectedLabel: @js($selectedLabel),
            menuStyle: '',
            normalizeValue(value) {
                return value === null || value === undefined ? '' : String(value);
            },
            labelForValue(value) {
                return this.options[value] ?? (this.hasExplicitEmptyOption ? this.emptyOptionLabel : this.placeholderLabel);
            },
            syncFromWire() {
                if (this.model === null || this.model === '') {
                    return;
                }

                const livewireValue = this.normalizeValue(this.$wire.get(this.model));

                if (this.selectedValue !== livewireValue) {
                    this.selectedValue = livewireValue;
                    this.selectedLabel = this.labelForValue(livewireValue);
                }
            },
            choose(value, label) {
                const normalizedValue = this.normalizeValue(value);

                this.selectedValue = normalizedValue;
                this.selectedLabel = label;
                this.open = false;

                if (this.model !== null && this.model !== '') {
                    this.$wire.set(this.model, normalizedValue);
                }
            },
            toggle() {
                this.open = ! this.open;

                if (this.open) {
                    this.$dispatch('grc-filter-open', this.$root);
                    this.$nextTick(() => requestAnimationFrame(() => this.positionMenu()));
                }
            },
            positionMenu() {
                const trigger = this.$refs.trigger;
                const menu = this.$refs.menu;

                if (!trigger || !menu) {
                    return;
                }

                const rect = trigger.getBoundingClientRect();
                const menuHeight = Math.min(menu.scrollHeight || 240, 240);
                const gap = 8;
                const opensAbove = window.innerHeight - rect.bottom < menuHeight + gap
                    && rect.top > menuHeight + gap;
                const top = opensAbove ? rect.top - menuHeight - gap : rect.bottom + gap;
                const left = Math.min(Math.max(8, rect.left), window.innerWidth - rect.width - 8);

                this.menuStyle = `top: ${Math.max(8, top)}px; left: ${left}px; width: ${rect.width}px;`;
            },
        }"
        x-bind:class="{ 'is-open': open }"
        x-on:grc-filter-open.window="if ($event.detail !== $el) open = false"
        x-init="syncFromWire()"
        x-effect="syncFromWire()"
        x-on:keydown.escape.window="open = false"
        x-on:resize.window="if (open) positionMenu()"
        x-on:scroll.window="if (open) positionMenu()"
        x-on:click.outside="open = false"
    >
        <button
            type="button"
            class="grc-filter-trigger"
            x-ref="trigger"
            x-on:click.stop="toggle()"
            x-bind:aria-expanded="open.toString()"
            aria-haspopup="listbox"
        >
            <span class="grc-filter-trigger-label" x-text="selectedLabel"></span>
            <svg class="grc-filter-trigger-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.51a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
            </svg>
        </button>

        <div
            x-cloak
            x-show="open"
            x-ref="menu"
            x-bind:style="menuStyle"
            class="grc-filter-menu"
            role="listbox"
        >
            @unless ($hasExplicitEmptyOption)
                <button
                    type="button"
                    class="grc-filter-option"
                    x-bind:class="{ 'is-selected': selectedValue === '' }"
                    x-on:click="choose('', @js($placeholder))"
                    role="option"
                    x-bind:aria-selected="(selectedValue === '').toString()"
                >
                    {{ $placeholder }}
                </button>
            @endunless

        @foreach ($normalizedOptions as $optionValue => $optionLabel)
            <button
                type="button"
                class="grc-filter-option"
                x-bind:class="{ 'is-selected': selectedValue === @js((string) $optionValue) }"
                x-on:click="choose(@js((string) $optionValue), @js((string) $optionLabel))"
                role="option"
                x-bind:aria-selected="(selectedValue === @js((string) $optionValue)).toString()"
            >
                {{ $optionLabel }}
            </button>
        @endforeach
        </div>
    </div>
</div>
