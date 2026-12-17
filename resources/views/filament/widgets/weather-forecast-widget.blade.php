@php
    $forecastCount = is_countable($upcomingForecasts) ? count($upcomingForecasts) : 0;
@endphp

<x-filament-widgets::widget>
    <x-filament::section>
        <div class="mb-3 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-gray-900 dark:text-white">
                    🌤️ Prakiraan Cuaca BMKG
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    @if ($location)
                        {{ $location->label }} · {{ $areaSummary }}
                    @else
                        Belum ada lokasi cuaca aktif.
                    @endif
                </p>
            </div>

            <div class="flex items-center gap-2">
                @if ($location?->bmkg_url)
                    <a
                        href="{{ $location->bmkg_url }}"
                        target="_blank"
                        rel="noopener"
                        class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 shadow-sm hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                        Buka BMKG
                    </a>
                @endif

                <button
                    type="button"
                    wire:click="syncNow"
                    class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 shadow-sm hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                    ⟳ Sinkronkan
                </button>
            </div>
        </div>

        @if (! $location)
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Tambahkan lokasi melalui menu <strong>Lokasi Cuaca BMKG</strong> lalu tekan <strong>Sinkronkan</strong>.
            </p>
        @elseif ($forecastCount === 0)
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Belum ada data prakiraan tersimpan. Tekan <strong>Sinkronkan</strong> untuk mengambil data dari BMKG.
            </p>
        @else
            @if ($currentForecast)
                <div class="mb-3 flex items-center gap-4 rounded-xl border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-800">
                    @if ($currentForecast->icon_url)
                        <img
                            src="{{ $currentForecast->icon_url }}"
                            alt="{{ $currentForecast->weather_desc }}"
                            style="width: 56px; height: 56px; object-fit: contain;">
                    @endif

                    <div>
                        <p class="text-lg font-bold text-gray-900 dark:text-white">
                            {{ number_format((float) $currentForecast->temperature, 0, ',', '.') }}°C
                            <span class="ml-2 text-sm font-semibold text-gray-600 dark:text-gray-300">
                                {{ $currentForecast->weather_desc }}
                            </span>
                        </p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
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
            @endif

            <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                @foreach ($upcomingForecasts as $forecast)
                    <div class="rounded-lg border border-gray-200 bg-white p-2 text-center dark:border-gray-700 dark:bg-gray-900">
                        <p class="text-[11px] font-semibold text-gray-500 dark:text-gray-400">
                            {{ $forecast->forecast_at->format('d M Y') }}
                        </p>
                        <p class="text-xs font-bold text-gray-700 dark:text-gray-200">
                            {{ $forecast->forecast_at->format('H:i') }} WIB
                        </p>

                        @if ($forecast->icon_url)
                            <img
                                src="{{ $forecast->icon_url }}"
                                alt="{{ $forecast->weather_desc }}"
                                style="width: 40px; height: 40px; object-fit: contain; margin: 4px auto;">
                        @endif

                        <p class="text-sm font-bold text-gray-900 dark:text-white">
                            {{ number_format((float) $forecast->temperature, 0, ',', '.') }}°C
                        </p>
                        <p class="text-[11px] text-gray-600 dark:text-gray-300">
                            {{ $forecast->weather_desc }}
                        </p>
                        <p class="text-[10px] text-gray-500 dark:text-gray-400">
                            💧 {{ $forecast->humidity ?? '–' }}%
                            @if ($forecast->wind_speed !== null)
                                · 💨 {{ rtrim(rtrim(number_format((float) $forecast->wind_speed, 1, ',', '.'), '0'), ',') }} km/j
                            @endif
                        </p>
                    </div>
                @endforeach
            </div>
        @endif

        @if ($location)
            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                Status sinkron:
                <strong>{{ $isSynced ? 'tersinkron' : 'belum tersinkron' }}</strong>
                @if ($lastSyncedLabel)
                    · {{ $lastSyncedLabel }}
                @endif
                @if ($location->last_sync_error)
                    · <span class="text-red-500 dark:text-red-400">{{ $location->last_sync_error }}</span>
                @endif
            </p>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
