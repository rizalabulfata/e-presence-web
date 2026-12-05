# Panduan Proses, Kemampuan, Batasan, dan Terjemahan Status `/scan` & `/scan/{id}`

Dokumen ini merangkum alur kerja, apa yang **bisa** dan **tidak bisa** dilakukan, serta daftar lengkap terjemahan/arti setiap status pada dua antarmuka pemindaian presensi di aplikasi ini:

1. **`/scan`** — Terminal Kiosk Presensi Gerbang (PWA React + Inertia, mendukung mode *offline-first* dengan IndexedDB).
2. **`/scan/{id}`** *(pada route didefinisikan sebagai `/scan/{code}` menggunakan `unique_code` mata pelajaran)* — Terminal Presensi Kelas / Mata Pelajaran (Blade + Web Session Laravel, *online-only*).

---

## Ringkasan Perbedaan Utama

| Aspek | `/scan` (Kiosk Gerbang) | `/scan/{id}` (`/scan/{code}` Mapel/Kelas) |
| :--- | :--- | :--- |
| **Tujuan** | Presensi harian masuk & pulang sekolah (siswa, guru, staf) | Presensi per sesi mata pelajaran di kelas (khusus siswa kelas sesi tersebut) |
| **Teknologi & Mode** | React + Inertia PWA, **Offline-First** (IndexedDB + Outbox) | Blade + Web Session Laravel, **Wajib Online** |
| **Akses / Login** | Publik dengan *Device Pairing* (token perangkat) + opsional PIN Operator | Wajib login akun web (`teacher`, `staff`, `homeroom_teacher`, `school_admin`, `super_admin`) |
| **Input Identitas** | Tap kartu RFID (USB wedge) / simulasi ketik UID / pencarian nama manual | Tap kartu RFID atau ketik langsung **NIS** siswa / tombol Aksi Cepat guru |
| **Pencatatan Status** | `present`, `late`, `checkout` | `present`, `late`, `sick`, `excused`, `absent`, `unmarked` |
| **Sumber Data** | `AttendanceEvent` → `AttendanceDay` | `SessionAttendance` (`source`: `subject_scan` / `teacher_mark`) |

---

## Bagian 1: Proses `/scan` (Terminal Kiosk Gerbang)

### 1.1 Apa yang Bisa Dilakukan di `/scan`

1. **Pairing Perangkat Kiosk ke Sekolah**
   - Menghubungkan browser/perangkat kiosk ke sekolah melalui `POST /api/v1/scanner/pair` oleh akun berwenang (`super_admin`, `school_admin`, `staff`/operator, atau izin `Create:Device`).
   - Menyimpan kredensial perangkat (`device_token`), info sekolah, `rfid_pepper`, dan pengaturan ke IndexedDB lokal.
2. **Operasi Offline-First & Unduh Snapshot Roster**
   - Mengunduh snapshot awal (`GET /api/v1/scanner/bootstrap`): daftar warga sekolah aktif (`persons`), kredensial aktif (`identifiers`), jadwal (`schedules`), kalender hari libur H-1 s/d H+14 (`calendar`), status kehadiran hari ini (`attendance_today`), dan `sync_cursor`.
   - Tetap memproses tap kartu saat internet mati; hasil dicatat ke antrean lokal (`db.outbox`) dengan status `pending`.
3. **Pemindaian Kartu RFID & Simulasi Input UID**
   - Mendengarkan pembaca RFID USB mode *keyboard-wedge* secara otomatis di latar belakang (`useRfidWedgeScanner`, jeda antar-ketik ≤ 50 ms, panjang minimal 4 karakter, cooldown anti tap-ganda fisik 2 detik).
   - Mendukung input manual/simulasi UID melalui kolom input di layar.
   - Menggunakan hashing lokal **HMAC-SHA256** (`rfid_pepper`) agar cocok dengan `credential_hash` di database.
