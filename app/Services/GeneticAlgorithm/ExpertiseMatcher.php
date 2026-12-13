<?php

namespace App\Services\GeneticAlgorithm;

class ExpertiseMatcher
{
    public function score(array $candidates, array $lecturers): array
    {
        $scores = [];
        foreach ($candidates as $candidate) {
            $text = ($candidate['judul'] ?? '').' '.($candidate['kbk'] ?? '');
            foreach ($lecturers as $lecturer) {
                if (array_filter($lecturer['keahlian'] ?? [], fn ($tag) => $this->normalize($tag) !== '')) {
                    $scores[$candidate['pendaftaran_id']][$lecturer['id']] = min(1, count($this->matches($text, $lecturer['keahlian'])) / 3);
                }
            }
        }

        return $scores;
    }

    /**
     * @param  array<int, string>  $tags
     * @return list<string>
     */
    public function matches(string $text, array $tags): array
    {
        $text = ' '.$this->normalize($text).' ';

        return array_values(array_filter($tags, function ($tag) use ($text) {
            $tag = $this->normalize($tag);

            return $tag !== '' && preg_match('/ '.preg_quote($tag, '/').'(v?\d+)? /', $text);
        }));
    }

    private function normalize(string $text): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower($text)));
    }
}
