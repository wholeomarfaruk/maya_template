<footer class="mt-10 bg-maya-navy text-white">
    <div class="mx-auto grid max-w-6xl gap-6 px-4 py-8 sm:grid-cols-2 lg:grid-cols-4">
        <div class="sm:col-span-2 lg:col-span-1">
            <div class="inline-block rounded-lg bg-white p-2">
                <img src="{{ $logoUrl }}" alt="{{ $org['name'] }}" class="h-12 w-auto">
            </div>
            <p class="mt-3 text-sm text-white/80">{{ $event['name_bn'] }}</p>
            <p class="text-xs uppercase tracking-wider text-maya-cyan">{{ $event['name_en'] }}</p>
        </div>

        <div class="flex gap-3">
            <i class="bx bx-calendar-event mt-0.5 text-2xl text-maya-orange"></i>
            <div>
                <div class="text-xs uppercase tracking-wider text-white/60">তারিখ</div>
                <div class="font-semibold">{{ $event['date'] }}</div>
            </div>
        </div>

        <div class="flex gap-3">
            <i class="bx bx-map mt-0.5 text-2xl text-maya-orange"></i>
            <div>
                <div class="text-xs uppercase tracking-wider text-white/60">স্থান</div>
                <div class="font-semibold">{{ $event['venue'] }}</div>
                <div class="text-sm text-white/80">{{ $event['address'] }}</div>
            </div>
        </div>

        <div class="flex gap-3">
            <i class="bx bx-phone-call mt-0.5 text-2xl text-maya-orange"></i>
            <div>
                <div class="text-xs uppercase tracking-wider text-white/60">যোগাযোগ</div>
                <a href="tel:{{ $org['phone'] }}" class="font-semibold hover:text-maya-cyan">{{ $org['phone'] }}</a>
                <div class="mt-1 text-sm text-white/80">আয়োজক: <span class="font-semibold text-white">{{ $org['name'] }}</span></div>
            </div>
        </div>
    </div>

    <div class="border-t border-white/10">
        <div class="mx-auto max-w-6xl px-4 py-4 text-center text-xs text-white/60">
            © {{ date('Y') }} {{ $org['name'] }} ({{ $org['full_name'] }}). All rights reserved.
        </div>
    </div>
</footer>
