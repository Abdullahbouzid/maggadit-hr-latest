<?php

namespace App\Filament\Resources\WorkSchedules\Schemas;

use App\Enums\WorkScheduleType;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class WorkScheduleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات جدول الدوام')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('name')
                                ->label('اسم الجدول')
                                ->required()
                                ->maxLength(255),
                            Select::make('type')
                                ->label('نوع الدوام')
                                ->options(WorkScheduleType::class)
                                ->default(WorkScheduleType::Fixed->value)
                                ->required(),
                            TimePicker::make('start_time')
                                ->label('بداية الدوام')
                                ->seconds(false)
                                ->default('08:00')
                                ->required(),
                            TimePicker::make('end_time')
                                ->label('نهاية الدوام')
                                ->seconds(false)
                                ->default('16:00')
                                ->required(),
                            TextInput::make('daily_hours')
                                ->label('ساعات العمل اليومية')
                                ->numeric()
                                ->step('0.25')
                                ->minValue(1)
                                ->maxValue(24)
                                ->default(8)
                                ->required(),
                            TextInput::make('grace_minutes')
                                ->label('فترة السماح (دقيقة)')
                                ->numeric()
                                ->minValue(0)
                                ->maxValue(120)
                                ->default(15),
                            TextInput::make('break_minutes')
                                ->label('مدة الاستراحة (دقيقة)')
                                ->numeric()
                                ->minValue(0)
                                ->maxValue(240)
                                ->default(60),
                            Toggle::make('is_default')
                                ->label('الجدول الافتراضي'),
                            Toggle::make('is_active')
                                ->label('نشط')
                                ->default(true),
                        ]),
                        CheckboxList::make('work_days')
                            ->label('أيام العمل الأسبوعية')
                            ->options([
                                0 => 'الأحد',
                                1 => 'الاثنين',
                                2 => 'الثلاثاء',
                                3 => 'الأربعاء',
                                4 => 'الخميس',
                                5 => 'الجمعة',
                                6 => 'السبت',
                            ])
                            ->columns(4)
                            ->default([0, 1, 2, 3, 4])
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
