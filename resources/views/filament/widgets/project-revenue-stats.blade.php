@php
$years = $this->getAvailableYears();
$statsData = $this->getStatsData();
@endphp

<x-filament-widgets::widget>
    <x-filament::section>
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-gray-900 dark:text-white">
                    Ringkasan Pendapatan & Jumlah Project per Tipe Pekerjaan
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    Total Keseluruhan:
                    <span class="font-semibold text-gray-900 dark:text-white">
                        {{ $this->formatRupiah($statsData['grand_revenue']) }}
                    </span>
                    ({{ $statsData['grand_projects'] }} Project)
                </p>
            </div>

            <div class="flex items-center gap-2">
                <label for="project-year-filter" class="text-xs font-medium text-gray-600 dark:text-gray-300">
                    Filter Tahun:
                </label>
                <select
                    id="project-year-filter"
                    wire:model.live="selectedYear"
                    class="rounded-lg border-gray-300 bg-white py-1.5 pl-3 pr-8 text-xs font-semibold text-gray-700 shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                    @foreach ($years as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
            @foreach ($statsData['items'] as $item)
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm transition hover:border-primary-400 dark:border-gray-700 dark:bg-gray-900">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-gray-500 dark:text-gray-400">
                        {{ $item['label'] }}
                    </span>
                    <span class="rounded-full bg-primary-50 px-2.5 py-0.5 text-xs font-semibold text-primary-700 dark:bg-primary-950 dark:text-primary-300">
                        {{ $item['total_projects'] }} Project
                    </span>
                </div>

                <div class="mt-2 text-lg font-bold tracking-tight text-gray-900 dark:text-white">
                    {{ $this->formatRupiah($item['total_revenue']) }}
                </div>

                <div class="mt-1 font-mono text-[11px] text-gray-400">
                    {{ $item['role'] }}
                </div>
            </div>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>