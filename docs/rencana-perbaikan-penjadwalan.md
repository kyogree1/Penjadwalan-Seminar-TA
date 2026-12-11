# Rencana Perbaikan Penjadwalan & Penugasan Penguji

Dokumen kerja untuk tim AI yang mengerjakan perbaikan GA. Kondisi kode per 11 Desember 2026 (branch `todobackend`, setelah fitur tag keahlian dosen dan penanganan dosen berhalangan).

**Aturan kerja (wajib, dari `AGENTS.md`):**

- Load skill `laravel-best-practices`, `vue-best-practices`, dan `frontend-design` sesuai file yang disentuh.
- Ikuti pola file tetangga. YAGNI: jangan buat abstraksi baru kalau tidak perlu.
- Tanpa komentar dan tanpa emoji.
- Setiap tugas selesai kalau `php artisan test`, `npm run check`, `npm run types:check`, dan `vendor/bin/pint --test` lulus.
- Jangan mengubah keputusan user yang tercatat di dokumen ini; tanyakan dulu kalau ragu.

## Status per 11 Desember 2026

**Sudah selesai (belum di-commit, ada di working tree `todobackend`):**

- [x] Tag keahlian 14 dosen (`users.keahlian`, `DosenKeahlianSeeder`) dan pencocokan judul lewat `ExpertiseMatcher`. Hanya 14 dosen itu yang menjadi pool penguji.
- [x] Skor kecocokan dipakai untuk penguji 1 dan 2. Badge "% Kesesuaian KBK" di Plotting menampilkan skor asli.
- [x] Sidang mewarisi penguji sempro (`fixed_examiners`) dan tidak dihitung kena kuota.
- [x] Dosen berhalangan setelah jadwal terbit: tombol di portal dosen, pilihan pindah jadwal atau ganti penguji, saran slot dan pengganti untuk Kaprodi, serta notifikasi ke semua pihak (bagian 4).
- [x] Halaman Penilaian dosen dirapikan (`Dosen/Partials/PenugasanCard.vue`). Link mati `/dosen/sempro` dan `/dosen/sidang` diarahkan ke `/dosen/penilaian?tipe=...`.
- [x] Chatbot Gemini: jawaban berupa teks biasa tanpa Markdown.
- [x] Seeder hanya membuat 14 dosen ditambah akun Kaprodi.

**Langkah pertama sebelum mengerjakan apa pun:** commit semua perubahan di atas ke `todobackend`, supaya pekerjaan tim AI dimulai dari kondisi yang bersih. Jalankan `php artisan migrate` setelah pull, karena ada 2 migrasi baru: `add_keahlian_to_users_table` dan `add_jenis_to_reschedule_requests_table`.

**Yang harus dikerjakan tim AI (urut):**

- [ ] **Bagian 5.** Semhas hanya menjadwalkan waktu. Kandidat sidang tanpa data sempro dikeluarkan dari GA. (kecil)
- [ ] **Bagian 1.** Skor 80% tag + 20% RF. (kecil)
- [ ] **Bagian 6.** Periode realistis: generator slot, batas paralel per slot, batas per hari, tolak slot yang sudah lewat. (sedang)
- [ ] **Bagian 2.** Kuota menguji per dosen disimpan di database. (sedang)
- [ ] **Bagian 3.** Tampilkan tag yang cocok di badge Plotting. (kecil)
- [ ] **Bagian 7.** Perapian data palsu dan sisa mock. (kecil)

## Kondisi sekarang (ringkas)

- Entry point: `PenjadwalanController::generateGa()` (`app/Http/Controllers/Kaprodi/PenjadwalanController.php`).
- Pool penguji: hanya dosen yang punya `users.keahlian` (14 dosen dari `database/seeders/DosenKeahlianSeeder.php`), ditambah penguji warisan sempro.
- Skor kecocokan per pasangan mahasiswa–dosen:
    - Skor tag (`app/Services/GeneticAlgorithm/ExpertiseMatcher.php`): `min(1, jumlah tag cocok / 3)`.
    - Skor RF (`app/Services/GeneticAlgorithm/RfCompatibilityService.php` → `scripts/rf_compatibility.py`): probabilitas model `penguji_1_target_final.joblib`.
    - Skor akhir: rata-rata 50/50 kalau keduanya ada.
