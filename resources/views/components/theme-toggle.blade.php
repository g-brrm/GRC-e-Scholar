<button
    type="button"
    x-data="{
        dragging: false,
        moved: false,
        hasSavedPosition: false,
        x: 0,
        y: 20,
        startX: 0,
        startY: 0,
        resizeHandler: null,
        storageKey: 'kiosk-toggle-pos-v2',
        init() {
            this.resizeHandler = () => {
                if (! this.hasSavedPosition) {
                    this.x = Math.max(16, window.innerWidth - (this.$el.offsetWidth || 44) - 20);
                }

                this.clampPosition();
            };
            window.addEventListener('resize', this.resizeHandler, { passive: true });

            try {
                const saved = localStorage.getItem(this.storageKey);
                const position = saved ? JSON.parse(saved) : null;

                if (position && Number.isFinite(Number(position.x)) && Number.isFinite(Number(position.y))) {
                    this.x = Number(position.x);
                    this.y = Number(position.y);
                    this.hasSavedPosition = true;
                }
            } catch (error) {
                try {
                    localStorage.removeItem(this.storageKey);
                } catch {}
            }

            this.$nextTick(() => {
                if (! this.hasSavedPosition) {
                    this.x = Math.max(20, window.innerWidth - this.$el.offsetWidth - 20);
                }

                this.clampPosition();
            });
        },
        destroy() {
            if (this.resizeHandler) {
                window.removeEventListener('resize', this.resizeHandler);
            }
        },
        clampPosition() {
            const width = this.$el.offsetWidth || 48;
            const height = this.$el.offsetHeight || 48;
            const maxX = Math.max(0, window.innerWidth - width);
            const maxY = Math.max(0, window.innerHeight - height);

            this.x = Math.max(0, Math.min(maxX, Number(this.x) || 0));
            this.y = Math.max(0, Math.min(maxY, Number(this.y) || 0));
        },
        savePosition() {
            this.clampPosition();
            localStorage.setItem(this.storageKey, JSON.stringify({ x: this.x, y: this.y }));
        },
        toggleTheme() {
            const themeStore = window.Alpine ? Alpine.store('kioskTheme') : null;
            themeStore?.toggle();
        },
        activate(event) {
            if (event.detail === 0 || ! this.moved) {
                this.toggleTheme();
            }

            this.moved = false;
        },
        pointerDown(event) {
            this.dragging = true;
            this.moved = false;
            this.startX = event.clientX - this.x;
            this.startY = event.clientY - this.y;
            this.$el.setPointerCapture?.(event.pointerId);
        },
        pointerMove(event) {
            if (! this.dragging) {
                return;
            }

            const nextX = event.clientX - this.startX;
            const nextY = event.clientY - this.startY;

            if (Math.abs(nextX - this.x) > 5 || Math.abs(nextY - this.y) > 5) {
                this.moved = true;
            }

            this.x = nextX;
            this.y = nextY;
            this.clampPosition();
        },
        pointerUp(event) {
            this.dragging = false;
            this.$el.releasePointerCapture?.(event.pointerId);
            if (this.moved) {
                this.hasSavedPosition = true;
                this.savePosition();
            }
        },
    }"
    x-init="init()"
    @pointerdown.prevent="pointerDown($event)"
    @pointermove="pointerMove($event)"
    @pointerup="pointerUp($event)"
    @pointercancel="pointerUp($event)"
    @click.prevent="activate($event)"
    :style="`left: ${x}px; top: ${y}px;`"
    class="kiosk-toggle-btn z-[9999] inline-flex size-11 cursor-grab items-center justify-center rounded-full border shadow-lg backdrop-blur-sm transition active:cursor-grabbing sm:size-12 fixed"
    :class="$store.kioskTheme.theme === 'dark' ? 'border-zinc-600 bg-zinc-800/90 text-zinc-200 shadow-black/30' : 'border-zinc-200 bg-white/90 text-zinc-700 shadow-zinc-900/10'"
    data-test="theme-toggle"
    aria-label="Toggle theme"
>
    <flux:icon name="sun" class="pointer-events-none size-5 sm:size-5.5" x-show="$store.kioskTheme.theme === 'dark'" x-cloak />
    <flux:icon name="moon" class="pointer-events-none size-5 sm:size-5.5" x-show="$store.kioskTheme.theme !== 'dark'" x-cloak />
</button>
