<x-filament-panels::page>
    @php($versions = $this->versions())

    @if ($versions->isEmpty())
        <div class="rounded-xl border border-gray-200 bg-white p-6 text-sm text-gray-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400">
            Belum ada versi yang dipublikasikan.
        </div>
    @else
        <div class="space-y-4">
            @foreach ($versions as $version)
                <article class="flex flex-col gap-4 rounded-xl border border-gray-200 bg-white p-5 sm:flex-row sm:items-center sm:justify-between dark:border-gray-700 dark:bg-gray-900">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-lg font-semibold text-gray-950 dark:text-white">
                                Versi {{ $version->version }}
                            </h2>
                            @if ($loop->first)
                                <span class="rounded-full bg-gray-950 px-2.5 py-0.5 text-xs font-medium text-white dark:bg-white dark:text-gray-950">
                                    Terbaru
                                </span>
                            @endif
                        </div>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            Code {{ $version->version_code }}
                            @if ($version->published_at)
                                · {{ $version->published_at->timezone(config('app.timezone'))->translatedFormat('d M Y H:i') }}
                            @endif
                            @if ($version->file_size)
                                · {{ number_format($version->file_size / 1048576, 1) }} MB
                            @endif
                        </p>
                        @if (filled($version->changelog))
                            <p class="mt-3 whitespace-pre-line text-sm text-gray-700 dark:text-gray-300">{{ $version->changelog }}</p>
                        @endif
                    </div>
                    <x-filament::button
                        tag="a"
                        href="{{ route('app-versions.download', $version) }}"
                        icon="heroicon-o-arrow-down-tray"
                        class="shrink-0"
                    >
                        Unduh
                    </x-filament::button>
                </article>
            @endforeach
        </div>
    @endif
</x-filament-panels::page>
