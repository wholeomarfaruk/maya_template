@extends('layouts.website.app')

@section('meta_title', $card['title'])
@section('meta_description', $card['description'])
@if ($card['template_url'])
    @section('meta_og_image', $card['template_url'])
@endif

@php
    $W = (int) $card['template_width'];
    $H = (int) $card['template_height'];
    $jsConfig = [
        'templateUrl' => $card['template_url'],
        'backgroundUrl' => $card['background_url'],
        'width' => $W,
        'height' => $H,
        'nameX' => (float) $card['name_x'],
        'nameY' => (float) $card['name_y'],
        'nameMaxWidth' => (float) $card['name_max_width'],
        'fontFamily' => $card['font_family'],
        'fontWeight' => $card['font_weight'],
        'color' => $card['name_color'],
        // Download counter for the admin stats page
        'trackUrl' => route('greeting.card.downloaded'),
        // Temporary card upload for social app browsers
        'fileUrl' => route('greeting.card.file.store'),
        // Download/share file name, without extension
        'fileName' => config('greeting_card.download_name'),
        'csrf' => csrf_token(),
    ];
    $defaultSize = (int) $card['font_size'];
    $btnGhost = 'inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 transition hover:border-maya-navy hover:text-maya-navy';
@endphp

@push('styles')
    @foreach ($card['font_css'] as $fontCss)
        <link rel="stylesheet" href="{{ $fontCss }}">
    @endforeach
    <style>
        /* width/height auto + both max limits keeps the card's aspect ratio while fitting the screen */
        #gcCanvas { width: auto; height: auto; max-width: 100%; max-height: 75vh; display: block; margin: 0 auto; cursor: pointer; }
        /* Only capture touches once there is a photo to move, so the page still scrolls before that */
        #gcCanvas.has-photo { touch-action: none; cursor: grab; }
        #gcCanvas.is-dragging { cursor: grabbing; }
        #gcResultImg { max-height: 70vh; }
        @media (max-width: 1023.98px) {
            /* Phones/tablets: keep the card short enough that the sliders stay in reach */
            #gcCanvas { max-height: 60vh; }
        }
        .gc-drop.is-over { border-color: var(--color-maya-orange); background: #fff7ed; }
        .gc-controls[aria-disabled="true"] { opacity: .5; pointer-events: none; }
    </style>
@endpush

@section('content')
    {{-- Hero --}}
    <section class="relative overflow-hidden bg-gradient-to-br from-maya-navy via-maya-navy-dark to-[#1b4f9c] text-white">
        <div class="pointer-events-none absolute -right-24 -top-24 h-72 w-72 rounded-full border-[18px] border-maya-orange/80"></div>
        <div class="relative mx-auto max-w-6xl px-4 py-8 sm:py-10">
            <span class="inline-flex items-center gap-1 rounded-full bg-maya-orange px-3 py-1 text-xs font-bold">
                <i class="bx bx-run text-base"></i> {{ config('greeting_card.event.tagline') }}
            </span>
            <h1 class="mt-3 text-2xl font-bold leading-snug sm:text-4xl">{{ $card['title'] }}</h1>
            @if ($card['description'])
                <p class="mt-2 max-w-2xl text-sm text-white/85 sm:text-base">{{ $card['description'] }}</p>
            @endif
            <div class="mt-4 flex flex-wrap gap-x-5 gap-y-1 text-sm text-maya-sky">
                <span><i class="bx bx-calendar-event"></i> {{ config('greeting_card.event.date') }}</span>
                <span><i class="bx bx-map"></i> {{ config('greeting_card.event.venue') }}, {{ config('greeting_card.event.address') }}</span>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-6">
        @if (! $card['template_url'])
            <div class="rounded-2xl border border-orange-200 bg-orange-50 p-6 text-center text-orange-800">
                <i class="bx bx-image-alt text-4xl"></i>
                <p class="mt-2 font-semibold">কার্ডের টেমপ্লেট এখনও যোগ করা হয়নি। কিছুক্ষণ পর আবার চেষ্টা করুন।</p>
            </div>
        @else
            {{-- Shown by JS inside Facebook/Messenger/other social app browsers --}}
            <div id="gcInAppNotice" class="mb-4 hidden rounded-xl border border-sky-200 bg-sky-50 p-3 text-sm text-sky-900">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="flex-1">
                        <i class="bx bx-info-circle"></i>
                        আপনি ফেসবুক/মেসেঞ্জার অ্যাপের ভেতর থেকে পেজটি খুলেছেন। সহজে ডাউনলোডের জন্য পেজটি
                        <b id="gcInAppBrowserName">ব্রাউজারে</b> খুলুন।
                        <span id="gcIosTip" class="hidden">উপরের <b>•••</b> মেনু থেকে <b>Open in browser / Safari</b> চাপুন।</span>
                    </span>
                    <a id="gcOpenChrome" href="#"
                        class="hidden rounded-lg bg-maya-navy px-3 py-1.5 text-sm font-semibold text-white">
                        <i class="bx bxl-chrome"></i> Chrome-এ খুলুন
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
                {{-- Preview --}}
                <div class="lg:order-2 lg:col-span-7">
                    <div class="rounded-2xl border border-slate-200 bg-white p-3 shadow-sm sm:p-4">
                        <canvas id="gcCanvas" width="{{ $W }}" height="{{ $H }}"
                            class="rounded-lg bg-slate-100 shadow-lg" aria-label="শুভেচ্ছা কার্ডের প্রিভিউ"></canvas>
                        <p class="mt-2 text-center text-xs text-slate-500">প্রিভিউ — ডাউনলোডের ছবি {{ $W }}×{{ $H }} পিক্সেল</p>
                    </div>
                </div>

                {{-- Controls --}}
                <div class="lg:order-1 lg:col-span-5">
                    <div class="space-y-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                        {{-- 1. Photo --}}
                        <div>
                            <div class="mb-2 flex items-center gap-2 font-semibold text-maya-navy">
                                <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-maya-orange text-sm text-white">১</span>
                                আপনার ছবি
                            </div>
                            <label id="gcDrop" for="gcFile"
                                class="gc-drop block cursor-pointer rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 p-5 text-center transition hover:border-maya-orange hover:bg-orange-50">
                                <i class="bx bx-cloud-upload text-4xl text-maya-orange"></i>
                                <div class="mt-1 font-semibold" id="gcDropText">ছবি নির্বাচন করুন বা এখানে টেনে আনুন</div>
                                <small class="text-slate-500" id="gcPrivacyNote">আপনার ছবি কোথাও আপলোড হয় না</small>
                            </label>
                            <input type="file" id="gcFile" accept="image/*" class="hidden">
                        </div>

                        <div class="gc-controls" id="gcPhotoControls" aria-disabled="true">
                            <div class="mb-1 flex justify-between text-sm font-semibold text-maya-navy">
                                <span><i class="bx bx-zoom-in"></i> ছবি জুম</span>
                                <span class="font-medium tabular-nums text-slate-500" id="gcZoomVal">100%</span>
                            </div>
                            <input type="range" class="w-full accent-maya-orange" id="gcZoom" min="0.3" max="4" step="0.01" value="1">
                            <div class="mt-2 flex gap-2">
                                <button type="button" class="{{ $btnGhost }}" id="gcRotate"><i class="bx bx-rotate-right"></i> ঘোরান</button>
                                <button type="button" class="{{ $btnGhost }}" id="gcReset"><i class="bx bx-reset"></i> রিসেট</button>
                            </div>
                            <p class="mt-2 text-xs text-slate-500">
                                <i class="bx bx-move"></i> কার্ডের উপর ছবি টেনে সরিয়ে ফ্রেমে নিখুঁতভাবে বসান। মাউস হুইল বা দুই আঙুল দিয়েও জুম করা যায়।
                            </p>
                        </div>

                        <hr class="border-slate-200">

                        {{-- 2. Name --}}
                        <div>
                            <label for="gcName" class="mb-2 flex items-center gap-2 font-semibold text-maya-navy">
                                <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-maya-orange text-sm text-white">২</span>
                                আপনার নাম
                            </label>
                            <input type="text" id="gcName" maxlength="60" placeholder="আপনার নাম লিখুন" autocomplete="name"
                                class="w-full rounded-xl border border-slate-300 px-4 py-3 text-lg outline-none transition focus:border-maya-orange focus:ring-4 focus:ring-maya-orange/15">
                        </div>
                        <div>
                            <div class="mb-1 flex justify-between text-sm font-semibold text-maya-navy">
                                <span><i class="bx bx-font-size"></i> নামের ফন্ট সাইজ</span>
                                <span class="font-medium tabular-nums text-slate-500" id="gcFontVal">{{ $defaultSize }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" class="{{ $btnGhost }}" data-font-step="-2" aria-label="ছোট করুন">A-</button>
                                <input type="range" class="w-full flex-1 accent-maya-orange" id="gcFont"
                                    min="{{ max(10, (int) round($defaultSize * 0.4)) }}"
                                    max="{{ (int) round($defaultSize * 2) }}" step="1" value="{{ $defaultSize }}">
                                <button type="button" class="{{ $btnGhost }}" data-font-step="2" aria-label="বড় করুন">A+</button>
                            </div>
                            <p class="mt-1 hidden text-xs text-slate-500" id="gcFitNote">নামটি বড় হওয়ায় ফ্রেমে আঁটাতে ছোট করা হয়েছে।</p>
                        </div>

                        <hr class="border-slate-200">

                        <div class="grid gap-2">
                            <button type="button" id="gcDownload" disabled
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-maya-orange px-4 py-3 text-lg font-bold text-white shadow transition hover:bg-maya-orange-dark disabled:cursor-not-allowed disabled:opacity-50">
                                <i class="bx bx-download text-xl"></i> ডাউনলোড করুন
                            </button>
                            {{-- Shown by JS only where the browser can share image files --}}
                            <button type="button" id="gcShare" disabled
                                class="hidden items-center justify-center gap-2 rounded-xl border-2 border-maya-navy px-4 py-3 text-lg font-bold text-maya-navy transition hover:bg-maya-navy hover:text-white disabled:cursor-not-allowed disabled:opacity-50">
                                <i class="bx bx-share-alt text-xl"></i> শেয়ার করুন
                            </button>
                        </div>
                        <p class="hidden text-sm text-red-600" id="gcError"></p>

                        {{-- Social app browsers (Facebook/Messenger…): the download is handed to the phone's
                             browser; these are the fallbacks if the app blocks that --}}
                        <div id="gcResult" class="hidden text-center">
                            <div class="mb-2 rounded-lg border border-amber-200 bg-amber-50 p-2 text-sm text-amber-900" id="gcResultMsg"></div>
                            <div class="mb-2 grid gap-2">
                                <a id="gcResultOpen" href="#"
                                    class="hidden rounded-xl bg-maya-orange px-4 py-2.5 font-semibold text-white">
                                    <i class="bx bx-link-external"></i> ব্রাউজারে খুলে ডাউনলোড করুন
                                </a>
                                <a id="gcResultDownload" href="#" download="{{ config('greeting_card.download_name') }}.jpg"
                                    class="hidden rounded-xl border border-slate-300 px-4 py-2.5 font-semibold text-slate-700">
                                    <i class="bx bx-download"></i> এখানেই ডাউনলোডের চেষ্টা করুন
                                </a>
                            </div>
                            <img id="gcResultImg" class="mx-auto rounded-lg border border-slate-200" alt="আপনার শুভেচ্ছা কার্ড">
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </section>
@endsection

@if ($card['template_url'])
    @push('scripts')
        <script>
            (function () {
                const CFG = @json($jsConfig);
                const W = CFG.width, H = CFG.height;
                const FONT = `"${CFG.fontFamily}", "Noto Sans Bengali", sans-serif`;

                const canvas = document.getElementById('gcCanvas');
                const ctx = canvas.getContext('2d');
                const $ = (id) => document.getElementById(id);
                const show = (el, on = true) => el.classList.toggle('hidden', !on);
                const fileInput = $('gcFile'), drop = $('gcDrop'), zoomEl = $('gcZoom'), fontEl = $('gcFont'),
                    nameEl = $('gcName'), dlBtn = $('gcDownload'), shareBtn = $('gcShare');

                const state = { img: null, zoom: 1, x: 0, y: 0, rot: 0 };
                let frame = null, bg = null, objectUrl = null;

                function loadImage(src) {
                    return new Promise((resolve) => {
                        const im = new Image();
                        im.onload = () => resolve(im);
                        im.onerror = () => resolve(null);
                        im.src = src;
                    });
                }

                // ---------- Drawing: background → photo → template → name ----------
                function baseScale() {
                    const im = state.img;
                    const sideways = state.rot % 180 !== 0;
                    const iw = sideways ? im.naturalHeight : im.naturalWidth;
                    const ih = sideways ? im.naturalWidth : im.naturalHeight;
                    return Math.max(W / iw, H / ih); // "cover" fit at zoom = 1
                }

                // Background layer: "cover"-fit behind the photo. Visible where the photo is
                // transparent (cut-out PNG) or doesn't reach (zoomed out / moved).
                function drawBackground() {
                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(0, 0, W, H);
                    if (!bg) return false;
                    const s = Math.max(W / bg.naturalWidth, H / bg.naturalHeight);
                    const bw = bg.naturalWidth * s, bh = bg.naturalHeight * s;
                    ctx.drawImage(bg, (W - bw) / 2, (H - bh) / 2, bw, bh);
                    return true;
                }

                function drawPhoto() {
                    const hasBg = drawBackground();
                    if (!state.img) {
                        if (!hasBg) {
                            ctx.fillStyle = '#e9edf3';
                            ctx.fillRect(0, 0, W, H);
                        }
                        // Hint text, outlined in white so it stays readable over a background image
                        ctx.save();
                        ctx.textAlign = 'center';
                        ctx.textBaseline = 'middle';
                        ctx.font = `700 ${Math.round(W * 0.05)}px "Noto Sans Bengali", sans-serif`;
                        ctx.lineJoin = 'round';
                        ctx.lineWidth = Math.round(W * 0.012);
                        ctx.strokeStyle = 'rgba(255,255,255,.9)';
                        ctx.strokeText('এখানে ক্লিক করে ছবি দিন', W / 2, H * 0.3);
                        ctx.fillStyle = '#0f3169';
                        ctx.fillText('এখানে ক্লিক করে ছবি দিন', W / 2, H * 0.3);
                        ctx.restore();
                        return;
                    }
                    const s = baseScale() * state.zoom;
                    ctx.save();
                    ctx.translate(W / 2 + state.x, H / 2 + state.y);
                    ctx.rotate(state.rot * Math.PI / 180);
                    ctx.scale(s, s);
                    ctx.drawImage(state.img, -state.img.naturalWidth / 2, -state.img.naturalHeight / 2);
                    ctx.restore();
                }

                function drawFrame() {
                    if (frame) ctx.drawImage(frame, 0, 0, W, H);
                }

                function drawName() {
                    const name = nameEl.value.trim();
                    show($('gcFitNote'), false);
                    if (!name) return;
                    let size = +fontEl.value;
                    const maxW = W * CFG.nameMaxWidth / 100;
                    ctx.save();
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';
                    ctx.font = `${CFG.fontWeight} ${size}px ${FONT}`;
                    const w = ctx.measureText(name).width;
                    if (w > maxW) { // shrink long names so they stay inside the name box
                        size = Math.max(8, Math.floor(size * maxW / w));
                        ctx.font = `${CFG.fontWeight} ${size}px ${FONT}`;
                        show($('gcFitNote'));
                    }
                    ctx.fillStyle = CFG.color;
                    ctx.fillText(name, W * CFG.nameX / 100, H * CFG.nameY / 100);
                    ctx.restore();
                }

                function drawAll() {
                    ctx.clearRect(0, 0, W, H);
                    drawPhoto();
                    drawFrame();
                    drawName();
                }

                let raf = 0;
                let renderVersion = 0; // bumps on every change; the share cache uses it to know the card is stale
                function render() {
                    renderVersion++;
                    if (raf) return;
                    raf = requestAnimationFrame(() => {
                        raf = 0;
                        drawAll();
                        $('gcZoomVal').textContent = Math.round(state.zoom * 100) + '%';
                        $('gcFontVal').textContent = fontEl.value;
                    });
                }

                // ---------- Photo loading ----------
                function showError(msg) {
                    const err = $('gcError');
                    err.textContent = msg;
                    show(err, !!msg);
                }

                async function setFile(file) {
                    showError('');
                    if (!file || !file.type.startsWith('image/')) {
                        showError('অনুগ্রহ করে একটি ছবি নির্বাচন করুন।');
                        return;
                    }
                    const url = URL.createObjectURL(file);
                    const im = await loadImage(url);
                    if (!im) {
                        URL.revokeObjectURL(url);
                        showError('ছবিটি খোলা যায়নি, অন্য একটি ছবি চেষ্টা করুন।');
                        return;
                    }
                    if (objectUrl) URL.revokeObjectURL(objectUrl);
                    objectUrl = url;
                    state.img = im;
                    resetPhoto();
                    $('gcDropText').textContent = 'অন্য ছবি নির্বাচন করুন';
                    $('gcPhotoControls').setAttribute('aria-disabled', 'false');
                    dlBtn.disabled = false;
                    shareBtn.disabled = false;
                    canvas.classList.add('has-photo');
                }

                function resetPhoto() {
                    state.zoom = 1; state.x = 0; state.y = 0; state.rot = 0;
                    zoomEl.value = 1;
                    render();
                }

                // Zoom, keeping canvas point (cx, cy) fixed (defaults to the centre).
                function setZoom(z, cx = W / 2, cy = H / 2) {
                    z = Math.min(+zoomEl.max, Math.max(+zoomEl.min, z));
                    const k = z / state.zoom;
                    state.x = (cx - W / 2) - ((cx - W / 2) - state.x) * k;
                    state.y = (cy - H / 2) - ((cy - H / 2) - state.y) * k;
                    state.zoom = z;
                    zoomEl.value = z;
                    render();
                }

                fileInput.addEventListener('change', (e) => { setFile(e.target.files[0]); fileInput.value = ''; });
                ['dragenter', 'dragover'].forEach((t) => drop.addEventListener(t, (e) => { e.preventDefault(); drop.classList.add('is-over'); }));
                ['dragleave', 'drop'].forEach((t) => drop.addEventListener(t, (e) => { e.preventDefault(); drop.classList.remove('is-over'); }));
                drop.addEventListener('drop', (e) => setFile(e.dataTransfer.files[0]));

                zoomEl.addEventListener('input', () => setZoom(+zoomEl.value));
                $('gcRotate').addEventListener('click', () => { state.rot = (state.rot + 90) % 360; render(); });
                $('gcReset').addEventListener('click', resetPhoto);

                // The fonts are split into unicode-range subsets, so ask for the glyphs
                // actually used — otherwise the canvas may draw with a fallback font.
                function loadNameFont() {
                    if (!document.fonts) return Promise.resolve();
                    const text = (nameEl.value.trim() || '') + 'অআকখ Abc';
                    return document.fonts.load(`${CFG.fontWeight} 40px ${FONT}`, text).catch(() => {});
                }

                // ---------- Name controls ----------
                nameEl.addEventListener('input', () => { render(); loadNameFont().then(render); });
                fontEl.addEventListener('input', render);
                document.querySelectorAll('[data-font-step]').forEach((b) => b.addEventListener('click', () => {
                    fontEl.value = Math.min(+fontEl.max, Math.max(+fontEl.min, +fontEl.value + +b.dataset.fontStep));
                    render();
                }));

                // ---------- Drag / pinch / wheel on the canvas ----------
                const pointers = new Map();
                let pinchStart = null;

                function toCanvas(e) {
                    const r = canvas.getBoundingClientRect();
                    return { x: (e.clientX - r.left) * (W / r.width), y: (e.clientY - r.top) * (H / r.height) };
                }

                // Tap the empty card to pick a photo. Uses "click" (not pointerdown) so that
                // swiping over the card on a phone scrolls the page instead of opening the picker.
                canvas.addEventListener('click', () => { if (!state.img) fileInput.click(); });

                canvas.addEventListener('pointerdown', (e) => {
                    if (!state.img) return;
                    canvas.setPointerCapture(e.pointerId);
                    pointers.set(e.pointerId, toCanvas(e));
                    canvas.classList.add('is-dragging');
                    if (pointers.size === 2) {
                        const [a, b] = [...pointers.values()];
                        pinchStart = { dist: Math.hypot(a.x - b.x, a.y - b.y), zoom: state.zoom };
                    }
                });

                canvas.addEventListener('pointermove', (e) => {
                    if (!pointers.has(e.pointerId)) return;
                    const prev = pointers.get(e.pointerId);
                    const cur = toCanvas(e);
                    pointers.set(e.pointerId, cur);
                    if (pointers.size === 1) {
                        state.x += cur.x - prev.x;
                        state.y += cur.y - prev.y;
                        render();
                    } else if (pointers.size === 2 && pinchStart) {
                        const [a, b] = [...pointers.values()];
                        const dist = Math.hypot(a.x - b.x, a.y - b.y);
                        setZoom(pinchStart.zoom * (dist / pinchStart.dist), (a.x + b.x) / 2, (a.y + b.y) / 2);
                    }
                });

                function endPointer(e) {
                    pointers.delete(e.pointerId);
                    if (pointers.size < 2) pinchStart = null;
                    if (pointers.size === 0) canvas.classList.remove('is-dragging');
                }
                canvas.addEventListener('pointerup', endPointer);
                canvas.addEventListener('pointercancel', endPointer);

                canvas.addEventListener('wheel', (e) => {
                    if (!state.img) return;
                    e.preventDefault();
                    const p = toCanvas(e);
                    setZoom(state.zoom * (e.deltaY < 0 ? 1.06 : 1 / 1.06), p.x, p.y);
                }, { passive: false });

                // ---------- Download & share ----------
                // Social app browsers (Facebook, Messenger, Instagram, TikTok…) ignore <a download>
                // and can't save blob: images. Keep in sync with GreetingCardEvent::isInAppBrowser().
                const UA = navigator.userAgent;
                const IS_ANDROID = /Android/i.test(UA);
                const IS_IOS = /iPhone|iPad|iPod/i.test(UA);
                // Big social apps whose browsers are known to hand intent:// / x-safari links to the OS.
                const KNOWN_SOCIAL_APP = /FBAN|FBAV|FB_IAB|FBIOS|Messenger|Instagram|Line\/|Twitter|LinkedInApp|musical_ly|BytedanceWebview|Snapchat|Pinterest/i.test(UA);
                const IN_APP_BROWSER = KNOWN_SOCIAL_APP
                    || (IS_ANDROID && UA.includes('; wv)'))
                    || (IS_IOS && !UA.includes('Safari/'));
                const SHARE_SUPPORTED = (() => {
                    try {
                        return !!(navigator.canShare && navigator.canShare({ files: [new File(['x'], 'x.png', { type: 'image/png' })] }));
                    } catch (e) { return false; }
                })();
                let resultUrl = null;

                /**
                 * URL that asks a social app's browser to open `url` in the phone's real browser.
                 * Android: intent:// to Chrome, falling back to the URL itself (works in most app browsers).
                 * iOS: x-safari-https:// (some Facebook/Instagram versions block it, so callers keep a fallback).
                 */
                function externalBrowserUrl(url) {
                    const u = new URL(url, location.href);
                    if (IS_ANDROID) {
                        return `intent://${u.host}${u.pathname}${u.search}#Intent;scheme=${u.protocol.replace(':', '')};`
                            + `package=com.android.chrome;S.browser_fallback_url=${encodeURIComponent(u.href)};end`;
                    }
                    return IS_IOS ? 'x-safari-' + u.href : u.href;
                }

                // Tell in-app users up front that a real browser works best (before they make the card).
                if (IN_APP_BROWSER) {
                    show($('gcInAppNotice'));
                    $('gcPrivacyNote').textContent = 'অ্যাপে ডাউনলোডের জন্য তৈরি কার্ডটি ১ ঘণ্টা সার্ভারে থাকে, তারপর মুছে যায়';
                    const open = $('gcOpenChrome');
                    if (IS_ANDROID) {
                        open.href = externalBrowserUrl(location.href);
                        show(open);
                        $('gcInAppBrowserName').textContent = 'Chrome-এ';
                    } else if (IS_IOS) {
                        open.href = externalBrowserUrl(location.href);
                        open.innerHTML = '<i class="bx bx-compass"></i> Safari-তে খুলুন';
                        show(open);
                        show($('gcIosTip'));
                        $('gcInAppBrowserName').textContent = 'Safari-তে';
                    }
                }
                if (SHARE_SUPPORTED) {
                    shareBtn.classList.remove('hidden');
                    shareBtn.classList.add('inline-flex');
                }

                // Admin stats: 'download' or 'share'. Fire-and-forget: never blocks or breaks the user's action.
                function trackEvent(type) {
                    try {
                        fetch(CFG.trackUrl, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': CFG.csrf, 'Accept': 'application/json' },
                            credentials: 'same-origin',
                            keepalive: true,
                            body: new URLSearchParams({ type }),
                        }).catch(() => {});
                    } catch (e) { /* ignore */ }
                }

                // Draw synchronously (with the name font loaded) so an export never misses a pending frame.
                async function renderNow() {
                    await loadNameFont();
                    if (raf) { cancelAnimationFrame(raf); raf = 0; }
                    drawAll();
                }

                // null if the canvas can't be exported (e.g. template served from another domain without CORS)
                function cardBlob(type, quality) {
                    return new Promise((resolve) => {
                        try { canvas.toBlob(resolve, type, quality); } catch (e) { resolve(null); }
                    });
                }

                const fail = () => showError('কার্ড তৈরি করা যায়নি, পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।');

                // ---- Normal browser: save the PNG directly ----
                async function directDownload() {
                    await renderNow();
                    const blob = await cardBlob('image/png');
                    if (!blob) return fail();
                    trackEvent('download');
                    const a = document.createElement('a');
                    a.href = URL.createObjectURL(blob);
                    a.download = `${CFG.fileName}.png`;
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                    setTimeout(() => URL.revokeObjectURL(a.href), 2000);
                }

                // ---- Social app browser: upload, then hand the download to the phone's real browser ----
                async function uploadCard(blob) {
                    const body = new FormData();
                    body.append('card', blob, 'card.jpg');
                    const res = await fetch(CFG.fileUrl, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': CFG.csrf, 'Accept': 'application/json' },
                        credentials: 'same-origin',
                        body,
                    });
                    if (!res.ok) throw new Error('upload ' + res.status);
                    return res.json(); // { page_url, view_url, download_url }
                }

                async function inAppDownload() {
                    const box = $('gcResult'), img = $('gcResultImg'), msg = $('gcResultMsg'),
                        dl = $('gcResultDownload'), openExt = $('gcResultOpen');
                    const setMsg = (html) => { msg.innerHTML = html; };

                    show(dl, false);
                    show(openExt, false);
                    setMsg('<i class="bx bx-loader-alt bx-spin"></i> কার্ড প্রস্তুত হচ্ছে…');
                    show(box);

                    await renderNow();
                    // JPEG keeps the upload small (≈0.5 MB vs 2–4 MB PNG) for server upload limits.
                    const blob = await cardBlob('image/jpeg', 0.92);
                    if (!blob) { show(box, false); return fail(); }

                    if (resultUrl) URL.revokeObjectURL(resultUrl);
                    resultUrl = URL.createObjectURL(blob);
                    img.src = resultUrl; // instant preview while uploading
                    box.scrollIntoView({ behavior: 'smooth', block: 'start' });

                    let data;
                    try {
                        data = await uploadCard(blob);
                    } catch (e) {
                        setMsg('কার্ডটি প্রস্তুত করা যায়নি। ইন্টারনেট সংযোগ দেখে আবার "ডাউনলোড করুন" চাপুন, '
                            + 'অথবা উপরের নির্দেশনা অনুযায়ী পেজটি ব্রাউজারে খুলুন।');
                        return;
                    }

                    trackEvent('download'); // counted only once the card is really available
                    img.src = data.view_url; // real URL: long-press "Save image" works
                    dl.href = data.download_url;
                    show(dl);
                    const ext = externalBrowserUrl(data.page_url);
                    openExt.href = ext;
                    show(openExt);

                    const manualMsg = 'নিচের <b>"ব্রাউজারে খুলে ডাউনলোড করুন"</b> চাপুন, '
                        + 'অথবা ছবির উপর <b>চেপে ধরে</b> <b>Download / Save image</b> চাপুন।'
                        + (IS_IOS ? ' iPhone-এ উপরের <b>•••</b> মেনু → <b>Open in external browser</b> চাপলেও হবে।' : '');

                    // Only auto-redirect in the big social apps: an unknown app's WebView may not understand
                    // intent:// and would replace this page with an error page (losing the card).
                    if (!KNOWN_SOCIAL_APP) {
                        setMsg('<i class="bx bx-check-circle"></i> কার্ড প্রস্তুত! ' + manualMsg);
                        return;
                    }

                    // Try to open the card page in the external browser automatically. If the app blocks it,
                    // this page stays visible, so after a moment show the manual options instead.
                    setMsg('<i class="bx bx-loader-alt bx-spin"></i> ডাউনলোডের জন্য ব্রাউজার খোলা হচ্ছে…');
                    let left = false;
                    const onVisibility = () => { if (document.hidden) left = true; };
                    document.addEventListener('visibilitychange', onVisibility);
                    window.location.href = ext;
                    await new Promise((resolve) => setTimeout(resolve, 1500));
                    document.removeEventListener('visibilitychange', onVisibility);
                    setMsg(left
                        ? '<i class="bx bx-check-circle"></i> কার্ডটি ব্রাউজারে খোলা হয়েছে, সেখান থেকে ডাউনলোড বা শেয়ার করুন। '
                            + 'কোনো সমস্যা হলে নিচের অপশনগুলো ব্যবহার করুন।'
                        : 'স্বয়ংক্রিয়ভাবে ব্রাউজার খোলা যায়নি। ' + manualMsg);
                }

                // ---- Share sheet (WhatsApp, Facebook, Save to Photos…) where supported ----
                // Preparing the file can outlast the tap's "user activation"; then the share is refused
                // with NotAllowedError, so the file is cached and a second tap shares instantly.
                let shareCache = null;
                async function shareCard() {
                    if (!shareCache || shareCache.version !== renderVersion) {
                        await renderNow();
                        const blob = await cardBlob('image/png');
                        if (!blob) return fail();
                        shareCache = {
                            version: renderVersion,
                            file: new File([blob], `${CFG.fileName}.png`, { type: 'image/png' }),
                        };
                    }
                    try {
                        await navigator.share({ files: [shareCache.file], title: document.title });
                        trackEvent('share');
                    } catch (e) {
                        if (e && e.name === 'NotAllowedError') {
                            showError('কার্ড প্রস্তুত হয়েছে, শেয়ার করতে আবার "শেয়ার করুন" চাপুন।');
                        } // AbortError = the user closed the share sheet
                    }
                }

                // One action at a time: repeated taps during an upload/redirect would start duplicates.
                let busy = false;
                async function runExclusive(action) {
                    if (busy) return;
                    busy = true;
                    dlBtn.disabled = shareBtn.disabled = true;
                    showError('');
                    try {
                        await action();
                    } catch (e) {
                        fail();
                    } finally {
                        busy = false;
                        dlBtn.disabled = shareBtn.disabled = !state.img;
                    }
                }
                dlBtn.addEventListener('click', () => runExclusive(IN_APP_BROWSER ? inAppDownload : directDownload));
                shareBtn.addEventListener('click', () => runExclusive(shareCard));

                // ---------- Init ----------
                render();
                Promise.all([
                    loadImage(CFG.templateUrl).then((im) => { frame = im; }),
                    CFG.backgroundUrl ? loadImage(CFG.backgroundUrl).then((im) => { bg = im; }) : null,
                    loadNameFont(),
                ]).then(render);
                if (document.fonts) document.fonts.ready.then(render);
            })();
        </script>
    @endpush
@endif