4. **Pemilihan 3 Mode Terminal**
   - **Otomatis (`auto`)**: Check-in jika belum masuk hari ini, atau beralih ke Check-out jika sudah check-in dan waktu sudah melewati `checkin_end`.
   - **Masuk Saja (`entry`)**: Memaksa pencatatan presensi masuk.
   - **Pulang Saja (`exit`)**: Memaksa pencatatan presensi pulang.
5. **Deteksi Terlambat & Toleransi (`Grace Period`)**
   - Membandingkan waktu tap (berdasarkan zona waktu sekolah) terhadap `checkin_cutoff` pada jadwal kelas/sekolah dan `late_grace_period_minutes`. Jika melewati batas toleransi, status menjadi `late` dengan hitungan menit terlambat.
6. **Validasi Pulang Lebih Awal (Wajib Alasan)**
   - Jika tap pulang terjadi sebelum `checkout_start`, sistem menahan penyimpanan dan membuka modal **Pulang Lebih Awal**.
   - Operator/pengguna wajib memilih alasan (daftar alasan berbeda antara siswa dan guru/staf) serta mengisi catatan tambahan (wajib jika memilih kategori *Keperluan Mendesak Lainnya*). Jika dibatalkan, event tidak disimpan ke `attendance_today` maupun `outbox`.
7. **Presensi Manual Tanpa Kartu (`Manual Lookup`)**
   - Operator dapat mencari nama, nomor induk, atau nama kelas pada snapshot lokal dan menandai kehadiran secara manual (jika `operator_pin` sudah diatur di perangkat, sistem meminta verifikasi **PIN Operator** 4–6 digit terlebih dahulu).
8. **Pendaftaran Kartu RFID Baru Langsung di Kiosk (Saat Online)**
   - Melalui tombol **Daftarkan Kartu** atau tombol cepat **Daftarkan Kartu Ini (Operator)** saat kartu belum terdaftar.
   - Membutuhkan login operator (`POST /api/v1/operator/login`), pencarian kandidat (`GET /api/v1/scanner/registration/candidates`, min. 2 karakter), dan penugasan kartu (`POST /api/v1/scanner/registration/assign`), lalu otomatis menarik *delta sync*.
9. **Rekap Kehadiran Per Kelas & Riwayat Tap Terbaru**
   - Melihat progres kehadiran agregat per kelas secara lokal (`ClassCountersModal`).
   - Melihat hingga 10 riwayat tap unik terakhir beserta badge status sinkronisasinya.
10. **Sinkronisasi Otomatis & Manual**
    - Sinkronisasi latar belakang berjalan otomatis tiap **8 detik** saat online: mengunggah antrean `outbox` (maks. 50 event/batch ke `POST /api/v1/scanner/events/batch`) dan menarik perubahan kartu/person terbaru (`GET /api/v1/scanner/sync`).
    - Tersedia tombol **Sinkron** manual di bilah status.
11. **Kunci Terminal & Pengaturan Kenyamanan**
    - Mengunci terminal secara manual atau otomatis setelah **5 menit** tidak aktif (jika PIN Operator telah disetel).
    - Mengganti bahasa antarmuka (`id` / `en`) dan membisukan/mengaktifkan efek suara.

---

### 1.2 Apa yang Tidak Bisa Dilakukan di `/scan`

1. **Tidak Bisa Mencatat Presensi Per Mata Pelajaran / Sesi Kelas**
   - `/scan` hanya mencatat presensi harian gerbang (`AttendanceDay`). Presensi mapel hanya ada di `/scan/{code}`.
2. **Tidak Bisa Mendaftarkan Kartu Baru Saat Offline**
   - Modal pendaftaran kartu akan memblokir proses saat perangkat offline. Tap kartu yang belum dikenal saat offline hanya masuk ke `outbox` sebagai *Unassigned Queue* untuk ditautkan nanti di Panel Admin.
3. **Tidak Bisa Mencatat Status Sakit, Izin, atau Alpa dari Kiosk**
   - Kiosk hanya menghasilkan status kedatangan (`present`, `late`) dan kepulangan (`checkout`). Status `sick`, `excused`, dan `absent` dikelola melalui pengajuan izin wali murid atau Panel Admin.
