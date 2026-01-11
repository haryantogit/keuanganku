<?php

namespace App\Filament\Resources;

use App\Filament\Resources\IncomeTransactionResource\Pages;
use App\Models\IncomeTransaction;
use Filament\Schemas;
use Filament\Schemas\Schema;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Support\RawJs;

class IncomeTransactionResource extends Resource
{
    protected static ?string $model = IncomeTransaction::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-down-circle';
    protected static ?string $navigationLabel = 'Pemasukan';
    protected static string|\UnitEnum|null $navigationGroup = 'Transaksi';
    protected static ?int $navigationSort = 10;

    public static function form(Schemas\Schema $schema): Schemas\Schema
    {
        return $schema
            ->components([
                Forms\Components\Select::make('income_type_id')
                    ->relationship('incomeType', 'name')
                    ->label('Tipe Pemasukan')
                    ->required(),
                Forms\Components\Select::make('bank_id')
                    ->relationship('bank', 'name')
                    ->label('Bank')
                    ->required(),
                Forms\Components\DatePicker::make('tanggal')
                    ->label('Tanggal')
                    ->required()
                    ->default(now()),
                Forms\Components\TextInput::make('nilai')
                    ->label('Nilai')
                    ->numeric()
                    ->prefix('Rp')
                    ->mask(RawJs::make('$money($input)'))
                    ->stripCharacters([',', '.'])
                    ->required(),
                Forms\Components\Textarea::make('keterangan')
                    ->label('Keterangan')
                    ->rows(3),
            ])
            ->statePath('data');
    }

    public static function table(Tables\Table $table): Tables\Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('tanggal')->date('d M Y')->sortable(),
                Tables\Columns\TextColumn::make('bulan_tahun')->label('Periode')->badge(),
                Tables\Columns\TextColumn::make('incomeType.name')->label('Tipe'),
                Tables\Columns\TextColumn::make('bank.name')->label('Bank')->badge(),
                Tables\Columns\TextColumn::make('nilai')->money('IDR')->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('bank_id')
                    ->relationship('bank', 'name')
                    ->label('Bank'),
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
            'index' => Pages\ListIncomeTransactions::route('/'),
            'create' => Pages\CreateIncomeTransaction::route('/create'),
            'edit' => Pages\EditIncomeTransaction::route('/{record}/edit'),
        ];
    }
}
