<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DebtReceivableResource\Pages;
use App\Models\DebtReceivable;
use Filament\Schemas;
use Filament\Schemas\Schema;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Support\RawJs;

class DebtReceivableResource extends Resource
{
    protected static ?string $model = DebtReceivable::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-credit-card';
    protected static ?string $navigationLabel = 'Hutang/Piutang';
    protected static string|\UnitEnum|null $navigationGroup = 'Hutang & Piutang';
    protected static ?int $navigationSort = 13;

    public static function form(Schemas\Schema $schema): Schemas\Schema
    {
        return $schema
            ->components([
                Forms\Components\Select::make('type')
                    ->options([
                        'hutang' => 'Hutang',
                        'piutang' => 'Piutang',
                    ])
                    ->label('Tipe')
                    ->required(),
                Forms\Components\TextInput::make('nama')
                    ->label('Nama Orang/Instansi')
                    ->required(),
                Forms\Components\DatePicker::make('tanggal')
                    ->label('Tanggal')
                    ->required()
                    ->default(now()),
                Forms\Components\Select::make('bank_id')
                    ->relationship('bank', 'name')
                    ->label('Bank')
                    ->required(),
                Forms\Components\TextInput::make('nilai_total')
                    ->label('Nilai Total')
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
                Tables\Columns\TextColumn::make('type')->badge()->color(fn($state) => $state === 'hutang' ? 'danger' : 'success'),
                Tables\Columns\TextColumn::make('nama')->searchable(),
                Tables\Columns\TextColumn::make('nilai_total')->money('IDR'),
                Tables\Columns\TextColumn::make('sudah_bayar')->money('IDR'),
                Tables\Columns\TextColumn::make('sisa')->money('IDR'),
                Tables\Columns\TextColumn::make('status')->badge()->color(fn($state) => $state === 'lunas' ? 'success' : 'warning'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'hutang' => 'Hutang',
                        'piutang' => 'Piutang',
                    ]),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'lunas' => 'Lunas',
                        'belum' => 'Belum Lunas',
                    ]),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('tanggal', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            DebtReceivableResource\RelationManagers\PaymentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDebtReceivables::route('/'),
            'create' => Pages\CreateDebtReceivable::route('/create'),
            'edit' => Pages\EditDebtReceivable::route('/{record}/edit'),
        ];
    }
}