4. **Tidak Bisa Memindai Saat Terminal Terkunci atau Modal Aktif**
   - Listener RFID *keyboard-wedge* dan pemrosesan scan dinonaktifkan saat layar terkunci (`isLocked`) atau saat modal Pairing, PIN, Manual Lookup, Pulang Lebih Awal, maupun Pendaftaran Kartu sedang terbuka.
5. **Tidak Bisa Menimpa Check-In / Check-Out Ganda di Hari yang Sama**
   - Jika sudah check-in dan masih mode masuk, tap berikutnya ditolak sebagai `duplicate_ignored`.
   - Jika sudah check-out hari ini, tap pulang berikutnya ditolak sebagai `duplicate_ignored`.
   - Tap berulang dalam rentang *debounce* (`debounce_minutes`, default 5 menit di client; `60 detik` di server) juga diabaikan.
6. **Tidak Bisa Mencatat Presensi pada Hari Libur Kalender**
   - Jika kalender sekolah menandai tanggal hari ini `is_school_day = false`, tap lokal akan berhenti dengan status `holiday_ignored` (dan di server berstatus `rejected` / `outside_schedule`).
7. **Tidak Bisa Mengaktifkan Kembali Kartu yang Ditangguhkan/Diblokir dari Kiosk**
   - Kartu berstatus `suspended` atau `blocked` langsung ditolak di kiosk dan harus dipulihkan oleh staf/admin melalui Panel Admin.
8. **Tidak Bisa Berfungsi Penuh Sebelum Device Pairing**
   - Tanpa pairing (`device_token` & bootstrap), tabel `identifiers` lokal kosong sehingga kartu tidak dikenali dan sinkronisasi ke server tidak dapat berjalan.
9. **Belum Mengaktifkan Pemindaian Wajah / Sidik Jari Langsung di UI `/scan`**
   - Meskipun terdapat modul kerangka driver (`face-driver.ts`, `fingerprint-driver.ts`), alur aktif terminal `/scan` saat ini hanya terhubung ke pembaca RFID (*wedge*/input UID).

---

### 1.3 Alur Proses `/scan`

```text
[1. Inisialisasi]
   Buka /scan -> Cek device_token di IndexedDB
   ├─ Belum ada -> Tampil PairingModal -> POST /api/v1/scanner/pair -> Bootstrap Roster
   └─ Sudah ada -> Muat metadata sekolah, 10 riwayat terakhir, mulai auto-sync (tiap 8 detik)

[2. Input Tap Kartu / Simulasi UID]
   Wedge RFID atau form simulasi -> Cek tidak terkunci & tidak ada modal aktif -> Guard double-tap 2 detik
   -> Hitung HMAC-SHA256(normalized_uid, rfid_pepper)

[3. Evaluasi Aturan Lokal (evaluateScan)]
   a. Cari identifier berdasar credential_hash:
      ├─ Tidak ditemukan -> Tambah ke outbox (unassigned capture) -> Status: unknown_identifier
      ├─ status = 'suspended' -> Status: card_suspended
      ├─ status = 'blocked'   -> Status: card_blocked
      └─ status lain != 'active' -> Status: unknown_identifier
   b. Cari person berdasar person_id -> Tidak ada -> Status: unknown_identifier
   c. Cek attendance_today (tanggal sama) & debounce (< debounce_minutes) -> Status: duplicate_ignored
   d. Cek kalender lokal -> is_school_day = false -> Status: holiday_ignored
   e. Resolusi jadwal (class_group_id + day_of_week -> fallback day_of_week -> default sekolah)
   f. Klasifikasi Masuk vs Pulang:
      ├─ PULANG (mode 'exit' ATAU sudah check-in & waktu > checkin_end & mode != 'entry'):
      │   ├─ Sudah out_time hari ini -> Status: duplicate_ignored
      │   ├─ Waktu < checkout_start  -> Tampilkan EarlyDepartureModal (wajib alasan)
      │   │   ├─ Batal -> Tidak disimpan
      │   │   └─ Simpan alasan -> Update attendance_today + tambah outbox -> Status: checkout
      │   └─ Waktu >= checkout_start -> Update attendance_today + tambah outbox -> Status: checkout
      └─ MASUK:
          ├─ Sudah in_time hari ini -> Status: duplicate_ignored
          ├─ Waktu > checkin_cutoff & selisih > graceMinutes -> Status: late
          └─ Selainnya -> Status: present

[4. Sinkronisasi ke Server (syncService.flushOutbox)]
   Ambil maks 50 record pending di outbox -> ubah status jadi 'syncing' -> POST /api/v1/scanner/events/batch
   ├─ Server: EventIngestService (idempotency check via client_event_id -> resolve kartu/person/as-of status -> schedule -> rule engine -> simpan AttendanceEvent & proyeksi AttendanceDay)
   ├─ Respons 'accepted' atau is_idempotent_replay -> Update outbox: 'synced'
   ├─ Respons 'rejected' -> Update outbox: 'failed' (simpan reject_reason)
   └─ Gangguan jaringan / error -> Kembalikan ke 'pending' (retry_count + 1)
```

