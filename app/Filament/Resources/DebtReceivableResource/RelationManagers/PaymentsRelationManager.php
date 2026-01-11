<?php

namespace App\Filament\Resources\DebtReceivableResource\RelationManagers;

use Filament\Schemas;
use Filament\Schemas\Schema;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Support\RawJs;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Get;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    protected static ?string $title = 'Riwayat Cicilan / Pembayaran';

    public function form(Schemas\Schema $schema): Schemas\Schema
    {
        return $schema
            ->components([
                Forms\Components\DatePicker::make('tanggal')
                    ->label('Tanggal Bayar')
                    ->required()
                    ->default(now()),
                Forms\Components\Select::make('bank_id')
                    ->relationship('bank', 'name')
                    ->label('Sumber Dana / Bank')
                    ->required()
                    ->live()
                    ->hint(function ($get) {
                        $bankId = $get('bank_id');
                        if ($bankId) {
                            $bank = \App\Models\Bank::find($bankId);
                            if ($bank) {
                                return 'Saldo saat ini: Rp ' . number_format($bank->getCurrentBalance(), 0, ',', '.');
                            }
                        }
                        return null;
                    })
                    ->hintColor('primary'),
                Forms\Components\TextInput::make('nilai_bayar')
                    ->label('Jumlah Bayar')
                    ->numeric()
                    ->prefix('Rp')
                    ->mask(RawJs::make('$money($input)'))
                    ->stripCharacters([',', '.'])
                    ->required(),
                Forms\Components\Textarea::make('keterangan')
                    ->label('Catatan')
                    ->rows(2),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('keterangan')
            ->columns([
                Tables\Columns\TextColumn::make('tanggal')->date('d M Y')->label('Tanggal'),
                Tables\Columns\TextColumn::make('bank.name')->label('Via Bank'),
                Tables\Columns\TextColumn::make('nilai_bayar')->money('IDR')->label('Jumlah'),
                Tables\Columns\TextColumn::make('keterangan')->limit(30),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make()->label('Bayar Cicilan'),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
