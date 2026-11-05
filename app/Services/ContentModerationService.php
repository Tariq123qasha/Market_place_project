<?php

namespace App\Services;

use App\Models\BannedWord;
use Illuminate\Support\Facades\Cache;

class ContentModerationService
{
    public function moderate(string $text): array
    {
        $bannedWords = Cache::remember('banned_words', 3600, function () {
            return BannedWord::where('is_active', true)->pluck('severity', 'word');
        });

        $foundWords = [];
        $highestSeverity = 'low';

        foreach ($bannedWords as $word => $severity) {
            if (stripos($text, $word) !== false) {
                $foundWords[] = ['word' => $word, 'severity' => $severity];

                if ($this->severityWeight($severity) > $this->severityWeight($highestSeverity)) {
                    $highestSeverity = $severity;
                }
            }
        }

        $isClean = empty($foundWords);

        return [
            'is_clean' => $isClean,
            'severity' => $highestSeverity,
            'found_words' => $foundWords,
            'action' => $this->determineAction($highestSeverity),
        ];
    }

    private function determineAction(string $severity): string
    {
        return match ($severity) {
            'low' => 'allow',
            'medium' => 'flag_for_review',
            'high' => 'suspend',
            'block' => 'reject',
            default => 'allow',
        };
    }

    private function severityWeight(string $severity): int
    {
        return ['low' => 1, 'medium' => 2, 'high' => 3, 'block' => 4][$severity] ?? 0;
    }
}