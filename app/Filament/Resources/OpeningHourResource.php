<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OpeningHourResource\Pages;
use App\Models\OpeningHour;
use App\Models\Service;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OpeningHourResource extends Resource
{
    protected static ?string $model = OpeningHour::class;
    protected static ?string $navigationIcon = 'heroicon-o-clock';
    protected static ?string $navigationGroup = 'Services';
    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('service_id')
                ->label('Service')
                ->options(Service::withoutGlobalScopes()->pluck('name', 'id'))
                ->required()
                ->searchable(),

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
                ->required(),

            Forms\Components\TimePicker::make('open_time')
                ->required()
                ->seconds(false),

            Forms\Components\TimePicker::make('close_time')
                ->required()
                ->seconds(false)
                ->after('open_time'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('service.name')->label('Service')->sortable()->searchable(),
                Tables\Columns\TextColumn::make('day_name')->label('Day'),
                Tables\Columns\TextColumn::make('open_time')->label('Opens'),
                Tables\Columns\TextColumn::make('close_time')->label('Closes'),
                Tables\Columns\TextColumn::make('time_range')->label('Hours'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('service_id')
                    ->label('Service')
                    ->relationship('service', 'name', function (Builder $query) {
                        $query->withoutGlobalScopes();
                    }),
                Tables\Filters\SelectFilter::make('day_of_week')
                    ->label('Day')
                    ->options([
                        0 => 'Sunday',
                        1 => 'Monday',
                        2 => 'Tuesday',
                        3 => 'Wednesday',
                        4 => 'Thursday',
                        5 => 'Friday',
                        6 => 'Saturday',
                    ]),
            ])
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

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListOpeningHours::route('/'),
            'create' => Pages\CreateOpeningHour::route('/create'),
            'edit'   => Pages\EditOpeningHour::route('/{record}/edit'),
        ];
    }
}
