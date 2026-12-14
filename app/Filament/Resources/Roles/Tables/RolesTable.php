<?php

namespace App\Filament\Resources\Roles\Tables;

use App\Support\PermissionCatalog;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RolesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('الدور')
                    ->formatStateUsing(fn (string $state): string => PermissionCatalog::roleLabels()[$state] ?? $state)
                    ->description(fn ($record): string => $record->name)
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('permissions_count')
                    ->label('عدد الصلاحيات')
                    ->counts('permissions')
                    ->badge()
                    ->color('primary'),
                TextColumn::make('users_count')
                    ->label('المستخدمون')
                    ->counts('users')
                    ->badge()
                    ->color('gray'),
            ])
            ->defaultSort('name')
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
