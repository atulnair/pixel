<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->required()->disabled(),
                TextInput::make('email')->label('Email address')->email()->required()->disabled(),
                TextInput::make('credit_balance')
                    ->label('Credit balance (nanodollars)')
                    ->required()
                    ->numeric()
                    ->helperText('Exact integer nanodollars. $1.00 = 1000000000.'),
            ]);
    }
}
