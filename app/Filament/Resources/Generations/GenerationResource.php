<?php

namespace App\Filament\Resources\Generations;

use App\Filament\Concerns\ChecksAdminRole;
use App\Filament\Resources\Generations\Pages\ListGenerations;
use App\Filament\Resources\Generations\Pages\ViewGeneration;
use App\Filament\Resources\Generations\Schemas\GenerationForm;
use App\Filament\Resources\Generations\Tables\GenerationsTable;
use App\Models\Generation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class GenerationResource extends Resource
{
    use ChecksAdminRole;

    protected static ?string $model = Generation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?string $navigationLabel = 'Generations';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return GenerationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return GenerationsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGenerations::route('/'),
            'view' => ViewGeneration::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }
}
