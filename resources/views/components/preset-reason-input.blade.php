@props([
    'presets' => [],
    'model' => 'reason',
    'alpineTarget' => null,
    'label' => 'Reason',
    'placeholder' => 'Choose a preset or type your own reason',
    'required' => false,
    'maxlength' => 1000,
    'id' => null,
    'hint' => null,
])

@php
    $inputId = $id ?? 'preset-reason-'.\Illuminate\Support\Str::slug((string) ($alpineTarget ?? $model));
    $listboxId = $inputId.'-listbox';
    $presetList = array_values(array_filter(array_map('strval', $presets)));
@endphp

<div
    {{ $attributes->class(['w-full']) }}
    x-data="{
        open: false,
        showAll: false,
        activeIndex: -1,
        menuStyle: '',
        menuPlacement: 'bottom',
        presets: @js($presetList),
        @if ($alpineTarget)
            get value() { return {{ $alpineTarget }} ?? ''; },
            set value(val) { {{ $alpineTarget }} = val; },
        @else
            value: $wire.entangle('{{ $model }}'),
        @endif
        get filteredPresets() {
            const q = (this.value ?? '').toString().trim().toLowerCase();
            if (this.showAll || q === '' || this.presets.some((p) => p.toLowerCase() === q)) {
                return this.presets;
            }
            const matches = this.presets.filter((p) => p.toLowerCase().includes(q));
            return matches.length > 0 ? matches : this.presets;
        },
        init() {
            this.onViewportChange = () => {
                if (this.open) this.positionMenu();
            };
            this.onDocumentClick = (e) => {
                if (!this.open) return;
                const menu = document.getElementById('{{ $listboxId }}');
                if (menu && menu.contains(e.target)) return;
                if (this.$el.contains(e.target)) return;
                this.open = false;
                this.activeIndex = -1;
            };
            this.onDocumentKeydown = (e) => {
                if (e.key === 'Escape' && this.open) {
                    this.open = false;
                    this.activeIndex = -1;
                }
            };
            window.addEventListener('scroll', this.onViewportChange, true);
            window.addEventListener('resize', this.onViewportChange);
            document.addEventListener('mousedown', this.onDocumentClick);
            document.addEventListener('keydown', this.onDocumentKeydown);
        },
        destroy() {
            window.removeEventListener('scroll', this.onViewportChange, true);
            window.removeEventListener('resize', this.onViewportChange);
            document.removeEventListener('mousedown', this.onDocumentClick);
            document.removeEventListener('keydown', this.onDocumentKeydown);
        },
        positionMenu() {
            const input = this.$refs.input;
            if (!input) return;
            const rect = input.getBoundingClientRect();
            const gap = 8;
            const maxH = 15.5 * 16;
            const spaceBelow = window.innerHeight - rect.bottom - gap - 12;
            const spaceAbove = rect.top - gap - 12;
            const openUp = spaceBelow < Math.min(maxH, 180) && spaceAbove > spaceBelow;
            const width = Math.min(Math.max(rect.width, 220), window.innerWidth - 24);
            const left = Math.min(Math.max(12, rect.left), window.innerWidth - width - 12);
            this.menuPlacement = openUp ? 'top' : 'bottom';
            this.menuStyle = openUp
                ? `position: fixed; left: ${left}px; width: ${width}px; bottom: ${window.innerHeight - rect.top + gap}px; top: auto; z-index: 9999;`
                : `position: fixed; left: ${left}px; width: ${width}px; top: ${rect.bottom + gap}px; bottom: auto; z-index: 9999;`;
        },
        openAll() {
            this.showAll = true;
            this.open = true;
            this.activeIndex = -1;
        },
        toggleMenu() {
            if (this.open) {
                this.open = false;
            } else {
                this.openAll();
                this.$refs.input?.focus();
            }
        },
        selectPreset(preset) {
            this.value = preset;
            this.open = false;
            this.showAll = false;
            this.activeIndex = -1;
        },
        move(delta) {
            if (!this.open) { this.openAll(); return; }
            const len = this.filteredPresets.length;
            if (len === 0) return;
            this.activeIndex = (this.activeIndex + delta + len) % len;
        },
        commitActive() {
            if (this.open && this.activeIndex >= 0 && this.activeIndex < this.filteredPresets.length) {
                this.selectPreset(this.filteredPresets[this.activeIndex]);
            }
        },
    }"
    x-effect="if (open) positionMenu()"
>
    @if ($hint)
        <span class="sr-only">{{ $hint }}</span>
    @endif

    <flux:field>
        @if ($label)
            <flux:label :for="$inputId">
                {{ $label }}@if ($required)<span class="ms-0.5 text-rose-500" aria-hidden="true">*</span>@endif
            </flux:label>
        @endif

        <div class="grc-combobox">
            <div class="grc-combobox__control">
                <input
                    x-ref="input"
                    id="{{ $inputId }}"
                    type="text"
                    role="combobox"
                    aria-autocomplete="list"
                    aria-controls="{{ $listboxId }}"
                    x-bind:aria-expanded="open ? 'true' : 'false'"
                    x-model="value"
                    x-on:focus="openAll()"
                    x-on:click="openAll()"
                    x-on:input="showAll = false; open = true; activeIndex = -1"
                    x-on:keydown.arrow-down.prevent="move(1)"
                    x-on:keydown.arrow-up.prevent="move(-1)"
                    x-on:keydown.enter.prevent="commitActive()"
                    placeholder="{{ $placeholder }}"
                    maxlength="{{ $maxlength }}"
                    autocomplete="off"
                    class="grc-combobox__input"
                />
                @if ($presetList !== [])
                    <button
                        type="button"
                        class="grc-combobox__toggle"
                        x-on:click="toggleMenu()"
                        aria-label="Toggle preset options"
                        tabindex="-1"
                    >
                        <svg
                            class="size-4 transition-transform duration-150"
                            x-bind:class="open ? 'rotate-180' : ''"
                            viewBox="0 0 20 20"
                            fill="currentColor"
                            aria-hidden="true"
                        >
                            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                        </svg>
                    </button>
                @endif
            </div>

            @if ($presetList !== [])
                <template x-teleport="body">
                    <div
                        id="{{ $listboxId }}"
                        role="listbox"
                        x-show="open"
                        x-cloak
                        x-transition.opacity.duration.100ms
                        x-bind:style="menuStyle"
                        x-bind:data-placement="menuPlacement"
                        class="grc-combobox__menu"
                    >
                        <div class="grc-menu-scroll">
                            <template x-for="(preset, index) in filteredPresets" :key="preset">
                                <button
                                    type="button"
                                    role="option"
                                    class="grc-combobox__option"
                                    x-bind:data-active="activeIndex === index ? 'true' : 'false'"
                                    x-bind:data-selected="(value ?? '') === preset ? 'true' : 'false'"
                                    x-bind:aria-selected="(value ?? '') === preset ? 'true' : 'false'"
                                    x-on:mouseenter="activeIndex = index"
                                    x-on:click="selectPreset(preset)"
                                >
                                    <span x-text="preset"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </template>
            @endif
        </div>

        @if (! $alpineTarget)
            <flux:error :name="$model" />
        @endif
    </flux:field>
</div>
