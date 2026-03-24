<?php

namespace App\Support;

final class SearchQuery
{
    public static function toLikePattern(?string $q): ?string
    {
        $t = $q !== null ? trim($q) : '';
        if ($t === '') {
            return null;
        }

        return '%'.addcslashes($t, '%_\\').'%';
    }
}