---

### 1.4 Terjemahan & Arti Setiap Status di `/scan`

#### A. Status Hasil Evaluasi Layar Terminal (`EvaluationResult.status`)

| Kode Status | Terjemahan Indonesia (UI) | Terjemahan Inggris (UI) | Arti & Kondisi Pemicu |
| :--- | :--- | :--- | :--- |
| `present` | **HADIR TEPAT WAKTU** (`Presensi Masuk Berhasil`) | **PRESENT ON TIME** (`Check-In Recorded`) | Presensi masuk berhasil dicatat sebelum atau dalam batas toleransi `checkin_cutoff`. |
| `late` | **TERLAMBAT (X Menit)** (`Presensi Masuk Terlambat`) | **LATE (X Min)** (`Late Check-In`) | Presensi masuk berhasil dicatat melewati `checkin_cutoff` + `late_grace_period_minutes`. |
| `checkout` | **PRESENSI PULANG** (`Presensi Pulang Berhasil` / `Pulang Lebih Awal`) | **CHECKED OUT** (`Check-Out Recorded` / `Early Departure Recorded`) | Presensi pulang berhasil dicatat (baik sesuai jam pulang maupun pulang lebih awal setelah mengisi alasan). |
| `duplicate_ignored` | **TAP GANDA DIABAIKAN** | **DUPLICATE TAP IGNORED** | Tap diabaikan karena jeda terlalu cepat (*debounce*), sudah check-in hari ini, atau sudah check-out hari ini. |
| `card_suspended` | **KARTU DITANGGUHKAN** | **CARD SUSPENDED** | Kartu sedang ditangguhkan (misal dilaporkan hilang sementara/tertinggal); diarahkan memakai Presensi Manual. |
| `card_blocked` | **KARTU DIBLOKIR** | **CARD BLOCKED** | Kartu diblokir permanen (hilang/dicuri); harus menghubungi tata usaha untuk penggantian kartu. |
| `unknown_identifier` | **KARTU TIDAK TERDAFTAR** | **UNREGISTERED CARD** | UID kartu belum ada di snapshot lokal, kartu berstatus tidak aktif lainnya, atau data pemilik tidak ditemukan. |
| `card_unassigned` | **KARTU BELUM TERHUBUNG** | **UNASSIGNED CARD** | Kartu terdeteksi di sistem/server tetapi belum ditautkan ke siswa/pegawai manapun. |
| `holiday_ignored` | **HARI LIBUR** | **HOLIDAY** | Tanggal pemindaian tercatat sebagai hari non-sekolah (`is_school_day = false`) di kalender sekolah. |

