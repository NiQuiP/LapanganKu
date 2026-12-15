<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class DynamicQris implements ValidationRule
{
    public function __construct(private int $amount) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $fields = [];
        $length = strlen($value);
        for ($offset = 0; $offset < $length;) {
            $header = substr($value, $offset, 4);
            if (strlen($header) !== 4 || ! ctype_digit($header)) {
                break;
            }

            $tag = substr($header, 0, 2);
            $size = (int) substr($header, 2);
            if ($size === 0 || $offset + 4 + $size > $length || isset($fields[$tag])) {
                break;
            }

            $fields[$tag] = substr($value, $offset + 4, $size);
            $offset += 4 + $size;
        }

        $amount = (string) $this->amount;
        $encodedAmount = $fields['54'] ?? '';
        if ($offset !== $length || array_key_first($fields) !== '00' || array_key_last($fields) !== 63
            || $fields['00'] !== '01' || ($fields['01'] ?? '') !== '12' || ($fields['53'] ?? '') !== '360'
            || ($fields['58'] ?? '') !== 'ID' || ! in_array($encodedAmount, [$amount, $amount.'.0', $amount.'.00'], true)
            || ! hash_equals($this->checksum(substr($value, 0, -4)), strtoupper($fields[63]))) {
            $fail('Masukkan payload QRIS dinamis resmi dengan nominal yang sama dengan total booking.');
        }
    }

    private function checksum(string $payload): string
    {
        $crc = 0xFFFF;
        foreach (str_split($payload) as $byte) {
            $crc ^= ord($byte) << 8;
            for ($bit = 0; $bit < 8; $bit++) {
                $crc = (($crc << 1) ^ (($crc & 0x8000) ? 0x1021 : 0)) & 0xFFFF;
            }
        }

        return sprintf('%04X', $crc);
    }
}
