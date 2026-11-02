<footer {{ $attributes->merge(['class' => 'mt-8 w-full rounded-xl border border-zinc-300 bg-zinc-100/90 py-4 text-center dark:border-zinc-700 dark:!bg-[#353b44]']) }}>
    <p class="text-sm text-zinc-700 dark:text-white">
        &copy; {{ date('Y') }} |
        <a
            href="{{ route('home') }}"
            title="GRC e-Scholar"
            aria-label="GRC e-Scholar home"
            class="font-medium text-red-600 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300"
        >
            GRC
        </a>
        e-Scholar. All Rights Reserved.
    </p>

    <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-300">
        Scholarship Attendance &amp; Compliance System
    </p>
</footer>