#### B. Status Sinkronisasi Antrean Lokal (`OutboxRecord.sync_status`)

| Kode Status | Terjemahan Indonesia | Terjemahan Inggris | Arti |
| :--- | :--- | :--- | :--- |
| `pending` | **Lokal** | **Local** | Event tersimpan di IndexedDB perangkat dan menunggu diunggah ke server. |
| `syncing` | **Mengunggah** | **Uploading** | Event sedang dalam proses pengiriman batch ke endpoint `/api/v1/scanner/events/batch`. |
| `synced` | **Sinkron** | **Synced** | Event telah diterima server (`accepted` atau `is_idempotent_replay`). |
| `failed` | **Gagal** | **Failed** | Event ditolak permanen oleh server (`rejected`) saat batch sync. |

#### C. Status Ingest Backend Server (`EventIngestService` / `/api/v1/scanner/events/batch`)

| Status Server | `reject_reason` | Terjemahan / Arti |
| :--- | :--- | :--- |
| `accepted` | *(null)* | **Diterima** — Event valid, disimpan ke `attendance_events`, dan diproyeksikan ke `attendance_days`. |
| `duplicate` | `debounced` | **Duplikat** — Tap berada dalam batas *debounce* server (60 detik) atau check-out sudah tercatat hari itu. |
| `rejected` | `person_not_found` | **Ditolak (Data Orang Tidak Ditemukan)** — ID person pada input manual tidak ditemukan di sekolah terkait. |
| `rejected` | `person_inactive` | **Ditolak (Status Orang Tidak Aktif)** — Siswa/pegawai berstatus non-aktif. |
| `rejected` | `unrecognized_credential` | **Ditolak (Kredensial Tidak Dikenali)** — Hash kartu tidak terdaftar di database sekolah. |
| `rejected` | `card_unassigned` | **Ditolak (Kartu Belum Terhubung)** — Kartu belum memiliki pemilik atau berstatus `unassigned`. |
| `rejected` | `card_suspended` | **Ditolak (Kartu Ditangguhkan)** — Pada waktu scan (`as-of`), kartu berstatus `suspended`. |
| `rejected` | `card_blocked` | **Ditolak (Kartu Diblokir)** — Pada waktu scan (`as-of`), kartu berstatus `blocked`. |
| `rejected` | `card_inactive` | **Ditolak (Kartu Tidak Aktif)** — Kartu berstatus `replaced` (diganti) atau `retired` (dinonaktifkan). |
| `rejected` | `outside_schedule` | **Ditolak (Di Luar Jadwal / Hari Libur)** — Tidak ada jadwal aktif untuk orang tersebut pada hari/tanggal scan. |
| `error` | *(pesan exception)* | **Kesalahan Sistem** — Terjadi error tak terduga saat memproses item event di server. |

---

## Bagian 2: Proses `/scan/{id}` (`/scan/{code}` — Presensi Kelas / Mata Pelajaran)

> **Catatan Route:** Parameter URL `{code}` mencocokkan kolom `subjects.unique_code` (huruf kecil, angka, dan tanda hubung `[a-z0-9\-]+`) untuk mata pelajaran yang berstatus aktif.

### 2.1 Apa yang Bisa Dilakukan di `/scan/{id}`

1. **Akses Terautentikasi Berdasarkan Peran & Sekolah**
   - Dapat diakses oleh pengguna yang sudah login dengan peran `teacher`, `staff`, `homeroom_teacher` (atau terhubung ke `Person` bertipe `teacher`), `school_admin`, atau `super_admin` pada sekolah yang sama.
2. **Memilih Sesi Jadwal Pelajaran**
   - Menampilkan daftar semua `TimetableSession` aktif untuk mata pelajaran terkait melalui dropdown (`?session_id=...`).
   - Secara otomatis memilih sesi hari ini (`day_of_week`), atau sesi pertama jika hari ini tidak ada jadwal.
