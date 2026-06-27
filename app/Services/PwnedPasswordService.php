<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class PwnedPasswordService
{
    /**
     * Check if a password has appeared in a known data breach
     * using the HIBP k-Anonymity API (only the first 5 chars of the
     * SHA-1 hash are sent — the full password never leaves the server).
     *
     * Returns true if the password is pwned, false otherwise.
     * On any network error the check is silently skipped (returns false)
     * so a temporary API outage never blocks legitimate registrations.
     */
    public static function isPwned(string $password): bool
    {
        $hash   = strtoupper(sha1($password));
        $prefix = substr($hash, 0, 5);
        $suffix = substr($hash, 5);

        try {
            $response = Http::timeout(4)
                ->withHeaders(['Add-Padding' => 'true'])
                ->get("https://api.pwnedpasswords.com/range/{$prefix}");

            if (!$response->successful()) {
                return false;
            }

            foreach (explode("\n", $response->body()) as $line) {
                $parts = explode(':', trim($line));
                if (isset($parts[0]) && strtoupper($parts[0]) === $suffix) {
                    return true;
                }
            }
        } catch (\Throwable) {
            return false;
        }

        return false;
    }
}
