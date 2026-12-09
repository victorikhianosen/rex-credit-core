<?php

namespace App\Services\CreditAi;

use Illuminate\Support\Facades\DB;

/**
 * Picks the knowledge-base entries that apply to an application: counterparty
 * notes for its LPO issuers, sector notes, lessons from past defaults, and
 * standing credit policy. Plain relevance scoring — entries are few and
 * written by people, so they are matched on what they are about.
 */
final class KnowledgeRetriever
{
    /** @return list<object> */
    public function relevant(?int $companyId, array $features, string $text = '', ?int $limit = null): array
    {
        $limit ??= (int) config('credit_ai.knowledge.max_entries', 6);
        $entries = DB::table('credit_knowledge')
            ->where('active', true)
            ->where(fn ($q) => $q->where('company_id', $companyId)->orWhereNull('company_id'))
            ->get();

        $counterparties = (array) ($features['counterparties'] ?? []);
        $sector = strtolower((string) ($features['sector'] ?? ''));
        $haystack = strtolower($text.' '.$sector.' '.implode(' ', $counterparties).' '.($features['loan_type'] ?? ''));

        return $entries->map(function ($entry) use ($counterparties, $sector, $haystack) {
            $score = 0;
            $cp = strtolower((string) $entry->counterparty);
            if ($cp !== '') {
                foreach ($counterparties as $c) {
                    if (str_contains($c, $cp) || str_contains($cp, $c)) {
                        $score += 5;
                        break;
                    }
                }
            }
            $es = strtolower((string) $entry->sector);
            if ($es !== '' && $sector !== '' && (str_contains($sector, $es) || str_contains($es, $sector))) {
                $score += 3;
            }
            foreach ((array) json_decode((string) $entry->tags, true) as $tag) {
                if (is_string($tag) && $tag !== '' && str_contains($haystack, strtolower($tag))) {
                    $score += 1;
                }
            }
            if ($entry->kind === 'policy') {
                $score += 1;
            }
            $entry->relevance = $score;

            return $entry;
        })->filter(fn ($e) => $e->relevance > 0)->sortByDesc('relevance')->take($limit)->values()->all();
    }
}
