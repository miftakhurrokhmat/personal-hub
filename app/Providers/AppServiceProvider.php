<?php

namespace App\Providers;

use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            function (): string {
                return <<<'HTML'
<script>
(function () {
    function loadLeafletAssets() {
        return new Promise(function (resolve) {
            if (!document.getElementById('leaflet-css')) {
                var link = document.createElement('link');
                link.id = 'leaflet-css';
                link.rel = 'stylesheet';
                link.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
                document.head.appendChild(link);
            }

            if (window.L) {
                resolve();
                return;
            }

            var existing = document.getElementById('leaflet-js');
            if (existing) {
                if (window.L) {
                    resolve();
                } else {
                    existing.addEventListener('load', function () { resolve(); }, { once: true });
                }
                return;
            }

            var script = document.createElement('script');
            script.id = 'leaflet-js';
            script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
            script.onload = function () { resolve(); };
            document.head.appendChild(script);
        });
    }

    function sanitizeHttpUrl(url) {
        if (!url) return null;
        try {
            var parsed = new URL(String(url).trim());
            return (parsed.protocol === 'http:' || parsed.protocol === 'https:') ? parsed.href : null;
        } catch (e) {
            return null;
        }
    }

    function buildPopupNode(client) {
        var wrap = document.createElement('div');
        wrap.style.minWidth = '220px';
        wrap.style.fontSize = '12px';
        wrap.style.lineHeight = '1.45';
        wrap.style.color = '#1f2937';

        var title = document.createElement('div');
        title.style.fontWeight = '700';
        title.style.fontSize = '13px';
        title.style.marginBottom = '4px';
        title.style.color = '#111827';
        title.textContent = client.name || '-';
        wrap.appendChild(title);

        var rows = [
            ['Institusi: ', client.institution],
            ['Kategori: ', client.category],
            ['PIC: ', client.contact_person],
            ['Telp: ', client.phone],
            ['Email: ', client.email],
            ['Mitra Sejak: ', client.partner_from]
        ];

        rows.forEach(function (pair) {
            if (!pair[1]) return;
            var line = document.createElement('div');
            var bold = document.createElement('strong');
            bold.textContent = pair[0];
            line.appendChild(bold);
            line.appendChild(document.createTextNode(pair[1]));
            wrap.appendChild(line);
        });

        var safeWebsite = sanitizeHttpUrl(client.website);
        if (safeWebsite) {
            var webLine = document.createElement('div');
            var webBold = document.createElement('strong');
            webBold.textContent = 'Website: ';
            webLine.appendChild(webBold);

            var webAnchor = document.createElement('a');
            webAnchor.href = safeWebsite;
            webAnchor.target = '_blank';
            webAnchor.rel = 'noopener noreferrer';
            webAnchor.style.color = '#2563eb';
            webAnchor.style.textDecoration = 'underline';
            webAnchor.textContent = client.website;
            webLine.appendChild(webAnchor);
            wrap.appendChild(webLine);
        }

        var socialItems = [
            ['FB', client.link_fb],
            ['IG', client.link_insta],
            ['X', client.link_x],
            ['Twitter', client.link_twitter]
        ].filter(function (entry) {
            return Boolean(sanitizeHttpUrl(entry[1]));
        });

        if (socialItems.length > 0) {
            var socLine = document.createElement('div');
            var socBold = document.createElement('strong');
            socBold.textContent = 'Sosmed: ';
            socLine.appendChild(socBold);

            socialItems.forEach(function (entry, idx) {
                if (idx > 0) {
                    socLine.appendChild(document.createTextNode(' · '));
                }
                var a = document.createElement('a');
                a.href = sanitizeHttpUrl(entry[1]);
                a.target = '_blank';
                a.rel = 'noopener noreferrer';
                a.style.color = '#2563eb';
                a.style.textDecoration = 'underline';
                a.textContent = entry[0];
                socLine.appendChild(a);
            });

            wrap.appendChild(socLine);
        }

        var coords = document.createElement('div');
        coords.style.marginTop = '4px';
        coords.style.fontFamily = 'monospace';
        coords.style.fontSize = '11px';
        coords.style.color = '#4b5563';
        coords.textContent = client.lat + ', ' + client.lng;
        wrap.appendChild(coords);

        if (client.edit_url) {
            var linkWrap = document.createElement('div');
            linkWrap.style.marginTop = '6px';
            var anchor = document.createElement('a');
            anchor.href = client.edit_url;
            anchor.style.color = '#d97706';
            anchor.style.fontWeight = '600';
            anchor.style.textDecoration = 'underline';
            anchor.textContent = 'Edit Client ->';
            linkWrap.appendChild(anchor);
            wrap.appendChild(linkWrap);
        }

        return wrap;
    }

    window.clientsIndonesiaMap = function (clients) {
        return {
            map: null,
            markers: [],
            clients: Array.isArray(clients) ? clients : [],
            indonesiaCenter: [-2.5489, 118.0149],
            indonesiaZoom: 5,

            init: function () {
                var self = this;
                loadLeafletAssets().then(function () {
                    self.$nextTick(function () {
                        self.renderMap();
                    });
                });
            },

            renderMap: function () {
                var container = this.$refs.mapContainer;
                if (!container || !window.L) {
                    return;
                }

                if (this.map) {
                    this.map.remove();
                    this.map = null;
                }

                this.map = window.L.map(container, {
                    center: this.indonesiaCenter,
                    zoom: this.indonesiaZoom,
                    minZoom: 4,
                    maxZoom: 18
                });

                window.L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
                    maxZoom: 19,
                    attribution: 'Tiles © Esri — Source: Esri, DeLorme, NAVTEQ, USGS, Intermap, iPC, NRCAN, Esri Japan, METI, Esri China (Hong Kong), Esri (Thailand), TomTom, 2012'
                }).addTo(this.map);

                this.markers = [];

                var self = this;
                this.clients.forEach(function (client) {
                    var lat = parseFloat(client.lat);
                    var lng = parseFloat(client.lng);
                    if (Number.isNaN(lat) || Number.isNaN(lng)) {
                        return;
                    }

                    var marker = window.L.marker([lat, lng]).addTo(self.map);
                    marker.bindPopup(buildPopupNode(client));
                    self.markers.push(marker);
                });

                this.fitAllMarkers();

                setTimeout(function () {
                    if (self.map) {
                        self.map.invalidateSize();
                    }
                }, 250);
            },

            fitAllMarkers: function () {
                if (!this.map) {
                    return;
                }
                if (this.markers.length > 0) {
                    var group = window.L.featureGroup(this.markers);
                    this.map.fitBounds(group.getBounds().pad(0.25), { maxZoom: 13 });
                } else {
                    this.map.setView(this.indonesiaCenter, this.indonesiaZoom);
                }
            },

            focusIndonesia: function () {
                if (!this.map) {
                    return;
                }
                this.map.setView(this.indonesiaCenter, this.indonesiaZoom);
            }
        };
    };

})();
</script>
HTML;
            }
        );
    }
}
