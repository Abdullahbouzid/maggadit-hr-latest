<?php

namespace App\Filament\Resources\OfficialHolidays;

use App\Filament\Resources\OfficialHolidays\Pages\CreateOfficialHoliday;
use App\Filament\Resources\OfficialHolidays\Pages\EditOfficialHoliday;
use App\Filament\Resources\OfficialHolidays\Pages\ListOfficialHolidays;
use App\Models\OfficialHoliday;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OfficialHolidayResource extends Resource
{
    protected static ?string $model = OfficialHoliday::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|\UnitEnum|null $navigationGroup = 'الإجازات';

    protected static ?string $modelLabel = 'عطلة رسمية';

    protected static ?string $pluralModelLabel = 'العطلات الرسمية';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('بيانات العطلة')->schema([
                Grid::make(2)->schema([
                    TextInput::make('name_ar')->label('اسم العطلة (عربي)')->required(),
                    TextInput::make('name_en')->label('اسم العطلة (إنجليزي)'),
                    DatePicker::make('start_date')->label('تاريخ البداية')->required(),
                    DatePicker::make('end_date')->label('تاريخ النهاية')->required()->afterOrEqual('start_date'),
                    Select::make('type')
                        ->label('نوع العطلة')
                        ->options([
                            'public' => 'عطلة رسمية',
                            'religious' => 'عطلة دينية',
                            'national' => 'عطلة وطنية',
                            'company' => 'عطلة الشركة',
                        ])
                        ->default('public')
                        ->required(),
                ]),
                Toggle::make('applies_to_all_locations')->label('تشمل جميع المواقع')->default(true)->live(),
                Select::make('workLocations')
                    ->label('المواقع المستهدفة')
                    ->relationship('workLocations', 'name_ar')
                    ->multiple()
                    ->preload()
                    ->visible(fn ($get) => ! $get('applies_to_all_locations')),
                Grid::make(2)->schema([
                    Toggle::make('repeats_annually')->label('تتكرر سنوياً'),
                    Toggle::make('is_active')->label('مفعّلة')->default(true),
                ]),
                Textarea::make('notes')->label('ملاحظات')->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name_ar')->label('العطلة')->searchable()->weight('bold'),
                TextColumn::make('start_date')->label('من')->date('Y-m-d')->sortable(),
                TextColumn::make('end_date')->label('إلى')->date('Y-m-d'),
                TextColumn::make('type')->label('النوع')->badge()
                    ->formatStateUsing(fn ($state) => [
                        'public' => 'رسمية',
                        'religious' => 'دينية',
                        'national' => 'وطنية',
                        'company' => 'الشركة',
                    ][$state] ?? $state),
                IconColumn::make('applies_to_all_locations')->label('كل المواقع')->boolean(),
                IconColumn::make('repeats_annually')->label('سنوية')->boolean(),
                IconColumn::make('is_active')->label('مفعّلة')->boolean(),
            ])
            ->defaultSort('start_date', 'desc')
            ->recordActions([EditAction::make()]);
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('holidays.view') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('holidays.create') ?? false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->can('holidays.update') ?? false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->can('holidays.delete') ?? false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOfficialHolidays::route('/'),
            'create' => CreateOfficialHoliday::route('/create'),
            'edit' => EditOfficialHoliday::route('/{record}/edit'),
        ];
    }
}
