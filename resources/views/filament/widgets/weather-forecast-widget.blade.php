<x-filament-widgets::widget>
    <x-filament::section>
        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-gray-900 dark:text-white">
                    🌤️ Prakiraan Cuaca BMKG
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    Menampilkan semua lokasi cuaca aktif.
                </p>
            </div>

            <button
                type="button"
                wire:click="syncNow"
                wire:loading.attr="disabled"
                wire:target="syncNow"
                class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 shadow-sm hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                <span wire:loading.remove wire:target="syncNow">⟳ Sinkronkan semua</span>
                <span wire:loading wire:target="syncNow">Menyinkronkan...</span>
            </button>
        </div>

        @if ($locations->isEmpty())
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Belum ada lokasi cuaca aktif. Tambahkan atau aktifkan lokasi melalui menu
                <strong>Lokasi Cuaca BMKG</strong>.
            </p>
        @else
            <div class="grid grid-cols-1 items-stretch gap-4 md:grid-cols-2 2xl:grid-cols-3">
                @foreach ($locations as $weatherData)
                    @php
                        $location = $weatherData['location'];
                        $currentForecast = $weatherData['currentForecast'];
                        $upcomingForecasts = $weatherData['upcomingForecasts'];
                    @endphp

                    <article wire:key="weather-location-{{ $location->getKey() }}" class="flex h-full min-h-[520px] flex-col rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <div class="mb-3 min-h-[52px] flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h4 class="text-sm font-bold text-gray-900 dark:text-white">
                                        {{ $location->label }}
                                    </h4>
                                    @if ($location->is_primary)
                                        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-800 dark:bg-amber-900/40 dark:text-amber-200">
                                            Utama
                                        </span>
                                    @endif
                                </div>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                    {{ $weatherData['areaSummary'] }}
                                </p>
                            </div>

                            @if ($location->bmkg_url)
                                <a
                                    href="{{ $location->bmkg_url }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="shrink-0 rounded-lg border border-gray-300 px-2.5 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">
                                    Buka BMKG
                                </a>
                            @endif
                        </div>

                        @if ($currentForecast)
                            <div class="mb-3 flex h-[132px] items-center gap-3 rounded-xl border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-800">
                                @if ($currentForecast->icon_url)
                                    <img
                                        src="{{ $currentForecast->icon_url }}"
                                        alt="{{ $currentForecast->weather_desc }}"
                                        class="h-16 w-16 shrink-0 object-contain">
                                @endif

                                <div class="min-w-0">
                                    <p class="text-lg font-bold text-gray-900 dark:text-white">
                                        {{ number_format((float) $currentForecast->temperature, 0, ',', '.') }}°C
                                    </p>
                                    <p class="truncate text-sm font-semibold text-gray-700 dark:text-gray-200">
                                        {{ $currentForecast->weather_desc ?? 'Kondisi cuaca tidak tersedia' }}
                                    </p>
                                    <p class="text-[11px] text-gray-500 dark:text-gray-400">
                                        {{ $currentForecast->forecast_at->format('d M Y H:i') }} WIB
                                        @if ($currentForecast->humidity !== null)
                                            · 💧 {{ $currentForecast->humidity }}%
                                        @endif
                                        @if ($currentForecast->wind_speed !== null)
                                            · 💨 {{ rtrim(rtrim(number_format((float) $currentForecast->wind_speed, 1, ',', '.'), '0'), ',') }} km/jam
                                            @if ($currentForecast->wind_direction)
                                                ({{ $currentForecast->wind_direction }})
                                            @endif
                                        @endif
                                        @if ($currentForecast->visibility_text)
                                            · 👁 {{ $currentForecast->visibility_text }}
                                        @endif
                                    </p>
                                </div>
                            </div>
                        @else
                            <p class="mb-3 rounded-xl border border-dashed border-gray-300 p-3 text-xs text-gray-500 dark:border-gray-700 dark:text-gray-400">
                                Belum ada data prakiraan. Tekan <strong>Sinkronkan semua</strong> untuk mengambil data BMKG.
                            </p>
                        @endif

                        @if ($upcomingForecasts->isNotEmpty())
                            <div
                                role="region"
                                aria-label="Prakiraan cuaca per waktu"
                                tabindex="0"
                                class="h-44 space-y-2 overflow-y-auto pr-1">
                                @foreach ($upcomingForecasts as $forecast)
                                    <div wire:key="weather-forecast-{{ $forecast->getKey() }}" class="flex h-16 items-center gap-3 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 dark:border-gray-700 dark:bg-gray-800">
                                        <div class="w-20 shrink-0">
                                            <p class="text-[10px] font-semibold text-gray-500 dark:text-gray-400">
                                                {{ $forecast->forecast_at->format('d M') }}
                                            </p>
                                            <p class="text-xs font-bold text-gray-700 dark:text-gray-200">
                                                {{ $forecast->forecast_at->format('H:i') }} WIB
                                            </p>
                                        </div>
                                        @if ($forecast->icon_url)
                                            <img
                                                src="{{ $forecast->icon_url }}"
                                                alt="{{ $forecast->weather_desc }}"
                                                class="h-9 w-9 shrink-0 object-contain">
                                        @endif
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-xs font-semibold text-gray-700 dark:text-gray-200">
                                                {{ $forecast->weather_desc ?? 'Kondisi cuaca tidak tersedia' }}
                                            </p>
                                            <p class="text-[10px] text-gray-500 dark:text-gray-400">
                                                💧 {{ $forecast->humidity ?? '–' }}%
                                                @if ($forecast->wind_speed !== null)
                                                    · 💨 {{ rtrim(rtrim(number_format((float) $forecast->wind_speed, 1, ',', '.'), '0'), ',') }} km/j
                                                @endif
                                            </p>
                                        </div>
                                        <p class="shrink-0 text-sm font-bold text-gray-900 dark:text-white">
                                            {{ number_format((float) $forecast->temperature, 0, ',', '.') }}°C
                                        </p>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div class="mt-3 min-h-[168px] rounded-xl border border-emerald-200 bg-emerald-50/70 p-3 dark:border-emerald-900/70 dark:bg-emerald-950/30">
                            <div class="mb-2 flex items-center justify-between gap-2">
                                <h5 class="text-xs font-bold text-emerald-900 dark:text-emerald-200">
                                    🕌 Jadwal Adzan &amp; Sholat
                                </h5>
                                <span class="text-[10px] text-emerald-700 dark:text-emerald-300">
                                    {{ $location->area_summary }} · {{ now()->setTimezone($location->timezone ?: 'Asia/Jakarta')->format('d M Y') }}
                                </span>
                            </div>

                            <div class="grid grid-cols-2 gap-2 sm:grid-cols-5">
                                @php
                                    $prayerLabels = [
                                        'subuh' => ['label' => 'Subuh', 'icon' => '🌅'],
                                        'dzuhur' => ['label' => 'Dzuhur', 'icon' => '☀️'],
                                        'ashar' => ['label' => 'Ashar', 'icon' => '🌤️'],
                                        'maghrib' => ['label' => 'Maghrib', 'icon' => '🌇'],
                                        'isya' => ['label' => 'Isya', 'icon' => '🌙'],
                                    ];
                                @endphp

                                @foreach ($prayerLabels as $key => $prayer)
                                    <div wire:key="prayer-{{ $location->getKey() }}-{{ $key }}" class="rounded-lg bg-white px-2 py-2 text-center shadow-sm dark:bg-gray-900">
                                        <p class="text-[10px] font-semibold text-gray-500 dark:text-gray-400">
                                            {{ $prayer['icon'] }} {{ $prayer['label'] }}
                                        </p>
                                        <p class="mt-0.5 text-sm font-bold text-gray-900 dark:text-white">
                                            {{ $weatherData['prayerTimes'][$key] }}
                                        </p>
                                    </div>
                                @endforeach
                            </div>

                            <p class="mt-2 text-[10px] text-gray-500 dark:text-gray-400">
                                Imsak {{ $weatherData['prayerTimes']['imsak'] }}
                                · Terbit {{ $weatherData['prayerTimes']['terbit'] }} WIB
                            </p>
                        </div>

                        <p class="mt-auto border-t border-gray-100 pt-3 text-[11px] text-gray-500 dark:border-gray-800 dark:text-gray-400">
                            Status sinkron:
                            <strong>{{ $weatherData['isSynced'] ? 'tersinkron' : 'belum tersinkron' }}</strong>
                            @if ($weatherData['lastSyncedLabel'])
                                · {{ $weatherData['lastSyncedLabel'] }}
                            @endif
                            @if ($location->last_sync_error)
                                · <span class="text-red-500 dark:text-red-400">{{ $location->last_sync_error }}</span>
                            @endif
                        </p>
                    </article>
                @endforeach
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
