@php
$mapClients = $this->getMapClients();
@endphp

<x-filament-widgets::widget>
    <x-filament::section>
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
                    id="btn-reset-indonesia-map"
                    class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 shadow-sm hover:bg-gray-50">
                    🇮🇩 Fokus Indonesia
                </button>
            </div>
        </div>

        <div
            id="clients-indonesia-map"
            wire:ignore
            style="width: 100%; height: 420px; border-radius: 10px; border: 1px solid #d1d5db; z-index: 1;">
        </div>
    </x-filament::section>
</x-filament-widgets::widget>

@once
@push('styles')
<link
    rel="stylesheet"
    href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
    integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
    crossorigin="" />
@endpush

@push('scripts')
<script
    src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
    crossorigin=""></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const container = document.getElementById('clients-indonesia-map');
        if (!container || typeof L === 'undefined') return;

        const clientsData = @js($mapClients);
        const indonesiaCenter = [-2.5489, 118.0149];
        const indonesiaZoom = 5;

        const map = L.map('clients-indonesia-map', {
            center: indonesiaCenter,
            zoom: indonesiaZoom,
            minZoom: 4,
            maxZoom: 18,
        });

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);

        const markers = [];

        clientsData.forEach((client) => {
            const marker = L.marker([client.lat, client.lng]).addTo(map);

            const popupHtml = `
                        <div style="min-width: 200px; font-size: 12px; line-height: 1.45;">
                            <div style="font-weight: 700; font-size: 13px; margin-bottom: 4px; color: #111827;">
                                ${client.name}
                            </div>
                            <div><strong>Institusi:</strong> ${client.institution}</div>
                            <div><strong>Kategori:</strong> ${client.category}</div>
                            <div><strong>PIC:</strong> ${client.contact_person}</div>
                            <div><strong>Telp:</strong> ${client.phone}</div>
                            <div style="margin-top: 4px; font-family: monospace; font-size: 11px; color: #4b5563;">
                                ${client.lat}, ${client.lng}
                            </div>
                            <div style="margin-top: 6px;">
                                <a href="${client.edit_url}" style="color: #d97706; font-weight: 600; text-decoration: underline;">
                                    Edit Client →
                                </a>
                            </div>
                        </div>
                    `;

            marker.bindPopup(popupHtml);
            markers.push(marker);
        });

        const fitToMarkersOrIndonesia = () => {
            if (markers.length > 0) {
                const group = L.featureGroup(markers);
                map.fitBounds(group.getBounds().pad(0.25), {
                    maxZoom: 13
                });
            } else {
                map.setView(indonesiaCenter, indonesiaZoom);
            }
        };

        fitToMarkersOrIndonesia();

        const resetBtn = document.getElementById('btn-reset-indonesia-map');
        if (resetBtn) {
            resetBtn.addEventListener('click', () => {
                map.setView(indonesiaCenter, indonesiaZoom);
            });
        }

        setTimeout(() => map.invalidateSize(), 200);
    });
</script>
@endpush
@endonce