<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class BankResolverService
{
    /** Cached bank list for the lifetime of this singleton */
    private ?array $banks = null;

    private const STRIP_SUFFIXES = ['mfbank', 'mfb', 'bank', 'plc'];

    private const STRIP_WORDS = [
        'microfinance', 'commercial', 'cooperative', 'merchant',
        'bank', 'mfb', 'mfbank', 'plc', 'limited', 'ltd', 'of', 'nigeria', 'the',
    ];

    /**
     * Resolve a free-text bank name or code to a canonical bank code.
     *
     * Accepts: "GTBank", "gtb", "058", "Guaranty Trust Bank", "OPay", "rexmfb", etc.
     * Returns the code string (e.g. "058") or null if no match.
     */
    public function resolveCode(string $bankNameOrCode): ?string
    {
        $needle = strtolower(trim($bankNameOrCode));
        if ($needle === '') {
            return null;
        }

        $banks = $this->loadBanks();

        foreach ($banks as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            $code           = (string) ($entry['code'] ?? '');
            $normalizedName = strtolower(trim((string) ($entry['name'] ?? '')));
            if ($code === '' || $normalizedName === '') {
                continue;
            }

            // Exact code match
            if ($code === $needle) {
                return $code;
            }

            // Substring match — both directions
            if ($normalizedName === $needle
                || str_contains($normalizedName, $needle)
                || str_contains($needle, $normalizedName)) {
                return $code;
            }

            // Normalized token match — strip common stop words from both sides
            // e.g. "rexmfb" → "rex", "rex microfinance bank" → "rex"
            $needleNorm = $this->normalizeName($needle);
            $nameNorm   = $this->normalizeName($normalizedName);
            if ($needleNorm !== '' && $nameNorm !== '' && (
                $needleNorm === $nameNorm
                || str_contains($nameNorm, $needleNorm)
                || str_contains($needleNorm, $nameNorm)
            )) {
                return $code;
            }
        }

        Log::info('BankResolverService: no match', ['input' => $bankNameOrCode]);
        return null;
    }

    /**
     * Return up to $limit banks sorted by similarity to $input.
     * Used to show the user a helpful list when their typed name didn't match.
     *
     * @return array<int, array{code: string, name: string}>
     */
    public function findSimilar(string $input, int $limit = 5): array
    {
        $needle = strtolower(trim($input));
        $banks  = $this->loadBanks();
        $scored = [];

        $needleNorm = $this->normalizeName($needle);

        foreach ($banks as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            $code = (string) ($entry['code'] ?? '');
            $name = (string) ($entry['name'] ?? '');
            if ($code === '' || $name === '') {
                continue;
            }

            $haystack     = strtolower($name);
            $haystackNorm = $this->normalizeName($haystack);

            similar_text($needle, $haystack, $pct);

            // Boost using normalized form — catches abbreviations like "rexmfb" → "rex"
            if ($needleNorm !== '' && $haystackNorm !== '') {
                similar_text($needleNorm, $haystackNorm, $normPct);
                if ($normPct > $pct) {
                    $pct = $normPct;
                }
            }

            // Extra boost for direct substring or prefix hits
            if ($needle !== '' && str_starts_with($haystack, $needle)) {
                $pct += 30;
            } elseif ($needle !== '' && str_contains($haystack, $needle)) {
                $pct += 15;
            } elseif ($needleNorm !== '' && str_starts_with($haystackNorm, $needleNorm)) {
                $pct += 20;
            }

            $scored[] = ['code' => $code, 'name' => $name, 'score' => $pct];
        }

        usort($scored, fn ($a, $b) => $b['score'] <=> $a['score']);

        return array_slice(
            array_map(fn ($b) => ['code' => $b['code'], 'name' => $b['name']], $scored),
            0,
            $limit,
        );
    }

    /**
     * Return the full bank list (code + name pairs), cached for this request.
     *
     * @return array<int, array{code: string, name: string}>
     */
    public function allBanks(): array
    {
        return $this->loadBanks();
    }

    private function loadBanks(): array
    {
        if ($this->banks !== null) {
            return $this->banks;
        }

        $this->banks = $this->loadBanksFromCsv();

        return $this->banks;
    }

    private function loadBanksFromCsv(): array
    {
        $path = resource_path('data/rex-bank-codes.csv');

        if (! file_exists($path)) {
            Log::warning('BankResolverService: rex-bank-codes.csv not found', ['path' => $path]);
            return [];
        }

        $fh = fopen($path, 'r');
        if ($fh === false) {
            return [];
        }

        fgetcsv($fh); // skip header row

        $banks = [];
        while (($row = fgetcsv($fh)) !== false) {
            if (count($row) >= 2 && trim($row[0]) !== '') {
                $banks[] = [
                    'code' => trim($row[0]),
                    'name' => trim($row[1]),
                ];
            }
        }

        fclose($fh);

        return $banks;
    }

    /**
     * Strip common bank stop-words and suffixes so that "rexmfb" → "rex"
     * and "rex microfinance bank" → "rex" for comparison.
     */
    private function normalizeName(string $name): string
    {
        // Strip known single-word suffixes glued onto the end (e.g. "rexmfb")
        foreach (self::STRIP_SUFFIXES as $suffix) {
            if (str_ends_with($name, $suffix) && strlen($name) > strlen($suffix)) {
                $name = substr($name, 0, -strlen($suffix));
                break;
            }
        }

        // Tokenize and remove stop-words
        $tokens = preg_split('/[\s\-_]+/', trim($name));
        $tokens = array_filter(
            $tokens,
            fn ($t) => $t !== '' && ! in_array($t, self::STRIP_WORDS, true)
        );

        return implode(' ', $tokens);
    }
}
