<?php

namespace App\Filament\Resources\Employees\Tables;

use App\Enums\EmployeeStatus;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class EmployeesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('avatar_path')
                    ->label('')
                    ->disk('public')
                    ->circular()
                    ->defaultImageUrl(fn (): string => asset('images/logo-mark.svg')),
                TextColumn::make('employee_number')
                    ->label('الرقم الوظيفي')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('gray'),
                TextColumn::make('full_name_ar')
                    ->label('الموظف')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn ($record): string => $record->full_name_en ?? ''),
                TextColumn::make('department.name_ar')
                    ->label('القسم')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('jobPosition.title_ar')
                    ->label('المسمى الوظيفي')
                    ->toggleable(),
                TextColumn::make('workLocation.name_ar')
                    ->label('موقع العمل')
                    ->badge()
                    ->color('info'),
                TextColumn::make('phone')
                    ->label('الهاتف')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('status')
                    ->label('الحالة')
                    ->badge(),
                TextColumn::make('hire_date')
                    ->label('تاريخ التوظيف')
                    ->date('Y-m-d')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('employee_number')
            ->filters([
                SelectFilter::make('status')
                    ->label('الحالة')
                    ->options(EmployeeStatus::class),
                SelectFilter::make('department_id')
                    ->label('القسم')
                    ->relationship('department', 'name_ar')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('work_location_id')
                    ->label('موقع العمل')
                    ->relationship('workLocation', 'name_ar')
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
