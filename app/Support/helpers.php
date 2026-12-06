<?php

use App\Models\Setting;

if (! function_exists('setting')) {
    /**
     * Read a value from the settings table.
     */
    function setting(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default);
    }
}

if (! function_exists('money')) {
    /**
     * Format an amount with the restaurant currency.
     */
    function money(float|int|string|null $amount): string
    {
        $value = number_format((float) $amount, 2, '.', ',');

        return $value.' '.setting('currency', 'EGP');
    }
}

if (! function_exists('is_rtl')) {
    /**
     * Whether the current interface language is written right to left.
     */
    function is_rtl(): bool
    {
        return app()->getLocale() === 'ar';
    }
}
