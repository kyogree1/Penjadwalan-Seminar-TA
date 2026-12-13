<?php

namespace Tests\Unit;

use App\Services\GeneticAlgorithm\ExpertiseMatcher;
use PHPUnit\Framework\TestCase;

class ExpertiseMatcherTest extends TestCase
{
    private array $lecturers = [
        ['id' => 1, 'keahlian' => ['computer vision', 'deteksi objek', 'yolo']],
        ['id' => 2, 'keahlian' => ['iot', 'jaringan komputer', 'qos', 'mikrotik']],
        ['id' => 3, 'keahlian' => null],
    ];

    public function test_title_tags_pick_matching_lecturer(): void
    {
        $scores = (new ExpertiseMatcher)->score([
            ['pendaftaran_id' => 10, 'judul' => 'Deteksi Objek Helm Pengendara dengan YOLOv8', 'kbk' => 'Computer Vision'],
            ['pendaftaran_id' => 11, 'judul' => 'Analisis QoS Jaringan Komputer dengan Mikrotik', 'kbk' => null],
        ], $this->lecturers);

        $this->assertEquals(1.0, $scores[10][1]);
        $this->assertEquals(0.0, $scores[10][2]);
        $this->assertEquals(1.0, $scores[11][2]);
        $this->assertEquals(0.0, $scores[11][1]);
    }

    public function test_untagged_lecturer_and_partial_words_get_no_score(): void
    {
        $scores = (new ExpertiseMatcher)->score([
            ['pendaftaran_id' => 12, 'judul' => 'Ragam Iota Sistem', 'kbk' => ''],
        ], $this->lecturers);

        $this->assertArrayNotHasKey(3, $scores[12]);
        $neural = (new ExpertiseMatcher)->score([['pendaftaran_id' => 13, 'judul' => 'Prediksi Curah Hujan dengan Jaringan Syaraf Tiruan']], $this->lecturers);
        $this->assertEquals(0.0, $neural[13][2]);
        $this->assertEquals(0.0, $scores[12][2]);
    }

    public function test_matches_lists_the_tags_found_in_the_title(): void
    {
        $this->assertSame(['computer vision', 'yolo'], (new ExpertiseMatcher)->matches('Deteksi helm YOLOv8 Computer Vision', ['computer vision', 'iot', 'yolo']));
        $this->assertSame([], (new ExpertiseMatcher)->matches('Ragam Iota', ['iot', '']));
    }
}
