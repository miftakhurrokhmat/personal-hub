<?php

namespace App\Filament\Widgets;

use App\Models\Client;
use Filament\Widgets\Widget;

class ClientsMapWidget extends Widget
{
    protected static string $view = 'filament.widgets.clients-map-widget';
    protected int | string | array $columnSpan = 'full';

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getMapClients(): array
    {
        return Client::query()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get()
            ->map(function (Client $client): array {
                return [
                    'id'             => $client->id,
                    'name'           => $client->name,
                    'institution'    => $client->institution,
                    'category'       => $client->category,
                    'contact_person' => $client->contact_person,
                    'phone'          => $client->phone,
                    'email'          => $client->email,
                    'website'        => $client->website,
                    'link_fb'        => $client->link_fb,
                    'link_insta'     => $client->link_insta,
                    'link_x'         => $client->link_x,
                    'link_twitter'   => $client->link_twitter,
                    'partner_from'   => $client->partner_from?->format('d M Y'),
                    'lat'            => (float) $client->latitude,
                    'lng'            => (float) $client->longitude,
                    'edit_url'       => route('filament.admin.resources.clients.edit', ['record' => $client->id]),
                ];
            })
            ->values()
            ->all();
    }
}
