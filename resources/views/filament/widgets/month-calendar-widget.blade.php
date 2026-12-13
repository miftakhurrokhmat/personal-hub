<x-filament-widgets::widget>
    <x-filament::section>
        <style>
            .cal-wrap {
                width: 100%;
                font-family: inherit;
            }

            /* Baris 1: Judul & Navigasi Utama */
            .cal-nav-bar {
                display: flex;
                flex-wrap: wrap;
                justify-content: space-between;
                align-items: center;
                gap: 12px;
                padding-bottom: 12px;
                margin-bottom: 12px;
                border-bottom: 1px solid #e5e7eb;
            }

            .cal-brand-group {
                display: flex;
                align-items: center;
                gap: 10px;
                flex-wrap: wrap;
            }

            .cal-period-badge {
                background: #fef3c7;
                color: #b45309;
                padding: 4px 10px;
                border-radius: 7px;
                font-weight: 700;
                font-size: 12.5px;
                border: 1px solid #fde68a;
                line-height: 1.2;
            }

            .cal-controls-group {
                display: flex;
                align-items: center;
                gap: 6px;
                flex-wrap: wrap;
            }

            /* Baris 2: Layer Kalender (Jawa/Hijriah) + Filter Kategori */
            .cal-subbar {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: space-between;
                gap: 10px;
                padding: 8px 12px;
                margin-bottom: 14px;
                border-radius: 10px;
                background: #f9fafb;
                border: 1px solid #e5e7eb;
            }

            .cal-layer-group {
                display: flex;
                align-items: center;
                gap: 6px;
                flex-wrap: wrap;
            }

            .cal-layer-btn {
                display: inline-flex;
                align-items: center;
                gap: 5px;
                height: 28px;
                padding: 0 11px;
                font-size: 11.5px;
                font-weight: 600;
                border-radius: 7px;
                border: 1px solid #d1d5db;
                background: #ffffff;
                color: #4b5563;
                cursor: pointer;
                transition: all 0.15s ease;
            }

            .cal-layer-btn:hover {
                background: #f3f4f6;
            }

            .cal-layer-btn.active-jawa {
                background: #fef3c7;
                color: #92400e;
                border-color: #f59e0b;
            }

            .cal-layer-btn.active-hijri {
                background: #ecfdf5;
                color: #065f46;
                border-color: #10b981;
            }

            .cal-meta-pill {
                display: inline-flex;
                align-items: center;
                height: 28px;
                padding: 0 10px;
                border-radius: 7px;
                background: #ffffff;
                border: 1px solid #a7f3d0;
                color: #047857;
                font-size: 11.5px;
                font-weight: 600;
            }

            .cal-legend-bar {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 6px;
                font-size: 11.5px;
                color: #4b5563;
            }

            .cal-filter-pill {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                height: 28px;
                padding: 0 10px;
                border-radius: 9999px;
                border: 1px solid #d1d5db;
                background: #ffffff;
                color: #374151;
                font-size: 11.5px;
                font-weight: 500;
                cursor: pointer;
                transition: all 0.15s ease;
            }

            .cal-filter-pill:hover {
                border-color: #9ca3af;
            }

            .cal-filter-pill.inactive {
                opacity: 0.48;
                text-decoration: line-through;
                background: #f3f4f6;
            }

            .cal-dot-mark {
                display: inline-block;
                width: 8px;
                height: 8px;
                border-radius: 50%;
                flex-shrink: 0;
            }

            /* Month Grid Berbasis CSS Grid agar Bar Multi-Hari Membentang Lurus Ala Google Calendar */
            .cal-month-box {
                border-top: 1px solid #d1d5db;
                border-left: 1px solid #d1d5db;
                background: #ffffff;
                border-radius: 8px;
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
                font-size: 12.5px;
                font-weight: 700;
                text-align: center;
                padding: 8px 4px;
                border-right: 1px solid #d1d5db;
                border-bottom: 1px solid #d1d5db;
                min-width: 0;
            }

            .cal-week-row {
                position: relative;
                min-height: 116px;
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
                padding: 5px 6px 2px 6px;
                min-width: 0;
                display: flex;
                align-items: flex-start;
                justify-content: space-between;
                gap: 4px;
            }

            .cal-date-num-cell.other-month {
                opacity: 0.5;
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
                flex-shrink: 0;
            }

            .cal-num:hover {
                background-color: #e5e7eb;
            }

            .cal-num-active {
                background-color: #f59e0b !important;
                color: #ffffff !important;
            }

            .cal-cell-meta {
                text-align: right;
                line-height: 1.15;
                min-width: 0;
            }

            .cal-pasaran-tag {
                display: block;
                font-size: 10px;
                font-weight: 700;
                color: #b45309;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            .cal-hijri-tag {
                display: block;
                font-size: 9.5px;
                font-weight: 600;
                color: #047857;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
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
                opacity: 0.5;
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

            /* Warna Teks Status di Kalender: Terlaksana = Hijau, Batal = Merah */
            .cal-status-terlaksana {
                color: #15803d !important;
                font-weight: 700 !important;
            }

            .cal-status-batal {
                color: #dc2626 !important;
                font-weight: 700 !important;
                text-decoration: line-through !important;
            }

            /* Dropdown Google Calendar Switcher */
            .cal-view-dropdown {
                position: relative;
                display: inline-block;
            }

            .cal-view-btn {
                display: inline-flex;
                align-items: center;
                gap: 7px;
                height: 28px;
                padding: 0 11px;
                font-size: 12px;
                font-weight: 600;
                color: #374151;
                background: #ffffff;
                border: 1px solid #d1d5db;
                border-radius: 7px;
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
                border-radius: 8px;
                overflow-x: auto;
                overflow-y: visible;
            }

            .cal-week-head-grid {
                display: grid;
                grid-template-columns: 64px repeat(7, minmax(125px, 1fr));
                background: #f3f4f6;
            }

            .cal-week-body-grid {
                --hour-px: 48px;
                display: grid;
                grid-template-columns: 64px repeat(7, minmax(125px, 1fr));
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
                width: 310px;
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

            .cal-mini-sub {
                text-align: center;
                font-size: 10px;
                font-weight: 600;
                color: #047857;
                margin-top: -4px;
                margin-bottom: 6px;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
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
                min-height: 30px;
                padding: 2px 0;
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

            .cal-mini-day.has-hijri-1 {
                outline: 1px solid #10b981;
                background: #ecfdf5;
            }

            .cal-mini-day.today.has-hijri-1 {
                background: #f59e0b;
                outline: none;
            }

            .cal-mini-num-terlaksana {
                color: #15803d;
                font-weight: 700;
            }

            .cal-mini-num-batal {
                color: #dc2626;
                font-weight: 700;
            }

            .cal-mini-day.today .cal-mini-num-terlaksana,
            .cal-mini-day.today .cal-mini-num-batal {
                color: #ffffff;
            }

            .cal-mini-pasaran {
                font-size: 8px;
                font-weight: 700;
                line-height: 1;
                color: #b45309;
                margin-top: 1px;
            }

            .cal-mini-day.today .cal-mini-pasaran {
                color: #fffbeb;
            }

            .cal-mini-dots {
                display: inline-flex;
                align-items: center;
                gap: 2px;
                margin-top: 1px;
            }

            .cal-mini-dot {
                width: 4px;
                height: 4px;
                border-radius: 50%;
                background: #2563eb;
            }

            .cal-mini-dot-terlaksana {
                width: 4px;
                height: 4px;
                border-radius: 50%;
                background: #15803d;
            }

            .cal-mini-dot-batal {
                width: 4px;
                height: 4px;
                border-radius: 50%;
                background: #dc2626;
            }

            .cal-mini-dot-hijri {
                width: 4px;
                height: 4px;
                border-radius: 50%;
                background: #10b981;
            }

            .cal-mini-day.today .cal-mini-dot,
            .cal-mini-day.today .cal-mini-dot-terlaksana,
            .cal-mini-day.today .cal-mini-dot-batal,
            .cal-mini-day.today .cal-mini-dot-hijri {
                background: #ffffff;
            }

            .cal-year-legend {
                margin-top: 10px;
                display: flex;
                flex-wrap: wrap;
                gap: 12px;
                font-size: 11px;
                color: #6b7280;
            }
        </style>

        @php
        $modeOptions = [
        'day' => ['Hari', 'D'],
        'week' => ['Minggu', 'W'],
        'month' => ['Bulan', 'M'],
        'year' => ['Tahun', 'Y'],
        ];

        $categoryFilters = [
        'pekerjaan' => ['label' => '💼 Pekerjaan (Kampus / IT / Asesor)', 'color' => '#2563eb'],
        'desa' => ['label' => '🌾 Kegiatan Warga Desa', 'color' => '#059669'],
        'keluarga' => ['label' => '👨‍👩‍👧‍👦 Agenda Keluarga', 'color' => '#d97706'],
        'pribadi' => ['label' => '☕ Waktu Pribadi', 'color' => '#6b7280'],
        ];

        $pasaranCode = fn (?string $p): string => match ($p) {
        'Legi' => 'L',
        'Pahing' => 'P',
        'Pon' => 'Po',
        'Wage' => 'W',
        'Kliwon' => 'K',
        default => '',
        };

        $statusClass = fn ($item): string => match ($item->status ?? 'rencana') {
        'terlaksana' => 'cal-status-terlaksana',
        'batal' => 'cal-status-batal',
        default => '',
        };

        $statusLabel = fn ($item): string => match ($item->status ?? 'rencana') {
        'terlaksana' => 'Terlaksana',
        'batal' => 'Batal',
        default => 'Rencana',
        };

        $formatHours = function ($hours): string {
        return \App\Filament\Widgets\MonthCalendarWidget::formatHoursComma((float) $hours) . ' Jam';
        };

        $formatDateMeta = function (?array $meta) use ($showJavanese, $showHijri): string {
        if (! $meta) {
        return '';
        }
        $parts = [];
        if ($showJavanese && ! empty($meta['weton'])) {
        $parts[] = $meta['weton'];
        }
        if ($showHijri && ! empty($meta['hijri_full'])) {
        $parts[] = $meta['hijri_full'];
        }
        return implode(' • ', $parts);
        };

        $buildTooltipData = function ($item, string $timeText, ?string $hoursLabel = null, ?array $meta = null) use ($formatHours, $formatDateMeta, $statusLabel): array {
        $cat = $item->category ?: 'pribadi';
        $projectTitle = $item->project?->title ?: '-';
        $locationName = $item->location_name ?: '-';
        $labelJam = $hoursLabel ?? $formatHours($item->duration_hours);
        $metaText = $formatDateMeta($meta) ?: '-';

        return [
        'title' => $item->title,
        'status' => $statusLabel($item),
        'time' => "{$timeText} ({$labelJam})",
        'category' => ucfirst($cat),
        'project' => $projectTitle,
        'location' => $locationName,
        'calendar' => $metaText,
        ];
        };

        $getEditUrl = function ($item): string {
        return \Illuminate\Support\Facades\Route::has('filament.admin.resources.schedules.edit')
        ? route('filament.admin.resources.schedules.edit', ['record' => $item->id])
        : url("/admin/schedules/{$item->id}/edit");
        };

        $activeDateMeta = $calendarMeta[$currentDate] ?? null;
        $activeDateSummary = $formatDateMeta($activeDateMeta);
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
                    status: '',
                    time: '',
                    calendar: '',
                    category: '',
                    project: '',
                    location: ''
                },
                dragStartHour: 5,
                dragEndHour: 24,
                dragHourPx: 48,
                dragSnapMin: 15,
                isDragging: false,
                dragDate: '',
                anchorMin: 0,
                dragStartMin: 0,
                dragEndMin: 0,
                modalOpen: false,
                submitting: false,
                form: {
                    title: '',
                    date: '',
                    start_time: '08:00',
                    end_time: '09:00',
                    category: 'pekerjaan',
                    status: 'rencana',
                    location_name: ''
                },
                bpModalOpen: false,
                bpSubmitting: false,
                bpForm: {
                    start_date: '{{ $currentDate }}',
                    end_date: '{{ $currentDate }}',
                    category: 'pribadi',
                    status: 'rencana',
                    title: 'BP',
                    location_name: ''
                },
                openBpModal() {
                    this.hideTip();
                    const activeDate = this.$wire?.currentDate || '{{ $currentDate }}';
                    this.bpForm = {
                        start_date: activeDate,
                        end_date: activeDate,
                        category: 'pribadi',
                        status: 'rencana',
                        title: 'BP',
                        location_name: ''
                    };
                    this.bpModalOpen = true;
                },
                closeBpModal() {
                    this.bpModalOpen = false;
                },
                async submitBpSchedule() {
                    if (this.bpSubmitting) return;
                    this.bpSubmitting = true;
                    try {
                        await this.$wire.createBpSchedule({ ...this.bpForm });
                        this.bpModalOpen = false;
                    } finally {
                        this.bpSubmitting = false;
                    }
                },
                yToMinutes(clientY) {
                    const el = this.$refs.dayGridArea;
                    if (!el) return this.dragStartHour * 60;
                    const rect = el.getBoundingClientRect();
                    const offsetY = Math.max(0, Math.min(clientY - rect.top, rect.height));
                    const rawMin = (this.dragStartHour * 60) + (offsetY / this.dragHourPx) * 60;
                    const snapped = Math.round(rawMin / this.dragSnapMin) * this.dragSnapMin;
                    return Math.max(this.dragStartHour * 60, Math.min(snapped, this.dragEndHour * 60));
                },
                formatMinutes(totalMin) {
                    const clamped = Math.min(totalMin, (23 * 60) + 59);
                    const h = String(Math.floor(clamped / 60)).padStart(2, '0');
                    const m = String(clamped % 60).padStart(2, '0');
                    return `${h}:${m}`;
                },
                get selectionTopPx() {
                    return ((this.dragStartMin - (this.dragStartHour * 60)) / 60) * this.dragHourPx;
                },
                get selectionHeightPx() {
                    return Math.max(20, ((this.dragEndMin - this.dragStartMin) / 60) * this.dragHourPx);
                },
                onDayDragStart(e, dateStr) {
                    if (this.modalOpen || this.bpModalOpen) return;
                    if (e.pointerType === 'mouse' && e.button !== 0) return;
                    if (e.target.closest('[data-event-item]')) return;

                    this.hideTip();
                    const minVal = this.yToMinutes(e.clientY);
                    this.isDragging = true;
                    this.dragDate = dateStr;
                    this.anchorMin = minVal;
                    this.dragStartMin = minVal;
                    this.dragEndMin = Math.min(minVal + 30, this.dragEndHour * 60);
                },
                onDayDragMove(e) {
                    if (!this.isDragging) return;
                    const curMin = this.yToMinutes(e.clientY);
                    if (curMin >= this.anchorMin) {
                        this.dragStartMin = this.anchorMin;
                        this.dragEndMin = Math.max(curMin, this.anchorMin + this.dragSnapMin);
                    } else {
                        this.dragStartMin = curMin;
                        this.dragEndMin = this.anchorMin;
                    }
                },
                onDayDragEnd() {
                    if (!this.isDragging) return;
                    this.isDragging = false;

                    this.form.title = '';
                    this.form.location_name = '';
                    this.form.status = 'rencana';
                    this.form.date = this.dragDate;
                    this.form.start_time = this.formatMinutes(this.dragStartMin);
                    this.form.end_time = this.formatMinutes(this.dragEndMin);
                    this.modalOpen = true;

                    this.$nextTick(() => this.$refs.titleInput?.focus());
                },
                closeQuickModal() {
                    this.modalOpen = false;
                },
                async submitQuickSchedule() {
                    if (this.submitting) return;
                    this.submitting = true;
                    try {
                        await this.$wire.createQuickSchedule({ ...this.form });
                        this.modalOpen = false;
                    } finally {
                        this.submitting = false;
                    }
                },
                showTip(e, payload) {
                    if (this.isDragging) return;
                    const pad = 14;
                    const tipW = 310;
                    const tipH = 170;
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
                    if (!this.hoverTip.visible || this.isDragging) return;
                    const pad = 14;
                    const tipW = 310;
                    const tipH = 170;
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
                    if (this.modalOpen || this.bpModalOpen) return;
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
            @pointermove.window="onDayDragMove($event)"
            @pointerup.window="onDayDragEnd($event)"
            @keydown.window="handleShortcut($event)"
            @scroll.window="hideTip()">

            {{-- Floating Hover Tooltip --}}
            <div
                x-show="hoverTip.visible"
                x-cloak
                class="cal-custom-tooltip"
                :style="`left: ${hoverTip.x}px; top: ${hoverTip.y}px;`">
                <div class="cal-custom-tooltip-row"><strong>• Agenda:</strong> <span x-text="hoverTip.title"></span></div>
                <div class="cal-custom-tooltip-row"><strong>• Status:</strong> <span x-text="hoverTip.status"></span></div>
                <div class="cal-custom-tooltip-row"><strong>• Waktu:</strong> <span x-text="hoverTip.time"></span></div>
                <div class="cal-custom-tooltip-row"><strong>• Kalender:</strong> <span x-text="hoverTip.calendar"></span></div>
                <div class="cal-custom-tooltip-row"><strong>• Kategori:</strong> <span x-text="hoverTip.category"></span></div>
                <div class="cal-custom-tooltip-row"><strong>• Proyek / Pekerjaan:</strong> <span x-text="hoverTip.project"></span></div>
                <div class="cal-custom-tooltip-row"><strong>• Tempat / Link:</strong> <span x-text="hoverTip.location"></span></div>
            </div>

            {{-- Baris 1: Judul & Navigasi Utama --}}
            <div class="cal-nav-bar">
                <div class="cal-brand-group">
                    <span style="font-size: 20px; line-height: 1;">🗓️</span>
                    <strong style="font-size: 17px; color: #111827; line-height: 1.2;">Agenda & Kalender Kegiatan</strong>
                    <span class="cal-period-badge">{{ $periodTitle }}</span>
                </div>

                <div class="cal-controls-group">
                    @if ($viewMode === 'day')
                    <button
                        type="button"
                        @click.stop="openBpModal()"
                        style="display: inline-flex; align-items: center; gap: 5px; height: 28px; padding: 0 11px; font-size: 11.5px; font-weight: 700; border-radius: 7px; border: 1px solid #d97706; background: #d97706; color: #ffffff; cursor: pointer; box-shadow: 0 1px 2px rgba(0, 0, 0, 0.06);">
                        <span>+</span>
                        <span>Add BP</span>
                    </button>
                    @endif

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

            {{-- Baris 2: Layer Kalender & Filter Kategori --}}
            <div class="cal-subbar">
                <div class="cal-layer-group">
                    <button
                        type="button"
                        wire:click="$toggle('showJavanese')"
                        title="Tampilkan / sembunyikan Pasaran Jawa"
                        class="cal-layer-btn {{ $showJavanese ? 'active-jawa' : '' }}">
                        <span>Pasaran Jawa</span>
                    </button>

                    <button
                        type="button"
                        wire:click="$toggle('showHijri')"
                        title="Tampilkan / sembunyikan Kalender Hijriah"
                        class="cal-layer-btn {{ $showHijri ? 'active-hijri' : '' }}">
                        <span>Kalender Hijriah</span>
                    </button>

                    @if ($activeDateSummary !== '')
                    <span class="cal-meta-pill">{{ $activeDateSummary }}</span>
                    @endif
                </div>

                <div class="cal-legend-bar">
                    @foreach ($categoryFilters as $catKey => $cfg)
                    @php
                    $isActive = in_array($catKey, $activeCategories, true);
                    @endphp
                    <button
                        type="button"
                        wire:click="toggleCategory('{{ $catKey }}')"
                        class="cal-filter-pill {{ ! $isActive ? 'inactive' : '' }}"
                        title="Klik untuk menyaring kategori">
                        <span class="cal-dot-mark" style="background: {{ $cfg['color'] }};"></span>
                        <span>{{ $cfg['label'] }}</span>
                    </button>
                    @endforeach

                    @if (count($activeCategories) < count($categoryFilters))
                        <button
                        type="button"
                        wire:click="resetCategories"
                        style="font-size: 11px; font-weight: 700; color: #b45309; text-decoration: underline; background: transparent; border: none; cursor: pointer; padding: 0 4px;">
                        Reset
                        </button>
                        @endif
                </div>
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
                    <div class="cal-week-bg-grid">
                        @foreach ($week['days'] as $dayData)
                        <div class="cal-bg-cell {{ ! $dayData['isCurrentMonth'] ? 'other-month' : '' }} {{ $dayData['isToday'] ? 'today' : '' }}"></div>
                        @endforeach
                    </div>

                    <div class="cal-week-fg">
                        <div class="cal-date-num-row">
                            @foreach ($week['days'] as $dayData)
                            @php
                            $dMeta = $dayData['meta'] ?? null;
                            $cellTitle = "Lihat jadwal harian {$dayData['date']}" . ($formatDateMeta($dMeta) ? " • " . $formatDateMeta($dMeta) : '');
                            @endphp
                            <div class="cal-date-num-cell {{ ! $dayData['isCurrentMonth'] ? 'other-month' : '' }}">
                                <span
                                    wire:click="openDay('{{ $dayData['date'] }}')"
                                    title="{{ $cellTitle }}"
                                    class="cal-num {{ $dayData['isToday'] ? 'cal-num-active' : '' }}">
                                    {{ $dayData['dayNumber'] }}
                                </span>

                                @if ($dMeta && ($showJavanese || $showHijri))
                                <div class="cal-cell-meta" title="{{ $formatDateMeta($dMeta) }}">
                                    @if ($showJavanese && ! empty($dMeta['pasaran']))
                                    <span class="cal-pasaran-tag">{{ $dMeta['pasaran'] }}</span>
                                    @endif
                                    @if ($showHijri && ! empty($dMeta['hijri_short']))
                                    <span class="cal-hijri-tag">{{ $dMeta['hijri_short'] }}</span>
                                    @endif
                                </div>
                                @endif
                            </div>
                            @endforeach
                        </div>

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
                            $evStartCarbon = \Carbon\Carbon::parse($item->start_time);
                            $evMeta = $calendarMeta[$evStartCarbon->format('Y-m-d')] ?? null;
                            $startStr = $evStartCarbon->format('d M H:i');
                            $endStr = $item->end_time ? \Carbon\Carbon::parse($item->end_time)->format('d M H:i') : '';
                            $rangeText = $endStr ? "{$startStr} – {$endStr} WIB" : "{$startStr} WIB";
                            $tipData = $buildTooltipData($item, $rangeText, null, $evMeta);
                            $editUrl = $getEditUrl($item);
                            $stClass = $statusClass($item);
                            @endphp
                            <a
                                href="{{ $editUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                style="grid-column: {{ $bar['startCol'] }} / span {{ $bar['spanCols'] }};"
                                class="cal-span-bar {{ $pillStyle }} {{ $stClass }} {{ $bar['continuesLeft'] ? 'cont-left' : '' }} {{ $bar['continuesRight'] ? 'cont-right' : '' }}"
                                @mouseenter="showTip($event, @js($tipData))"
                                @mousemove="moveTip($event)"
                                @mouseleave="hideTip()">
                                <span>{{ $evStartCarbon->format('H:i') }}</span>
                                <span style="overflow: hidden; text-overflow: ellipsis;" class="{{ $stClass }}">{{ $item->title }}</span>
                            </a>
                            @endforeach
                        </div>
                        @endif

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
                                $tipData = $buildTooltipData($item, "{$startFormatted} WIB", null, $dayData['meta'] ?? null);
                                $editUrl = $getEditUrl($item);
                                $stClass = $statusClass($item);
                                @endphp
                                <a
                                    href="{{ $editUrl }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="cal-event-pill {{ $pillStyle }} {{ $stClass }}"
                                    @mouseenter="showTip($event, @js($tipData))"
                                    @mousemove="moveTip($event)"
                                    @mouseleave="hideTip()">
                                    <strong>{{ $startFormatted }}</strong> <span class="{{ $stClass }}">{{ $item->title }}</span>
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
                    @php
                    $wMeta = $wDay['meta'] ?? null;
                    @endphp
                    <div
                        wire:click="openDay('{{ $wDay['date'] }}')"
                        class="cal-head-cell"
                        style="cursor: pointer; {{ $wDay['isToday'] ? 'background-color: #fef3c7; color: #b45309;' : ($wDay['isSunday'] ? 'color: #dc2626;' : '') }}">
                        <div style="font-size: 11px; font-weight: 500;">{{ $wDay['dayName'] }}</div>
                        <div style="font-size: 15px; font-weight: 700;">{{ $wDay['dayNumber'] }}</div>
                        @if ($wMeta && ($showJavanese || $showHijri))
                        <div style="font-size: 10px; font-weight: 600; margin-top: 2px; line-height: 1.2;">
                            @if ($showJavanese && ! empty($wMeta['pasaran']))
                            <span style="color: #b45309;">{{ $wMeta['pasaran'] }}</span>
                            @endif
                            @if ($showJavanese && $showHijri && ! empty($wMeta['hijri_short']))
                            <span>•</span>
                            @endif
                            @if ($showHijri && ! empty($wMeta['hijri_short']))
                            <span style="color: #047857;">{{ $wMeta['hijri_short'] }}</span>
                            @endif
                        </div>
                        @endif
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
                            $evStartCarbon = \Carbon\Carbon::parse($item->start_time);
                            $evMeta = $calendarMeta[$evStartCarbon->format('Y-m-d')] ?? null;
                            $startStr = $evStartCarbon->format('d M H:i');
                            $endStr = $item->end_time ? \Carbon\Carbon::parse($item->end_time)->format('d M H:i') : '';
                            $rangeText = $endStr ? "{$startStr} – {$endStr} WIB" : "{$startStr} WIB";
                            $tipData = $buildTooltipData($item, $rangeText, null, $evMeta);
                            $editUrl = $getEditUrl($item);
                            $stClass = $statusClass($item);
                            @endphp
                            <a
                                href="{{ $editUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                style="grid-column: {{ $bar['startCol'] }} / span {{ $bar['spanCols'] }};"
                                class="cal-span-bar {{ $pillStyle }} {{ $stClass }} {{ $bar['continuesLeft'] ? 'cont-left' : '' }} {{ $bar['continuesRight'] ? 'cont-right' : '' }}"
                                @mouseenter="showTip($event, @js($tipData))"
                                @mousemove="moveTip($event)"
                                @mouseleave="hideTip()">
                                <span>{{ $evStartCarbon->format('H:i') }}</span>
                                <span style="overflow: hidden; text-overflow: ellipsis;" class="{{ $stClass }}">{{ $item->title }}</span>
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
                $tipData = $buildTooltipData($item, $timeRangeLabel, $block['hours_label'], $wDay['meta'] ?? null);
                $editUrl = $getEditUrl($item);
                $stClass = $statusClass($item);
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
                        class="cal-week-duration-block {{ $pillStyle }}">
                        <div class="cal-week-block-title {{ $stClass }}">{{ $startFormatted }} {{ $item->title }}</div>
                        @if ($heightPx >= 42)
                        <div class="cal-week-block-meta {{ $stClass }}">{{ $startFormatted }}-{{ $endFormatted }} · {{ $block['hours_label'] }}</div>
                        @endif
                        @if ($heightPx >= 64 && !empty($item->location_name))
                        <div class="cal-week-block-meta {{ $stClass }}">📍 {{ $item->location_name }}</div>
                        @endif
                    </a>
                </div>
                @endforeach
            </div>
            @endforeach
        </div>
        </div>

        {{-- ========================================================= --}}
        {{-- 3. TAMPILAN HARI (DAY - BLOK DURASI + DRAG TO CREATE)      --}}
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
                <div class="cal-head-cell" style="text-align: left; padding-left: 12px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;">
                    <span>Agenda Tanggal {{ $dayDate->translatedFormat('d F Y') }} ({{ $daySchedules->count() }} Kegiatan)</span>
                    @if ($activeDateSummary !== '')
                    <span style="font-size: 12px; font-weight: 600; color: #047857;">{{ $activeDateSummary }}</span>
                    @endif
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
                    $stClass = $statusClass($item);
                    @endphp
                    <a
                        href="{{ $editUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="cal-day-card {{ $pillStyle }}">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <strong class="{{ $stClass }}">{{ $item->title }}</strong>
                            <span style="font-family: monospace; font-size: 11px;" class="{{ $stClass }}">
                                {{ $startStr }} – {{ $endStr }} WIB ({{ $formatHours($item->duration_hours) }})
                            </span>
                        </div>
                        <div style="font-size: 11px; margin-top: 2px; opacity: 0.9;" class="{{ $stClass }}">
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

            <div
                x-ref="dayGridArea"
                @pointerdown="onDayDragStart($event, '{{ $dayDate->format('Y-m-d') }}')"
                :style="isDragging ? 'touch-action: none; cursor: ns-resize;' : 'cursor: crosshair;'"
                class="cal-week-day-col {{ $dayDate->isToday() ? 'today' : '' }}">
                @for ($hour = $dayGridStartHour; $hour <= $dayGridEndHour; $hour++)
                    <div class="cal-week-hour-bg">
            </div>
            @endfor

            <template x-if="isDragging || modalOpen">
                <div
                    :style="`position: absolute; left: 6px; right: 6px; top: ${selectionTopPx}px; height: ${selectionHeightPx}px; background: rgba(22, 163, 74, 0.16); border: 1.5px solid #16a34a; border-radius: 6px; padding: 5px 10px; pointer-events: none; z-index: 50; box-sizing: border-box;`">
                    <div style="font-size: 12px; font-weight: 700; color: #15803d;">
                        <span x-text="form.title || '(Jadwal Baru)'"></span>
                    </div>
                    <div style="font-size: 11px; font-weight: 600; color: #166534; font-family: monospace;">
                        <span x-text="`${form.start_time} – ${form.end_time} WIB`"></span>
                    </div>
                </div>
            </template>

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
            $tipData = $buildTooltipData($item, $timeRangeLabel, $block['hours_label'], $dayMeta ?? null);
            $editUrl = $getEditUrl($item);
            $stClass = $statusClass($item);
            @endphp
            <div
                data-event-item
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
                    style="padding: 6px 10px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px;">
                        <strong class="cal-week-block-title {{ $stClass }}">{{ $item->title }}</strong>
                        <span style="font-family: monospace; font-size: 11px; white-space: nowrap; font-weight: 700;" class="{{ $stClass }}">
                            {{ $timeRangeLabel }} ({{ $block['hours_label'] }})
                        </span>
                    </div>
                    @if ($heightPx >= 44)
                    <div class="cal-week-block-meta {{ $stClass }}" style="font-size: 11px;">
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
            @php
            $hijriMonthsInBlock = collect($mBlock['cells'])
            ->filter(fn ($c) => $c['isCurrentMonth'] && ! empty($c['meta']['hijri_month']))
            ->map(fn ($c) => $c['meta']['hijri_month'])
            ->unique()
            ->values();

            $hijriYearInBlock = collect($mBlock['cells'])
            ->first(fn ($c) => $c['isCurrentMonth'] && ! empty($c['meta']['hijri_year']))['meta']['hijri_year'] ?? '';

            $monthHijriSummary = $hijriMonthsInBlock->isNotEmpty()
            ? $hijriMonthsInBlock->implode(' – ') . ($hijriYearInBlock ? " {$hijriYearInBlock} H" : '')
            : '';
            @endphp
            <div class="cal-mini-card">
                <div class="cal-mini-title">{{ $mBlock['monthName'] }}</div>
                @if ($showHijri && $monthHijriSummary !== '')
                <div class="cal-mini-sub" title="{{ $monthHijriSummary }}">{{ $monthHijriSummary }}</div>
                @endif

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
                    $mMeta = $miniCell['meta'] ?? null;
                    $isHijriFirst = (string) ($mMeta['hijri_day'] ?? '') === '1';
                    $hasTerlaksana = ! empty($miniCell['hasTerlaksana']);
                    $hasBatal = ! empty($miniCell['hasBatal']);

                    $miniClass = 'cal-mini-day';
                    if (! $miniCell['isCurrentMonth']) $miniClass .= ' muted';
                    if ($miniCell['isToday']) $miniClass .= ' today';
                    if ($showHijri && $isHijriFirst && $miniCell['isCurrentMonth']) $miniClass .= ' has-hijri-1';

                    $numColorClass = '';
                    if ($miniCell['isCurrentMonth']) {
                    if ($hasBatal && ! $hasTerlaksana) {
                    $numColorClass = 'cal-mini-num-batal';
                    } elseif ($hasTerlaksana && ! $hasBatal) {
                    $numColorClass = 'cal-mini-num-terlaksana';
                    }
                    }

                    $mMetaText = $formatDateMeta($mMeta);
                    $miniTitle = "{$miniCell['date']}"
                    . ($mMetaText ? " • {$mMetaText}" : '')
                    . ($isHijriFirst && $showHijri ? " (Awal Bulan Hijriah)" : '')
                    . " ({$miniCell['eventCount']} agenda)";
                    @endphp
                    <button
                        type="button"
                        wire:click="openDay('{{ $miniCell['date'] }}')"
                        title="{{ $miniTitle }}"
                        class="{{ $miniClass }}">
                        <span style="line-height: 1.05;" class="{{ $numColorClass }}">{{ $miniCell['dayNumber'] }}</span>

                        @if ($showJavanese && $miniCell['isCurrentMonth'] && ! empty($mMeta['pasaran']))
                        <span class="cal-mini-pasaran">{{ $pasaranCode($mMeta['pasaran']) }}</span>
                        @endif

                        @if ($miniCell['eventCount'] > 0 || ($showHijri && $isHijriFirst && $miniCell['isCurrentMonth']))
                        <span class="cal-mini-dots">
                            @if ($miniCell['eventCount'] > 0)
                            @if ($hasTerlaksana)
                            <span class="cal-mini-dot-terlaksana"></span>
                            @endif
                            @if ($hasBatal)
                            <span class="cal-mini-dot-batal"></span>
                            @endif
                            @if (! $hasTerlaksana && ! $hasBatal)
                            <span class="cal-mini-dot"></span>
                            @endif
                            @endif
                            @if ($showHijri && $isHijriFirst && $miniCell['isCurrentMonth'])
                            <span class="cal-mini-dot-hijri"></span>
                            @endif
                        </span>
                        @endif
                    </button>
                    @endforeach
                </div>
            </div>
            @endforeach
        </div>

        <div class="cal-year-legend">
            <span><strong>Pasaran:</strong> L = Legi · P = Pahing · Po = Pon · W = Wage · K = Kliwon</span>
            <span>• <span style="display:inline-block;width:7px;height:7px;border-radius:50%;background:#15803d;"></span> Terlaksana</span>
            <span>• <span style="display:inline-block;width:7px;height:7px;border-radius:50%;background:#dc2626;"></span> Batal</span>
            <span>• <span style="display:inline-block;width:7px;height:7px;border-radius:50%;background:#2563eb;"></span> Rencana</span>
            <span>• <span style="display:inline-block;width:7px;height:7px;border-radius:50%;background:#10b981;"></span> / bingkai hijau = Awal bulan Hijriah</span>
        </div>
        @endif

        @include('filament.widgets.partials.calendar-quick-create-modal')

        <template x-teleport="body">
            <div
                x-show="bpModalOpen"
                x-cloak
                @keydown.escape.window="closeBpModal()"
                style="position: fixed; inset: 0; z-index: 99999; background: rgba(17, 24, 39, 0.55); display: flex; align-items: center; justify-content: center; padding: 16px;">
                <div
                    @click.outside="closeBpModal()"
                    style="width: 100%; max-width: 520px; background: #ffffff; border-radius: 12px; border: 1px solid #e5e7eb; box-shadow: 0 20px 45px rgba(0, 0, 0, 0.25); overflow: hidden;">
                    <div style="padding: 14px 18px; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center; background: #f9fafb;">
                        <div>
                            <strong style="font-size: 15px; color: #111827;">Add BP (05:30 AM)</strong>
                            <div style="font-size: 11.5px; color: #6b7280;">Waktu mulai & selesai otomatis di-set ke 05:30:00</div>
                        </div>
                        <button type="button" @click="closeBpModal()" style="font-size: 18px; line-height: 1; color: #6b7280; background: transparent; border: none; cursor: pointer;">✕</button>
                    </div>

                    <form @submit.prevent="submitBpSchedule()" style="padding: 16px 18px; display: flex; flex-direction: column; gap: 12px;">
                        <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px;">
                            <div>
                                <label style="display: block; font-size: 12px; font-weight: 600; color: #374151; margin-bottom: 4px;">Kategori Agenda *</label>
                                <select x-model="bpForm.category" required style="width: 100%; border: 1px solid #d1d5db; border-radius: 8px; padding: 7px 10px; font-size: 13px; color: #111827; background: #fff;">
                                    <option value="pribadi">☕ Waktu Pribadi / Istirahat / Hobi</option>
                                    <option value="pekerjaan">💼 Pekerjaan (Kampus / Asesor / IT / Training)</option>
                                    <option value="desa">🌾 Kegiatan Warga Desa</option>
                                    <option value="keluarga">👨‍👩‍👧‍👦 Agenda Keluarga</option>
                                </select>
                            </div>

                            <div>
                                <label style="display: block; font-size: 12px; font-weight: 600; color: #374151; margin-bottom: 4px;">Status Kegiatan *</label>
                                <select x-model="bpForm.status" required style="width: 100%; border: 1px solid #d1d5db; border-radius: 8px; padding: 7px 10px; font-size: 13px; color: #111827; background: #fff;">
                                    <option value="rencana">🗓️ Rencana</option>
                                    <option value="terlaksana">✅ Terlaksana</option>
                                    <option value="batal">❌ Batal</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label style="display: block; font-size: 12px; font-weight: 600; color: #374151; margin-bottom: 4px;">Nama Kegiatan *</label>
                            <input type="text" x-model="bpForm.title" required style="width: 100%; border: 1px solid #d1d5db; border-radius: 8px; padding: 7px 10px; font-size: 13px; color: #111827;">
                        </div>

                        <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px;">
                            <div>
                                <label style="display: block; font-size: 12px; font-weight: 600; color: #374151; margin-bottom: 4px;">Tanggal Awal * (05:30 AM)</label>
                                <input type="date" x-model="bpForm.start_date" required style="width: 100%; border: 1px solid #d1d5db; border-radius: 8px; padding: 7px 10px; font-size: 13px; color: #111827;">
                            </div>

                            <div>
                                <label style="display: block; font-size: 12px; font-weight: 600; color: #374151; margin-bottom: 4px;">Tanggal Akhir * (05:30 AM)</label>
                                <input type="date" x-model="bpForm.end_date" :min="bpForm.start_date" required style="width: 100%; border: 1px solid #d1d5db; border-radius: 8px; padding: 7px 10px; font-size: 13px; color: #111827;">
                            </div>
                        </div>

                        <div>
                            <label style="display: block; font-size: 12px; font-weight: 600; color: #374151; margin-bottom: 4px;">Keterangan Tempat / Link</label>
                            <input type="text" x-model="bpForm.location_name" placeholder="Opsional" style="width: 100%; border: 1px solid #d1d5db; border-radius: 8px; padding: 7px 10px; font-size: 13px; color: #111827;">
                        </div>

                        <div style="display: flex; justify-content: flex-end; gap: 8px; padding-top: 6px; border-top: 1px solid #f3f4f6;">
                            <button type="button" @click="closeBpModal()" style="padding: 7px 14px; font-size: 12.5px; font-weight: 600; border-radius: 8px; border: 1px solid #d1d5db; background: #ffffff; color: #374151; cursor: pointer;">
                                Batal
                            </button>
                            <button type="submit" :disabled="bpSubmitting" style="padding: 7px 14px; font-size: 12.5px; font-weight: 600; border-radius: 8px; border: none; background: #16a34a; color: #ffffff; cursor: pointer;">
                                <span x-show="!bpSubmitting">Simpan BP</span>
                                <span x-show="bpSubmitting">Menyimpan...</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </template>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>