3. **Membuka & Menutup Sesi Presensi Kelas**
   - **Sebagai Guru Pengampu / Admin (`open`)**: Guru yang ditugaskan pada jadwal tersebut (`session->teacher_id === person->id`), `school_admin`, atau `super_admin` dapat membuka sesi langsung.
   - **Sebagai Guru Pengganti (`open_substitute`)**: Guru/staf lain yang bukan pengampu resmi dapat membuka sesi setelah konfirmasi; setiap presensi yang masuk akan mencatat `substitute_teacher_id` serta keterangan `Guru Pengganti: <Nama>`.
   - **Menutup Sesi (`close`)**: Menghapus status sesi terbuka dari PHP session sehingga input scan kembali terkunci.
4. **Pemindaian Kartu RFID Maupun Ketik NIS Langsung**
   - Saat sesi terbuka, guru/siswa dapat menempelkan kartu RFID (dicocokkan via HMAC `credential_hash` pada `Identifier` berstatus `active`) **atau mengetikkan NIS (`identifier_number`) langsung** di kolom input.
   - Menghitung otomatis status `present` (jika waktu scan ≤ `start_time` sesi) atau `late` (jika waktu scan > `start_time` sesi).
   - Memperbarui atau membuat record `SessionAttendance` dengan `source = 'subject_scan'`.
5. **Penandaan Status Manual (Aksi Cepat pada Tabel Roster)**
   - Guru dapat langsung mengklik tombol Aksi Cepat pada baris siswa di tabel roster untuk menyimpan status secara instan via `POST /scan/{code}/mark-manual` (`source = 'teacher_mark'`):
     - **Hadir (`present`)**
     - **Sakit (`sick`)**
     - **Izin (`excused`)**
     - **Alpa (`absent`)**
   - *(Catatan: Di level endpoint backend `markManual`, status `late` dan field `remarks` juga diterima oleh validasi API, namun pada tombol Aksi Cepat UI tersedia 4 tombol: `present`, `sick`, `excused`, `absent`.)*
6. **Pencarian, Filter, Statistik Progres, dan Audio Feedback**
   - Melihat progres presensi kelas secara langsung (*progress bar* & kartu statistik: Total, Hadir, Terlambat, Sakit/Izin, Alpa, Belum Tap).
   - Mencari siswa berdasarkan nama/NIS dan memfilter daftar (`Semua`, `Belum Tap`, `Hadir`, `Terlambat`, `S/I/A`).
   - Memutar suara umpan balik (`success`, `late`, `error`) dengan tombol bisukan yang disimpan di `localStorage`, serta beralih bahasa (`id` / `en`).

---

### 2.2 Apa yang Tidak Bisa Dilakukan di `/scan/{id}`

1. **Tidak Bisa Berjalan Secara Offline**
   - Halaman ini sepenuhnya *server-rendered* (Blade) dan mengirim request AJAX (`POST`) langsung ke server Laravel dengan CSRF token. Jika jaringan terputus, tap gagal diproses (`Gangguan Jaringan`).
2. **Tidak Bisa Diakses Tanpa Login atau Lintas Sekolah**
   - Pengunjung yang belum login diarahkan ke halaman login admin.
   - Pengguna non-guru/non-staf/non-admin (misal akun wali murid) ditolak dengan HTTP **403**.
   - Pengguna sekolah lain (selain `super_admin`) ditolak dengan HTTP **403**.
3. **Tidak Bisa Membuka Sesi Langsung Sebagai Pengampu Jika Bukan Guru Pengampu / Admin**
   - Guru lain yang mencoba `action = open` akan ditolak; harus membuka melalui jalur **Guru Pengganti** (`open_substitute`).
4. **Tidak Bisa Scan Sebelum Sesi Dibuka atau Jika Mapel Belum Punya Jadwal**
   - Jika belum ada `TimetableSession` aktif atau sesi masih `TERKUNCI`, kolom scan dan daftar siswa tidak ditampilkan.
5. **Tidak Bisa Memindai Siswa dari Kelas Lain**
   - Jika `person->class_group_id` siswa tidak sama dengan `session->class_group_id`, sistem menolak dengan HTTP **422** (`wrong_class`).