- GA (`app/Services/GeneticAlgorithm/ScheduleOptimizer.php`):
    - Gen `[slot, penguji 1, penguji 2]`.
    - Fitness = rata-rata skor kedua penguji, dikurangi 1 per pelanggaran (bentrok, pembimbing jadi penguji, kuota, ketersediaan).
    - Seleksi roulette, crossover dua titik, mutasi, elitisme, repair.
- Sidang otomatis memakai penguji sempro (`fixed_examiners`), dan penguji warisan tidak dihitung kena kuota.
- Dosen berhalangan setelah jadwal terbit: **sudah ditangani** (lihat bagian 4). Tidak ada input ketersediaan dosen sebelum generate; ini keputusan user.
- Keputusan user: penugasan **mengutamakan kecocokan bidang**, bukan meniru pola riwayat.

## Masalah yang ditemukan

1. **Skor RF menarik GA ke pola lama.** Model dilatih dari riwayat, dan di riwayat sempro (xlsx, 189 seminar) tag penguji hanya cocok dengan judul di 7% slot, karena penugasan lebih ke pemerataan beban. Model juga hanya dilatih untuk penguji 1, tapi skornya dipakai untuk kedua penguji.
2. **Kuota sama rata.** Kuota dihitung otomatis dengan `ceil(2 × (kandidat + terjadwal) / jumlah dosen) + 1`. Isian "Batas Kuota Menguji" di halaman Dosen hanya tersimpan di localStorage dan tidak dipakai GA.
3. **Alasan skor tidak terlihat.** Badge "33% Kesesuaian KBK" tidak menjelaskan tag mana yang cocok.
4. ~~Penanganan dosen berhalangan setelah jadwal terbit masih kurang.~~ Sudah diperbaiki (bagian 4).
5. **Periode tidak realistis.** Slot dibuat satu per satu, tidak ada batas seminar paralel atau per hari, dan slot yang tanggalnya sudah lewat tetap diterima (bagian 6).

## Rencana

Urutan pengerjaan mengikuti daftar di bagian Status: 5 → 1 → 6 → 2 → 3 → 7. Bagian 4 sudah selesai dan hanya menjadi referensi. Setiap tahap diakhiri dengan `php artisan test`, `npm run check`, dan `npm run types:check`.

### 1. Tag jadi penentu utama, RF jadi pemecah seri (kecil)

- **File:** `PenjadwalanController::generateGa()`, di blok penggabungan `$rf` dan `$kbk`.
- **Perubahan:**
    - Kalau keduanya ada: `0.8 * kbk + 0.2 * rf`.
    - Kalau hanya salah satu ada: pakai yang ada.
    - Kalau tidak ada keduanya: pakai nilai netral `ScheduleOptimizer::NEUTRAL_SCORE`.
    - Perbarui teks `limitations` supaya menyebut bobot 80/20.
- **Tes (`tests/Feature/R4SchedulingTest.php`):** mock `RfCompatibilityService` (bind ke container) supaya RF memberi skor 1.0 ke dosen yang tagnya tidak cocok. GA tetap harus memilih dosen yang tagnya cocok.

### 2. Kuota menguji per dosen (sedang)

- **Migrasi:** `kuota_menguji` unsignedTinyInteger nullable di `users`. Tambahkan ke fillable di `app/Models/User.php`.
- **Controller (`app/Http/Controllers/Kaprodi/DosenController.php`):**
    - `index` menyertakan `kuota_menguji`.
    - `store`/`update` memvalidasi `nullable|integer|min:1|max:25`, dan hanya menulis field ini kalau dikirim (pola yang sama dengan `keahlian`).
- **Frontend (`resources/js/pages/Kaprodi/Dosen.vue`):**
    - Isian "Batas Kuota Menguji" dikirim ke server.
    - Hapus `maxQuota` dari `masterDosenMetadata` dan localStorage.
    - Tambah field di `resources/js/types/kaprodi-dosen.ts`.
- **GA:** di `generateGa()`, `$row['capacity'] = $lecturer->kuota_menguji ?? $quota`.
- **Tes:**
    - Dosen dengan kuota 1 tidak menguji lebih dari 1 kali dalam satu periode.
    - Update dosen tanpa field kuota tidak menghapus nilai yang sudah ada.

