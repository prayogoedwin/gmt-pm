<x-filament-panels::page>
    @php
        $versions = $this->versions();
        $latest = $versions->first();
        $history = $versions->slice(1);
        $meta = function ($version): string {
            $parts = ['Code '.$version->version_code];

            if ($version->published_at) {
                $parts[] = $version->published_at->timezone(config('app.timezone'))->format('d M Y H:i');
            }

            if ($version->file_size) {
                $parts[] = number_format($version->file_size / 1048576, 1).' MB';
            }

            return implode(' · ', $parts);
        };
    @endphp

    @if ($latest === null)
        <div class="rounded-2xl border border-gray-200 bg-white px-6 py-10 text-sm text-gray-500 dark:border-white/10 dark:bg-gray-900 dark:text-gray-400">
            Belum ada versi yang dipublikasikan.
        </div>
    @else
        <div class="space-y-8">
            <section class="overflow-hidden rounded-2xl bg-[#111111] text-white">
                <div class="flex flex-col gap-8 p-6 sm:p-8 lg:flex-row lg:items-end lg:justify-between">
                    <div class="min-w-0 max-w-2xl">
                        <img
                            src="{{ asset('images/gmt-logo-white.png') }}"
                            alt="GMT"
                            class="h-10 w-auto sm:h-12"
                        >
                        <p class="mt-8 text-xs font-medium uppercase tracking-[0.18em] text-white/50">Versi terbaru</p>
                        <h2 class="mt-2 text-4xl font-semibold tracking-tight sm:text-5xl">{{ $latest->version }}</h2>
                        @if (filled($latest->changelog))
                            <p class="mt-4 max-w-xl whitespace-pre-line text-sm leading-6 text-white/75">{{ $latest->changelog }}</p>
                        @endif
                        <p class="mt-5 text-sm text-white/50">{{ $meta($latest) }}</p>
                    </div>
                    <div class="flex shrink-0 flex-col items-start gap-3">
                        <div class="flex flex-wrap items-center gap-3">
                        <a
                            href="{{ route('app-versions.download', $latest) }}"
                            class="inline-flex h-12 items-center gap-2 rounded-xl bg-white px-5 text-sm font-semibold text-[#111111] transition hover:bg-white/90"
                        >
                            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path d="M10.75 2.75a.75.75 0 0 0-1.5 0v8.19L6.53 8.22a.75.75 0 0 0-1.06 1.06l4 4a.75.75 0 0 0 1.06 0l4-4a.75.75 0 1 0-1.06-1.06l-2.72 2.72V2.75Z" />
                                <path d="M3.5 14.75a.75.75 0 0 0 0 1.5h13a.75.75 0 0 0 0-1.5h-13Z" />
                            </svg>
                            Unduh APK
                        </a>
                        @if ($this->canDelete())
                            <button
                                type="button"
                                wire:click="deleteVersion({{ $latest->id }})"
                                wire:confirm="Hapus versi {{ $latest->version }} beserta file APK-nya? Tindakan ini tidak bisa dibatalkan."
                                class="inline-flex h-12 items-center rounded-xl border border-white/20 px-4 text-sm font-medium text-white/80 transition hover:bg-white/10"
                            >
                                Hapus
                            </button>
                        @endif
                        </div>
                        <p class="max-w-[16rem] text-xs leading-5 text-white/45">Izinkan pemasangan dari browser saat Android menanyakannya.</p>
                    </div>
                </div>
            </section>

            @if ($history->isNotEmpty())
                <section>
                    <div class="mb-3 flex items-baseline justify-between">
                        <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Riwayat versi</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $history->count() }} versi sebelumnya</p>
                    </div>
                    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-white/10 dark:bg-gray-900">
                        @foreach ($history as $version)
                            <article class="flex flex-col gap-4 border-b border-gray-100 px-5 py-4 last:border-b-0 sm:flex-row sm:items-center sm:justify-between dark:border-white/10">
                                <div class="min-w-0">
                                    <div class="flex items-baseline gap-3">
                                        <h4 class="text-base font-semibold text-gray-950 dark:text-white">{{ $version->version }}</h4>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $meta($version) }}</p>
                                    </div>
                                    @if (filled($version->changelog))
                                        <p class="mt-1 line-clamp-2 whitespace-pre-line text-sm text-gray-600 dark:text-gray-300">{{ $version->changelog }}</p>
                                    @endif
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                <a
                                    href="{{ route('app-versions.download', $version) }}"
                                    class="inline-flex h-9 items-center gap-2 rounded-lg border border-gray-200 px-3 text-sm font-medium text-gray-950 transition hover:bg-gray-50 dark:border-white/15 dark:text-white dark:hover:bg-white/5"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path d="M10.75 2.75a.75.75 0 0 0-1.5 0v8.19L6.53 8.22a.75.75 0 0 0-1.06 1.06l4 4a.75.75 0 0 0 1.06 0l4-4a.75.75 0 1 0-1.06-1.06l-2.72 2.72V2.75Z" />
                                        <path d="M3.5 14.75a.75.75 0 0 0 0 1.5h13a.75.75 0 0 0 0-1.5h-13Z" />
                                    </svg>
                                    Unduh
                                </a>
                                @if ($this->canDelete())
                                    <button
                                        type="button"
                                        wire:click="deleteVersion({{ $version->id }})"
                                        wire:confirm="Hapus versi {{ $version->version }} beserta file APK-nya? Tindakan ini tidak bisa dibatalkan."
                                        class="inline-flex h-9 items-center rounded-lg px-3 text-sm font-medium text-red-600 transition hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-500/10"
                                    >
                                        Hapus
                                    </button>
                                @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    @endif
</x-filament-panels::page>
