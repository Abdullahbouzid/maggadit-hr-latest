<?php

namespace App\Services\Leave;

use App\Models\OfficialHoliday;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class HolidayService
{
    /** @var Collection<int, OfficialHoliday>|null */
    private ?Collection $cache = null;

    public function isHoliday(CarbonInterface $date, ?int $locationId = null): bool
    {
        return $this->holidayFor($date, $locationId) !== null;
    }

    public function holidayFor(CarbonInterface $date, ?int $locationId = null): ?OfficialHoliday
    {
        $this->cache ??= OfficialHoliday::query()->active()->with('workLocations')->get();

        return $this->cache->first(function (OfficialHoliday $holiday) use ($date, $locationId): bool {
            if (! $holiday->coversDate($date->toDateString())) {
                return false;
            }

            if ($holiday->applies_to_all_locations || $locationId === null) {
                return true;
            }

            return $holiday->workLocations->contains('id', $locationId);
        });
    }

    public function forget(): void
    {
        $this->cache = null;
    }
}
