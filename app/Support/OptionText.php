<?php

namespace App\Support;

/** Pilihan racikan yang berbeda dari biasanya, mis. "Panas, gula sedikit, 2x espresso". Pasangan optionText di pricing.ts. */
final class OptionText
{
    /** @param iterable<array{name: string, group?: string|null, default?: bool}>|null $options */
    public static function from(?iterable $options): string
    {
        $counted = [];
        foreach ($options ?? [] as $option) {
            if ($option['default'] ?? false) {
                continue;
            }
            $name = self::name($option['name'], $option['group'] ?? null);
            $counted[$name] = ($counted[$name] ?? 0) + 1;
        }
        $text = implode(', ', array_map(fn (string $name, int $n) => $n > 1 ? "{$n}x {$name}" : $name, array_keys($counted), $counted));

        return mb_strtoupper(mb_substr($text, 0, 1)).mb_substr($text, 1);
    }

    /** "Sedikit" di kelompok Gula menjadi "gula sedikit". */
    public static function name(string $option, ?string $group): string
    {
        $group = mb_strtolower((string) $group);
        $name = mb_strtolower($option);

        return in_array($group, ['gula', 'es'], true) && ! preg_match('/gula|es\b/i', $option) ? "{$group} {$name}" : $name;
    }
}
