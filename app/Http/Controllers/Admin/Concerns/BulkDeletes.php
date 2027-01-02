<?php

namespace App\Http\Controllers\Admin\Concerns;

trait BulkDeletes
{
    /**
     * @return array<int, string>
     */
    protected function bulkIds($request): array
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
        ], [
            'ids.required' => __('اختر عنصراً واحداً على الأقل.'),
            'ids.min' => __('اختر عنصراً واحداً على الأقل.'),
        ]);

        return collect($data['ids'])
            ->filter(fn ($value): bool => is_scalar($value))
            ->map(fn ($value): string => (string) $value)
            ->unique()
            ->values()
            ->all();
    }

    protected function bulkSummary(int $deleted, int $skipped): string
    {
        $message = __('تم حذف :count عنصراً.', ['count' => $deleted]);

        if ($skipped > 0) {
            $message .= ' '.__('تم تخطي :count عنصراً لارتباطه ببيانات أخرى أو تعذر حذفه.', ['count' => $skipped]);
        }

        return $message;
    }
}
