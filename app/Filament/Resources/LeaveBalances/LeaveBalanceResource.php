<?php

namespace App\Filament\Resources\LeaveBalances;

use App\Enums\LeaveTransactionType;
use App\Enums\LeaveUnit;
use App\Filament\Resources\LeaveBalances\Pages\ListLeaveBalances;
use App\Models\EmployeeLeaveBalance;
use App\Models\LeaveType;
use App\Services\Leave\LeaveBalanceService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class LeaveBalanceResource extends Resource
{
    protected static ?string $model = EmployeeLeaveBalance::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|\UnitEnum|null $navigationGroup = 'الإجازات';

    protected static ?string $modelLabel = 'رصيد إجازة';

    protected static ?string $pluralModelLabel = 'أرصدة الإجازات';

    protected static ?int $navigationSort = 3;

    public static function table(Table $table): Table
    {
        $days = fn ($state, EmployeeLeaveBalance $record) => number_format(
            ((int) $state) / 60 / max((float) ($record->employee?->daily_hours ?? 8), 1),
            2,
        );

        return $table
            ->columns([
                TextColumn::make('employee.full_name_ar')->label('الموظف')
                    ->description(fn ($record) => $record->employee?->employee_number)->searchable(),
                TextColumn::make('leaveType.name_ar')->label('نوع الإجازة')->badge()->color('gray'),
                TextColumn::make('year')->label('السنة'),
                TextColumn::make('balance_minutes')->label('الرصيد (يوم)')->formatStateUsing($days),
                TextColumn::make('used_minutes')->label('المستخدم (يوم)')->formatStateUsing($days),
                TextColumn::make('carried_minutes')->label('المرحّل (ساعة)')
                    ->formatStateUsing(fn ($state) => number_format(((int) $state) / 60, 2))
                    ->toggleable(),
            ])
            ->defaultSort('year', 'desc')
            ->filters([
                SelectFilter::make('leave_type_id')->label('نوع الإجازة')->relationship('leaveType', 'name_ar'),
            ])
            ->recordActions([
                Action::make('charge')
                    ->label('شحن / خصم')
                    ->icon('heroicon-o-plus-circle')
                    ->visible(fn () => auth()->user()?->can('leave-balances.charge') ?? false)
                    ->schema([
                        Select::make('type')->label('نوع العملية')
                            ->options(LeaveTransactionType::class)->default('add')->required(),
                        TextInput::make('quantity')->label('الكمية')->numeric()->minValue(0.5)->required(),
                        Select::make('unit')->label('الوحدة')
                            ->options(LeaveUnit::class)->default('days')->required(),
                        Textarea::make('reason')->label('سبب العملية')->required(),
                    ])
                    ->action(function (EmployeeLeaveBalance $record, array $data): void {
                        app(LeaveBalanceService::class)->charge(
                            $record->employee,
                            LeaveType::query()->findOrFail($record->leave_type_id),
                            LeaveTransactionType::from($data['type']),
                            (float) $data['quantity'],
                            LeaveUnit::from($data['unit']),
                            $data['reason'],
                            auth()->user(),
                            $record->year,
                        );

                        Notification::make()->title('تم تحديث الرصيد وتسجيل الحركة')->success()->send();
                    }),
            ]);
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('leave-balances.view') ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLeaveBalances::route('/'),
        ];
    }
}
