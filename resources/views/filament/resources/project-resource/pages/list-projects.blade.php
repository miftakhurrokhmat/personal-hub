<x-filament-panels::page
    @class([ 'fi-resource-list-records-page' , 'fi-resource-' . str_replace('/', '-' , $this->getResource()::getSlug()),
    ])
    >
    @php
    $years = $this->getAvailableYears();
    $chartWidgets = $this->getChartWidgets();
    @endphp

    <div class="flex flex-col gap-y-6">
        {{-- 1. Filter Tahun di Tengah Atas Chart --}}
        <div class="flex justify-center">
            <div class="inline-flex items-center gap-3 rounded-xl border border-gray-200 bg-white px-4 py-2.5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                <label for="projects-year-filter" class="text-xs font-semibold text-gray-700 dark:text-gray-200">
                    Filter Tahun:
                </label>
                <select
                    id="projects-year-filter"
                    wire:model.live="selectedYear"
                    class="rounded-lg border-gray-300 bg-white py-1 pl-3 pr-8 text-xs font-semibold text-gray-800 shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100">
                    @foreach ($years as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- 2. Bar Chart & Pie Chart Berdampingan di Bawah Filter --}}
        @if (! empty($chartWidgets))
        <x-filament-widgets::widgets
            :columns="$this->getChartWidgetsColumns()"
            :data="$this->getWidgetData()"
            :widgets="$chartWidgets" />
        @endif

        {{-- 3. Tabel Projects --}}
        {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE, scopes: $this->getRenderHookScopes()) }}

        {{ $this->table }}

        {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER, scopes: $this->getRenderHookScopes()) }}
    </div>
</x-filament-panels::page>