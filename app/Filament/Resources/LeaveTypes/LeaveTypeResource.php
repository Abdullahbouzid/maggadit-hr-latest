<?php

namespace App\Filament\Resources\LeaveTypes;

use App\Filament\Resources\LeaveTypes\Pages\CreateLeaveType;
use App\Filament\Resources\LeaveTypes\Pages\EditLeaveType;
use App\Filament\Resources\LeaveTypes\Pages\ListLeaveTypes;
use App\Enums\LeaveAccrualMode;
use App\Models\LeaveType;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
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

class LeaveTypeResource extends Resource
{
    protected static ?string $model = LeaveType::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|\UnitEnum|null $navigationGroup = 'الإجازات';

    protected static ?string $modelLabel = 'نوع إجازة';

    protected static ?string $pluralModelLabel = 'أنواع الإجازات';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('بيانات نوع الإجازة')->schema([
                Grid::make(2)->schema([
                    TextInput::make('code')->label('الرمز')->required()->maxLength(30)->unique(ignoreRecord: true),
                    TextInput::make('name_ar')->label('الاسم (عربي)')->required(),
                    TextInput::make('name_en')->label('الاسم (إنجليزي)'),
                    TextInput::make('annual_days')->label('الرصيد السنوي (أيام)')->numeric()->minValue(0)->default(0),
                    Select::make('accrual_mode')->label('طريقة الاستحقاق')
                        ->options(LeaveAccrualMode::class)->default(LeaveAccrualMode::Yearly->value)->native(false),
                    TextInput::make('max_carry_over_days')->label('الحد الأقصى للترحيل (أيام)')->numeric()->minValue(0),
                    TextInput::make('sort_order')->label('الترتيب')->numeric()->default(0),
                ]),
                Grid::make(3)->schema([
                    Toggle::make('requires_approval')->label('يتطلب موافقة')->default(true),
                    Toggle::make('deducts_balance')->label('يخصم من الرصيد')->default(true),
                    Toggle::make('carry_over')->label('يُرحّل الرصيد'),
                    Toggle::make('counts_holidays')->label('يحتسب العطلات الرسمية'),
                    Toggle::make('counts_weekends')->label('يحتسب أيام الراحة'),
                    Toggle::make('is_paid')->label('مدفوعة')->default(true),
                    Toggle::make('is_active')->label('مفعّلة')->default(true),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name_ar')->label('نوع الإجازة')->searchable()->sortable()->weight('bold'),
                TextColumn::make('code')->label('الرمز')->toggleable(),
                TextColumn::make('annual_days')->label('الرصيد السنوي')->suffix(' يوم'),
                TextColumn::make('accrual_mode')->label('الاستحقاق')->badge(),
                IconColumn::make('requires_approval')->label('موافقة')->boolean(),
                IconColumn::make('deducts_balance')->label('خصم')->boolean(),
                IconColumn::make('counts_holidays')->label('عطلات')->boolean()->toggleable(),
                IconColumn::make('is_active')->label('مفعّل')->boolean(),
            ])
            ->defaultSort('sort_order')
            ->recordActions([EditAction::make()]);
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('leave-types.view') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('leave-types.create') ?? false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->can('leave-types.update') ?? false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->can('leave-types.delete') ?? false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLeaveTypes::route('/'),
            'create' => CreateLeaveType::route('/create'),
            'edit' => EditLeaveType::route('/{record}/edit'),
        ];
    }
}
