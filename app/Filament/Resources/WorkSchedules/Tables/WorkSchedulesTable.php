<?php

namespace App\Filament\Resources\WorkSchedules\Tables;

use App\Enums\WorkScheduleType;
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

class WorkSchedulesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('الجدول')
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('type')
                    ->label('النوع')
                    ->badge()
                    ->color('primary'),
                TextColumn::make('start_time')
                    ->label('من')
                    ->time('H:i'),
                TextColumn::make('end_time')
                    ->label('إلى')
                    ->time('H:i'),
                TextColumn::make('daily_hours')
                    ->label('ساعات/يوم')
                    ->numeric(decimalPlaces: 2),
                TextColumn::make('grace_minutes')
                    ->label('السماح')
                    ->suffix(' د')
                    ->toggleable(),
                TextColumn::make('employees_count')
                    ->label('الموظفون')
                    ->counts('employees')
                    ->badge()
                    ->color('gray'),
                IconColumn::make('is_default')
                    ->label('افتراضي')
                    ->boolean(),
                IconColumn::make('is_active')
                    ->label('نشط')
                    ->boolean(),
            ])
            ->defaultSort('name')
            ->filters([
                SelectFilter::make('type')
                    ->label('النوع')
                    ->options(WorkScheduleType::class),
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
