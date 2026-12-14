<?php

namespace App\Filament\Resources\WorkLocations\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class WorkLocationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات الموقع')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('code')
                                ->label('رمز الموقع')
                                ->required()
                                ->maxLength(20)
                                ->unique(ignoreRecord: true),
                            TextInput::make('name_ar')
                                ->label('اسم الموقع (عربي)')
                                ->required()
                                ->maxLength(255),
                            TextInput::make('name_en')
                                ->label('اسم الموقع (إنجليزي)')
                                ->maxLength(255),
                            TextInput::make('city')
                                ->label('المدينة')
                                ->maxLength(255),
                            TextInput::make('address')
                                ->label('العنوان')
                                ->maxLength(255)
                                ->columnSpanFull(),
                            TextInput::make('phone')
                                ->label('هاتف الموقع')
                                ->tel()
                                ->maxLength(30),
                            Toggle::make('is_active')
                                ->label('نشط')
                                ->default(true),
                        ]),
                    ]),
                Section::make('النطاق الجغرافي')
                    ->description('يُستخدم للتحقق من وجود الموظف داخل نطاق العمل عند تسجيل الحضور والانصراف.')
                    ->schema([
                        Grid::make(3)->schema([
                            TextInput::make('latitude')
                                ->label('خط العرض')
                                ->numeric()
                                ->step('0.0000001')
                                ->minValue(-90)
                                ->maxValue(90)
                                ->required(),
                            TextInput::make('longitude')
                                ->label('خط الطول')
                                ->numeric()
                                ->step('0.0000001')
                                ->minValue(-180)
                                ->maxValue(180)
                                ->required(),
                            TextInput::make('geofence_radius_m')
                                ->label('نطاق السماح (متر)')
                                ->numeric()
                                ->minValue(10)
                                ->maxValue(5000)
                                ->default(100)
                                ->required()
                                ->helperText('مثال: المقر الرئيسي 100م، الفرع الأول 200م.'),
                        ]),
                    ]),
                Section::make('ملاحظات')
                    ->collapsed()
                    ->schema([
                        Textarea::make('notes')
                            ->label('ملاحظات')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
