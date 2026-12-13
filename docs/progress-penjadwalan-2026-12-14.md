# Progress Penjadwalan & Penguji (14 Desember 2026)

Ringkasan pekerjaan penjadwalan seminar dan penugasan penguji. Branch kerja: `main` (sudah sinkron dengan `origin/main`, termasuk PR #8). Semua perubahan di bawah belum di-commit.

## 1. Sinkronisasi branch

- `main` lokal di-fast-forward ke `origin/main` (25 commit, sampai PR #8).
- Perubahan lama dari `todobackend` (tanggal tutup pendaftaran, 4 sesi tetap, reschedule) dipindah ke atas `main`. Konflik di 5 file diselesaikan dengan mempertahankan kedua sisi:
    - `PenjadwalanController::storePeriod()`: validasi tanggal selesai dari `main` + aturan tanggal tutup pendaftaran.
    - `PendaftaranSemproController` / `PendaftaranSidangController`: syarat 5x bimbingan dari `main` + scope `terbuka()`.
    - `PeriodeSempro.vue` / `PeriodeTA.vue`: pesan error rentang tanggal dari `main` + usulan tanggal H+7 sampai H+10.
- Notebook RF+GA v1.2 dan CSV keahlian dosen dari branch `ga-repair` diambil ke `docs/rf-ga/`.

## 2. Algoritma genetika (mengikuti notebook v1.2)

| Aturan                                                                                                  | Status                                                         |
| ------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------- |
| Skor penguji = 80% tag keahlian + 20% RF                                                                | Selesai                                                        |
| Penguji sempro hanya dari 5 dosen dengan skor tertinggi (dosen yang seri dengan peringkat 5 ikut masuk) | Selesai                                                        |
| Kuota maksimal menguji per dosen tetap berlaku                                                          | Selesai                                                        |
| Penguji sidang = penguji sempro; sidang tanpa data sempro tidak dijadwalkan                             | Selesai                                                        |
| Periode sidang tidak menjalankan RF dan pencocokan tag (GA hanya mencari waktu)                         | Selesai                                                        |
| Satu seminar per sesi, 4 sesi per hari kerja                                                            | Dipertahankan (aturan notebook 2 paralel / 7 per hari ditolak) |

## 3. Fitur dan perapian

- **Kuota menguji per dosen**: kolom `users.kuota_menguji` (1-25, kosong = kuota otomatis). Diisi di halaman Data Dosen, dipakai GA dan saran penguji pengganti saat reschedule.
- **Halaman Data Dosen**: data hardcode dan localStorage dihapus. Beban menguji dan role (Koorprodi/Dosen) sekarang dari database.
- **Badge Plotting**: Sempro menampilkan skor + tag yang cocok (`67% · computer vision, yolo`); Sidang TA menampilkan "Penguji dari sempro".
- **Kartu reschedule Kaprodi**: tidak ada lagi data palsu (`Rabu`, `2023`, `Ruang Sidang FSTI 1`); judul diambil dari pengajuan judul yang disetujui.
- **Dihapus**: halaman `Kaprodi/Penjadwalan.vue` (tidak pernah tampil), mock `data/kaprodi/dosen.ts` dan `mockCalendarEvents.ts`, beserta test-nya.
- **Keterangan hasil GA** diperbarui (bobot 80/20, 5 kandidat teratas, kuota per dosen).

## 4. Kualitas

- `php artisan test`: 264/264 lulus.
- `vendor/bin/pint --test`, `npm run check`, `npm run types:check`, `vendor/bin/phpstan analyse`: lulus.
- `phpstan-baseline.neon` dipangkas dari 478 menjadi 437 entri (error lama yang sudah diperbaiki dibuang, tidak ada entri baru).
- Test baru: bobot 80/20, 5 kandidat teratas + kuota, skor seri, kuota dari database, sidang tanpa sempro, tag cocok di Plotting, data kartu reschedule.

## 5. Database

Migrasi sudah dijalankan di database lokal:

- `2026_12_13_110748_add_abstrak_to_pengajuan_judul_table`
- `2026_12_13_111519_add_supervisor_approval_columns_to_pengajuan_judul_table`
- `2026_12_13_115146_add_tahap_to_bimbingan_table`
- `2026_12_14_000001_add_kuota_menguji_to_users_table`

## 6. Yang belum

- Commit dan push semua perubahan.
- Badge Plotting belum dicek di browser dengan jadwal tersimpan. Modal GA mencentang "Mode Penjadwalan Ulang (Reset)" secara default, jadi GA tidak dijalankan agar plotting yang ada tidak terhapus.
- Test frontend `tests/frontend/kaprodi-dosen.test.js` belum dijalankan (butuh `bun`).
- Opsional: latih ulang RF dengan data riwayat dan model penguji 2.

Detail teknis dan keputusan: `docs/rencana-perbaikan-penjadwalan.md`.