6. **Tidak Bisa Memindai Kartu Non-Aktif (`suspended` / `blocked` / `replaced` / `retired`)**
   - Pencarian kartu hanya memeriksa `Identifier` dengan `status = 'active'`. Kartu yang diblokir/ditangguhkan tidak cocok di lookup kartu (dan jika bukan NIS yang valid akan menghasilkan HTTP **404** `unknown_card`).
7. **Tidak Bisa Mendaftarkan Kartu Baru atau Melakukan Device Pairing**
   - Tidak ada fitur pendaftaran kartu RFID maupun pairing perangkat di halaman `/scan/{code}`.
8. **Tidak Bisa Mencatat Presensi Pulang atau Presensi Guru/Staf**
   - `/scan/{code}` hanya mencatat presensi siswa aktif pada `classGroup` sesi pelajaran tersebut, tanpa alur check-out / pulang lebih awal.
9. **Status "Sesi Terbuka" Tidak Dibagikan Antar-Perangkat/Browser**
   - Status sesi terbuka (`session_opened_{id}`) disimpan di **PHP Session** browser pengguna yang membuka sesi; jika sesi login habis (`401` `session_expired`) atau dibuka di browser lain, sesi harus dibuka ulang.

---

### 2.3 Alur Proses `/scan/{id}` (`/scan/{code}`)

```text
[1. Akses Halaman GET /scan/{code}]
   Cek Auth::check() -> Belum login? Redirect ke login admin
   -> Cari Subject aktif by unique_code -> Cek isolasi school_id & role (teacher/staff/homeroom/admin) -> Gagal? HTTP 403
   -> Muat semua TimetableSession aktif mapel -> Pilih session_id (query param / jadwal hari ini / sesi pertama)
   -> Cek status sesi terbuka di PHP Session (session_opened_{id})

[2. Pembukaan Sesi POST /scan/{code}/toggle]
   ├─ action = 'open' -> Validasi pengampu resmi atau Admin -> Set session_opened_{id} = true
   ├─ action = 'open_substitute' -> Jika ternyata pengampu resmi buka sbg primary, selainnya set session_substitute_{id} = true
   └─ action = 'close' -> Hapus session_opened_{id} & session_substitute_{id}

[3. Pemrosesan Tap / Ketik NIS POST /scan/{code}/tap]
   Cek Auth -> Validasi session_id & card_uid
   -> Normalisasi UID + Hash HMAC -> Cari Identifier aktif di school_id
   -> Fallback jika tidak ketemu: Cari Person aktif by identifier_number (NIS)
      ├─ Tidak ditemukan -> HTTP 404 (status: 'unknown_card')
      └─ Siswa bukan milik session->class_group_id -> HTTP 422 (status: 'wrong_class')
   -> Bandingkan jam sekarang (zona waktu sekolah) vs session->start_time:
      ├─ Waktu > start_time -> status = 'late'
      └─ Waktu <= start_time -> status = 'present'
   -> Simpan/update SessionAttendance (source = 'subject_scan', isi substitute_teacher_id jika mode pengganti)
   -> Update UI: Result Card + Suara + Baris Tabel Roster + Hitung Ulang Statistik

[4. Penandaan Manual POST /scan/{code}/mark-manual]
   Guru klik tombol cepat (Hadir / Sakit / Izin / Alpa) pada baris siswa
   -> Simpan/update SessionAttendance (status sesuai pilihan, source = 'teacher_mark')
   -> Update UI: Result Card + Suara + Baris Tabel Roster + Hitung Ulang Statistik
```

---

### 2.4 Terjemahan & Arti Setiap Status di `/scan/{id}`

#### A. Status Kehadiran Siswa (`SessionAttendance.status` & `STATUS_META`)

