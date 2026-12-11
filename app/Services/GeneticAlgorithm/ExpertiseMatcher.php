<?php

namespace App\Services\GeneticAlgorithm;

class ExpertiseMatcher
{
    public function score(array $candidates, array $lecturers): array
    {
        $scores = [];
        foreach ($candidates as $candidate) {
            $text = ' '.$this->normalize(($candidate['judul'] ?? '').' '.($candidate['kbk'] ?? '')).' ';
            foreach ($lecturers as $lecturer) {
                $tags = array_filter(array_map(fn ($tag) => $this->normalize($tag), $lecturer['keahlian'] ?? []));
                if ($tags) {
                    $hits = count(array_filter($tags, fn ($tag) => preg_match('/ '.preg_quote($tag, '/').'(v?\d+)? /', $text)));
                    $scores[$candidate['pendaftaran_id']][$lecturer['id']] = min(1, $hits / 3);
                }
            }
        }

        return $scores;
    }

    private function normalize(string $text): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower($text)));
    }
}
