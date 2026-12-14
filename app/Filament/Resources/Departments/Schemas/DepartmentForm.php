<?php

namespace App\Filament\Resources\Departments\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DepartmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات القسم')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('code')
                                ->label('رمز القسم')
                                ->maxLength(20)
                                ->unique(ignoreRecord: true),
                            TextInput::make('name_ar')
                                ->label('اسم القسم (عربي)')
                                ->required()
                                ->maxLength(255),
                            TextInput::make('name_en')
                                ->label('اسم القسم (إنجليزي)')
                                ->maxLength(255),
                            Select::make('parent_id')
                                ->label('القسم الأعلى')
                                ->relationship('parent', 'name_ar')
                                ->searchable()
                                ->preload(),
                            Select::make('manager_id')
                                ->label('مدير القسم')
                                ->relationship('manager', 'full_name_ar')
                                ->searchable()
                                ->preload(),
                            Toggle::make('is_active')
                                ->label('نشط')
                                ->default(true),
                        ]),
                    ]),
            ]);
    }
}
