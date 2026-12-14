<?php

namespace App\Filament\Resources\JobPositions\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class JobPositionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات المسمى الوظيفي')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('code')
                                ->label('الرمز')
                                ->maxLength(20)
                                ->unique(ignoreRecord: true),
                            TextInput::make('title_ar')
                                ->label('المسمى الوظيفي (عربي)')
                                ->required()
                                ->maxLength(255),
                            TextInput::make('title_en')
                                ->label('المسمى الوظيفي (إنجليزي)')
                                ->maxLength(255),
                            Select::make('department_id')
                                ->label('القسم')
                                ->relationship('department', 'name_ar')
                                ->searchable()
                                ->preload(),
                            Toggle::make('is_active')
                                ->label('نشط')
                                ->default(true),
                        ]),
                        Textarea::make('description')
                            ->label('الوصف')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
