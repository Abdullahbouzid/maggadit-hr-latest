<?php

namespace App\Services\Employees;

use App\Models\Employee;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Keeps `employee_work_locations` and `employees.work_location_id` in sync.
 *
 * The submitted set is authoritative: unchecked locations are detached and the
 * primary location always stays inside the set, because the primary is also the
 * reporting location shown across the panel and the API.
 */
class EmployeeLocationAssigner
{
    /**
     * @param  array<int, int|string>  $locationIds
     * @return array{ids: array<int, int>, primary: int|null}
     */
    public function sync(
        Employee $employee,
        array $locationIds,
        ?int $primaryId = null,
        ?string $validFrom = null,
        ?string $validTo = null,
    ): array {
        $ids = collect($locationIds)
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();

        $primaryId = $this->resolvePrimary($employee, $ids, $primaryId);

        if ($primaryId !== null) {
            $ids->push($primaryId);
            $ids = $ids->unique()->values();
        }

        $existingFrom = $employee->locations()
            ->pluck('employee_work_locations.valid_from', 'work_locations.id');

        $today = Carbon::today()->toDateString();

        DB::transaction(function () use ($employee, $ids, $primaryId, $validFrom, $validTo, $existingFrom, $today): void {
            $employee->locations()->sync(
                $ids->mapWithKeys(fn (int $id) => [$id => [
                    'is_primary' => $id === $primaryId,
                    'valid_from' => $validFrom ?? ($existingFrom[$id] ?? $today),
                    'valid_to' => $validTo,
                ]])->all()
            );

            $employee->forceFill(['work_location_id' => $primaryId])->save();
        });

        return ['ids' => $ids->all(), 'primary' => $primaryId];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, int>  $ids
     */
    private function resolvePrimary(Employee $employee, $ids, ?int $primaryId): ?int
    {
        if ($primaryId !== null && $ids->contains($primaryId)) {
            return $primaryId;
        }

        if ($employee->work_location_id !== null && $ids->contains((int) $employee->work_location_id)) {
            return (int) $employee->work_location_id;
        }

        return $ids->first();
    }
}
