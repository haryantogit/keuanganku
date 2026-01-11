<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AllocationResource\Pages;
use App\Models\Allocation;
use Filament\Schemas;
use Filament\Schemas\Schema;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Support\RawJs;

class AllocationResource extends Resource
{
    protected static ?string $model = Allocation::class;
    protected static ?string $navigationLabel = 'Alokasi Budget';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?int $navigationSort = 14;

    public static function form(Schemas\Schema $schema): Schemas\Schema
    {
        return $schema
            ->components([
                Forms\Components\Select::make('category_id')
                    ->relationship('category', 'name')
                    ->label('Kategori')
                    ->required(),
                Forms\Components\TextInput::make('bulan')
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(12)
                    ->label('Bulan')
                    ->required(),
                Forms\Components\TextInput::make('tahun')
                    ->numeric()
                    ->minValue(2020)
                    ->maxValue(2030)
                    ->label('Tahun')
                    ->required()
                    ->default(now()->year),
                Forms\Components\TextInput::make('persen')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(100)
                    ->suffix('%')
                    ->label('Persentase')
                    ->required(),
                Forms\Components\TextInput::make('alokasi_nominal')
                    ->mask(RawJs::make('$money($input)'))
                    ->stripCharacters([',', '.'])
                    ->numeric()
                    ->prefix('Rp')
                    ->label('Alokasi Nominal')
                    ->disabled(),
            ])
            ->statePath('data');
    }

    public static function table(Tables\Table $table): Tables\Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('bulan_tahun')->label('Periode')->badge()->sortable(),
                Tables\Columns\TextColumn::make('category.name')->label('Kategori'),
                Tables\Columns\TextColumn::make('persen')->suffix('%'),
                Tables\Columns\TextColumn::make('alokasi_nominal')->money('IDR')->label('Alokasi'),
                Tables\Columns\TextColumn::make('penggunaan_nominal')->money('IDR')->label('Penggunaan'),
                Tables\Columns\TextColumn::make('sisa')->money('IDR')->color(fn($state) => $state < 0 ? 'danger' : 'success'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category_id')
                    ->relationship('category', 'name')
                    ->label('Kategori'),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('bulan_tahun', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAllocations::route('/'),
            'create' => Pages\CreateAllocation::route('/create'),
            'edit' => Pages\EditAllocation::route('/{record}/edit'),
        ];
    }
}
