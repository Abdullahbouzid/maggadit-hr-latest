<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Support\PermissionCatalog;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات المستخدم')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('name')
                                ->label('الاسم')
                                ->required()
                                ->maxLength(255),
                            TextInput::make('email')
                                ->label('البريد الإلكتروني')
                                ->email()
                                ->required()
                                ->maxLength(255)
                                ->unique(ignoreRecord: true),
                            TextInput::make('phone')
                                ->label('رقم الهاتف')
                                ->tel()
                                ->maxLength(30),
                            TextInput::make('password')
                                ->label('كلمة المرور')
                                ->password()
                                ->revealable()
                                ->required(fn (string $operation): bool => $operation === 'create')
                                ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? Hash::make($state) : null)
                                ->dehydrated(fn (?string $state): bool => filled($state))
                                ->helperText('اتركه فارغاً عند التعديل للإبقاء على كلمة المرور الحالية.'),
                            Select::make('roles')
                                ->label('الأدوار')
                                ->relationship('roles', 'name')
                                ->multiple()
                                ->preload()
                                ->searchable()
                                ->getOptionLabelFromRecordUsing(fn ($record): string => PermissionCatalog::roleLabels()[$record->name] ?? $record->name)
                                ->required(),
                            Select::make('locale')
                                ->label('اللغة')
                                ->options(['ar' => 'العربية', 'en' => 'English'])
                                ->default('ar'),
                            Toggle::make('is_active')
                                ->label('نشط')
                                ->default(true),
                        ]),
                    ]),
            ]);
    }
}
