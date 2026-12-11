<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DosenKeahlianSeeder extends Seeder
{
    public const DOSEN = [
        ['Bima Prihasto, S.Si., M.Si., Ph.D', '199104232025061007', 'machine learning; deep learning; speech processing; audio processing; computer vision; data science; nlp; biometrik; speech recognition; text-to-speech; voice conversion; deteksi objek; pattern recognition; face recognition; anti-spoofing; yolo; cnn; rnn; neural network; fuzzy; sistem pendukung keputusan; klasifikasi audio'],
        ['Tegar Palyus Fiqar, S.T., M.Kom.', '199009072019031000', 'computer vision; pengolahan citra; embedded systems; keamanan data; keamanan informasi; robotika; artificial intelligence; motion capture; computer graphics; control system; data hiding; steganografi; sistem informasi; extreme programming; pxp; qos; fuzzy sugeno; iot; cobit; itil'],
        ['Ariyadi, S.ST., M.T.', '198910092021211001', 'artificial intelligence; adaptive agents; game technology; immersive environment; machine learning; autonomous agents; user experience; iot; neural network; algoritma genetika; nsga-ii; in silico; computational medicine; pemodelan biomedis'],
        ['Gusti Ahmad Fanshuri Alfarisy, S.Kom., M.Kom.', '199307152019031008', 'machine learning; artificial intelligence; open-world machine learning; deep learning; computer vision; web intelligence; nlp; optimasi; neural network; sistem cerdas; augmented reality; e-learning; informatika kesehatan; desain otomatis; open-set recognition; klasifikasi tanaman; penyakit tanaman; siamese network; transfer learning; pso; algoritma genetika; simulated annealing; fuzzy; peramalan; web scraping'],
        ['Muchammad Chandra Cahyo Utomo, S. Kom., M. Kom.', '199202202019031000', 'artificial intelligence; neural network; evolutionary processing; fuzzy; fuzzy neural network; evolution strategies; supply chain management; job shop scheduling; traveling salesman problem; penjadwalan; pso; peramalan; time series; sarima; koreksi tata bahasa; llm; analisis sentimen; naive bayes; lstm; sistem informasi; web development; extreme programming; pxp'],
        ['Nisa Rizqiya Fadhliana, S.Kom., M.T.', '198804102019032000', 'human computer interaction; game technology; multimedia; artificial intelligence; game edukasi; game development; android; fuzzy; mikrokontroler; sistem pendukung keputusan; ahp; maut; analisis sentimen; naive bayes; lstm; tf-idf; sistem informasi; desain antarmuka'],
        ['Nur Fajri Azhar, S.Kom., M.Kom.', '199205182019031000', 'human computer interaction; software engineering; web development; virtual reality; game development; machine learning; extreme programming; pxp; sistem informasi; database; refactoring; iconix; cnn; rnn; text-to-speech; yolo; raspberry pi; enkripsi'],
        ['Syamsul Mujahidin, M.Eng.', '199002182019031000', 'software engineering; machine learning; computer vision; pengolahan citra; gaze tracking; cnn; transfer learning; klasifikasi citra; deteksi objek; yolo; deteksi kantuk; ids; snort; fail2ban; keamanan jaringan; kriptografi citra; enkripsi; peramalan; fuzzy time series; sistem informasi; extreme programming'],
        ['Bowo Nugroho, S.Kom., M.Eng.', '199008312020121002', 'software engineering; computer vision; sistem informasi; web development; pxp; clean architecture; refactoring; flutter; mobile development; mvc; yolo; deteksi objek; raspberry pi; cnn; deteksi kantuk; big data; mikrokontroler'],
        ['Ramadhan Paninggalih, S.Si., M.Si., M.Sc.', '199502272020121006', 'data science; applied mathematics; applied science; web development; big data; mikrokontroler; cnn; klasifikasi audio; sistem pendukung keputusan; ahp; maut; deteksi kantuk'],
        ['Riska Kurniyanto Abdullah, S.T., M.Kom.', '198803082020121011', 'iot; python; python backend; devops; software engineering; machine learning; web development; edge computing; jaringan komputer; keamanan jaringan; ids; snort; fail2ban; qos; fuzzy sugeno; mikrokontroler; arduino; lora; big data; aiot; yolo; deteksi objek; transfer learning; pengolahan citra; svm; naive bayes; enkripsi'],
        ['Boby Mugi Pratama, S.Si., M.Han.', '199408082022031007', 'remote sensing; machine learning; artificial intelligence; computer vision; iot; embedded systems; neural network; deep learning; geotiff; deteksi objek; yolo; rfid; sistem sensor; usv; kapal tanpa awak; klasifikasi kendaraan; raspberry pi'],
        ['Darmansyah, S.Si., M.T.I', '198704282022031002', 'data mining; artificial intelligence; machine learning; klasifikasi; apriori; fp-growth; market basket'],
        ['Rizky Amelia, S.Si., M.Han.', '199308092022032016', 'remote sensing; machine learning; iot; sensing technology; gis; computational biophysics; pengolahan citra; google earth engine; citra satelit; deteksi objek; apriori; fp-growth; market basket; data mining; pemodelan banjir'],
    ];

    public const EMAILS = [
        '198804102019032000' => 'nisafadhliana@lecturer.itk.ac.id',
        '199205182019031000' => 'fajri@lecturer.itk.ac.id',
        '199502272020121006' => 'ramadhanpaninggalih@lecturer.itk.ac.id',
        '198803082020121011' => 'riska.abdullah@lecturer.itk.ac.id',
    ];

    public function run(): void
    {
        foreach (self::DOSEN as [$name, $nip, $tags]) {
            User::updateOrCreate(['nim_nip' => $nip], [
                'name' => $name, 'username' => $nip, 'email' => self::email($nip),
                'role' => $nip === '198804102019032000' ? 'koordinator' : 'dosen', 'prodi' => 'Informatika',
                'jabatan' => 'Dosen Informatika', 'keahlian' => array_map('trim', explode(';', $tags)), 'password' => Hash::make('password'),
            ]);
        }
    }

    public static function email(string $nip): string
    {
        return self::EMAILS[$nip] ?? $nip.'@lecturer.itk.ac.id';
    }

    public static function baseName(string $name): string
    {
        $words = array_filter(explode(' ', explode(',', $name)[0]), fn ($word) => $word !== '' && ! str_contains($word, '.'));

        return strtolower(implode(' ', $words));
    }
}
