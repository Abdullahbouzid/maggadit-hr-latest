<?php

namespace App\Filament\Resources\Employees\Schemas;

use App\Enums\EmployeeStatus;
use App\Enums\EmploymentType;
use App\Enums\Gender;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Schema;

class EmployeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('employee')
                    ->columnSpanFull()
                    ->tabs([
                        Tabs\Tab::make('البيانات الشخصية')
                            ->icon('heroicon-o-user')
                            ->schema([
                                Grid::make(3)->schema([
                                    TextInput::make('employee_number')
                                        ->label('الرقم الوظيفي')
                                        ->required()
                                        ->maxLength(20)
                                        ->unique(ignoreRecord: true),
                                    TextInput::make('full_name_ar')
                                        ->label('الاسم الكامل (عربي)')
                                        ->required()
                                        ->maxLength(255),
                                    TextInput::make('full_name_en')
                                        ->label('الاسم الكامل (إنجليزي)')
                                        ->maxLength(255),
                                    TextInput::make('national_id')
                                        ->label('الرقم الوطني')
                                        ->maxLength(30)
                                        ->unique(ignoreRecord: true),
                                    Select::make('gender')
                                        ->label('الجنس')
                                        ->options(Gender::class),
                                    DatePicker::make('birth_date')
                                        ->label('تاريخ الميلاد')
                                        ->maxDate(now()),
                                    TextInput::make('phone')
                                        ->label('رقم الهاتف')
                                        ->tel()
                                        ->maxLength(30),
                                    TextInput::make('email')
                                        ->label('البريد الإلكتروني')
                                        ->email()
                                        ->maxLength(255),
                                    Select::make('user_id')
                                        ->label('حساب المستخدم')
                                        ->relationship('user', 'email')
                                        ->searchable()
                                        ->preload()
                                        ->helperText('اربط الموظف بحساب مستخدم ليتمكن من الدخول للتطبيق.'),
                                ]),
                                FileUpload::make('avatar_path')
                                    ->label('الصورة الشخصية')
                                    ->image()
                                    ->avatar()
                                    ->disk('public')
                                    ->directory('employees')
                                    ->imageEditor(),
                            ]),
                        Tabs\Tab::make('البيانات الوظيفية')
                            ->icon('heroicon-o-briefcase')
                            ->schema([
                                Grid::make(3)->schema([
                                    Select::make('department_id')
                                        ->label('القسم')
                                        ->relationship('department', 'name_ar')
                                        ->searchable()
                                        ->preload(),
                                    Select::make('job_position_id')
                                        ->label('المسمى الوظيفي')
                                        ->relationship('jobPosition', 'title_ar')
                                        ->searchable()
                                        ->preload(),
                                    Select::make('work_location_id')
                                        ->label('موقع العمل الأساسي')
                                        ->relationship('workLocation', 'name_ar')
                                        ->searchable()
                                        ->preload()
                                        ->required(),
                                    Select::make('work_schedule_id')
                                        ->label('جدول الدوام')
                                        ->relationship('workSchedule', 'name')
                                        ->searchable()
                                        ->preload(),
                                    Select::make('manager_id')
                                        ->label('المدير المباشر')
                                        ->relationship('manager', 'full_name_ar')
                                        ->searchable()
                                        ->preload(),
                                    Select::make('employment_type')
                                        ->label('نوع الدوام')
                                        ->options(EmploymentType::class)
                                        ->default(EmploymentType::FullTime->value)
                                        ->required(),
                                    DatePicker::make('hire_date')
                                        ->label('تاريخ التوظيف')
                                        ->required()
                                        ->default(now()),
                                    Select::make('status')
                                        ->label('حالة الموظف')
                                        ->options(EmployeeStatus::class)
                                        ->default(EmployeeStatus::Active->value)
                                        ->required(),
                                    DatePicker::make('termination_date')
                                        ->label('تاريخ انتهاء الخدمة'),
                                ]),
                            ]),
                        Tabs\Tab::make('الدوام')
                            ->icon('heroicon-o-clock')
                            ->schema([
                                Grid::make(3)->schema([
                                    TextInput::make('daily_hours')
                                        ->label('ساعات العمل اليومية')
                                        ->numeric()
                                        ->step('0.25')
                                        ->minValue(1)
                                        ->maxValue(24)
                                        ->default(8),
                                    TextInput::make('grace_minutes')
                                        ->label('فترة السماح (دقيقة)')
                                        ->numeric()
                                        ->minValue(0)
                                        ->maxValue(120)
                                        ->default(15),
                                    TimePicker::make('start_time')
                                        ->label('بداية الدوام')
                                        ->seconds(false)
                                        ->default('08:00'),
                                    TimePicker::make('end_time')
                                        ->label('نهاية الدوام')
                                        ->seconds(false)
                                        ->default('16:00'),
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
                                    ->default([0, 1, 2, 3, 4]),
                            ]),
                        Tabs\Tab::make('ملاحظات')
                            ->icon('heroicon-o-document-text')
                            ->schema([
                                Section::make()->schema([
                                    Textarea::make('notes')
                                        ->label('ملاحظات')
                                        ->rows(5)
                                        ->columnSpanFull(),
                                ]),
                            ]),
                    ]),
            ]);
    }
}
