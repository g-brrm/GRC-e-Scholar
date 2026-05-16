<div
    x-data="{
        storageKey: 'theme-toggle-v2',
        x: window.innerWidth - 92,
        y: window.innerHeight / 2 - 24,
        isDark: false,
        dragging: false,
        moved: false,
        offsetX: 0,
        offsetY: 0,
        isMobileViewport() {
            return window.innerWidth < 640;
        },
        setMobileDockPosition() {
            this.x = window.innerWidth - 72;
            this.y = window.innerHeight - 116;
        },
        clamp() {
            this.x = Math.min(Math.max(12, this.x), window.innerWidth - 64);
            this.y = Math.min(Math.max(12, this.y), window.innerHeight - 64);
        },
        loadPosition() {
            if (this.isMobileViewport()) {
                this.setMobileDockPosition();
                this.clamp();
                return;
            }

            const saved = localStorage.getItem(this.storageKey);

            if (! saved) {
                this.clamp();
                return;
            }

            try {
                const parsed = JSON.parse(saved);
                this.x = Number(parsed.x);
                this.y = Number(parsed.y);
            } catch (e) {
                this.x = window.innerWidth - 92;
                this.y = window.innerHeight / 2 - 24;
            }

            this.clamp();
        },
        startDrag(event) {
            this.dragging = true;
            this.moved = false;
            this.offsetX = event.clientX - this.x;
            this.offsetY = event.clientY - this.y;
        },
        onDrag(event) {
            if (! this.dragging) {
                return;
            }

            this.x = event.clientX - this.offsetX;
            this.y = event.clientY - this.offsetY;
            this.moved = true;
            this.clamp();
        },
        endDrag() {
            if (! this.dragging) {
                return;
            }

            this.dragging = false;

            if (! this.isMobileViewport()) {
                localStorage.setItem(this.storageKey, JSON.stringify({ x: this.x, y: this.y }));
            }
        },
        syncThemeState() {
            const appearance = window.localStorage.getItem('flux.appearance') || 'system';

            if (appearance === 'dark') {
                this.isDark = true;
                return;
            }

            if (appearance === 'light') {
                this.isDark = false;
                return;
            }

            this.isDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        },
        toggleTheme() {
            const nextAppearance = this.isDark ? 'light' : 'dark';

            if (window.Flux && Object.prototype.hasOwnProperty.call(window.Flux, 'appearance')) {
                window.Flux.appearance = nextAppearance;
            }

            if (window.Flux && typeof window.Flux.applyAppearance === 'function') {
                window.Flux.applyAppearance(nextAppearance);
            } else {
                document.documentElement.classList.toggle('dark', nextAppearance === 'dark');
            }

            window.localStorage.setItem('flux.appearance', nextAppearance);
            this.syncThemeState();
        },
    }"
    x-init="
        loadPosition();
        syncThemeState();
        window.addEventListener('resize', () => {
            if (isMobileViewport()) {
                setMobileDockPosition();
            }

            clamp();
        });
        const observer = new MutationObserver(() => syncThemeState());
        observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => syncThemeState());
    "
    @pointermove.window="onDrag($event)"
    @pointerup.window="endDrag()"
    @pointercancel.window="endDrag()"
    class="fixed z-[9999]"
    :style="`left:${x}px; top:${y}px;`"
>
    <button
        type="button"
        @pointerdown.prevent="startDrag($event)"
        @click="if (!moved) { toggleTheme() }"
        class="flex size-12 appearance-none cursor-grab items-center justify-center rounded-full border p-0 outline-none transition-colors active:cursor-grabbing"
        :class="isDark
            ? 'border-zinc-700 bg-zinc-900 shadow-lg shadow-black/40'
            : 'border-zinc-200 bg-white shadow-md shadow-zinc-300/40'"
        title="Toggle theme"
    >
        <svg
            x-show="isDark"
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.9"
            stroke-linecap="round"
            stroke-linejoin="round"
            class="size-[18px] text-amber-400"
        >
            <circle cx="12" cy="12" r="3.6"></circle>
            <path d="M12 2.8v2.2M12 19v2.2M4.95 4.95l1.55 1.55M17.5 17.5l1.55 1.55M2.8 12H5M19 12h2.2M4.95 19.05l1.55-1.55M17.5 6.5l1.55-1.55"></path>
        </svg>
        <svg
            x-show="!isDark"
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
            class="size-[18px] text-sky-500"
        >
            <path d="M20.985 12.486a9 9 0 1 1-9.473-9.472c.405-.022.617.46.402.803a6 6 0 0 0 8.268 8.268c.344-.215.825-.004.803.401"></path>
        </svg>
    </button>
</div>
