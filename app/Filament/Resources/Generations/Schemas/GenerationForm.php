<?php

namespace App\Filament\Resources\Generations\Schemas;

use App\Enums\GenerationStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class GenerationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required(),
                TextInput::make('pixelforge_id'),
                TextInput::make('idempotency_key')
                    ->required(),
                Textarea::make('prompt')
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('size')
                    ->required(),
                TextInput::make('quality')
                    ->required(),
                Textarea::make('reference_images')
                    ->columnSpanFull(),
                Select::make('status')
                    ->options(GenerationStatus::class)
                    ->default('pending_submit')
                    ->required(),
                Textarea::make('image_url')
                    ->columnSpanFull(),
                DateTimePicker::make('image_url_expires_at'),
                TextInput::make('estimated_cost')
                    ->required()
                    ->numeric()
                    ->prefix('$'),
                TextInput::make('held_amount')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('actual_cost')
                    ->numeric()
                    ->prefix('$'),
                TextInput::make('provider_cost')
                    ->numeric()
                    ->prefix('$'),
                Textarea::make('usage')
                    ->columnSpanFull(),
                Textarea::make('rates')
                    ->columnSpanFull(),
                TextInput::make('error_code'),
                Textarea::make('error_message')
                    ->columnSpanFull(),
                DateTimePicker::make('started_at'),
                DateTimePicker::make('completed_at'),
            ]);
    }
}
