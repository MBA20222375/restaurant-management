<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;

class NumberGenerator
{
    /**
     * Build the next document number for a model, in the form PREFIX-YYYYMMDD-0001.
     * Numbers restart every day and are unique per column.
     */
    public static function next(string $modelClass, string $column, string $prefix, ?string $date = null): string
    {
        $date = $date ?: now()->format('Ymd');
        $stem = $prefix.'-'.$date.'-';

        /** @var Model $model */
        $model = new $modelClass;
        $latest = $model->newQuery()
            ->where($column, 'like', $stem.'%')
            ->orderByDesc($column)
            ->value($column);

        $sequence = $latest ? ((int) substr($latest, -4)) + 1 : 1;

        do {
            $candidate = $stem.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
            $exists = $model->newQuery()->where($column, $candidate)->exists();
            $sequence++;
        } while ($exists);

        return $candidate;
    }
}
