<?php

namespace App\Filament\Resources\LeaveRequests;

use App\Enums\LeaveRequestStatus;
use App\Enums\LeaveUnit;
use App\Filament\Resources\LeaveRequests\Pages\ListLeaveRequests;
use App\Models\LeaveRequest;
use App\Services\Leave\LeaveBalanceService;
use App\Services\Leave\LeaveRequestService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class LeaveRequestResource extends Resource
{
    protected static ?string $model = LeaveRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static string|\UnitEnum|null $navigationGroup = 'الإجازات';

    protected static ?string $modelLabel = 'طلب إجازة';

    protected static ?string $pluralModelLabel = 'طلبات الإجازات';

    protected static ?int $navigationSort = 2;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee.full_name_ar')->label('الموظف')
                    ->description(fn ($record) => $record->employee?->employee_number)->searchable(),
                TextColumn::make('leaveType.name_ar')->label('نوع الإجازة')->badge()->color('gray'),
                TextColumn::make('start_date')->label('من')->date('Y-m-d')->sortable(),
                TextColumn::make('end_date')->label('إلى')->date('Y-m-d'),
                TextColumn::make('unit')->label('الوحدة')->badge(),
                TextColumn::make('days')->label('الأيام')->numeric(decimalPlaces: 2),
                TextColumn::make('hours')->label('الساعات')->placeholder('—')->numeric(decimalPlaces: 2),
                TextColumn::make('status')->label('الحالة')->badge(),
                TextColumn::make('decidedBy.name')->label('اعتمدها')->placeholder('—')->toggleable(),
            ])
            ->defaultSort('submitted_at', 'desc')
            ->filters([
                SelectFilter::make('status')->label('الحالة')->options(LeaveRequestStatus::class),
                SelectFilter::make('unit')->label('الوحدة')->options(LeaveUnit::class),
                SelectFilter::make('leave_type_id')->label('نوع الإجازة')->relationship('leaveType', 'name_ar'),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label(function (LeaveRequest $record): string {
                        $isHr = auth()->user()?->hasAnyRole(LeaveRequestService::HR_ROLES) ?? false;
                        $manager = $record->pendingApproval()?->level === LeaveRequestService::LEVEL_MANAGER;

                        return $manager && ! $isHr ? 'اعتماد المدير' : 'اعتماد نهائي';
                    })
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (LeaveRequest $record) => $record->status === LeaveRequestStatus::Pending
                        && (auth()->user()?->can('leave-requests.approve') ?? false))
                    ->modalDescription(function (LeaveRequest $record): string {
                        try {
                            return app(LeaveBalanceService::class)->approvalHint($record);
                        } catch (\Throwable) {
                            return '';
                        }
                    })
                    ->schema([Textarea::make('notes')->label('ملاحظات')])
                    ->action(function (LeaveRequest $record, array $data): void {
                        try {
                            $updated = app(LeaveRequestService::class)->approve($record, auth()->user(), $data['notes'] ?? null);
                        } catch (\Throwable $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();

                            return;
                        }

                        Notification::make()
                            ->title($updated->status === LeaveRequestStatus::Approved
                                ? 'تم اعتماد الطلب وخصم الرصيد تلقائياً'
                                : 'تم اعتماد الطلب من المدير وبانتظار الموارد البشرية')
                            ->success()
                            ->send();
                    }),
                Action::make('reject')
                    ->label('رفض')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (LeaveRequest $record) => $record->status === LeaveRequestStatus::Pending
                        && (auth()->user()?->can('leave-requests.approve') ?? false))
                    ->schema([Textarea::make('notes')->label('سبب الرفض')->required()])
                    ->action(function (LeaveRequest $record, array $data): void {
                        try {
                            app(LeaveRequestService::class)->reject($record, auth()->user(), $data['notes'] ?? null);
                        } catch (\Throwable $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();

                            return;
                        }

                        Notification::make()->title('تم رفض الطلب دون خصم الرصيد')->danger()->send();
                    }),
            ]);
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('leave-requests.view') ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = LeaveRequest::query()->pending()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLeaveRequests::route('/'),
        ];
    }
}
