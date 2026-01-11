<?php

namespace App\Filament\Resources;

use App\Filament\Resources\IncomeTypeResource\Pages;
use App\Models\IncomeType;
use Filament\Schemas;
use Filament\Schemas\Schema;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;

class IncomeTypeResource extends Resource
{
    protected static ?string $model = IncomeType::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bookmark';
    protected static ?string $navigationLabel = 'Tipe Pemasukan';
    protected static string|\UnitEnum|null $navigationGroup = 'Data Master';
    protected static ?int $navigationSort = 3;

    public static function form(Schemas\Schema $schema): Schemas\Schema
    {
        return $schema
            ->components([
                Forms\Components\TextInput::make('name')
                    ->label('Nama Tipe')
                    ->required(),
                Forms\Components\Toggle::make('is_initial_balance')
                    ->label('Saldo Awal')
                    ->default(false),
            ]);
    }

    public static function table(Tables\Table $table): Tables\Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Nama')->searchable(),
                Tables\Columns\IconColumn::make('is_initial_balance')->label('Saldo Awal')->boolean(),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageIncomeTypes::route('/'),
        ];
    }
}
