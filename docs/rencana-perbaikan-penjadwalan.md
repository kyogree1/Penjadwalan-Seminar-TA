# Rencana Perbaikan Penjadwalan & Penugasan Penguji

Dokumen kerja untuk tim AI yang melanjutkan perbaikan penjadwalan. Kondisi kode per 14 Desember 2026, branch `main`.

**Aturan kerja (wajib, dari `AGENTS.md`):**

- Load skill `laravel-best-practices`, `vue-best-practices`, dan `frontend-design` sesuai file yang disentuh.
- Ikuti pola file tetangga. YAGNI: jangan buat abstraksi baru kalau tidak perlu.
- Tanpa komentar dan tanpa emoji.
- Tugas selesai kalau `php artisan test`, `npm run check`, `npm run types:check`, `vendor/bin/pint --test`, dan `vendor/bin/phpstan analyse` lulus. Jangan menambah entri baru ke `phpstan-baseline.neon`.
- Jangan mengubah keputusan user yang tercatat di dokumen ini. Tanyakan dulu kalau ragu.

## Langkah pertama

1. Commit semua perubahan yang ada di working tree (belum di-commit), supaya tim mulai dari kondisi bersih.
2. Setelah pull, jalankan `php artisan migrate`. Ada 4 migrasi penjadwalan:
    - `2026_12_11_000001_add_keahlian_to_users_table`
    - `2026_12_11_000002_add_jenis_to_reschedule_requests_table`
    - `2026_12_11_000003_add_tutup_pendaftaran_to_schedule_periods_table`
    - `2026_12_14_000001_add_kuota_menguji_to_users_table`
3. Opsional untuk data dev: `php artisan migrate:fresh --seed`, supaya periode memakai tanggal tutup dan 4 sesi baru. Perintah ini menghapus data dev.

## Status

**Tugas tim AI:** tidak ada yang terbuka. Lihat "Di luar lingkup" untuk pekerjaan opsional.

**Sudah selesai (referensi, jangan dirusak):**

- [x] **Bagian 5.** Semhas tanpa data sempro dikeluarkan dari GA (alasan: "Penguji sempro tidak ditemukan; isi penguji secara manual."). Periode sidang tidak memanggil RF dan `ExpertiseMatcher`. Badge Plotting TA: "Penguji dari sempro".
- [x] **Bagian 1.** Skor `0.8 * tag + 0.2 * RF`; kalau salah satu tidak ada, pakai yang ada.
- [x] **Penguji dari 5 kandidat teratas** (`ScheduleOptimizer::TOP_EXAMINERS`), mengikuti notebook v1.2 di `docs/rf-ga/`. Dosen diurutkan menurut skor, diambil 5 teratas, lalu pembimbing dibuang. Kalau kelimanya penuh atau bentrok, mahasiswa tidak dijadwalkan. Tidak berlaku untuk sidang dan untuk kandidat tanpa skor sama sekali.
- [x] **Bagian 2.** Kolom `users.kuota_menguji` (1-25, kosong = kuota otomatis). Diisi di halaman Dosen Kaprodi, dipakai GA dan saran penguji pengganti. Halaman Dosen menampilkan beban menguji asli (jadwal `draft`/`terpublikasi`) dan role asli (Koorprodi/Dosen).
- [x] **Bagian 3.** `ExpertiseMatcher::matches()`; Plotting Sempro menampilkan `67% · computer vision, yolo`.
- [x] **Bagian 7.** Kartu reschedule mengirim `null` untuk data yang tidak ada; judul dari `PengajuanJudul`. `masterDosenMetadata`, localStorage, mock `data/kaprodi/dosen.ts`, `mockCalendarEvents.ts`, dan `Kaprodi/Penjadwalan.vue` (tidak pernah dirender) dihapus beserta testnya.

- [x] Tag keahlian 14 dosen dan pencocokan judul. Skor dipakai untuk penguji 1 dan 2. Badge "% Kesesuaian KBK" menampilkan skor asli.
- [x] Pool penguji hanya 14 dosen. Seeder hanya membuat 14 dosen ditambah akun Kaprodi.
- [x] Sidang mewarisi penguji sempro dan tidak dihitung kena kuota.
- [x] **Bagian 4.** Dosen berhalangan setelah jadwal terbit.
- [x] **Bagian 6.** Periode realistis: tanggal tutup otomatis, sesi tetap, tidak ada seminar paralel, isi dari hari awal, pemindahan boleh setelah tanggal selesai, dan penolakan tanggal yang sudah lewat.
- [x] Portal dosen: halaman Penilaian dirapikan, dan link mati `/dosen/sempro` serta `/dosen/sidang` diarahkan ke `/dosen/penilaian?tipe=...`.
- [x] Chatbot Gemini menjawab dengan teks biasa tanpa Markdown.

## Keputusan user (jangan diubah)

