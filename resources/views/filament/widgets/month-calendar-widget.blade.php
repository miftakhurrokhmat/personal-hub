<x-filament-widgets::widget>
    <x-filament::section>
        <style>
            .cal-wrap {
                width: 100%;
                font-family: inherit;
            }

            .cal-nav-bar {
                display: flex;
                flex-wrap: wrap;
                justify-content: space-between;
                align-items: center;
                gap: 10px;
                padding-bottom: 12px;
                margin-bottom: 12px;
                border-bottom: 1px solid #e5e7eb;
            }

            .cal-legend-bar {
                display: flex;
                flex-wrap: wrap;
                gap: 14px;
                margin-bottom: 12px;
                font-size: 12px;
                color: #4b5563;
            }

            .cal-dot-mark {
                display: inline-block;
                width: 8px;
                height: 8px;
                border-radius: 50%;
                margin-right: 4px;
            }

            /* Month Grid Berbasis CSS Grid agar Bar Multi-Hari Membentang Lurus Ala Google Calendar */
            .cal-month-box {
                border-top: 1px solid #d1d5db;
                border-left: 1px solid #d1d5db;
                background: #ffffff;
                overflow: hidden;
            }

            .cal-month-header-row {
                display: grid;
                grid-template-columns: repeat(7, minmax(0, 1fr));
                background-color: #f3f4f6;
            }

            .cal-head-cell {
                background-color: #f3f4f6;
                color: #374151;
                font-size: 13px;
                font-weight: 700;
                text-align: center;
                padding: 8px 4px;
                border-right: 1px solid #d1d5db;
                border-bottom: 1px solid #d1d5db;
                min-width: 0;
            }

            .cal-week-row {
                position: relative;
                min-height: 112px;
                overflow: hidden;
            }

            .cal-week-bg-grid {
                position: absolute;
                inset: 0;
                display: grid;
                grid-template-columns: repeat(7, minmax(0, 1fr));
                z-index: 1;
            }

            .cal-bg-cell {
                border-right: 1px solid #d1d5db;
                border-bottom: 1px solid #d1d5db;
                background-color: #ffffff;
                min-width: 0;
            }

            .cal-bg-cell.other-month {
                background-color: #f9fafb;
            }

            .cal-bg-cell.today {
                background-color: #fffbeb;
            }

            .cal-week-fg {
                position: relative;
                z-index: 2;
                padding-bottom: 6px;
                min-width: 0;
            }

            .cal-date-num-row {
                display: grid;
                grid-template-columns: repeat(7, minmax(0, 1fr));
            }

            .cal-date-num-cell {
                padding: 6px 6px 2px 6px;
                min-width: 0;
            }

            .cal-date-num-cell.other-month {
                opacity: 0.45;
            }

            .cal-num {
                font-size: 12px;
                font-weight: 700;
                color: #1f2937;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 22px;
                height: 22px;
                cursor: pointer;
                border-radius: 9999px;
            }

            .cal-num:hover {
                background-color: #e5e7eb;
            }

            .cal-num-active {
                background-color: #f59e0b !important;
                color: #ffffff !important;
            }

            /* Bar Membentang Multi-Hari (Spanning Bar Ala Google Calendar) */
            .cal-span-grid {
                display: grid;
                grid-template-columns: repeat(7, minmax(0, 1fr));
                row-gap: 3px;
                margin-bottom: 3px;
            }

            .cal-span-bar {
                display: flex;
                align-items: center;
                gap: 5px;
                height: 22px;
                padding: 0 8px;
                margin: 0 3px;
                font-size: 11px;
                font-weight: 600;
                border-radius: 5px;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                cursor: pointer;
                min-width: 0;
                max-width: calc(100% - 6px);
                text-decoration: none;
                box-sizing: border-box;
            }

            .cal-span-bar.cont-left {
                margin-left: 0;
                border-top-left-radius: 0;
                border-bottom-left-radius: 0;
            }

            .cal-span-bar.cont-right {
                margin-right: 0;
                border-top-right-radius: 0;
                border-bottom-right-radius: 0;
            }

            .cal-single-events-row {
                display: grid;
                grid-template-columns: repeat(7, minmax(0, 1fr));
            }

            .cal-single-cell {
                padding: 0 5px;
                display: flex;
                flex-direction: column;
                gap: 3px;
                min-width: 0;
                overflow: hidden;
            }

            .cal-single-cell.other-month {
                opacity: 0.45;
            }

            .cal-event-pill {
                display: block;
                width: 100%;
                max-width: 100%;
                padding: 2px 6px;
                font-size: 11px;
                line-height: 1.3;
                border-radius: 4px;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                cursor: pointer;
                text-align: left;
                text-decoration: none;
                box-sizing: border-box;
                min-width: 0;
            }

            /* Warna Kategori + Border Jelas Antar Kegiatan */
            .cal-cat-work {
                background-color: #dbeafe;
                color: #1e40af;
                border: 1px solid #93c5fd;
                border-left: 4px solid #2563eb;
            }

            .cal-cat-village {
                background-color: #d1fae5;
                color: #065f46;
                border: 1px solid #6ee7b7;
                border-left: 4px solid #059669;
            }

            .cal-cat-family {
                background-color: #fef3c7;
                color: #92400e;
                border: 1px solid #fcd34d;
                border-left: 4px solid #d97706;
            }

            .cal-cat-personal {
                background-color: #f3f4f6;
                color: #374151;
                border: 1px solid #d1d5db;
                border-left: 4px solid #6b7280;
            }

            /* Dropdown Google Calendar Switcher */
            .cal-view-dropdown {
                position: relative;
                display: inline-block;
            }

            .cal-view-btn {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                padding: 5px 12px;
                font-size: 12px;
                font-weight: 600;
                color: #374151;
                background: #ffffff;
                border: 1px solid #d1d5db;
                border-radius: 8px;
                cursor: pointer;
                box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
            }

            .cal-view-btn:hover {
                background: #f9fafb;
            }

            .cal-view-menu {
                position: absolute;
                right: 0;
                top: 100%;
                margin-top: 6px;
                width: 165px;
                background: #ffffff;
                border: 1px solid #e5e7eb;
                border-radius: 10px;
                box-shadow: 0 10px 25px rgba(0, 0, 0, 0.12);
                padding: 6px 0;
                z-index: 50;
            }

            .cal-view-item {
                display: flex;
                justify-content: space-between;
                align-items: center;
                width: 100%;
                padding: 8px 16px;
                font-size: 13px;
                color: #1f2937;
                background: transparent;
                border: none;
                cursor: pointer;
                text-align: left;
            }

            .cal-view-item:hover {
                background: #f3f4f6;
            }

            .cal-view-item.active {
                background: #fef3c7;
                color: #b45309;
                font-weight: 700;
            }

            .cal-shortcut {
                font-size: 11px;
                color: #6b7280;
                font-family: monospace;
            }

            /* Week & Day Time-Grid dengan Blok Durasi Proporsional */
            .cal-week-outer {
                border-top: 1px solid #d1d5db;
                border-left: 1px solid #d1d5db;
                background: #ffffff;
                overflow-x: auto;
                overflow-y: visible;
            }

            .cal-week-head-grid {
                display: grid;
                grid-template-columns: 64px repeat(7, minmax(120px, 1fr));
                background: #f3f4f6;
            }

            .cal-week-body-grid {
                --hour-px: 48px;
                display: grid;
                grid-template-columns: 64px repeat(7, minmax(120px, 1fr));
                position: relative;
            }

            .cal-day-head-grid {
                display: grid;
                grid-template-columns: 72px minmax(0, 1fr);
                background: #f3f4f6;
            }

            .cal-day-body-grid {
                --hour-px: 48px;
                display: grid;
                grid-template-columns: 72px minmax(0, 1fr);
                position: relative;
            }

            .cal-week-hours-col {
                display: flex;
                flex-direction: column;
            }

            .cal-hour-slot-label {
                height: var(--hour-px);
                background: #f9fafb;
                color: #6b7280;
                font-size: 11px;
                font-family: monospace;
                text-align: right;
                padding: 4px 8px;
                border-right: 1px solid #d1d5db;
                border-bottom: 1px solid #e5e7eb;
                box-sizing: border-box;
            }

            .cal-week-day-col {
                position: relative;
                border-right: 1px solid #e5e7eb;
                background: #ffffff;
                min-width: 0;
            }

            .cal-week-day-col.today {
                background: #fffbeb;
            }

            .cal-week-hour-bg {
                height: var(--hour-px);
                border-bottom: 1px solid #e5e7eb;
                box-sizing: border-box;
            }

            .cal-week-block-wrap {
                position: absolute;
                left: 3px;
                right: 3px;
            }

            .cal-week-duration-block {
                display: block;
                width: 100%;
                height: 100%;
                padding: 4px 7px;
                border-radius: 6px;
                font-size: 11px;
                line-height: 1.25;
                overflow: hidden;
                text-decoration: none;
                box-sizing: border-box;
                box-shadow: 0 0 0 2px #ffffff, 0 2px 4px rgba(15, 23, 42, 0.08);
            }

            .cal-week-duration-block:hover {
                filter: brightness(0.98);
            }

            .cal-week-block-title {
                font-weight: 700;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            .cal-week-block-meta {
                font-size: 10px;
                opacity: 0.92;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                margin-top: 2px;
            }

            /* Custom Hover Popover Tooltip */
            .cal-custom-tooltip {
                position: fixed;
                z-index: 9999;
                width: 296px;
                max-width: calc(100vw - 24px);
                background: #111827;
                color: #f9fafb;
                border: 1px solid #374151;
                border-radius: 8px;
                padding: 10px 12px;
                font-size: 11.5px;
                line-height: 1.45;
                box-shadow: 0 12px 28px rgba(0, 0, 0, 0.28);
                pointer-events: none;
            }

            .cal-custom-tooltip-row {
                margin-bottom: 3px;
                word-break: break-word;
            }

            .cal-custom-tooltip-row:last-child {
                margin-bottom: 0;
            }

            .cal-hour-col {
                width: 64px;
                background: #f9fafb;
                color: #6b7280;
                font-size: 11px;
                font-family: monospace;
                text-align: right;
                padding: 6px 8px;
                border-right: 1px solid #d1d5db;
                border-bottom: 1px solid #d1d5db;
                vertical-align: top;
            }

            .cal-day-card {
                display: block;
                padding: 6px 10px;
                border-radius: 6px;
                margin-bottom: 6px;
                font-size: 12px;
                text-decoration: none;
            }

            /* Year View (12 Mini Calendars) */
            .cal-year-grid {
                display: grid;
                grid-template-columns: repeat(4, minmax(0, 1fr));
                gap: 14px;
            }

            @media (max-width: 1024px) {
                .cal-year-grid {
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                }
            }

            @media (max-width: 640px) {
                .cal-year-grid {
                    grid-template-columns: 1fr;
                }
            }

            .cal-mini-card {
                border: 1px solid #e5e7eb;
                border-radius: 8px;
                padding: 10px;
                background: #ffffff;
            }

            .cal-mini-title {
                text-align: center;
                font-size: 13px;
                font-weight: 700;
                color: #111827;
                margin-bottom: 6px;
            }

            .cal-mini-grid {
                display: grid;
                grid-template-columns: repeat(7, 1fr);
                gap: 2px;
                text-align: center;
            }

            .cal-mini-head {
                font-size: 10px;
                font-weight: 700;
                color: #6b7280;
                padding-bottom: 3px;
            }

            .cal-mini-day {
                position: relative;
                height: 26px;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                font-size: 11px;
                border-radius: 6px;
                border: none;
                background: transparent;
                cursor: pointer;
                color: #1f2937;
            }

            .cal-mini-day:hover {
                background: #f3f4f6;
            }

            .cal-mini-day.muted {
                color: #d1d5db;
            }

            .cal-mini-day.today {
                background: #f59e0b;
                color: #ffffff;
                font-weight: 700;
            }

            .cal-mini-dot {
                width: 4px;
                height: 4px;
                border-radius: 50%;
                background: #2563eb;
                margin-top: 1px;
            }

            .cal-mini-day.today .cal-mini-dot {
                background: #ffffff;
            }
        </style>

        @php
        $modeOptions = [
        'day' => ['Hari', 'D'],
        'week' => ['Minggu', 'W'],
        'month' => ['Bulan', 'M'],
        'year' => ['Tahun', 'Y'],
        ];

        $formatHours = function ($hours): string {
        return \App\Filament\Widgets\MonthCalendarWidget::formatHoursComma((float) $hours) . ' Jam';
        };

        $buildTooltipData = function ($item, string $timeText, ?string $hoursLabel = null) use ($formatHours): array {
        $cat = $item->category ?? 'pribadi';
        $projectTitle = $item->project?->title ?: '-';
        $locationName = $item->location_name ?: '-';
        $labelJam = $hoursLabel ?? $formatHours($item->duration_hours);

        return [
        'title' => $item->title,
        'time' => "{$timeText} ({$labelJam})",
        'category' => ucfirst($cat),
        'project' => $projectTitle,
        'location' => $locationName,
        ];
        };

        $buildTooltipText = function (array $d): string {
        return "• Agenda: {$d['title']}\n"
        . "• Waktu: {$d['time']}\n"
        . "• Kategori: {$d['category']}\n"
        . "• Terkait Proyek / Pekerjaan: {$d['project']}\n"
        . "• Keterangan Tempat / Link: {$d['location']}";
        };

        $getEditUrl = function ($item): string {
        return \Illuminate\Support\Facades\Route::has('filament.admin.resources.schedules.edit')
        ? route('filament.admin.resources.schedules.edit', ['record' => $item->id])
        : url("/admin/schedules/{$item->id}/edit");
        };
        @endphp

        <div
            class="cal-wrap"
            x-data="{
                openViewMenu: false,
                hoverTip: {
                    visible: false,
                    x: 0,
                    y: 0,
                    title: '',
                    time: '',
                    category: '',
                    project: '',
                    location: ''
                },
                showTip(e, payload) {
                    const pad = 14;
                    const tipW = 296;
                    const tipH = 135;
                    let x = e.clientX + pad;
                    let y = e.clientY + pad;

                    if (x + tipW > window.innerWidth - 10) {
                        x = Math.max(10, e.clientX - tipW - pad);
                    }
                    if (y + tipH > window.innerHeight - 10) {
                        y = Math.max(10, e.clientY - tipH - pad);
                    }

                    this.hoverTip = {
                        visible: true,
                        x,
                        y,
                        ...payload
                    };
                },
                moveTip(e) {
                    if (!this.hoverTip.visible) return;
                    const pad = 14;
                    const tipW = 296;
                    const tipH = 135;
                    let x = e.clientX + pad;
                    let y = e.clientY + pad;

                    if (x + tipW > window.innerWidth - 10) {
                        x = Math.max(10, e.clientX - tipW - pad);
                    }
                    if (y + tipH > window.innerHeight - 10) {
                        y = Math.max(10, e.clientY - tipH - pad);
                    }

                    this.hoverTip.x = x;
                    this.hoverTip.y = y;
                },
                hideTip() {
                    this.hoverTip.visible = false;
                },
                handleShortcut(e) {
                    if (['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName) || e.target.isContentEditable) return;
                    if (e.ctrlKey || e.metaKey || e.altKey) return;

                    const key = e.key.toLowerCase();
                    if (key === 'd') $wire.setViewMode('day');
                    if (key === 'w') $wire.setViewMode('week');
                    if (key === 'm') $wire.setViewMode('month');
                    if (key === 'y') $wire.setViewMode('year');
                    if (key === 't') $wire.goToToday();
                }
            }"
            @keydown.window="handleShortcut($event)"
            @scroll.window="hideTip()">

            {{-- Floating Hover Tooltip --}}
            <div
                x-show="hoverTip.visible"
                x-cloak
                class="cal-custom-tooltip"
                :style="`left: ${hoverTip.x}px; top: ${hoverTip.y}px;`">
                <div class="cal-custom-tooltip-row"><strong>• Agenda:</strong> <span x-text="hoverTip.title"></span></div>
                <div class="cal-custom-tooltip-row"><strong>• Waktu:</strong> <span x-text="hoverTip.time"></span></div>
                <div class="cal-custom-tooltip-row"><strong>• Kategori:</strong> <span x-text="hoverTip.category"></span></div>
                <div class="cal-custom-tooltip-row"><strong>• Proyek / Pekerjaan:</strong> <span x-text="hoverTip.project"></span></div>
                <div class="cal-custom-tooltip-row"><strong>• Tempat / Link:</strong> <span x-text="hoverTip.location"></span></div>
            </div>

            {{-- Toolbar Navigasi & Switcher Mode: [Hari Ini] [<] (Dropdown) [>] --}}
            <div class="cal-nav-bar">
                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                    <span style="font-size: 20px;">🗓️</span>
                    <strong style="font-size: 17px; color: #111827;">Agenda & Kalender Kegiatan</strong>
                    <span style="background: #fef3c7; color: #b45309; padding: 3px 10px; border-radius: 6px; font-weight: 700; font-size: 13px; border: 1px solid #fde68a;">
                        {{ $periodTitle }}
                    </span>
                </div>

                <div style="display: flex; align-items: center; gap: 6px;">
                    <x-filament::button wire:click="goToToday" size="xs" color="gray" title="Kembali ke Hari Ini (T)">
                        Hari Ini
                    </x-filament::button>

                    <x-filament::button wire:click="prevPeriod" size="xs" color="gray" icon="heroicon-m-chevron-left" title="Periode Sebelumnya" />

                    <div class="cal-view-dropdown">
                        <button type="button" class="cal-view-btn" @click="openViewMenu = !openViewMenu">
                            <span>{{ $modeOptions[$viewMode][0] }}</span>
                            <span style="font-size: 10px; color: #6b7280;">▼</span>
                        </button>

                        <div
                            class="cal-view-menu"
                            x-show="openViewMenu"
                            @click.outside="openViewMenu = false"
                            x-transition
                            style="display: none;">
                            @foreach ($modeOptions as $key => [$label, $shortcut])
                            <button
                                type="button"
                                wire:click="setViewMode('{{ $key }}')"
                                @click="openViewMenu = false"
                                class="cal-view-item {{ $viewMode === $key ? 'active' : '' }}">
                                <span>{{ $label }}</span>
                                <span class="cal-shortcut">{{ $shortcut }}</span>
                            </button>
                            @endforeach
                        </div>
                    </div>

                    <x-filament::button wire:click="nextPeriod" size="xs" color="gray" icon="heroicon-m-chevron-right" title="Periode Berikutnya" />
                </div>
            </div>

            {{-- Legenda Kategori --}}
            <div class="cal-legend-bar">
                <span><span class="cal-dot-mark" style="background:#2563eb;"></span> 💼 Pekerjaan (Kampus / IT / Asesor)</span>
                <span><span class="cal-dot-mark" style="background:#059669;"></span> 🌾 Kegiatan Warga Desa</span>
                <span><span class="cal-dot-mark" style="background:#d97706;"></span> 👨‍👩‍👧‍👦 Agenda Keluarga</span>
                <span><span class="cal-dot-mark" style="background:#6b7280;"></span> ☕ Waktu Pribadi</span>
            </div>

            {{-- ========================================================= --}}
            {{-- 1. TAMPILAN BULAN (MONTH - DENGAN SPANNING BAR MULTI-HARI) --}}
            {{-- ========================================================= --}}
            @if ($viewMode === 'month')
            <div class="cal-month-box">
                <div class="cal-month-header-row">
                    <div class="cal-head-cell">Senin</div>
                    <div class="cal-head-cell">Selasa</div>
                    <div class="cal-head-cell">Rabu</div>
                    <div class="cal-head-cell">Kamis</div>
                    <div class="cal-head-cell">Jumat</div>
                    <div class="cal-head-cell">Sabtu</div>
                    <div class="cal-head-cell" style="color: #dc2626;">Minggu</div>
                </div>

                @foreach ($weeks as $week)
                <div class="cal-week-row">
                    {{-- Background Grid Kolom Hari --}}
                    <div class="cal-week-bg-grid">
                        @foreach ($week['days'] as $dayData)
                        <div class="cal-bg-cell {{ ! $dayData['isCurrentMonth'] ? 'other-month' : '' }} {{ $dayData['isToday'] ? 'today' : '' }}"></div>
                        @endforeach
                    </div>

                    {{-- Foreground Konten: Angka Tanggal + Spanning Bar + Event Harian --}}
                    <div class="cal-week-fg">
                        {{-- Baris Angka Tanggal --}}
                        <div class="cal-date-num-row">
                            @foreach ($week['days'] as $dayData)
                            <div class="cal-date-num-cell {{ ! $dayData['isCurrentMonth'] ? 'other-month' : '' }}">
                                <span
                                    wire:click="openDay('{{ $dayData['date'] }}')"
                                    title="Lihat jadwal harian {{ $dayData['date'] }}"
                                    class="cal-num {{ $dayData['isToday'] ? 'cal-num-active' : '' }}">
                                    {{ $dayData['dayNumber'] }}
                                </span>
                            </div>
                            @endforeach
                        </div>

                        {{-- Baris Event Multi-Hari Membentang --}}
                        @if (! empty($week['multiDayBars']))
                        <div class="cal-span-grid">
                            @foreach ($week['multiDayBars'] as $bar)
                            @php
                            $item = $bar['schedule'];
                            $cat = $item->category ?? 'pribadi';
                            $pillStyle = match($cat) {
                            'pekerjaan' => 'cal-cat-work',
                            'desa' => 'cal-cat-village',
                            'keluarga' => 'cal-cat-family',
                            default => 'cal-cat-personal',
                            };
                            $startStr = \Carbon\Carbon::parse($item->start_time)->format('d M H:i');
                            $endStr = $item->end_time ? \Carbon\Carbon::parse($item->end_time)->format('d M H:i') : '';
                            $rangeText = $endStr ? "{$startStr} – {$endStr} WIB" : "{$startStr} WIB";
                            $tipData = $buildTooltipData($item, $rangeText);
                            $tipText = $buildTooltipText($tipData);
                            $editUrl = $getEditUrl($item);
                            @endphp
                            <a
                                href="{{ $editUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                style="grid-column: {{ $bar['startCol'] }} / span {{ $bar['spanCols'] }};"
                                class="cal-span-bar {{ $pillStyle }} {{ $bar['continuesLeft'] ? 'cont-left' : '' }} {{ $bar['continuesRight'] ? 'cont-right' : '' }}"
                                title="{{ $tipText }}"
                                @mouseenter="showTip($event, @js($tipData))"
                                @mousemove="moveTip($event)"
                                @mouseleave="hideTip()">
                                <span>{{ \Carbon\Carbon::parse($item->start_time)->format('H:i') }}</span>
                                <span style="overflow: hidden; text-overflow: ellipsis;">{{ $item->title }}</span>
                            </a>
                            @endforeach
                        </div>
                        @endif

                        {{-- Baris Event Harian (1 Hari) --}}
                        <div class="cal-single-events-row">
                            @foreach ($week['days'] as $dayData)
                            <div class="cal-single-cell {{ ! $dayData['isCurrentMonth'] ? 'other-month' : '' }}">
                                @foreach ($dayData['schedules'] as $item)
                                @php
                                $cat = $item->category ?? 'pribadi';
                                $pillStyle = match($cat) {
                                'pekerjaan' => 'cal-cat-work',
                                'desa' => 'cal-cat-village',
                                'keluarga' => 'cal-cat-family',
                                default => 'cal-cat-personal',
                                };
                                $startFormatted = \Carbon\Carbon::parse($item->start_time)->format('H:i');
                                $tipData = $buildTooltipData($item, "{$startFormatted} WIB");
                                $tipText = $buildTooltipText($tipData);
                                $editUrl = $getEditUrl($item);
                                @endphp
                                <a
                                    href="{{ $editUrl }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="cal-event-pill {{ $pillStyle }}"
                                    title="{{ $tipText }}"
                                    @mouseenter="showTip($event, @js($tipData))"
                                    @mousemove="moveTip($event)"
                                    @mouseleave="hideTip()">
                                    <strong>{{ $startFormatted }}</strong> {{ $item->title }}
                                </a>
                                @endforeach
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                @endforeach
            </div>

            {{-- ========================================================= --}}
            {{-- 2. TAMPILAN MINGGU (WEEK - BLOK DURASI PROPORSIONAL)        --}}
            {{-- ========================================================= --}}
            @elseif ($viewMode === 'week')
            @php
            $gridStartHour = 6;
            $gridEndHour = 22;
            $hourPx = 48;
            @endphp
            <div class="cal-week-outer">
                <div class="cal-week-head-grid">
                    <div class="cal-head-cell">Jam</div>
                    @foreach ($weekDays as $wDay)
                    <div
                        wire:click="openDay('{{ $wDay['date'] }}')"
                        class="cal-head-cell"
                        style="cursor: pointer; {{ $wDay['isToday'] ? 'background-color: #fef3c7; color: #b45309;' : ($wDay['isSunday'] ? 'color: #dc2626;' : '') }}">
                        <div style="font-size: 11px; font-weight: 500;">{{ $wDay['dayName'] }}</div>
                        <div style="font-size: 15px; font-weight: 700;">{{ $wDay['dayNumber'] }}</div>
                    </div>
                    @endforeach
                </div>

                @if (! empty($multiDayBars))
                <div style="display: grid; grid-template-columns: 64px minmax(0, 1fr); border-bottom: 1px solid #d1d5db; background: #fafafa;">
                    <div class="cal-hour-col" style="font-size: 10px; font-weight: 700; height: auto;">Multi-Hari</div>
                    <div style="padding: 4px 0; min-width: 0;">
                        <div class="cal-span-grid" style="margin-bottom: 0;">
                            @foreach ($multiDayBars as $bar)
                            @php
                            $item = $bar['schedule'];
                            $cat = $item->category ?? 'pribadi';
                            $pillStyle = match($cat) {
                            'pekerjaan' => 'cal-cat-work',
                            'desa' => 'cal-cat-village',
                            'keluarga' => 'cal-cat-family',
                            default => 'cal-cat-personal',
                            };
                            $startStr = \Carbon\Carbon::parse($item->start_time)->format('d M H:i');
                            $endStr = $item->end_time ? \Carbon\Carbon::parse($item->end_time)->format('d M H:i') : '';
                            $rangeText = $endStr ? "{$startStr} – {$endStr} WIB" : "{$startStr} WIB";
                            $tipData = $buildTooltipData($item, $rangeText);
                            $tipText = $buildTooltipText($tipData);
                            $editUrl = $getEditUrl($item);
                            @endphp
                            <a
                                href="{{ $editUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                style="grid-column: {{ $bar['startCol'] }} / span {{ $bar['spanCols'] }};"
                                class="cal-span-bar {{ $pillStyle }} {{ $bar['continuesLeft'] ? 'cont-left' : '' }} {{ $bar['continuesRight'] ? 'cont-right' : '' }}"
                                title="{{ $tipText }}"
                                @mouseenter="showTip($event, @js($tipData))"
                                @mousemove="moveTip($event)"
                                @mouseleave="hideTip()">
                                <span>{{ \Carbon\Carbon::parse($item->start_time)->format('H:i') }}</span>
                                <span style="overflow: hidden; text-overflow: ellipsis;">{{ $item->title }}</span>
                            </a>
                            @endforeach
                        </div>
                    </div>
                </div>
                @endif

                <div class="cal-week-body-grid" style="--hour-px: {{ $hourPx }}px;">
                    <div class="cal-week-hours-col">
                        @for ($hour = $gridStartHour; $hour <= $gridEndHour; $hour++)
                            <div class="cal-hour-slot-label">{{ str_pad($hour, 2, '0', STR_PAD_LEFT) }}:00</div>
                    @endfor
                </div>

                @foreach ($weekDays as $wDay)
                <div class="cal-week-day-col {{ $wDay['isToday'] ? 'today' : '' }}">
                    @for ($hour = $gridStartHour; $hour <= $gridEndHour; $hour++)
                        <div class="cal-week-hour-bg">
                </div>
                @endfor

                @foreach ($wDay['timedBlocks'] as $block)
                @php
                $item = $block['schedule'];
                $cat = $item->category ?? 'pribadi';
                $pillStyle = match($cat) {
                'pekerjaan' => 'cal-cat-work',
                'desa' => 'cal-cat-village',
                'keluarga' => 'cal-cat-family',
                default => 'cal-cat-personal',
                };
                $topPx = ($block['start_hour_float'] - $gridStartHour) * $hourPx;
                $heightPx = max(24, $block['span_hours'] * $hourPx);
                $startFormatted = \Carbon\Carbon::parse($item->start_time)->format('H:i');
                $endFormatted = \Carbon\Carbon::parse($item->start_time)->copy()->addMinutes((int) round($block['actual_hours'] * 60))->format('H:i');
                $timeRangeLabel = "{$startFormatted} - {$endFormatted} WIB";
                $tipData = $buildTooltipData($item, $timeRangeLabel, $block['hours_label']);
                $tipText = $buildTooltipText($tipData);
                $editUrl = $getEditUrl($item);
                @endphp
                <div
                    class="cal-week-block-wrap"
                    style="top: {{ $topPx }}px; height: {{ $heightPx }}px; z-index: {{ $block['z_index'] }};"
                    @mouseenter="showTip($event, @js($tipData))"
                    @mousemove="moveTip($event)"
                    @mouseleave="hideTip()">
                    <a
                        href="{{ $editUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="cal-week-duration-block {{ $pillStyle }}"
                        title="{{ $tipText }}">
                        <div class="cal-week-block-title">{{ $startFormatted }} {{ $item->title }}</div>
                        @if ($heightPx >= 42)
                        <div class="cal-week-block-meta">{{ $startFormatted }}-{{ $endFormatted }} · {{ $block['hours_label'] }}</div>
                        @endif
                        @if ($heightPx >= 64 && !empty($item->location_name))
                        <div class="cal-week-block-meta">📍 {{ $item->location_name }}</div>
                        @endif
                    </a>
                </div>
                @endforeach
            </div>
            @endforeach
        </div>
        </div>

        {{-- ========================================================= --}}
        {{-- 3. TAMPILAN HARI (DAY - BLOK DURASI PROPORSIONAL)          --}}
        {{-- ========================================================= --}}
        @elseif ($viewMode === 'day')
        @php
        $dayGridStartHour = 5;
        $dayGridEndHour = 23;
        $dayHourPx = 48;
        @endphp
        <div class="cal-week-outer">
            <div class="cal-day-head-grid">
                <div class="cal-head-cell">Jam</div>
                <div class="cal-head-cell" style="text-align: left; padding-left: 12px;">
                    Agenda Tanggal {{ $dayDate->translatedFormat('d F Y') }} ({{ $daySchedules->count() }} Kegiatan)
                </div>
            </div>

            @if ($multiDaySchedules->isNotEmpty())
            <div style="display: grid; grid-template-columns: 72px minmax(0, 1fr); border-bottom: 1px solid #d1d5db; background: #fafafa;">
                <div class="cal-hour-col" style="width: 72px; font-size: 10px; font-weight: 700;">Multi-Hari</div>
                <div style="padding: 8px 10px; border-right: 1px solid #e5e7eb;">
                    @foreach ($multiDaySchedules as $item)
                    @php
                    $cat = $item->category ?? 'pribadi';
                    $pillStyle = match($cat) {
                    'pekerjaan' => 'cal-cat-work',
                    'desa' => 'cal-cat-village',
                    'keluarga' => 'cal-cat-family',
                    default => 'cal-cat-personal',
                    };
                    $startStr = \Carbon\Carbon::parse($item->start_time)->format('d M H:i');
                    $endStr = $item->end_time ? \Carbon\Carbon::parse($item->end_time)->format('d M H:i') : '';
                    $editUrl = $getEditUrl($item);
                    @endphp
                    <a
                        href="{{ $editUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="cal-day-card {{ $pillStyle }}">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <strong>{{ $item->title }}</strong>
                            <span style="font-family: monospace; font-size: 11px;">
                                {{ $startStr }} – {{ $endStr }} WIB ({{ $formatHours($item->duration_hours) }})
                            </span>
                        </div>
                        <div style="font-size: 11px; margin-top: 2px; opacity: 0.9;">
                            📁 Proyek: {{ $item->project?->title ?: '-' }}
                            · 📍 {{ $item->location_name ?: '-' }}
                        </div>
                    </a>
                    @endforeach
                </div>
            </div>
            @endif

            <div class="cal-day-body-grid" style="--hour-px: {{ $dayHourPx }}px;">
                <div class="cal-week-hours-col">
                    @for ($hour = $dayGridStartHour; $hour <= $dayGridEndHour; $hour++)
                        <div class="cal-hour-slot-label" style="border-right: 1px solid #d1d5db;">{{ str_pad($hour, 2, '0', STR_PAD_LEFT) }}:00</div>
                @endfor
            </div>

            <div class="cal-week-day-col {{ $dayDate->isToday() ? 'today' : '' }}">
                @for ($hour = $dayGridStartHour; $hour <= $dayGridEndHour; $hour++)
                    <div class="cal-week-hour-bg">
            </div>
            @endfor

            @foreach ($dayTimedBlocks as $block)
            @php
            $item = $block['schedule'];
            $cat = $item->category ?? 'pribadi';
            $pillStyle = match($cat) {
            'pekerjaan' => 'cal-cat-work',
            'desa' => 'cal-cat-village',
            'keluarga' => 'cal-cat-family',
            default => 'cal-cat-personal',
            };
            $topPx = ($block['start_hour_float'] - $dayGridStartHour) * $dayHourPx;
            $heightPx = max(32, $block['span_hours'] * $dayHourPx);
            $startFormatted = \Carbon\Carbon::parse($item->start_time)->format('H:i');
            $endFormatted = \Carbon\Carbon::parse($item->start_time)->copy()->addMinutes((int) round($block['actual_hours'] * 60))->format('H:i');
            $timeRangeLabel = "{$startFormatted} - {$endFormatted} WIB";
            $tipData = $buildTooltipData($item, $timeRangeLabel, $block['hours_label']);
            $tipText = $buildTooltipText($tipData);
            $editUrl = $getEditUrl($item);
            @endphp
            <div
                class="cal-week-block-wrap"
                style="top: {{ $topPx }}px; height: {{ $heightPx }}px; z-index: {{ $block['z_index'] }}; left: 6px; right: 6px;"
                @mouseenter="showTip($event, @js($tipData))"
                @mousemove="moveTip($event)"
                @mouseleave="hideTip()">
                <a
                    href="{{ $editUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="cal-week-duration-block {{ $pillStyle }}"
                    style="padding: 6px 10px;"
                    title="{{ $tipText }}">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px;">
                        <strong class="cal-week-block-title">{{ $item->title }}</strong>
                        <span style="font-family: monospace; font-size: 11px; white-space: nowrap; font-weight: 700;">
                            {{ $timeRangeLabel }} ({{ $block['hours_label'] }})
                        </span>
                    </div>
                    @if ($heightPx >= 44)
                    <div class="cal-week-block-meta" style="font-size: 11px;">
                        📁 Proyek: {{ $item->project?->title ?: '-' }} · 📍 {{ $item->location_name ?: '-' }}
                    </div>
                    @endif
                </a>
            </div>
            @endforeach
        </div>
        </div>
        </div>

        {{-- ========================================================= --}}
        {{-- 4. TAMPILAN TAHUN (YEAR - 12 MINI KALENDER)               --}}
        {{-- ========================================================= --}}
        @elseif ($viewMode === 'year')
        <div class="cal-year-grid">
            @foreach ($yearMonths as $mBlock)
            <div class="cal-mini-card">
                <div class="cal-mini-title">{{ $mBlock['monthName'] }}</div>
                <div class="cal-mini-grid">
                    <span class="cal-mini-head">S</span>
                    <span class="cal-mini-head">S</span>
                    <span class="cal-mini-head">R</span>
                    <span class="cal-mini-head">K</span>
                    <span class="cal-mini-head">J</span>
                    <span class="cal-mini-head">S</span>
                    <span class="cal-mini-head" style="color: #dc2626;">M</span>

                    @foreach ($mBlock['cells'] as $miniCell)
                    @php
                    $miniClass = 'cal-mini-day';
                    if (! $miniCell['isCurrentMonth']) $miniClass .= ' muted';
                    if ($miniCell['isToday']) $miniClass .= ' today';
                    @endphp
                    <button
                        type="button"
                        wire:click="openDay('{{ $miniCell['date'] }}')"
                        title="{{ $miniCell['date'] }} ({{ $miniCell['eventCount'] }} agenda)"
                        class="{{ $miniClass }}">
                        <span>{{ $miniCell['dayNumber'] }}</span>
                        @if ($miniCell['eventCount'] > 0)
                        <span class="cal-mini-dot"></span>
                        @endif
                    </button>
                    @endforeach
                </div>
            </div>
            @endforeach
        </div>
        @endif
        </div>
    </x-filament::section>
</x-filament-widgets::widget>