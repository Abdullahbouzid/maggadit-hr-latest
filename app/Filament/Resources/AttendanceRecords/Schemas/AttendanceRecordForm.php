<?php

namespace App\Filament\Resources\AttendanceRecords\Schemas;

use App\Enums\AttendanceStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AttendanceRecordForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('تسجيل حضور يدوي')
                ->description('يُستخدم عند تعذر تسجيل الحضور من التطبيق. يجب توضيح سبب التعديل.')
                ->schema([
                    Grid::make(2)->schema([
                        Select::make('employee_id')
                            ->label('الموظف')
                            ->relationship('employee', 'full_name_ar')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->disabledOn('edit'),
                        Select::make('work_location_id')
                            ->label('موقع العمل')
                            ->relationship('workLocation', 'name_ar')
                            ->searchable()
                            ->preload(),
                        DatePicker::make('work_date')
                            ->label('تاريخ الدوام')
                            ->required()
                            ->disabledOn('edit'),
                        Select::make('status')
                            ->label('حالة الحضور')
                            ->options(AttendanceStatus::class)
                            ->default(AttendanceStatus::Present)
                            ->required(),
                        DateTimePicker::make('check_in_at')
                            ->label('وقت الحضور')
                            ->seconds(false),
                        DateTimePicker::make('check_out_at')
                            ->label('وقت الانصراف')
                            ->seconds(false),
                        Textarea::make('notes')
                            ->label('سبب التعديل / ملاحظات الإدارة')
                            ->required()
                            ->columnSpanFull(),
                    ]),
                ]),
        ]);
    }
}