- Penguji dipilih dengan **mengutamakan kecocokan bidang**, bukan meniru pola riwayat. Di riwayat sempro, tag penguji hanya cocok dengan judul di 7% slot, karena dulu penugasan lebih ke pemerataan beban.
- Pool penguji: **14 dosen** di `docs/dosen-keahlian.md`. Tag mengikuti file audit final itu.
- Penguji **semhas = penguji sempro**. GA tidak memilih penguji untuk semhas.
- Penguji sempro hanya dari **5 dosen dengan skor kecocokan tertinggi**, dan kuota maksimal menguji tetap berlaku.
- Tidak ada input ketersediaan dosen sebelum generate. Yang ditangani adalah dosen yang **berhalangan setelah jadwal terbit**.
- Pendaftaran **tertutup otomatis** di tanggal tutup. Kaprodi boleh membuka lagi; setelah itu pendaftaran terbuka sampai ditutup manual.
- Rentang seminar dipilih bebas di form (usulan awal H+7 sampai H+10 dari tanggal tutup). Generate hanya di rentang itu, mulai dari hari paling awal. Seminar tidak harus memenuhi rentang sampai akhir.
- **Sesi tetap 4 per hari kerja:** 08.00, 10.20, 13.15, 16.10. Durasi 2 jam adalah asumsi, karena user hanya memberi jam mulai.
- **Tidak ada seminar paralel**: satu seminar per sesi di seluruh sistem. Dalam satu hari tetap bisa ada sampai 4 seminar.
- Periode sempro dan semhas boleh berada di rentang tanggal yang sama dan berbagi aturan satu seminar per sesi.
- Pemindahan jadwal (reschedule atau edit manual) boleh **setelah tanggal selesai**, pada salah satu dari 4 sesi.
- Hari libur tidak diatur di form. Seminar yang jatuh di hari libur dipindah lewat reschedule.

## Cara kerja sekarang (ringkas)

**Periode** (`Kaprodi/PeriodeSempro.vue`, `PeriodeTA.vue` → `PenjadwalanController::storePeriod()`)

- Isian: tanggal tutup pendaftaran, Seminar Mulai, Seminar Selesai, dan kapasitas.
- Slot dibuat otomatis oleh `defaultSlots()`: setiap hari kerja di rentang × 4 sesi (`SchedulePeriod::SESSIONS`). Slot dibuat ulang hanya kalau rentang seminar diubah.
- Seminar Mulai harus setelah tanggal tutup, dan tidak boleh sebelum hari ini (dicek saat periode dibuat atau rentangnya diubah).

**Pendaftaran terbuka** = `is_open` aktif dan hari ini belum melewati `tutup_pendaftaran`. Logikanya ada di `SchedulePeriod::pendaftaranTerbuka()`, scope `terbuka()`, dan `whereTerbuka()`. Tidak ada cron.

**Generate** (`PenjadwalanController::generateGa()` → `ScheduleOptimizer`)

- Generate hanya bisa setelah pendaftaran tertutup. Slot yang tanggalnya sudah lewat dibuang.
- Kandidat: pendaftaran di gelombang itu yang berstatus `verifikasi_tendik`/`terjadwal`, `status_akademik = disetujui`, dan punya judul serta pembimbing valid.
- Pool penguji: 5 dosen dengan skor tertinggi dari dosen ber-`users.keahlian`, tanpa pembimbing mahasiswa itu. Untuk sidang, penguji dikunci ke penguji sempro (`fixed_examiners`); kandidat sidang tanpa sempro dikeluarkan.
- Skor kecocokan:
    - Skor tag (`ExpertiseMatcher`): `min(1, jumlah tag cocok / 3)`.
    - Skor RF (`RfCompatibilityService` → `scripts/rf_compatibility.py`): model penguji 1.
    - Skor akhir: 80% tag + 20% RF.
- Fitness = rata-rata skor kedua penguji − `LATER_DAY_PENALTY` (0,1) × posisi hari − 1 per pelanggaran.
- Pelanggaran:
    - penguji kembar atau penguji yang juga pembimbing;
    - seminar lain di jam yang beririsan, siapa pun orangnya (`slotTaken()`);
    - penguji melewati kuota (`kuota_menguji`, atau kuota otomatis kalau kosong; tidak berlaku untuk penguji warisan sempro).
- Seleksi roulette, crossover dua titik, mutasi, elitisme. `repair()` mencari slot dari yang paling awal. Final pass mengecek ulang dan memasukkan sisanya ke "belum terjadwal".

**Simpan, publish, dan pemindahan**

- `publish()` mengecek bentrok orang (`conflicts()`) dan bentrok waktu (`slotTaken()`).
- Jadwal baru harus di slot periode. Jadwal yang dipindah boleh di slot periode atau di hari kerja setelah tanggal selesai pada salah satu sesi (`SchedulePeriod::allowsSlot()`).

## Referensi pekerjaan yang sudah selesai

### 4. Dosen berhalangan setelah jadwal terbit

- **Data:** `reschedule_requests.jenis` (`pindah_jadwal` | `ganti_penguji`) dan `penguji_pengganti_id`.
- **Portal dosen** (`Dosen/Penilaian.vue`, `Partials/PenugasanCard.vue`, `Partials/BerhalanganForm.vue`):
    - Tombol "Saya berhalangan" untuk jadwal `terpublikasi`.
    - Pilihan pindah jadwal (usulan tanggal dan sesi opsional) atau ganti penguji (khusus penguji).