| Kode Status | Terjemahan Indonesia | Terjemahan Inggris | Arti & Kondisi |
| :--- | :--- | :--- | :--- |
| `present` | **Hadir** | **Present** | Siswa melakukan tap/input NIS pada atau sebelum `start_time` sesi, atau ditandai *Hadir* secara manual oleh guru. |
| `late` | **Terlambat** | **Late** | Siswa melakukan tap/input NIS setelah melewati `start_time` sesi pelajaran. |
| `sick` | **Sakit** | **Sick** | Siswa ditandai manual oleh guru tidak hadir karena sakit. |
| `excused` | **Izin** | **Excused** | Siswa ditandai manual oleh guru tidak hadir dengan izin resmi. |
| `absent` | **Alpa** | **Absent** | Siswa ditandai manual oleh guru tidak hadir tanpa keterangan. |
| `unmarked` | **Belum Tap** | **Not Tapped** | Siswa aktif di kelas tersebut belum melakukan tap dan belum ditandai statusnya pada tanggal & sesi ini. |
| `error` *(UI Card)* | **Gagal** | **Failed** | Status tampilan kartu hasil (*Result Card*) saat tap ditolak (kartu tidak dikenal, salah kelas, atau gangguan jaringan). |

#### B. Status Sesi, Peran Pengajar, dan Error Endpoint

| Kategori | Kode / Kunci | Terjemahan Indonesia | Terjemahan Inggris | Arti |
| :--- | :--- | :--- | :--- | :--- |
| **Header Sesi** | `status_open` | **SESI AKTIF** | **SESSION OPEN** | Sesi presensi telah dibuka dan siap menerima tap/input siswa. |
| **Header Sesi** | `status_locked` | **TERKUNCI** | **LOCKED** | Sesi presensi belum dibuka atau belum ada jadwal aktif; scan belum bisa dilakukan. |
| **Peran** | `role_primary` / `badge_primary` | **Guru Pengampu** / **Pengampu** | **Assigned Teacher** / **Primary** | Pengguna yang login adalah pengampu resmi sesi ini atau Admin. |
| **Peran** | `role_not_primary` | **Bukan Pengampu** | **Not Assigned Teacher** | Pengguna yang login bukan pengampu resmi pada jadwal sesi ini (hanya bisa buka sebagai pengganti). |
| **Peran** | `role_substitute` / `badge_substitute` | **Guru Pengganti** / **Pengganti** | **Substitute Teacher** / **Substitute** | Sesi dibuka dan diawasi oleh guru lain sebagai pengganti resmi. |
| **Error Tap** | `unknown_card` *(HTTP 404)* | **Kartu Tidak Dikenali** (`Kartu atau NIS (:uid) tidak terdaftar di sistem.`) | **Unrecognized Card** (`Card or ID (:uid) is not registered.`) | UID kartu tidak cocok dengan kartu aktif manapun dan input tidak cocok dengan NIS siswa aktif di sekolah. |
| **Error Tap** | `wrong_class` *(HTTP 422)* | *(Siswa terdaftar di kelas lain, bukan kelas sesi ini)* | *(Student is enrolled in another class, not expected class)* | Kartu/NIS valid, tetapi siswa terdaftar di `class_group_id` yang berbeda dari kelas pada sesi yang sedang dibuka. |
| **Error Auth** | *(HTTP 401)* | **Sesi login telah berakhir.** | **Your login session has expired.** | Sesi login web habis; pengguna harus login ulang. |

#### C. Sumber Pencatatan (`SessionAttendance.source`)

| Nilai `source` | Arti |
| :--- | :--- |
| `subject_scan` | Tercatat otomatis dari hasil tap kartu RFID atau ketik NIS di halaman `/scan/{code}`. |
| `teacher_mark` | Tercatat dari tombol Aksi Cepat manual guru di halaman `/scan/{code}` (atau roll-call guru). |
| `derived_gate` | *(Jika ada dari proses sinkronisasi gerbang)* Status diturunkan dari presensi gerbang harian oleh `SessionAttendanceService`, bukan dari `/scan/{code}`. |