### 3. Tampilkan tag yang cocok (kecil)

- **`ExpertiseMatcher`:** tambah method yang mengembalikan daftar tag yang cocok (atau kembalikan `['score' => …, 'tags' => […]]`). Sesuaikan pemanggil di `generateGa()` dan `getSchedulesForPeriod()`.
- **Respons:**
    - `getSchedulesForPeriod()` menambah `penguji1MatchTags` dan `penguji2MatchTags`.
    - `ScheduleOptimizer` final pass juga menambahkannya, kalau hasil GA ingin ikut menampilkan.
- **UI:** `resources/js/pages/Kaprodi/PlottingSempro.vue` dan `PlottingTA.vue`, badge menjadi `67% · computer vision, yolo`.
- **Tes:**
    - `tests/Unit/ExpertiseMatcherTest.php`: daftar tag yang cocok benar.
    - `R4SchedulingTest`: jadwal tersimpan memuat daftar tag.

### 4. Dosen berhalangan setelah jadwal terbit: SUDAH SELESAI

Dikerjakan langsung, bukan tugas tim AI. Dicatat di sini supaya perbaikan GA tidak merusaknya.

- **Data:** migrasi `2026_12_11_000002_add_jenis_to_reschedule_requests_table.php` menambah `jenis` (`pindah_jadwal` | `ganti_penguji`) dan `penguji_pengganti_id` di `reschedule_requests`.
- **Portal dosen** (`resources/js/pages/Dosen/Penilaian.vue` + `Partials/BerhalanganForm.vue`):
    - Tombol "Saya berhalangan" untuk jadwal `terpublikasi`.
    - Pilihan "pindahkan jadwal" (usulan waktu opsional) atau "carikan penguji pengganti" (khusus penguji).
    - Status pengajuan terakhir ditampilkan. `PenilaianController::index` mengirim `peran_saya` dan `pengajuan_berhalangan`.
- **Pengajuan** (`RescheduleController::store`): `ganti_penguji` hanya boleh diajukan penguji jadwal itu, dan pengajuan ganda yang masih menunggu ditolak.
- **Persetujuan** (`RescheduleController::update`):
    - `moveSchedule()` memindah waktu dengan cek bentrok.
    - `replaceExaminer()` mengganti penguji pemohon. Pengganti tidak boleh pembimbing, penguji yang satunya, atau dosen yang bentrok, dan jadwalnya tetap.
    - Setelah disetujui, notifikasi "Perubahan Jadwal Ujian" dikirim ke semua pihak: mahasiswa, pembimbing, penguji, dan pengganti.
- **Saran untuk Kaprodi** (`Kaprodi/PersetujuanController::rescheduleAdvisor()`, tampil di `Kaprodi/Partials/RescheduleSection.vue`):
    - `saranSlot`: maksimal 5 slot periode yang belum lewat dan tidak bentrok.
    - `saranPengganti`: maksimal 5 dosen bertag yang bebas di jam itu, diurutkan dengan `ExpertiseMatcher`.
- **Tes:** `tests/Feature/RescheduleTest.php` (9 tes).
- **Kaitan dengan tugas lain:**
    - Bagian 6b (`maks_paralel`): `rescheduleAdvisor()` dan `moveSchedule()` perlu ikut menghormati batas paralel.
    - Bagian 2 (kuota per dosen): `saranPengganti` sebaiknya mengecualikan dosen yang kuotanya penuh.

### 5. Seminar hasil (sidang) hanya menjadwalkan waktu

Keputusan user: untuk semhas, GA **tidak memilih penguji**. Penguji selalu diambil dari sempro, dan GA hanya mencari slot waktu.

- **Kondisi sekarang:** kandidat sidang yang punya jadwal sempro (status `terpublikasi`/`selesai`) sudah mewarisi penguji lewat `fixed_examiners`. Tapi kalau data sempronya tidak ada, GA masih memilih penguji baru berdasarkan skor tag dan RF.
- **Perubahan di `PenjadwalanController::generateGa()`:**
    - Untuk `tipe === 'sidang'`, kandidat yang tidak punya penguji sempro **dikeluarkan dari GA**. Kandidat itu masuk `excluded` dengan alasan "Penguji sempro tidak ditemukan; isi penguji secara manual."
    - Lewati perhitungan `RfCompatibilityService` dan `ExpertiseMatcher` untuk periode sidang, karena penguji sudah pasti.
    - Teks `limitations` untuk sidang menyebut bahwa GA hanya mencari slot waktu.
