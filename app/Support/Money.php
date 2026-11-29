<?php

namespace App\Support;

use App\Models\Setting;

class Money
{
    public static function rate(): float
    {
        return (float) (Setting::query()->value('usd_to_ugx') ?: 3700);
    }

    public static function ugx(float|int|string $usd): int
    {
        return (int) round((float) $usd * self::rate());
    }

    public static function format(float|int|string $usd, ?string $preferred = null): array
    {
        $usdValue = (float) $usd;
        $ugxValue = self::ugx($usdValue);
        $preferred = $preferred ?: session('currency', 'UGX');
        $display = $preferred === 'USD'
            ? '$' . number_format($usdValue, 2, '.', ',')
            : 'UGX ' . number_format($ugxValue, 0, '.', ',');
        return [
            'primary' => $display,
            'usd' => 'USD ' . number_format($usdValue, 2, '.', ','),
            'ugx' => 'UGX ' . number_format($ugxValue, 0, '.', ','),
        ];
    }

    public static function short(float|int|string $value, string $currency = 'UGX'): string
    {
        $amount = $currency === 'UGX' ? self::ugx($value) : (float) $value;
        if ($amount >= 1000000) return ($currency === 'UGX' ? 'UGX ' : 'USD ') . number_format($amount / 1000000, 1, '.', '') . 'M';
        if ($amount >= 1000) return ($currency === 'UGX' ? 'UGX ' : 'USD ') . number_format($amount / 1000, 1, '.', '') . 'K';
        return ($currency === 'UGX' ? 'UGX ' : 'USD ') . number_format($amount, 0, '.', ',');
    }
}
