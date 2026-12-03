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

    <style>
        .gmt-dl { display: flex; flex-direction: column; gap: 2rem; }
        .gmt-hero {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            justify-content: space-between;
            gap: 2rem;
            padding: 2rem;
            border-radius: 1.25rem;
            background: #111111;
            color: #ffffff;
        }
        .gmt-hero-copy { min-width: 0; max-width: 40rem; }
        .gmt-logo { display: block; height: 2.5rem; width: auto; }
        .gmt-kicker {
            margin: 2rem 0 0;
            font-size: 0.7rem;
            font-weight: 600;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            color: rgba(255, 255, 255, 0.5);
        }
        .gmt-version {
            margin: 0.35rem 0 0;
            font-size: 3rem;
            font-weight: 650;
            line-height: 1;
            letter-spacing: -0.04em;
            color: #ffffff;
        }
        .gmt-changelog {
            margin: 1rem 0 0;
            max-width: 36rem;
            font-size: 0.95rem;
            line-height: 1.6;
            white-space: pre-line;
            color: rgba(255, 255, 255, 0.78);
        }
        .gmt-meta { margin: 1.1rem 0 0; font-size: 0.85rem; color: rgba(255, 255, 255, 0.5); }
        .gmt-actions { display: flex; flex-direction: column; align-items: flex-start; gap: 0.75rem; }
        .gmt-action-row { display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem; }
        .gmt-download, .gmt-delete, .gmt-download-sm, .gmt-delete-sm {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            border-radius: 0.8rem;
            font-size: 0.9rem;
            font-weight: 600;
            line-height: 1;
            text-decoration: none;
            cursor: pointer;
        }
        .gmt-download {
            height: 3rem;
            padding: 0 1.15rem;
            background: #ffffff;
            color: #111111;
        }
        .gmt-download:hover { background: #f3f3f1; }
        .gmt-delete {
            height: 3rem;
            padding: 0 1rem;
            background: transparent;
            border: 1px solid rgba(255, 255, 255, 0.28);
            color: rgba(255, 255, 255, 0.88);
        }
        .gmt-delete:hover { background: rgba(255, 255, 255, 0.08); }
        .gmt-note { max-width: 16rem; margin: 0; font-size: 0.75rem; line-height: 1.45; color: rgba(255, 255, 255, 0.48); }
        .gmt-hist-head { display: flex; align-items: baseline; justify-content: space-between; gap: 1rem; margin-bottom: 0.75rem; }
        .gmt-hist-head h3 { margin: 0; font-size: 0.9rem; font-weight: 650; color: #111111; }
        .gmt-hist-head p { margin: 0; font-size: 0.75rem; color: #737373; }
        .gmt-list { overflow: hidden; border: 1px solid #e6e6e4; border-radius: 1.25rem; background: #ffffff; }
        .gmt-item {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 1rem 1.25rem;
            border-bottom: 1px solid #f1f1ef;
        }
        .gmt-item:last-child { border-bottom: 0; }
        .gmt-item h4 { margin: 0; font-size: 1rem; font-weight: 650; color: #111111; }
        .gmt-item-meta { margin: 0.15rem 0 0; font-size: 0.75rem; color: #737373; }
        .gmt-item-log { margin: 0.35rem 0 0; font-size: 0.875rem; line-height: 1.45; color: #3f3f3f; white-space: pre-line; }
        .gmt-download-sm {
            height: 2.25rem;
            padding: 0 0.85rem;
            background: #ffffff;
            border: 1px solid #e6e6e4;
            color: #111111;
        }
        .gmt-download-sm:hover { background: #f6f6f5; }
        .gmt-delete-sm {
            height: 2.25rem;
            padding: 0 0.75rem;
            background: transparent;
            border: 0;
            color: #b42318;
        }
        .gmt-delete-sm:hover { background: #fdecec; }
        .gmt-empty {
            padding: 2.5rem 1.5rem;
            border: 1px solid #e6e6e4;
            border-radius: 1.25rem;
            background: #ffffff;
            font-size: 0.9rem;
            color: #737373;
        }
        .dark .gmt-hist-head h3 { color: #ffffff; }
        .dark .gmt-list, .dark .gmt-empty { background: #111111; border-color: rgba(255, 255, 255, 0.1); }
        .dark .gmt-item { border-bottom-color: rgba(255, 255, 255, 0.08); }
        .dark .gmt-item h4 { color: #ffffff; }
        .dark .gmt-item-log { color: rgba(255, 255, 255, 0.75); }
        .dark .gmt-download-sm { background: transparent; color: #ffffff; border-color: rgba(255, 255, 255, 0.16); }
    </style>

    @if ($latest === null)
        <div class="gmt-empty">Belum ada versi yang dipublikasikan.</div>
    @else
        <div class="gmt-dl">
            <section class="gmt-hero">
                <div class="gmt-hero-copy">
                    <img src="{{ asset('images/gmt-logo-white.png') }}" alt="GMT" class="gmt-logo">
                    <p class="gmt-kicker">Versi terbaru</p>
                    <h2 class="gmt-version">{{ $latest->version }}</h2>
                    @if (filled($latest->changelog))
                        <p class="gmt-changelog">{{ $latest->changelog }}</p>
                    @endif
                    <p class="gmt-meta">{{ $meta($latest) }}</p>
                </div>
                <div class="gmt-actions">
                    <div class="gmt-action-row">
                        <a href="{{ route('app-versions.download', $latest) }}" class="gmt-download">
                            <svg width="18" height="18" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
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
                                class="gmt-delete"
                            >
                                Hapus
                            </button>
                        @endif
                    </div>
                    <p class="gmt-note">Izinkan pemasangan dari browser saat Android menanyakannya.</p>
                </div>
            </section>

            @if ($history->isNotEmpty())
                <section>
                    <div class="gmt-hist-head">
                        <h3>Riwayat versi</h3>
                        <p>{{ $history->count() }} versi sebelumnya</p>
                    </div>
                    <div class="gmt-list">
                        @foreach ($history as $version)
                            <article class="gmt-item">
                                <div>
                                    <h4>{{ $version->version }}</h4>
                                    <p class="gmt-item-meta">{{ $meta($version) }}</p>
                                    @if (filled($version->changelog))
                                        <p class="gmt-item-log">{{ $version->changelog }}</p>
                                    @endif
                                </div>
                                <div class="gmt-action-row">
                                    <a href="{{ route('app-versions.download', $version) }}" class="gmt-download-sm">
                                        <svg width="16" height="16" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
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
                                            class="gmt-delete-sm"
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
