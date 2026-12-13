<header class="sticky top-0 z-30 border-b-4 border-maya-orange bg-white/95 shadow-sm backdrop-blur">
    <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-3 px-4 sm:h-20">
        <a href="{{ route('home') }}" class="flex shrink-0 items-center" aria-label="{{ $org['name'] }}">
            <img src="{{ $logoUrl }}" alt="{{ $org['name'] }} — {{ $org['full_name'] }}" class="h-10 w-auto sm:h-14">
        </a>

        <div class="hidden min-w-0 flex-1 text-center md:block">
            <div class="truncate text-lg font-bold leading-tight text-maya-navy">{{ $event['name_bn'] }}</div>
            <div class="truncate text-xs font-semibold uppercase tracking-wider text-maya-orange">
                {{ $event['tagline'] }} · {{ $event['date'] }}
            </div>
        </div>

        <a href="tel:{{ $org['phone'] }}"
            class="inline-flex shrink-0 items-center gap-2 rounded-full bg-maya-orange px-3 py-2 text-sm font-semibold text-white shadow transition hover:bg-maya-orange-dark sm:px-4">
            <i class="bx bx-phone-call text-lg"></i>
            <span class="hidden sm:inline">{{ $org['phone'] }}</span>
            <span class="sm:hidden">কল করুন</span>
        </a>
    </div>
</header>
