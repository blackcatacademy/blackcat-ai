<?php

declare(strict_types=1);

namespace BlackCat\Ai\Embedding;

final class Vectorizer
{
    /**
     * @return array<int,float>
     */
    public function vectorize(string $text): array
    {
        $normalized = strtolower(trim(preg_replace('/\s+/u', ' ', $text) ?? ''));
        if ($normalized === '') {
            return [];
        }

        $hash = hash('sha256', $normalized, true);
        $bytes = array_values(unpack('C*', $hash));
        $vector = [];
        foreach ($bytes as $index => $value) {
            if ($index >= 32) {
                break;
            }
            $vector[] = round($value / 255, 6);
        }

        return $vector;
    }
}
