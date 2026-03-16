<?php
namespace App\Filament\Resources\BreakResource\Pages;

use App\Filament\Resources\BreakResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListBreaks extends ListRecords
{
    protected static string $resource = BreakResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }
}
