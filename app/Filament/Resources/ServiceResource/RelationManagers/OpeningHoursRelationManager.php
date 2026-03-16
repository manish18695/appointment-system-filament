<?php

namespace App\Filament\Resources\ServiceResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

class OpeningHoursRelationManager extends RelationManager
{
    protected static string $relationship = 'openingHours';
    protected static ?string $title = 'Opening Hours';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('day_of_week')
                ->label('Day of Week')
                ->options([
                    0 => 'Sunday',
                    1 => 'Monday',
                    2 => 'Tuesday',
                    3 => 'Wednesday',
                    4 => 'Thursday',
                    5 => 'Friday',
                    6 => 'Saturday',
                ])
                ->required()
                ->rules(function ($record) {
                    return [
                        Rule::unique('opening_hours', 'day_of_week')
                            ->where('service_id', $this->getOwnerRecord()->id)
                            ->ignore($record?->id),
                    ];
                }),

            Forms\Components\TimePicker::make('open_time')
                ->required()
                ->seconds(false),

            Forms\Components\TimePicker::make('close_time')
                ->required()
                ->seconds(false)
                ->after('open_time'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('day_name')
            ->columns([
                Tables\Columns\TextColumn::make('day_name')->label('Day'),
                Tables\Columns\TextColumn::make('open_time')->label('Opens'),
                Tables\Columns\TextColumn::make('close_time')->label('Closes'),
                Tables\Columns\TextColumn::make('time_range')->label('Hours'),
            ])
            ->headerActions([Tables\Actions\CreateAction::make()])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
