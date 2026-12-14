<?php

namespace App\Filament\Resources\AttendanceRecords\Tables;

use App\Enums\AttendanceStatus;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class AttendanceRecordsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee.full_name_ar')
                    ->label('الموظف')
                    ->description(fn ($record) => $record->employee?->employee_number)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('workLocation.name_ar')
                    ->label('الموقع')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('work_date')
                    ->label('التاريخ')
                    ->date('Y-m-d')
                    ->sortable(),
                TextColumn::make('check_in_at')
                    ->label('الحضور')
                    ->dateTime('H:i')
                    ->placeholder('—'),
                TextColumn::make('check_out_at')
                    ->label('الانصراف')
                    ->dateTime('H:i')
                    ->placeholder('—'),
                TextColumn::make('worked_minutes')
                    ->label('ساعات العمل')
                    ->formatStateUsing(fn ($state) => number_format(((int) $state) / 60, 2)),
                TextColumn::make('late_minutes')
                    ->label('تأخير (د)')
                    ->badge()
                    ->color(fn ($state) => $state > 0 ? 'warning' : 'gray'),
                TextColumn::make('overtime_minutes')
                    ->label('إضافي (د)')
                    ->toggleable(),
                TextColumn::make('status')
                    ->label('الحالة')
                    ->badge(),
                TextColumn::make('is_manual')
                    ->label('طريقة التسجيل')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state ? 'يدوي' : 'آلي')
                    ->color(fn ($state) => $state ? 'warning' : 'gray')
                    ->toggleable(),
            ])
            ->defaultSort('work_date', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('الحالة')
                    ->options(AttendanceStatus::class),
                Filter::make('work_date')
                    ->form([
                        \Filament\Forms\Components\DatePicker::make('from')->label('من تاريخ'),
                        \Filament\Forms\Components\DatePicker::make('until')->label('إلى تاريخ'),
                    ])
                    ->query(fn ($query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('work_date', '>=', $d))
                        ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('work_date', '<=', $d))),
                SelectFilter::make('work_location_id')
                    ->label('موقع العمل')
                    ->relationship('workLocation', 'name_ar'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
