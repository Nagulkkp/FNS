<?php

use App\Models\Setting;
use App\Models\Sheet;
use App\Support\SheetContext;

if (! function_exists('app_setting')) {
    /**
     * Get the cached application settings instance (or a single value).
     */
    function app_setting(?string $key = null, mixed $default = null): mixed
    {
        $setting = Setting::current();

        if ($key === null) {
            return $setting;
        }

        return $setting->{$key} ?? $default;
    }
}

if (! function_exists('currency_symbol')) {
    function currency_symbol(): string
    {
        $map = [
            'INR' => '₹',
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            'AED' => 'د.إ',
        ];

        $code = app_setting('currency', 'INR');

        return $map[$code] ?? $code . ' ';
    }
}

if (! function_exists('privacy_dummy_name')) {
    /**
     * Generate a consistent dummy name for a party based on its ID.
     * Same ID always gets the same fake name.
     */
    function privacy_dummy_name(mixed $party): string
    {
        static $firstNames = [
            'Alexander','Benjamin','Charlotte','Diana','Edward','Florence',
            'George','Hannah','Ivan','Julia','Kevin','Laura','Michael',
            'Natasha','Oliver','Patricia','Quinn','Robert','Sarah','Thomas',
            'Uma','Victor','Wendy','Xavier','Yvonne','Zachary','Aaron',
            'Bella','Carlos','Daisy','Ethan','Fiona','Henry','Isabella',
        ];
        static $lastNames = [
            'Anderson','Brown','Clark','Davis','Evans','Foster','Garcia',
            'Harris','Irving','Johnson','Kumar','Lewis','Martin','Nelson',
            'Owen','Parker','Quinn','Roberts','Smith','Taylor','Underwood',
            'Vincent','Walker','Xavier','Young','Zhang','Adams','Baker',
            'Campbell','Douglas','Elliott','Fleming','Graham','Hudson',
        ];

        $id       = (int) ($party->id ?? 0);
        $firstName = $firstNames[$id % count($firstNames)];
        $lastName  = $lastNames[(int) ($id / count($firstNames)) % count($lastNames)];

        return $firstName . ' ' . $lastName;
    }
}

if (! function_exists('party_name')) {
    /**
     * Return the display name for a party (customer/supplier).
     * If privacy_mode is on, returns a consistent dummy name.
     * If a global display_name is set, that is returned instead of the real name.
     */
    function party_name(mixed $party, string $fallback = '—'): string
    {
        if ($party === null) {
            return $fallback;
        }

        if (app_setting('privacy_mode')) {
            return privacy_dummy_name($party);
        }

        $override = app_setting('display_name');

        if ($override && trim($override) !== '') {
            return trim($override);
        }

        return $party->name ?? $fallback;
    }
}

if (! function_exists('per_page')) {
    /**
     * Resolve the rows-per-page count from the request, defaulting to 50.
     * Accepts the allowed presets or the literal 'all' (returns a very large
     * number so the paginator effectively shows every record).
     */
    function per_page(int $default = 50, array $allowed = [50, 100, 200]): int
    {
        $raw = request('per_page', $default);

        if (is_string($raw) && strtolower($raw) === 'all') {
            return 100000;
        }

        $val = (int) $raw;

        return in_array($val, $allowed, true) ? $val : $default;
    }
}

if (! function_exists('money')) {
    /**
     * Format an amount with the configured currency symbol.
     */
    function money(float|int|string|null $amount): string
    {
        return currency_symbol() . number_format((float) $amount, 2);
    }
}

if (! function_exists('active_sheet')) {
    function active_sheet(): Sheet
    {
        return SheetContext::active();
    }
}

if (! function_exists('active_sheet_id')) {
    function active_sheet_id(): int
    {
        return SheetContext::activeId();
    }
}

if (! function_exists('safe_return_url')) {
    /**
     * Resolve a safe relative internal return URL from `return_to` or `redirect_to` query params,
     * falling back to $fallback. Rejects external hosts and protocol-relative `//` URLs.
     */
    function safe_return_url(?string $fallback = null): ?string
    {
        foreach (['return_to', 'redirect_to'] as $key) {
            $raw = request()->query($key);
            if (is_string($raw) && str_starts_with($raw, '/') && ! str_starts_with($raw, '//')) {
                return $raw;
            }
        }

        return $fallback;
    }
}
