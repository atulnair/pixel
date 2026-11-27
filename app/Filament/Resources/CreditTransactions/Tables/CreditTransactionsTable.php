<?php

namespace App\Filament\Resources\CreditTransactions\Tables;

use App\Support\Money;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CreditTransactionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('id')->sortable(),
                TextColumn::make('user.email')->label('User')->searchable(),
                TextColumn::make('type')->badge(),
                TextColumn::make('amount')
                    ->formatStateUsing(fn ($state) => Money::formatDisplay((int) $state)),
                TextColumn::make('balance_after')
                    ->label('Balance after')
                    ->formatStateUsing(fn ($state) => Money::formatDisplay((int) $state)),
                TextColumn::make('generation_id')->label('Generation'),
                TextColumn::make('description')->wrap()->toggleable(),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ]);
    }
}
