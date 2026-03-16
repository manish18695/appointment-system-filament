<?php

namespace App\Filament\Resources\ServiceResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class BreaksRelationManager extends RelationManager
{
    protected static string $relationship = 'breaks';
    protected static ?string $title = 'Breaks';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('label')
                ->required()
                ->default('Lunch Break')
                ->maxLength(100),

            Forms\Components\Select::make('day_of_week')
                ->label('Day (leave blank for every day)')
                ->options([
                    0 => 'Sunday',
                    1 => 'Monday',
                    2 => 'Tuesday',
                    3 => 'Wednesday',
                    4 => 'Thursday',
                    5 => 'Friday',
                    6 => 'Saturday',
                ])
                ->nullable()
                ->placeholder('Every Day'),

            Forms\Components\TimePicker::make('start_time')
                ->required()
                ->seconds(false),

            Forms\Components\TimePicker::make('end_time')
                ->required()
                ->seconds(false)
                ->after('start_time'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('label')
            ->columns([
                Tables\Columns\TextColumn::make('label'),
                Tables\Columns\TextColumn::make('day_of_week')
                    ->label('Day')
                    ->formatStateUsing(fn ($state) => is_null($state)
                        ? 'Every Day'
                        : ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'][$state]),
                Tables\Columns\TextColumn::make('start_time')->label('Start'),
                Tables\Columns\TextColumn::make('end_time')->label('End'),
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
