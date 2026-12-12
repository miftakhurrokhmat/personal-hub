@php
$mapClients = $this->getMapClients();
@endphp

<x-filament-widgets::widget>
    <x-filament::section>
        <div x-data="clientsIndonesiaMap(@js($mapClients))">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">
                        🗺️ Peta Sebaran Client Indonesia
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Menampilkan {{ count($mapClients) }} client dengan koordinat latitude & longitude terisi (OpenStreetMap + Leaflet).
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="fitAllMarkers()"
                        class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 shadow-sm hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                        📍 Semua Client
                    </button>
                    <button
                        type="button"
                        @click="focusIndonesia()"
                        class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 shadow-sm hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                        🇮🇩 Fokus Indonesia
                    </button>
                </div>
            </div>

            <div
                x-ref="mapContainer"
                wire:ignore
                style="width: 100%; height: 420px; border-radius: 10px; border: 1px solid #d1d5db; z-index: 1; background: #e5e7eb;">
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>