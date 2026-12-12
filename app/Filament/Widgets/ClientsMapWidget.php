<?php

namespace App\Filament\Widgets;

use App\Models\Client;
use Filament\Widgets\Widget;

class ClientsMapWidget extends Widget
{
    protected static string $view = 'filament.widgets.clients-map-widget';
    protected int | string | array $columnSpan = 'full';

    public function getMapClients(): array
    {
        return Client::query()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->where('latitude', '!=', '')
            ->where('longitude', '!=', '')
            ->orderBy('name')
            ->get()
            ->map(function (Client $client): array {
                $lat = (float) $client->latitude;
                $lng = (float) $client->longitude;

                if ($lat === 0.0 && $lng === 0.0) {
                    return null;
                }

                return [
                    'id'             => $client->id,
                    'name'           => $client->name,
                    'institution'    => $client->institution ?: '-',
                    'category'       => $client->category ?: 'lainnya',
                    'contact_person' => $client->contact_person ?: '-',
                    'phone'          => $client->phone ?: '-',
                    'lat'            => $lat,
                    'lng'            => $lng,
                    'edit_url'       => \Illuminate\Support\Facades\Route::has('filament.admin.resources.clients.edit')
                        ? route('filament.admin.resources.clients.edit', ['record' => $client->id])
                        : url("/admin/clients/{$client->id}/edit"),
                ];
            })
            ->filter()
            ->values()
            ->all();
    }
}
