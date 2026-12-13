@php
    $inputClass = 'w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500';
    $fileClass = 'w-full overflow-hidden rounded-lg border border-gray-300 text-sm text-gray-500 file:mr-4 file:cursor-pointer file:border-0 file:border-r file:border-gray-200 file:bg-gray-50 file:px-3.5 file:py-2.5 file:text-sm file:text-gray-700 hover:file:bg-gray-100';
    $labelClass = 'mb-1.5 block text-sm font-medium text-gray-700';
    $previewUrl = $template ? $template->temporaryUrl() : \App\Support\GreetingCard::url($old_template);
    $bgUrl = $background ? $background->temporaryUrl() : (! $remove_background ? \App\Support\GreetingCard::url($old_background) : null);
    $canManage = auth()->user()->can('greeting_card.manage');
@endphp
<div x-data x-init="$store.pageName = { name: 'Greeting Card', slug: 'greeting-card' }">
    {{-- Self-hosted fonts (php artisan greeting-card:fonts) so the preview matches the card --}}
    @foreach ($fonts as $font)
        <link rel="stylesheet" href="{{ \App\Support\GreetingCard::fontCssUrl($font) }}">
    @endforeach

    <form wire:submit.prevent="updateSetting" class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-6 py-5">
            <div>
                <h2 class="text-sm font-semibold text-gray-900">Greeting Card</h2>
                <p class="text-xs text-gray-400">The public card generator on the home page. Visitors add their photo and name, then download or share.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <label class="flex items-center gap-2 text-sm font-medium text-gray-800">
                    <input type="checkbox" wire:model="enabled" class="h-4 w-4 rounded border-gray-300">
                    Public page enabled
                </label>
                @can('greeting_card.view')
                    <a href="{{ route('admin.greeting-card.stats') }}" class="text-sm text-indigo-600 hover:underline">Visits &amp; downloads</a>
                @endcan
                <a href="{{ route('home') }}" target="_blank" class="text-sm text-indigo-600 hover:underline">View public page ↗</a>
                @if ($canManage)
                    <button type="submit" wire:loading.attr="disabled"
                        class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-60">
                        <span wire:loading.remove wire:target="updateSetting">Save</span>
                        <span wire:loading wire:target="updateSetting">Saving…</span>
                    </button>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 gap-8 px-6 py-6 lg:grid-cols-2">
            {{-- Settings --}}
            <div class="space-y-4">
                <div>
                    <label class="{{ $labelClass }}">Template PNG <span class="text-red-400">*</span></label>
                    <input wire:model="template" type="file" accept="image/png" class="{{ $fileClass }}">
                    <p class="mt-1 text-xs text-gray-500">
                        PNG with a <b>transparent area</b> where the visitor's photo should show (e.g. 1600×2000).
                        Wider templates are scaled down to {{ config('greeting_card.max_template_width') }}px on save so phones stay smooth.
                        @if ($template_width)
                            Current: {{ $template_width }}×{{ $template_height }}px
                        @endif
                    </p>
                    <div wire:loading wire:target="template" class="text-xs text-gray-500">Uploading…</div>
                    @error('template') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="{{ $labelClass }}">Background image <span class="text-gray-400">(optional)</span></label>
                    <input wire:model="background" type="file" accept="image/png,image/jpeg,image/webp" class="{{ $fileClass }}">
                    <p class="mt-1 text-xs text-gray-500">
                        Drawn <b>behind</b> the visitor's photo. It shows only where the photo is transparent
                        (a cut-out PNG) or doesn't cover the card. Same size as the template is best.
                    </p>
                    <div wire:loading wire:target="background" class="text-xs text-gray-500">Uploading…</div>
                    @error('background') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    @if ($bgUrl)
                        <div class="mt-2 flex items-center gap-3">
                            <img src="{{ $bgUrl }}" alt="Background" class="h-20 rounded border border-gray-200">
                            <button type="button" wire:click="removeBackground" class="text-sm text-red-600 hover:underline">Remove</button>
                        </div>
                    @elseif ($remove_background)
                        <p class="mt-1 text-xs text-orange-600">Background will be removed when you click Save.</p>
                    @endif
                </div>

                <div>
                    <label class="{{ $labelClass }}">Page title <span class="text-red-400">*</span></label>
                    <input type="text" wire:model="title" class="{{ $inputClass }}">
                    @error('title') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="{{ $labelClass }}">Page description</label>
                    <textarea wire:model="description" rows="3" class="{{ $inputClass }}"></textarea>
                    @error('description') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <div class="border-t border-gray-100 pt-4">
                    <h3 class="text-sm font-semibold text-gray-900">Name style</h3>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="{{ $labelClass }}">Font</label>
                        <select wire:model="font_family" class="{{ $inputClass }}">
                            @foreach ($fonts as $font)
                                <option value="{{ $font }}">{{ $font }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Weight</label>
                        <select wire:model="font_weight" class="{{ $inputClass }}">
                            <option value="400">Regular</option>
                            <option value="700">Bold</option>
                        </select>
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Default font size (px)</label>
                        <input type="number" wire:model="font_size" min="10" max="400" class="{{ $inputClass }}">
                        @error('font_size') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Color</label>
                        <input type="color" wire:model="name_color" class="h-11 w-full rounded-lg border border-gray-300 p-1">
                        @error('name_color') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="{{ $labelClass }}">Max name width (% of template width) — longer names shrink to fit</label>
                    <input type="number" wire:model="name_max_width" min="5" max="100" step="0.5" class="{{ $inputClass }}">
                    @error('name_max_width') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="{{ $labelClass }}">Name centre X (%)</label>
                        <input type="number" wire:model="name_x" min="0" max="100" step="0.01" class="{{ $inputClass }}">
                        @error('name_x') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Name centre Y (%)</label>
                        <input type="number" wire:model="name_y" min="0" max="100" step="0.01" class="{{ $inputClass }}">
                        @error('name_y') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div>
                    <label class="{{ $labelClass }}">Sample name (preview only)</label>
                    <input type="text" wire:model="sample_name" class="{{ $inputClass }}">
                </div>
            </div>

            {{-- Preview --}}
            <div>
                <p class="mb-2 text-sm text-gray-600"><b>Click on the template</b> where the name should be centred.</p>
                @if ($previewUrl)
                    <div class="relative mx-auto cursor-crosshair select-none overflow-hidden rounded-lg border border-gray-200 bg-[repeating-conic-gradient(#e5e7eb_0%_25%,#fff_0%_50%)] bg-[length:20px_20px]"
                        style="max-width: 460px; container-type: inline-size;"
                        x-data="{
                            place(e) {
                                const r = this.$el.getBoundingClientRect();
                                this.$wire.name_x = +((e.clientX - r.left) / r.width * 100).toFixed(2);
                                this.$wire.name_y = +((e.clientY - r.top) / r.height * 100).toFixed(2);
                            }
                        }"
                        @click="place($event)">
                        @if ($bgUrl)
                            <img src="{{ $bgUrl }}" alt="" class="absolute inset-0 h-full w-full object-cover" draggable="false">
                        @endif
                        <img src="{{ $previewUrl }}" alt="Template" class="relative block w-full" draggable="false">
                        <div class="pointer-events-none absolute whitespace-nowrap border border-dashed border-yellow-400 text-center leading-none"
                            :style="`left:${$wire.name_x}%; top:${$wire.name_y}%; width:${$wire.name_max_width}%;
                                transform:translate(-50%,-50%); color:${$wire.name_color};
                                font-family:'${$wire.font_family}', sans-serif; font-weight:${$wire.font_weight};
                                font-size:calc(${$wire.font_size} / ${$wire.template_width} * 100cqw);`"
                            x-text="$wire.sample_name"></div>
                        <div class="pointer-events-none absolute h-2 w-2 -translate-x-1/2 -translate-y-1/2 rounded-full bg-red-500"
                            :style="`left:${$wire.name_x}%; top:${$wire.name_y}%`"></div>
                    </div>
                    <p class="mt-2 text-center text-xs text-gray-500">Background (if any) → visitor photo → template. Checkered area = transparent. Yellow box = max name width.</p>
                @else
                    <div class="flex h-64 flex-col items-center justify-center gap-1 rounded-lg border border-dashed border-gray-300 p-4 text-center text-sm text-gray-500">
                        <span class="font-medium text-gray-700">No template uploaded</span>
                        <span>The public page shows a "coming soon" notice until a template PNG is uploaded.</span>
                    </div>
                @endif
            </div>
        </div>
    </form>
</div>