- **`ScheduleOptimizer`:** tidak perlu diubah. Pool kandidat dengan `fixed_examiners` sudah dibatasi ke 2 penguji tersebut, dan kuota diabaikan.
- **UI (`PlottingTA.vue`):** badge "% Kesesuaian KBK" untuk sidang boleh disembunyikan, atau diganti label "Penguji dari sempro".
- **Edit manual (`updatePlotting()`):** tetap boleh mengganti penguji sidang. Ini jalan keluar untuk kandidat yang tidak punya data sempro.
- **Tes (`tests/Feature/R4SchedulingTest.php`):**
    - Kandidat sidang tanpa jadwal sempro masuk `unscheduled`/`excluded`, dan tidak dipilihkan penguji.
    - Kandidat sidang dengan jadwal sempro tetap mendapat penguji yang sama. Tes `test_sidang_reuses_sempro_examiners` dan `test_sidang_inherited_examiners_ignore_quota` yang sudah ada tetap lulus.
    - Tes `test_generate_contract_and_readiness_for_both_types` perlu disesuaikan, karena fixture sidang di tes itu tidak punya jadwal sempro.

### 6. Periode realistis: slot tersebar sebulan, ruangan terbatas (sedang)

**Latar belakang (riwayat sempro xlsx, 4 semester, 164 seminar)**

- Sempro tersebar di **10–20 hari yang tidak berurutan** per semester, di hari Senin–Jumat yang bervariasi.
- Rata-rata **2–3 seminar per hari**, maksimal sekitar 7.
- Paling banyak **2 seminar paralel** di jam yang sama, karena ruangan terbatas (sebagian online).

**Masalah di sistem sekarang**

- Slot periode ditambah satu per satu secara manual. Untuk periode sebulan (misalnya 12 hari × 4 sesi = 48 slot), cara ini tidak praktis.
- Tidak ada batas seminar paralel per slot. GA boleh menumpuk banyak seminar di jam yang sama selama orangnya tidak bentrok.
- Tidak ada batas seminar per hari.
- Slot yang tanggalnya sudah lewat tetap diterima, baik saat membuat periode maupun saat menjalankan GA.

**6a. Generator slot periode**

- Form periode di `resources/js/pages/Kaprodi/Penjadwalan.vue` ditambah isian:
    - rentang tanggal;
    - hari yang dipakai (checkbox Senin–Jumat);
    - template jam sesi (daftar jam mulai–selesai);
    - tanggal yang dikecualikan (libur, UTS, UAS).
- Klik "Buat slot" untuk mengisi `draft.slots` secara otomatis. Slot hasil generator tetap bisa ditambah atau dihapus manual.
- Generator cukup berjalan di frontend sebagai fungsi kecil. Backend tetap menerima `slots` seperti sekarang dan tetap memvalidasinya di `storePeriod()`. Batas `slots max:100` perlu dinaikkan (misalnya 300) supaya periode sebulan muat.

**6b. Batas seminar paralel per slot**

- Kolom `maks_paralel` (unsignedTinyInteger, default 2) di `schedule_periods`, bisa diisi di form periode.
- `ScheduleOptimizer::score()` menambah pelanggaran kalau jumlah seminar di slot yang beririsan melebihi `maks_paralel`. Jadwal lain di sistem (`bookings`) ikut dihitung.
- `repair()` dan final pass ikut menghormati batas ini.
- `publish()` dan `updatePlotting()` menolak penempatan yang melebihi batas.

**6c. Batas seminar per hari (opsional)**

- Kolom `maks_per_hari` (nullable) di `schedule_periods`.
- GA menghitungnya sebagai pelanggaran.
- Opsional: tambahkan penalti kecil per hari yang dipakai, atau preferensi tanggal lebih awal, supaya mahasiswa tidak menunggu sampai akhir periode. Bobotnya harus jauh di bawah skor kecocokan.

**6d. Tolak slot yang sudah lewat**

