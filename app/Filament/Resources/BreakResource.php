<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BreakResource\Pages;
use App\Models\Service;
use App\Models\ServiceBreak;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BreakResource extends Resource
{
    protected static ?string $model = ServiceBreak::class;
    protected static ?string $navigationIcon = 'heroicon-o-pause-circle';
    protected static ?string $navigationLabel = 'Breaks';
    protected static ?string $navigationGroup = 'Services';
    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('service_id')
                ->label('Service')
                ->options(Service::withoutGlobalScopes()->pluck('name', 'id'))
                ->required()
                ->searchable(),

            Forms\Components\TextInput::make('label')
                ->required()
                ->maxLength(100)
                ->default('Lunch Break'),

            Forms\Components\Select::make('day_of_week')
                ->label('Day (blank = every day)')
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

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('service.name')->label('Service')->sortable()->searchable(),
                Tables\Columns\TextColumn::make('label')->searchable(),
                Tables\Columns\TextColumn::make('day_of_week')
                    ->label('Day')
                    ->formatStateUsing(fn ($state) => is_null($state)
                        ? 'Every Day'
                        : ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'][$state]),
                Tables\Columns\TextColumn::make('start_time')->label('Start'),
                Tables\Columns\TextColumn::make('end_time')->label('End'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('service_id')
                    ->label('Service')
                    ->relationship('service', 'name', function (Builder $query) {
                        $query->withoutGlobalScopes();
                    }),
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
            'index'  => Pages\ListBreaks::route('/'),
            'create' => Pages\CreateBreak::route('/create'),
            'edit'   => Pages\EditBreak::route('/{record}/edit'),
        ];
    }
}
