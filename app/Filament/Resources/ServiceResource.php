<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ServiceResource\Pages;
use App\Models\Service;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ServiceResource extends Resource
{
    protected static ?string $model = Service::class;
    protected static ?string $navigationIcon = 'heroicon-o-scissors';
    protected static ?string $navigationGroup = 'Services';
    protected static ?int $navigationSort = 1;

    // Show all services (including inactive) in the admin panel
    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes();
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Service Details')
                ->schema([
                    Forms\Components\TextInput::make('name')
                        ->required()
                        ->maxLength(255)
                        ->columnSpanFull(),

                    Forms\Components\Textarea::make('description')
                        ->rows(3)
                        ->columnSpanFull(),

                    Forms\Components\TextInput::make('duration')
                        ->label('Duration (minutes)')
                        ->required()
                        ->numeric()
                        ->minValue(5)
                        ->maxValue(480)
                        ->suffix('mins'),

                    Forms\Components\TextInput::make('price')
                        ->required()
                        ->numeric()
                        ->prefix('₹')
                        ->minValue(0),

                    Forms\Components\TextInput::make('max_capacity')
                        ->label('Max Clients per Slot')
                        ->required()
                        ->numeric()
                        ->minValue(1)
                        ->default(1),

                    Forms\Components\TextInput::make('buffer_time')
                        ->label('Buffer Time (minutes)')
                        ->helperText('Cleanup/gap time between consecutive slots.')
                        ->required()
                        ->numeric()
                        ->minValue(0)
                        ->default(0)
                        ->suffix('mins'),

                    Forms\Components\Toggle::make('is_active')
                        ->label('Active')
                        ->default(true)
                        ->columnSpanFull(),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('formatted_duration')
                    ->label('Duration')
                    ->sortable(query: fn ($q, $d) => $q->orderBy('duration', $d)),

                Tables\Columns\TextColumn::make('formatted_price')
                    ->label('Price')
                    ->sortable(query: fn ($q, $d) => $q->orderBy('price', $d)),

                Tables\Columns\TextColumn::make('max_capacity')
                    ->label('Capacity')
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('buffer_time')
                    ->label('Buffer (mins)')
                    ->alignCenter(),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),

                Tables\Columns\TextColumn::make('bookings_count')
                    ->label('Bookings')
                    ->counts('bookings')
                    ->alignCenter(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')->label('Active'),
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

    public static function getRelationManagers(): array
    {
        return [
            \App\Filament\Resources\ServiceResource\RelationManagers\OpeningHoursRelationManager::class,
            \App\Filament\Resources\ServiceResource\RelationManagers\BreaksRelationManager::class,
            \App\Filament\Resources\ServiceResource\RelationManagers\HolidaysRelationManager::class,
            \App\Filament\Resources\ServiceResource\RelationManagers\BookingsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListServices::route('/'),
            'create' => Pages\CreateService::route('/create'),
            'edit'   => Pages\EditService::route('/{record}/edit'),
        ];
    }
}
