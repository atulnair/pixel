<?php

namespace App\Filament\Resources\Generations\Tables;

use App\Support\Money;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class GenerationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('id')->sortable(),
                TextColumn::make('user.name')->searchable()->label('User'),
                TextColumn::make('status')->badge()->sortable(),
                TextColumn::make('size'),
                TextColumn::make('quality'),
                TextColumn::make('estimated_cost')
                    ->label('Estimated')
                    ->formatStateUsing(fn ($state) => Money::formatDisplay((int) $state)),
                TextColumn::make('actual_cost')
                    ->label('Charged')
                    ->formatStateUsing(fn ($state) => $state === null ? '—' : Money::formatDisplay((int) $state)),
                TextColumn::make('provider_cost')
                    ->label('Provider')
                    ->formatStateUsing(fn ($state) => $state === null ? '—' : Money::formatDisplay((int) $state)),
                ImageColumn::make('image_url')->label('Image')->height(40),
                TextColumn::make('completed_at')->dateTime()->sortable(),
                TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
