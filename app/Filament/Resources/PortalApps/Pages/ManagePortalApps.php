<?php

namespace App\Filament\Resources\PortalApps\Pages;

use App\Filament\Resources\PortalApps\PortalAppResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePortalApps extends ManageRecords
{
    protected static string $resource = PortalAppResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
