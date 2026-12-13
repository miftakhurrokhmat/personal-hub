<?php

namespace App\Filament\Resources\ScheduleResource\Pages;

use App\Filament\Resources\ScheduleResource;
use App\Models\Schedule;
use Carbon\Carbon;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\MaxWidth;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class ListSchedules extends ListRecords
{
    protected static string $resource = ScheduleResource::class;

    public function getMaxContentWidth(): MaxWidth | string | null
    {
        return MaxWidth::Full;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }

    public function getHeader(): ?View
    {
        return view('filament.resources.schedule-resource.pages.list-schedules-header', [
            'actions' => $this->getCachedHeaderActions(),
            'breadcrumbs' => filament()->hasBreadcrumbs() ? $this->getBreadcrumbs() : [],
            'heading' => $this->getHeading(),
            'subheading' => $this->getSubheading(),
        ]);
    }

    public function getTabs(): array
    {
        $now = Carbon::now();

        $todayStart = $now->copy()->startOfDay();
        $todayEnd = $now->copy()->endOfDay();

        $thisWeekStart = $now->copy()->startOfWeek(Carbon::MONDAY);
        $thisWeekEnd = $now->copy()->endOfWeek(Carbon::SUNDAY);

        $nextWeekStart = $now->copy()->addWeek()->startOfWeek(Carbon::MONDAY);
        $nextWeekEnd = $now->copy()->addWeek()->endOfWeek(Carbon::SUNDAY);

        $nextMonthStart = $now->copy()->addMonthNoOverflow()->startOfMonth();
        $nextMonthEnd = $now->copy()->addMonthNoOverflow()->endOfMonth();

        return [
            'today' => Tab::make('Hari Ini')
                ->badge(fn() => Schedule::query()->whereBetween('start_time', [$todayStart, $todayEnd])->count())
                ->badgeColor('info')
                ->modifyQueryUsing(fn(Builder $query) => $query->whereBetween('start_time', [$todayStart, $todayEnd])->orderBy('start_time', 'asc')),

            'this_week' => Tab::make('Pekan Ini')
                ->badge(fn() => Schedule::query()->whereBetween('start_time', [$thisWeekStart, $thisWeekEnd])->count())
                ->badgeColor('success')
                ->modifyQueryUsing(fn(Builder $query) => $query->whereBetween('start_time', [$thisWeekStart, $thisWeekEnd])->orderBy('start_time', 'asc')),

            'next_week' => Tab::make('Pekan Depan')
                ->badge(fn() => Schedule::query()->whereBetween('start_time', [$nextWeekStart, $nextWeekEnd])->count())
                ->badgeColor('warning')
                ->modifyQueryUsing(fn(Builder $query) => $query->whereBetween('start_time', [$nextWeekStart, $nextWeekEnd])->orderBy('start_time', 'asc')),

            'next_month' => Tab::make('Bulan Depan')
                ->badge(fn() => Schedule::query()->whereBetween('start_time', [$nextMonthStart, $nextMonthEnd])->count())
                ->badgeColor('primary')
                ->modifyQueryUsing(fn(Builder $query) => $query->whereBetween('start_time', [$nextMonthStart, $nextMonthEnd])->orderBy('start_time', 'asc')),

            'upcoming' => Tab::make('Upcoming')
                ->badge(fn() => Schedule::query()->where('start_time', '>', $nextMonthEnd)->count())
                ->badgeColor('success')
                ->modifyQueryUsing(fn(Builder $query) => $query->where('start_time', '>', $nextMonthEnd)->orderBy('start_time', 'asc')),

            'history' => Tab::make('History')
                ->badge(fn() => Schedule::query()->where('start_time', '<', $todayStart)->count())
                ->badgeColor('gray')
                ->modifyQueryUsing(fn(Builder $query) => $query->where('start_time', '<', $todayStart)->orderBy('start_time', 'desc')),
        ];
    }

    public function getDefaultActiveTab(): string | int | null
    {
        return 'this_week';
    }
}
