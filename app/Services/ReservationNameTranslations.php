<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class ReservationNameTranslations
{
    public static function key(string $kind, string $name): string
    {
        return hash('sha256', $kind.':'.$name);
    }

    public static function manual(string $kind, string $locale): array
    {
        $values = __('reservation_board.'.$kind, [], $locale);
        return is_array($values) ? $values : [];
    }

    public static function lookup(string $kind, iterable $names): array
    {
        $locale = app()->getLocale();
        $translations = self::manual($kind, $locale);
        if (! in_array($locale, ['ar', 'en', 'ps'], true) || ! Schema::hasTable('reservation_name_translations')) {
            return $translations;
        }

        $keys = [];
        foreach ($names as $name) {
            if (filled($name) && ! isset($translations[$name])) {
                $keys[self::key($kind, $name)] = $name;
            }
        }

        foreach (array_chunk(array_keys($keys), 500) as $chunk) {
            $rows = DB::table('reservation_name_translations')->whereIn('name_key', $chunk)->pluck($locale, 'name_key');
            foreach ($rows as $key => $translation) {
                $translations[$keys[$key]] = $translation;
            }
        }

        return $translations;
    }
}
