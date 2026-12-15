@props([
    'name',
    'title' => '',
    'maxWidth' => 'max-w-lg',
])

<div
    x-data="{ open: false }"
    x-on:open-modal.window="if ($event.detail === '{{ $name }}') open = true"
    x-on:close-modal.window="open = false"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
>
    <div
        x-show="open"
        x-transition.opacity.duration.200ms
        @click="open = false"
        class="fixed inset-0 bg-stone-900/45 backdrop-blur-[2px]"
    ></div>

    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95 translate-y-2"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="relative z-10 w-full {{ $maxWidth }} rounded-3xl bg-white border border-stone-200/90 shadow-2xl overflow-hidden"
    >
        @if ($title !== '')
            <div class="flex items-center justify-between px-6 py-4 border-b border-stone-100">
                <h3 class="text-base font-bold text-stone-900">{{ $title }}</h3>
                <button
                    type="button"
                    @click="open = false"
                    class="w-8 h-8 rounded-full flex items-center justify-center text-stone-400 hover:text-stone-700 hover:bg-stone-100 transition cursor-pointer"
                    aria-label="Tutup modal"
                >
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <path d="M18 6 6 18M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        @endif

        <div class="p-6 max-h-[82vh] overflow-y-auto">
            {{ $slot }}
        </div>
    </div>
</div>
