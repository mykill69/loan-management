<?php

if (! function_exists('money')) {
    function money($value, bool $symbol = true): string
    {
        return ($symbol ? config('app.currency') : '') . number_format((float) $value, 2);
    }
}
