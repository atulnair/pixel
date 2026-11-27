<?php

namespace App\Filament\Resources\Users\Tables;

use App\Support\Money;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('email')->label('Email')->searchable(),
                TextColumn::make('credit_balance')
                    ->label('Balance')
                    ->formatStateUsing(fn ($state) => Money::formatDisplay((int) $state))
                    ->sortable(),
                TextColumn::make('admin.role')->label('Admin role')->badge()->placeholder('—'),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
