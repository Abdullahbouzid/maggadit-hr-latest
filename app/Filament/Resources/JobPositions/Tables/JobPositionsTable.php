<?php

namespace App\Filament\Resources\JobPositions\Tables;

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

class JobPositionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('الرمز')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('title_ar')
                    ->label('المسمى الوظيفي')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('department.name_ar')
                    ->label('القسم')
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('employees_count')
                    ->label('الموظفون')
                    ->counts('employees')
                    ->badge()
                    ->color('gray'),
                IconColumn::make('is_active')
                    ->label('نشط')
                    ->boolean(),
            ])
            ->defaultSort('title_ar')
            ->filters([
                SelectFilter::make('department_id')
                    ->label('القسم')
                    ->relationship('department', 'name_ar')
                    ->searchable()
                    ->preload(),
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