- **`RescheduleController`:**
    - `store()` menolak `ganti_penguji` dari selain penguji dan menolak pengajuan ganda.
    - `moveSchedule()` mengecek bentrok, larangan seminar paralel, dan `allowsSlot()`.
    - `replaceExaminer()` mengecek pengganti: bukan pembimbing, bukan penguji yang satunya, dan tidak bentrok.
    - Setelah disetujui, notifikasi dikirim ke semua pihak.
- **Saran Kaprodi** (`PersetujuanController::rescheduleAdvisor()`):
    - `saranSlot`: slot periode dan 10 hari kerja setelah tanggal selesai, yang kosong dan tidak bentrok.
    - `saranPengganti`: dosen bertag yang bebas, diurutkan dengan `ExpertiseMatcher`.
- **Tes:** `tests/Feature/RescheduleTest.php`.

### 6. Periode realistis

- **Tanggal tutup:** kolom `schedule_periods.tutup_pendaftaran`. `togglePeriodStatus()` mengosongkannya saat Kaprodi membuka ulang setelah tanggal lewat. Usulan rentang H+7 sampai H+10 diisi di form.
- **Slot:** `defaultSlots()` dengan `SchedulePeriod::SESSIONS`. Bug slot tertimpa sudah diperbaiki: edit tanpa mengubah rentang mempertahankan slot.
- **Tidak ada seminar paralel:** `ScheduleOptimizer::slotTaken()` dipakai di `score()`, `repair()`, final pass, `publish()`, `updatePlotting()` (kalau waktunya diubah), `moveSchedule()`, dan saran slot. `replaceExaminer()` tidak memeriksanya karena waktunya tetap. Data lama yang sudah paralel tidak diubah otomatis.
- **Sempro dan semhas bersamaan:** batas "satu periode terbuka" berlaku per jenis. `bookings()` memuat semua jenis. Kaprodi perlu generate lalu **simpan** satu jenis dulu, baru generate jenis lainnya, karena GA hanya melihat jadwal yang sudah tersimpan.
- **Isi dari hari awal:** slot diurutkan kronologis, ada `LATER_DAY_PENALTY`, dan `repair()` memindai dari slot pertama. Kapasitas nyata = 4 sesi × hari kerja di rentang.
- **Pemindahan setelah tanggal selesai:** `SchedulePeriod::allowsSlot($slot, $move)`, dengan pesan di `PenjadwalanController::MOVE_SLOT_MESSAGE`.
- **Tanggal lewat:** ditolak di `storePeriod()` dan dibuang di `generateGa()`.
- **Tes:**
    - `R4SchedulingTest`:
        - `test_registration_closes_automatically_after_close_date`
        - `test_kaprodi_reopen_after_close_date_stays_open_until_closed_manually`
        - `test_close_date_sets_seminar_window_and_weekday_slots`
        - `test_editing_period_without_slots_keeps_existing_slots`
        - `test_saving_into_an_occupied_time_is_rejected`
        - `test_sempro_and_semhas_periods_can_overlap_without_sharing_a_time`
        - `test_moves_may_go_past_period_end_only_on_session_times`
        - `test_past_dates_are_rejected_for_new_periods_and_skipped_by_generate`
    - `R4OptimizerTest`: `test_no_two_seminars_share_a_time_and_earliest_days_fill_first`.
    - `R4SchedulingTest` dan `KaprodiReschedulePeriodTest` membekukan waktu (`travelTo`), karena fixture-nya memakai tanggal tetap.

## Di luar lingkup (opsional, nanti)

- Melatih ulang RF dengan 4 sheet riwayat (`Jadwal Sempro TA--IF (Mahasiswa) .xlsx`), termasuk model penguji 2 (`penguji_2_target_final.joblib` sudah ada di zip tapi belum dipakai).
- Menambah pemerataan beban (`workload_balance`) ke fitness, kalau prodi menginginkannya.
- `RfCompatibilityService` memakai timeout 30 detik untuk `uv run`. Di mesin lambat, RF bisa terlewat diam-diam (tercatat di `storage/logs/laravel.log`).
- Durasi sesi per jenis seminar (misalnya sempro 1 jam, sidang 2 jam), kalau prodi memintanya. Sekarang semua sesi 2 jam.

## Referensi

- Data keahlian dosen: `docs/dosen-keahlian.md`
- Inti penjadwalan:
    - `app/Http/Controllers/Kaprodi/PenjadwalanController.php`
    - `app/Services/GeneticAlgorithm/ScheduleOptimizer.php`
    - `app/Services/GeneticAlgorithm/ExpertiseMatcher.php`
    - `app/Models/SchedulePeriod.php`
- Reschedule:
    - `app/Http/Controllers/RescheduleController.php`
    - `app/Http/Controllers/Kaprodi/PersetujuanController.php`
- Tes:
    - `tests/Feature/R4SchedulingTest.php`
    - `tests/Feature/RescheduleTest.php`
    - `tests/Unit/R4OptimizerTest.php`
    - `tests/Unit/ExpertiseMatcherTest.php`
    - `tests/Feature/KaprodiDosenTest.php`
