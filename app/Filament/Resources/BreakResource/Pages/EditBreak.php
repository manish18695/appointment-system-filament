<?php
namespace App\Filament\Resources\BreakResource\Pages;

use App\Filament\Resources\BreakResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditBreak extends EditRecord
{
    protected static string $resource = BreakResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
}
