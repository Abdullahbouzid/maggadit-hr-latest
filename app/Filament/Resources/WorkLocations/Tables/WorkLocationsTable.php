<?php

namespace App\Filament\Resources\WorkLocations\Tables;

use App\Models\WorkLocation;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class WorkLocationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('الرمز')
                    ->searchable()
                    ->badge()
                    ->color('gray'),
                TextColumn::make('name_ar')
                    ->label('الموقع')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('city')
                    ->label('المدينة')
                    ->searchable(),
                TextColumn::make('geofence_radius_m')
                    ->label('النطاق')
                    ->suffix(' م')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('employees_count')
                    ->label('الموظفون')
                    ->counts('employees')
                    ->badge()
                    ->color('primary'),
                TextColumn::make('manager.full_name_ar')
                    ->label('مدير الموقع')
                    ->placeholder('—'),
                IconColumn::make('is_active')
                    ->label('نشط')
                    ->boolean(),
            ])
            ->defaultSort('name_ar')
            ->filters([
                SelectFilter::make('city')
                    ->label('المدينة')
                    ->options(fn (): array => WorkLocation::query()
                        ->whereNotNull('city')
                        ->distinct()
                        ->pluck('city', 'city')
                        ->all()),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
