<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CashMovementResource\Pages;
use App\Models\CashMovement;
use Filament\Schemas;
use Filament\Schemas\Schema;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Support\RawJs;

class CashMovementResource extends Resource
{
    protected static ?string $model = CashMovement::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';
    protected static ?string $navigationLabel = 'Tarik Tunai';
    protected static string|\UnitEnum|null $navigationGroup = 'Transaksi';
    protected static ?int $navigationSort = 12;

    public static function form(Schemas\Schema $schema): Schemas\Schema
    {
        return $schema
            ->components([
                Forms\Components\DatePicker::make('tanggal')
                    ->label('Tanggal')
                    ->required()
                    ->default(now()),
                Forms\Components\Select::make('from_bank_id')
                    ->relationship('fromBank', 'name')
                    ->label('Dari Bank')
                    ->required(),
                Forms\Components\Select::make('to_cash_bank_id')
                    ->relationship('toCashBank', 'name')
                    ->label('Ke Cash')
                    ->required(),
                Forms\Components\TextInput::make('nilai')
                    ->label('Nilai')
                    ->numeric()
                    ->prefix('Rp')
                    ->mask(RawJs::make('$money($input)'))
                    ->stripCharacters([',', '.'])
                    ->required(),
                Forms\Components\Textarea::make('keterangan')
                    ->label('Keterangan')
                    ->rows(2),
            ])
            ->statePath('data');
    }

    public static function table(Tables\Table $table): Tables\Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('tanggal')->date('d M Y')->sortable(),
                Tables\Columns\TextColumn::make('bulan_tahun')->label('Periode')->badge(),
                Tables\Columns\TextColumn::make('fromBank.name')->label('Dari')->badge(),
                Tables\Columns\TextColumn::make('toCashBank.name')->label('Ke')->badge()->color('success'),
                Tables\Columns\TextColumn::make('nilai')->money('IDR')->sortable(),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('tanggal', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCashMovements::route('/'),
            'create' => Pages\CreateCashMovement::route('/create'),
            'edit' => Pages\EditCashMovement::route('/{record}/edit'),
        ];
    }
}
