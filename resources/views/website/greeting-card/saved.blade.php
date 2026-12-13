{{--
    "Your card" page. A social app's browser (Facebook/Messenger…) hands this page to the phone's
    real browser (Chrome/Safari), where download and share work. Standalone (no site layout / DB).
--}}
@php
    $org = config('greeting_card.organization');
    $btn = 'inline-flex items-center justify-center gap-2 rounded-xl px-4 py-3 text-lg font-bold transition';
@endphp
<!doctype html>
<html lang="bn">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>আপনার শুভেচ্ছা কার্ড | {{ $org['name'] }}</title>
    <link rel="stylesheet" href="{{ asset('fonts/greeting-card/hind-siliguri.css') }}">
    @vite(['resources/css/app.css'])
</head>

<body class="bg-slate-50 font-bangla text-slate-800">
    <main class="mx-auto max-w-lg p-4">
        <div class="mb-4 text-center">
            <a href="{{ url('/') }}" class="inline-block rounded-lg bg-white p-2 shadow-sm">
                <img class="h-12 w-auto" src="{{ asset($org['logo']) }}" alt="{{ $org['name'] }}">
            </a>
        </div>

        @if ($available)
            <h1 class="mb-3 text-center text-xl font-bold text-maya-navy">আপনার শুভেচ্ছা কার্ড তৈরি হয়েছে!</h1>

            <img class="mx-auto mb-3 block max-h-[62vh] w-full rounded-xl bg-white object-contain shadow-lg"
                src="{{ $viewUrl }}" alt="আপনার শুভেচ্ছা কার্ড">

            @if ($inApp)
                {{-- Still inside a social app (the browser hand-off fell back here) --}}
                <div class="mb-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                    <i class="bx bx-pointer"></i> ছবির উপর <b>চেপে ধরে রাখুন</b>, তারপর
                    <b>Download image / Save image</b> চাপুন।
                </div>
            @endif

            <div class="grid gap-2">
                <a id="gcDownload" class="{{ $btn }} bg-maya-orange text-white hover:bg-maya-orange-dark"
                    href="{{ $downloadUrl }}" download="{{ $fileName }}">
                    <i class="bx bx-download text-xl"></i> ডাউনলোড করুন
                </a>
                <button type="button" id="gcShare"
                    class="hidden items-center justify-center gap-2 rounded-xl px-4 py-3 text-lg font-bold transition border-2 border-maya-navy text-maya-navy hover:bg-maya-navy hover:text-white">
                    <i class="bx bx-share-alt text-xl"></i> শেয়ার করুন
                </button>
                <a class="py-2 text-center font-semibold text-maya-navy underline" href="{{ $cardPageUrl }}">নতুন কার্ড তৈরি করুন</a>
            </div>
            <p class="mt-2 text-center text-sm text-slate-500" id="gcAutoNote"></p>
            <p class="mt-2 text-center text-sm text-slate-500">এই কার্ডটি ১ ঘণ্টা পর সার্ভার থেকে মুছে যাবে।</p>
        @else
            <div class="mb-3 rounded-lg border border-sky-200 bg-sky-50 p-4 text-center text-sky-900">
                কার্ডটির মেয়াদ শেষ হয়ে গেছে (১ ঘণ্টা)। নতুন করে কার্ড তৈরি করুন।
            </div>
            <div class="grid">
                <a class="{{ $btn }} bg-maya-orange text-white hover:bg-maya-orange-dark" href="{{ $cardPageUrl }}">কার্ড তৈরি করুন</a>
            </div>
        @endif
    </main>

    @if ($available)
        @php
            $jsConfig = [
                'viewUrl' => $viewUrl,
                'downloadUrl' => $downloadUrl,
                'fileName' => $fileName,
                'trackUrl' => route('greeting.card.downloaded'),
                'inApp' => $inApp,
                'isAndroid' => $isAndroid,
            ];
        @endphp
        <script>
            (function () {
                const CFG = @json($jsConfig);
                const csrf = document.querySelector('meta[name="csrf-token"]').content;

                const dlLink = document.getElementById('gcDownload');
                const shareBtn = document.getElementById('gcShare');
                const note = document.getElementById('gcAutoNote');

                // The card is fetched once up front and used for both buttons:
                // - Download saves it from memory (blob + <a download>), so the browser never navigates
                //   away from this page — even if a CDN/proxy mishandles the server download URL.
                // - Share needs the file ready, because it must run straight from the user's tap.
                let file = null;
                const ready = fetch(CFG.viewUrl, { cache: 'no-store' })
                    .then((r) => r.ok ? r.blob() : null)
                    .then((blob) => {
                        if (!blob) return null;
                        file = new File([blob], CFG.fileName, { type: 'image/jpeg' });
                        if (navigator.canShare && navigator.canShare({ files: [file] })) {
                            shareBtn.classList.replace('hidden', 'inline-flex');
                        }
                        return file;
                    })
                    .catch(() => null);

                function saveFromMemory() {
                    if (!file) return false;
                    const a = document.createElement('a');
                    a.href = URL.createObjectURL(file);
                    a.download = CFG.fileName;
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                    setTimeout(() => URL.revokeObjectURL(a.href), 4000);
                    return true;
                }

                // In a real browser, save from memory; inside a social app (or before the file is loaded)
                // fall back to the link's server download URL.
                dlLink.addEventListener('click', (e) => {
                    if (!CFG.inApp && saveFromMemory()) e.preventDefault();
                });

                shareBtn.addEventListener('click', () => {
                    if (!file) return;
                    navigator.share({ files: [file], title: document.title })
                        .then(() => fetch(CFG.trackUrl, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                            body: new URLSearchParams({ type: 'share' }),
                            keepalive: true,
                        }).catch(() => {}))
                        .catch(() => {}); // AbortError = share sheet closed
                });

                // Opened in Chrome on Android from a social app: start the download right away (once).
                if (CFG.isAndroid && !CFG.inApp) {
                    let started = false;
                    try {
                        const key = 'gc-auto-dl:' + location.pathname;
                        started = sessionStorage.getItem(key) === '1';
                        sessionStorage.setItem(key, '1');
                    } catch (e) { /* storage blocked: still start once */ }
                    if (!started) {
                        ready.then(() => {
                            note.textContent = saveFromMemory()
                                ? 'ডাউনলোড শুরু হয়েছে। ফোনের Downloads / Gallery-তে দেখুন। না হলে "ডাউনলোড করুন" চাপুন।'
                                : 'কার্ড সেভ করতে "ডাউনলোড করুন" চাপুন।';
                        });
                    }
                }
            })();
        </script>
    @endif
</body>

</html>
