<?php

namespace App\Http\Resources;

/**
 * Ubah enum ber-label menjadi {value, label} untuk respons JSON.
 */
final class EnumValue
{
    /** @return array{value:string, label:string}|null */
    public static function of(?\BackedEnum $enum): ?array
    {
        if ($enum === null) {
            return null;
        }

        return [
            'value' => (string) $enum->value,
            'label' => method_exists($enum, 'label') ? $enum->label() : (string) $enum->value,
        ];
    }

    /**
     * @param  class-string<\BackedEnum>  $enumClass
     * @return list<array{value:string, label:string}>
     */
    public static function list(string $enumClass): array
    {
        return array_map(fn (\BackedEnum $case) => self::of($case), $enumClass::cases());
    }
}
