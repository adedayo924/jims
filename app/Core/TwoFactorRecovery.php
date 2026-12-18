<?php

declare(strict_types=1);

namespace App\Core;

class TwoFactorRecovery
{
    /**
     * Generate $count one-time recovery codes.
     * Each code is 8 alphanumeric characters formatted as XXXX-XXXX (e.g. B4C9-8F21).
     *
     * @return array{plain: array<string>, hashed: array<string>}
     */
    public static function generate(int $count = 8): array
    {
        $plain = [];
        $hashed = [];

        for ($i = 0; $i < $count; $i++) {
            $raw = strtoupper(bin2hex(random_bytes(4))); // 8 hex characters
            $formatted = substr($raw, 0, 4) . '-' . substr($raw, 4, 4);
            $plain[] = $formatted;
            $hashed[] = password_hash(self::normalize($formatted), PASSWORD_DEFAULT);
        }

        return [
            'plain' => $plain,
            'hashed' => $hashed,
        ];
    }

    /**
     * Normalizes a code by stripping all hyphens, spaces, and punctuation, and uppercasing it.
     */
    public static function normalize(string $code): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code) ?? '');
    }

    /**
     * Verifies and consumes a recovery code against the stored array of hashed codes.
     * Returns the remaining hashed codes array if valid, or null if invalid.
     *
     * @param array<string> $storedHashes
     * @return array<string>|null
     */
    public static function verifyAndConsume(string $inputCode, array $storedHashes): ?array
    {
        $normalized = self::normalize($inputCode);
        if ($normalized === '' || strlen($normalized) < 8) {
            return null;
        }

        foreach ($storedHashes as $index => $hash) {
            if (password_verify($normalized, (string) $hash)) {
                unset($storedHashes[$index]);

                return array_values($storedHashes);
            }
        }

        return null;
    }

    /**
     * Counts how many unused recovery codes remain in a stored JSON string.
     */
    public static function countRemaining(?string $json): int
    {
        if (empty($json)) {
            return 0;
        }

        $decoded = json_decode($json, true);

        return is_array($decoded) ? count($decoded) : 0;
    }
}
