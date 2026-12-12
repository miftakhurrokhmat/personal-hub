@php
$mapClients = $this->getMapClients();
@endphp

<x-filament-widgets::widget>
    <x-filament::section>
        <div
            x-data="clientsIndonesiaMap(@js($mapClients))"
            x-init="start()">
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
                        class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 shadow-sm hover:bg-gray-50">
                        📍 Semua Client
                    </button>
                    <button
                        type="button"
                        @click="focusIndonesia()"
                        class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 shadow-sm hover:bg-gray-50">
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

<script>
    (function() {
            const createMapState = function(clients) {
                return {
                    map: null,
                    markers: [],
                    clients: Array.isArray(clients) ? clients : [],
                    indonesiaCenter: [-2.5489, 118.0149],
                    indonesiaZoom: 5,

                    start() {
                        this.loadLeaflet().then(() => {
                            this.$nextTick(() => this.renderMap());
                        });
                    },

                    loadLeaflet() {
                        return new Promise((resolve) => {
                            if (!document.getElementById('leaflet-css')) {
                                const link = document.createElement('link');
                                link.id = 'leaflet-css';
                                link.rel = 'stylesheet';
                                link.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
                                document.head.appendChild(link);
                            }

                            if (window.L) {
                                resolve();
                                return;
                            }

                            let script = document.getElementById('leaflet-js');
                            if (!script) {
                                script = document.createElement('script');
                                script.id = 'leaflet-js';
                                script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
                                script.onload = () => resolve();
                                document.head.appendChild(script);
                            } else if (window.L) {
                                resolve();
                            } else {
                                script.addEventListener('load', () => resolve(), {
                                    once: true
                                });
                            }
                        });
                    },

                    escapeHtml(str) {
                        return String(str ?? '-')
                            .replace(/&/g, '&')
                            .replace(/</g, '<')
                            .replace(/>/g, '>')
                            .replace(/"/g, '"')
                            .replace(/'/g, ''
                                ');
                            },

                            renderMap() {
                                const container = this.$refs.mapContainer;
                                if (!container || !window.L) return;

                                if (this.map) {
                                    this.map.remove();
                                    this.map = null;
                                }

                                this.map = L.map(container, {
                                    center: this.indonesiaCenter,
                                    zoom: this.indonesiaZoom,
                                    minZoom: 4,
                                    maxZoom: 18,
                                });

                                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                                    maxZoom: 19,
                                    attribution: '© <a href="https://www.openstreetmap.org/copyright" target="_blank">OpenStreetMap</a>'
                                }).addTo(this.map);

                                this.markers = [];

                                this.clients.forEach((client) => {
                                    const marker = L.marker([client.lat, client.lng]).addTo(this.map);

                                    const popupHtml = `
                            <div style="min-width: 210px; font-size: 12px; line-height: 1.45; color: #1f2937;">
                                <div style="font-weight: 700; font-size: 13px; margin-bottom: 4px; color: #111827;">
                                    ${this.escapeHtml(client.name)}
                                </div>
                                <div><strong>Institusi:</strong> ${this.escapeHtml(client.institution)}</div>
                                <div><strong>Kategori:</strong> ${this.escapeHtml(client.category)}</div>
                                <div><strong>PIC:</strong> ${this.escapeHtml(client.contact_person)}</div>
                                <div><strong>Telp:</strong> ${this.escapeHtml(client.phone)}</div>
                                <div style="margin-top: 4px; font-family: monospace; font-size: 11px; color: #4b5563;">
                                    ${this.escapeHtml(client.lat)}, ${this.escapeHtml(client.lng)}
                                </div>
                                <div style="margin-top: 6px;">
                                    <a href="${this.escapeHtml(client.edit_url)}" style="color: #d97706; font-weight: 600; text-decoration: underline;">
                                        Edit Client →
                                    </a>
                                </div>
                            </div>
                        `;

                                    marker.bindPopup(popupHtml);
                                    this.markers.push(marker);
                                });

                                this.fitAllMarkers();
                                setTimeout(() => this.map && this.map.invalidateSize(), 250);
                            },

                            fitAllMarkers() {
                                if (!this.map) return;
                                if (this.markers.length > 0) {
                                    const group = L.featureGroup(this.markers);
                                    this.map.fitBounds(group.getBounds().pad(0.25), {
                                        maxZoom: 13
                                    });
                                } else {
                                    this.map.setView(this.indonesiaCenter, this.indonesiaZoom);
                                }
                            },

                            focusIndonesia() {
                                if (!this.map) return;
                                this.map.setView(this.indonesiaCenter, this.indonesiaZoom);
                            }
                    };
                };

                window.clientsIndonesiaMap = createMapState;

                document.addEventListener('alpine:init', () => {
                    if (window.Alpine && typeof window.Alpine.data === 'function') {
                        window.Alpine.data('clientsIndonesiaMap', createMapState);
                    }
                });
            })();
</script>