- `storePeriod()` menolak slot dengan `tanggal < hari ini` untuk periode baru.
- `generateGa()` membuang slot yang sudah lewat sebelum memanggil optimizer. Kalau semua slot sudah lewat, tampilkan pesan "Semua slot periode sudah lewat."

**Tes**

- Generator membuat slot hanya di hari terpilih dan melewati tanggal yang dikecualikan (tes frontend).
- GA tidak pernah menaruh lebih dari `maks_paralel` seminar di jam yang sama.
- GA mematuhi `maks_per_hari`.
- Slot yang sudah lewat ditolak saat membuat periode dan diabaikan saat GA.

### 7. Perapian data palsu dan sisa mock (kecil)

Ditemukan saat mengerjakan fitur di atas. Semuanya berupa nilai palsu yang tampil seolah data asli.

- **Kartu reschedule Kaprodi** (`app/Http/Controllers/Kaprodi/PersetujuanController.php`, map `$rescheduleList`):
    - Kalau dosen tidak mengusulkan waktu, nilai default palsu `'Rabu'` dan `'13:00'`/`'14:30'` masih dikirim. Ganti dengan `null`. Frontend sudah memakai `hasProposal()`, yang membaca `tanggal === '—'`, jadi sesuaikan juga pengecekannya.
    - `'Ruang Sidang FSTI 1'` dipakai sebagai default ruangan. Ganti dengan `null` atau `'-'`.
    - `'judulTa' => $exam?->catatan` mengambil kolom catatan, bukan judul. Ambil dari `PengajuanJudul` (judul disetujui terakhir milik mahasiswa), dengan pola yang sama seperti `rescheduleAdvisor()`. Hindari N+1 dengan preload.
    - Default `'mahasiswaAngkatan' => '2023'` dan `'Senin'`/`'09:00'` untuk jadwal asli juga perlu diganti dengan nilai asli atau `null`.
- **Halaman Dosen Kaprodi** (`resources/js/pages/Kaprodi/Dosen.vue`): `masterDosenMetadata` masih berisi data hardcode (role, kuota, tipe) untuk email dosen dummy yang sudah dihapus, ditambah override di localStorage. Hapus bersamaan dengan bagian 2 (kuota per dosen).
- **Mock yang tidak dipakai:** `resources/js/data/kaprodi/dosen.ts` dan `resources/js/data/mockCalendarEvents.ts` berisi dosen dummy lama (Tejo, Faisal, dan lainnya). Pastikan dulu tidak di-import di mana pun (`grep -rn "data/kaprodi/dosen\|mockCalendarEvents" resources/js`), lalu hapus. `mockKatalog.ts` masih dipakai halaman Katalog, jadi jangan dihapus.
- **Tes:** jalankan seluruh tes. Untuk reschedule, tambahkan asersi bahwa kartu tanpa usulan waktu mengirim `null`, bukan `'Rabu'`.

## Di luar lingkup (opsional, nanti)

- Melatih ulang RF dengan 4 sheet riwayat (`Jadwal Sempro TA--IF (Mahasiswa) .xlsx`), termasuk model penguji 2 (`penguji_2_target_final.joblib` ada di zip, tapi belum dipakai).
- Menambah pemerataan beban (`workload_balance`) ke fitness, kalau prodi ingin beban lebih merata.
- `RfCompatibilityService` memanggil `uv run` dengan timeout 30 detik. Di mesin yang lambat, panggilan pertama bisa melewati batas ini sehingga RF dilewati diam-diam (tercatat di `storage/logs/laravel.log`). Bisa diselesaikan dengan pre-install dependensi, atau menaikkan timeout.
- Ketersediaan dosen sebelum generate: **tidak dikerjakan**, sesuai keputusan user. Yang ditangani adalah dosen berhalangan setelah jadwal terbit (bagian 4).

## Referensi

- Data keahlian dosen: `docs/dosen-keahlian.md`
- Fitur reschedule yang sudah ada: `app/Http/Controllers/RescheduleController.php`, `app/Models/RescheduleRequest.php`
- Tes terkait: `tests/Feature/RescheduleTest.php`, `tests/Unit/ExpertiseMatcherTest.php`, `tests/Unit/R4OptimizerTest.php`, `tests/Feature/R4SchedulingTest.php`, `tests/Feature/KaprodiDosenTest.php`
