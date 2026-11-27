<?php

namespace App\Filament\Resources\CreditTransactions\Schemas;

use App\Enums\CreditTransactionType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CreditTransactionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required(),
                Select::make('generation_id')
                    ->relationship('generation', 'id'),
                TextInput::make('amount')
                    ->required()
                    ->numeric(),
                Select::make('type')
                    ->options(CreditTransactionType::class)
                    ->required(),
                TextInput::make('balance_after')
                    ->required()
                    ->numeric(),
                TextInput::make('description'),
            ]);
    }
}
