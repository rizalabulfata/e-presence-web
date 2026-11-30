<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full" data-theme="{{ $theme }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Presensi Mapel: {{ $subject->name }} ({{ $subject->unique_code }})</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,600,700,800,900|courier-prime:400,700&display=swap" rel="stylesheet" />

    <style>
        /* ================= BASE / RESET ================= */
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            font-size: 15px;
            line-height: 1.5;
            transition: background-color 0.2s, color 0.2s;
        }

        .container {
            max-width: 1100px;
            margin: 0 auto;
            padding: 1.5rem 1rem 3.5rem 1rem;
        }

        /* ================= THEME 1: PLAYFUL (NEO-BRUTALISM) ================= */
        [data-theme="playful"] {
            --bg-page: #FFFBEB;
            --card-bg: #FFFFFF;
            --text-main: #1F1633;
            --text-muted: #64748B;
            --border-ink: #1F1633;
            --primary: #8B5CF6;
            --primary-hover: #7C3AED;
            --accent-sun: #FBBF24;
            --accent-mint: #34D399;
            --accent-coral: #F87171;
            font-family: 'Figtree', sans-serif;
            background-color: var(--bg-page);
            background-image: radial-gradient(#FDE68A 1.5px, transparent 1.5px);
            background-size: 24px 24px;
            color: var(--text-main);
        }

        [data-theme="playful"] .theme-card {
            background: var(--card-bg);
            border: 3.5px solid var(--border-ink);
            border-radius: 1.25rem;
            padding: 1.5rem;
            box-shadow: 6px 6px 0 var(--border-ink);
            margin-bottom: 1.5rem;
        }

        [data-theme="playful"] .theme-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            font-weight: 800;
            font-size: 0.9375rem;
            padding: 0.75rem 1.25rem;
            border-radius: 0.75rem;
            border: 3px solid var(--border-ink);
            box-shadow: 4px 4px 0 var(--border-ink);
            cursor: pointer;
            transition: all 0.1s ease-in-out;
            text-decoration: none;
            color: var(--border-ink);
        }

        [data-theme="playful"] .theme-btn:hover {
            transform: translate(-2px, -2px);
            box-shadow: 6px 6px 0 var(--border-ink);
        }

        [data-theme="playful"] .theme-btn:active {
            transform: translate(2px, 2px);
            box-shadow: 2px 2px 0 var(--border-ink);
        }

        [data-theme="playful"] .theme-btn-primary { background-color: var(--primary); color: #FFFFFF; }
        [data-theme="playful"] .theme-btn-warning { background-color: var(--accent-sun); }
        [data-theme="playful"] .theme-btn-success { background-color: var(--accent-mint); color: #064E3B; }
        [data-theme="playful"] .theme-btn-danger { background-color: var(--accent-coral); color: #FFFFFF; }
        [data-theme="playful"] .theme-btn-outline { background-color: #FFFFFF; }

        [data-theme="playful"] .stat-card {
            background: #FFFFFF;
            border: 3px solid var(--border-ink);
            border-radius: 1rem;
            box-shadow: 4px 4px 0 var(--border-ink);
            padding: 1rem;
            text-align: center;
        }

        [data-theme="playful"] .theme-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.625rem;
            border-radius: 0.5rem;
            font-size: 0.75rem;
            font-weight: 800;
            border: 2px solid var(--border-ink);
            box-shadow: 2px 2px 0 var(--border-ink);
            letter-spacing: 0.03em;
        }

        /* ================= THEME 2: MODERN DARK TERMINAL ================= */
        [data-theme="modern_dark"] {
            --bg-page: #020617;
            --card-bg: #0F172A;
            --text-main: #F8FAFC;
            --text-muted: #94A3B8;
            --border-ink: rgba(16, 185, 129, 0.3);
            --primary: #10B981;
            --primary-hover: #059669;
            --accent-sun: #F59E0B;
            --accent-mint: #10B981;
            --accent-coral: #EF4444;
            font-family: 'Figtree', sans-serif;
            background-color: var(--bg-page);
            background-image: linear-gradient(to right, rgba(16, 185, 129, 0.03) 1px, transparent 1px),
                              linear-gradient(to bottom, rgba(16, 185, 129, 0.03) 1px, transparent 1px);
            background-size: 32px 32px;
            color: var(--text-main);
        }

        [data-theme="modern_dark"] .theme-card {
            background: var(--card-bg);
            border: 1px solid var(--border-ink);
            border-radius: 1rem;
            padding: 1.5rem;
            box-shadow: 0 0 20px rgba(16, 185, 129, 0.07);
            margin-bottom: 1.5rem;
        }

        [data-theme="modern_dark"] .theme-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            font-weight: 700;
            font-size: 0.875rem;
            padding: 0.65rem 1.25rem;
            border-radius: 0.5rem;
            border: 1px solid var(--border-ink);
            cursor: pointer;
            transition: all 0.15s ease-in-out;
            text-decoration: none;
            color: #F8FAFC;
        }

        [data-theme="modern_dark"] .theme-btn:hover {
            box-shadow: 0 0 15px rgba(16, 185, 129, 0.3);
            border-color: #10B981;
        }

        [data-theme="modern_dark"] .theme-btn-primary { background-color: #10B981; color: #020617; font-weight: 800; border-color: #10B981; }
        [data-theme="modern_dark"] .theme-btn-warning { background-color: #F59E0B; color: #020617; font-weight: 800; border-color: #F59E0B; }
        [data-theme="modern_dark"] .theme-btn-success { background-color: #10B981; color: #020617; font-weight: 800; border-color: #10B981; }
        [data-theme="modern_dark"] .theme-btn-danger { background-color: #EF4444; color: #FFFFFF; border-color: #EF4444; }
        [data-theme="modern_dark"] .theme-btn-outline { background-color: rgba(255, 255, 255, 0.05); }

        [data-theme="modern_dark"] .stat-card {
            background: #0F172A;
            border: 1px solid var(--border-ink);
            border-radius: 0.75rem;
            padding: 1rem;
            text-align: center;
        }

        [data-theme="modern_dark"] .theme-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.5rem;
            border-radius: 0.375rem;
            font-size: 0.75rem;
            font-weight: 700;
            font-family: monospace;
            border: 1px solid currentColor;
            letter-spacing: 0.05em;
        }

        /* ================= THEME 3: RETRO VINTAGE ================= */
        [data-theme="retro"] {
            --bg-page: #F5EBE1;
            --card-bg: #FFFDF9;
            --text-main: #3E2723;
            --text-muted: #795548;
            --border-ink: #5D4037;
            --primary: #6D4C41;
            --primary-hover: #4E342E;
            --accent-sun: #D7CCC8;
            --accent-mint: #A1887F;
            --accent-coral: #BF360C;
            font-family: 'Courier Prime', monospace;
            background-color: var(--bg-page);
            background-image: repeating-linear-gradient(45deg, rgba(93, 64, 55, 0.02) 0, rgba(93, 64, 55, 0.02) 2px, transparent 2px, transparent 10px);
            color: var(--text-main);
        }

        [data-theme="retro"] .theme-card {
            background: var(--card-bg);
            border: 2.5px solid var(--border-ink);
            border-radius: 0.5rem;
            padding: 1.5rem;
            box-shadow: 4px 4px 0 rgba(93, 64, 55, 0.4);
            margin-bottom: 1.5rem;
        }

        [data-theme="retro"] .theme-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            font-weight: 700;
            font-size: 0.875rem;
            padding: 0.65rem 1.25rem;
            border-radius: 0.375rem;
            border: 2px solid var(--border-ink);
            box-shadow: 3px 3px 0 var(--border-ink);
            cursor: pointer;
            transition: all 0.1s ease-in-out;
            text-decoration: none;
            color: var(--border-ink);
            text-transform: uppercase;
        }

        [data-theme="retro"] .theme-btn:hover {
            transform: translate(-1px, -1px);
            box-shadow: 4px 4px 0 var(--border-ink);
        }

        [data-theme="retro"] .theme-btn:active {
            transform: translate(2px, 2px);
            box-shadow: 1px 1px 0 var(--border-ink);
        }

        [data-theme="retro"] .theme-btn-primary { background-color: #5D4037; color: #FFFDF9; }
        [data-theme="retro"] .theme-btn-warning { background-color: #EFEBE9; color: #3E2723; }
        [data-theme="retro"] .theme-btn-success { background-color: #8D6E63; color: #FFFDF9; }
        [data-theme="retro"] .theme-btn-danger { background-color: #BF360C; color: #FFFDF9; }
        [data-theme="retro"] .theme-btn-outline { background-color: #FFFDF9; }

        [data-theme="retro"] .stat-card {
            background: #FFFDF9;
            border: 2px solid var(--border-ink);
            border-radius: 0.375rem;
            box-shadow: 3px 3px 0 rgba(93, 64, 55, 0.3);
            padding: 1rem;
            text-align: center;
        }

        [data-theme="retro"] .theme-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.2rem 0.5rem;
            border-radius: 0.25rem;
            font-size: 0.75rem;
            font-weight: 700;
            border: 1.5px dashed var(--border-ink);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        /* Common Elements */
        .stat-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
            gap: 0.875rem;
            margin-bottom: 1.5rem;
        }

        .stat-val { font-size: 1.75rem; font-weight: 900; margin-top: 0.25rem; }
        .stat-lbl { font-size: 0.75rem; color: var(--text-muted); font-weight: 800; text-transform: uppercase; }

        .scan-terminal-box {
            padding: 2rem 1.5rem;
            border-radius: 1rem;
            text-align: center;
            margin-bottom: 1.5rem;
            border: 3px dashed var(--primary);
            background: rgba(139, 92, 246, 0.04);
        }

        [data-theme="modern_dark"] .scan-terminal-box {
            background: rgba(16, 185, 129, 0.04);
            border: 2px dashed #10B981;
            box-shadow: inset 0 0 30px rgba(16, 185, 129, 0.05);
        }

        [data-theme="retro"] .scan-terminal-box {
            background: #FDF8F0;
            border: 2px dashed #5D4037;
        }

        .scan-input {
            width: 100%;
            max-width: 480px;
            padding: 0.875rem 1.25rem;
            font-size: 1.25rem;
            font-weight: 700;
            border-radius: 0.75rem;
            border: 3px solid var(--border-ink);
            background: var(--card-bg);
            color: var(--text-main);
            outline: none;
            text-align: center;
            letter-spacing: 0.08em;
            box-shadow: 4px 4px 0 var(--border-ink);
        }

        [data-theme="modern_dark"] .scan-input {
            border: 2px solid #10B981;
            box-shadow: 0 0 15px rgba(16, 185, 129, 0.3);
            font-family: monospace;
        }

        [data-theme="retro"] .scan-input {
            border: 2px solid #5D4037;
            box-shadow: 3px 3px 0 #5D4037;
            font-family: 'Courier Prime', monospace;
        }

        .table-responsive {
            overflow-x: auto;
            border: 2px solid var(--border-ink);
            border-radius: 0.75rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.875rem;
        }

        th {
            background-color: rgba(0, 0, 0, 0.04);
            text-align: left;
            padding: 0.75rem 1rem;
            font-weight: 800;
            color: var(--text-muted);
            border-bottom: 2px solid var(--border-ink);
            text-transform: uppercase;
            font-size: 0.75rem;
        }

        td {
            padding: 0.875rem 1rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.08);
        }

        [data-theme="modern_dark"] td {
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        tr:last-child td { border-bottom: none; }

        .pulse-live {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background-color: #10B981;
            box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
            animation: pulse-green 1.5s infinite;
            margin-right: 6px;
        }

        @keyframes pulse-green {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
            70% { transform: scale(1); box-shadow: 0 0 0 10px rgba(16, 185, 129, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }
    </style>
</head>
<body>
    <div class="container">
        {{-- Flash Alerts --}}
        @if(session('success'))
            <div class="theme-card" style="background: #ECFDF5; border-color: #10B981; color: #065F46; padding: 1rem 1.25rem;">
                <strong>✅ Berhasil:</strong> {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="theme-card" style="background: #FEF2F2; border-color: #EF4444; color: #991B1B; padding: 1rem 1.25rem;">
                <strong>⚠️ Peringatan:</strong> {{ session('error') }}
            </div>
        @endif

        {{-- Header Card with Mascot & Session Controls --}}
        <div class="theme-card">
            <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem;">
                <div style="display: flex; align-items: center; gap: 1rem;">
                    {{-- Mascot icon based on theme --}}
                    <div style="font-size: 2.75rem; line-height: 1;">
                        @if($theme === 'modern_dark')
                            ⚡
                        @elseif($theme === 'retro')
                            📻
                        @else
                            🐱
                        @endif
                    </div>
                    <div>
                        <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                            <span class="theme-badge" style="background: var(--primary); color: #fff;">{{ $subject->code }}</span>
                            <span class="theme-badge" style="background: #E2E8F0; color: #0F172A; font-family: monospace;">ID: {{ $subject->unique_code }}</span>
                            <span style="font-size: 0.8125rem; color: var(--text-muted); font-weight: 600;">{{ $currentDate }}</span>
                        </div>
                        <h1 style="font-size: 1.5rem; font-weight: 900; margin: 0;">Presensi Kelas: {{ $subject->name }}</h1>
                        <p style="font-size: 0.8125rem; color: var(--text-muted); margin: 0.2rem 0 0 0;">
                            Terminal Presensi Kelas &bull; Tema: <strong>{{ ucfirst($theme) }}</strong> &bull; Tautan: <code>{{ url("/scan/{$subject->unique_code}") }}</code>
                        </p>
                    </div>
                </div>

                <div style="display: flex; align-items: center; gap: 0.75rem;">
                    <a href="{{ route('filament.admin.resources.timetable-sessions.index') }}" class="theme-btn theme-btn-outline" style="font-size: 0.8125rem;">
                        &larr; Kembali ke Jadwal
                    </a>
                </div>
            </div>

            <hr style="border: none; border-top: 2px dashed rgba(0, 0, 0, 0.15); margin: 1.25rem 0;">

            {{-- Session & Teacher Info Row --}}
            <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem;">
                <form method="GET" action="{{ url("/scan/{$subject->unique_code}") }}" style="display: flex; align-items: center; gap: 0.5rem;">
                    <label for="session_id" style="font-size: 0.875rem; font-weight: 800; color: var(--text-muted);">Pilih Kelas/Sesi:</label>
                    <select name="session_id" id="session_id" onchange="this.form.submit()" style="padding: 0.6rem 0.875rem; border-radius: 0.5rem; border: 2px solid var(--border-ink); background: var(--card-bg); color: var(--text-main); font-size: 0.875rem; font-weight: 700; outline: none;">
                        @foreach($allSessions as $s)
                            <option value="{{ $s->id }}" {{ $activeSession?->id === $s->id ? 'selected' : '' }}>
                                {{ $s->classGroup?->name ?? 'Tanpa Kelas' }} | Hari: {{ ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'][$s->day_of_week - 1] ?? $s->day_of_week }} ({{ substr($s->start_time, 0, 5) }} - {{ substr($s->end_time, 0, 5) }})
                            </option>
                        @endforeach
                    </select>
                </form>

                @if($activeSession)
                    <div style="font-size: 0.875rem; text-align: right;">
                        <div>
                            <span style="color: var(--text-muted); font-weight: 600;">Guru Pengampu Resmi:</span>
                            <strong>{{ $activeSession->teacher?->name ?? 'Belum Ditugaskan' }}</strong>
                        </div>
                        <div style="font-size: 0.8125rem; margin-top: 2px;">
                            Guru saat ini: <strong>{{ $currentPerson?->name ?? $currentUser->name }}</strong>
                            @if($isPrimaryTeacher)
                                <span class="theme-badge" style="background: #D1FAE5; color: #065F46; margin-left: 4px;">Guru Pengampu</span>
                            @else
                                <span class="theme-badge" style="background: #FEF3C7; color: #92400E; margin-left: 4px;">Bukan Pengampu</span>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>

        @if(! $activeSession)
            <div class="theme-card" style="text-align: center; padding: 3rem;">
                <h3 style="font-size: 1.25rem; font-weight: 800; margin: 0 0 0.5rem 0;">Belum Ada Jadwal Pelajaran</h3>
                <p style="color: var(--text-muted); font-size: 0.875rem;">Mata pelajaran ini belum memiliki jadwal kelas aktif. Tambahkan jadwal terlebih dahulu di menu Jadwal Pelajaran.</p>
            </div>
        @else
            {{-- Session Gate Status: OPEN vs CLOSED --}}
            @if(! $isSessionOpen)
                <div class="theme-card" style="text-align: center; padding: 2.5rem 1.5rem;">
                    <div style="font-size: 3rem; margin-bottom: 0.75rem;">🔒</div>
                    <h2 style="font-size: 1.35rem; font-weight: 900; margin: 0 0 0.5rem 0;">
                        Sesi Presensi Kelas Belum Dibuka
                    </h2>
                    <p style="color: var(--text-muted); max-width: 600px; margin: 0 auto 1.5rem auto; font-size: 0.9375rem;">
                        Presensi kartu RFID siswa untuk kelas <strong>{{ $activeSession->classGroup?->name }}</strong> hanya dapat dimulai setelah sesi dibuka oleh guru yang berwenang.
                    </p>

                    @if($isPrimaryTeacher)
                        {{-- Requirement 3: Primary teacher opens directly --}}
                        <form method="POST" action="{{ route('scan.subject.toggle', $subject->unique_code) }}">
                            @csrf
                            <input type="hidden" name="session_id" value="{{ $activeSession->id }}">
                            <input type="hidden" name="action" value="open">
                            <button type="submit" class="theme-btn theme-btn-primary" style="font-size: 1.05rem; padding: 0.875rem 2rem;">
                                🔓 Buka Presensi Kelas (Sebagai Guru Pengampu)
                            </button>
                        </form>
                    @else
                        {{-- Requirement 4: Other teacher opens as SUBSTITUTE teacher --}}
                        <div style="background: rgba(245, 158, 11, 0.12); border: 2px dashed #F59E0B; border-radius: 0.75rem; padding: 1.25rem; max-width: 580px; margin: 0 auto 1.5rem auto; text-align: left;">
                            <div style="font-weight: 800; color: #92400E; margin-bottom: 0.25rem;">🧑‍🏫 Otorisasi Guru Pengganti:</div>
                            <div style="font-size: 0.875rem; color: #78350F;">
                                Anda login sebagai <strong>{{ $currentPerson?->name ?? $currentUser->name }}</strong>, sedangkan guru pengampu resmi adalah <strong>{{ $activeSession->teacher?->name ?? 'Guru Lain' }}</strong>.
                                Anda berhak memimpin presensi kelas ini dan akan tercatat resmi di sistem sebagai <strong>Guru Pengganti</strong>.
                            </div>
                        </div>

                        <form method="POST" action="{{ route('scan.subject.toggle', $subject->unique_code) }}" onsubmit="return confirm('Buka presensi kelas ini secara resmi sebagai GURU PENGGANTI?')">
                            @csrf
                            <input type="hidden" name="session_id" value="{{ $activeSession->id }}">
                            <input type="hidden" name="action" value="open_substitute">
                            <button type="submit" class="theme-btn theme-btn-warning" style="font-size: 1.05rem; padding: 0.875rem 2rem;">
                                🧑‍🏫 Buka Presensi sebagai Guru Pengganti
                            </button>
                        </form>
                    @endif
                </div>
            @else
                {{-- Session is OPEN / ACTIVE --}}
                <div class="theme-card" style="border-left: 6px solid #10B981;">
                    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem;">
                        <div style="display: flex; align-items: center; gap: 0.875rem;">
                            <span class="pulse-live"></span>
                            <div>
                                <h3 style="font-size: 1.2rem; font-weight: 900; margin: 0;">
                                    Sesi Presensi Aktif: Kelas {{ $activeSession->classGroup?->name }}
                                </h3>
                                <div style="font-size: 0.8125rem; color: var(--text-muted); margin-top: 3px;">
                                    @if($openedAsSubstitute)
                                        <span class="theme-badge" style="background: #FEF3C7; color: #92400E;">Dipimpin oleh Guru Pengganti: {{ $currentPerson?->name ?? $currentUser->name }}</span>
                                    @else
                                        <span class="theme-badge" style="background: #D1FAE5; color: #065F46;">Dipimpin oleh Guru Pengampu</span>
                                    @endif
                                    <span style="margin-left: 8px;">Jam Sesi: <strong>{{ substr($activeSession->start_time, 0, 5) }} - {{ substr($activeSession->end_time, 0, 5) }}</strong></span>
                                </div>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('scan.subject.toggle', $subject->unique_code) }}" onsubmit="return confirm('Tutup sesi presensi kelas ini?')">
                            @csrf
                            <input type="hidden" name="session_id" value="{{ $activeSession->id }}">
                            <input type="hidden" name="action" value="close">
                            <button type="submit" class="theme-btn theme-btn-danger" style="font-size: 0.8125rem;">
                                ⏹ Selesai / Tutup Sesi
                            </button>
                        </form>
                    </div>
                </div>

                {{-- Statistics Counters --}}
                <div class="stat-grid">
                    <div class="stat-card">
                        <div class="stat-lbl">Total Siswa</div>
                        <div class="stat-val" id="stat-total">{{ $stats['total'] }}</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-lbl" style="color: #059669;">Hadir</div>
                        <div class="stat-val" style="color: #059669;" id="stat-present">{{ $stats['present'] }}</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-lbl" style="color: #D97706;">Terlambat</div>
                        <div class="stat-val" style="color: #D97706;" id="stat-late">{{ $stats['late'] }}</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-lbl" style="color: #2563EB;">Sakit / Izin</div>
                        <div class="stat-val" style="color: #2563EB;" id="stat-excused">{{ $stats['sick'] + $stats['excused'] }}</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-lbl" style="color: #DC2626;">Alpa</div>
                        <div class="stat-val" style="color: #DC2626;" id="stat-absent">{{ $stats['absent'] }}</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-lbl" style="color: var(--text-muted);">Belum Tap</div>
                        <div class="stat-val" style="color: var(--text-muted);" id="stat-unmarked">{{ $stats['unmarked'] }}</div>
                    </div>
                </div>

                {{-- Tap Input Box --}}
                <div class="scan-terminal-box">
                    <div style="font-size: 1.35rem; font-weight: 900; margin-bottom: 0.25rem;">
                        📶 Tempelkan Kartu RFID Siswa
                    </div>
                    <p style="font-size: 0.875rem; color: var(--text-muted); margin-bottom: 1.25rem;">
                        Dekatkan kartu RFID ke scanner wedge USB atau ketikkan NIS siswa di bawah ini
                    </p>

                    <form id="tap-form" onsubmit="handleTapSubmit(event)">
                        <input
                            type="text"
                            id="card-input"
                            class="scan-input"
                            placeholder="Scan Kartu RFID / Ketik NIS..."
                            autofocus
                            autocomplete="off"
                        >
                    </form>

                    <div id="tap-feedback" style="margin-top: 1rem; font-weight: 800; min-height: 24px; font-size: 1rem;"></div>
                </div>

                {{-- Student Attendance List --}}
                <div class="theme-card">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
                        <h3 style="font-size: 1.125rem; font-weight: 800; margin: 0;">
                            Daftar Presensi Siswa: Kelas {{ $activeSession->classGroup?->name }}
                        </h3>
                        <span style="font-size: 0.8125rem; color: var(--text-muted); font-weight: 600;">
                            Klik tombol aksi untuk mengubah status presensi secara manual
                        </span>
                    </div>

                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th style="width: 45px;">No</th>
                                    <th>NIS</th>
                                    <th>Nama Siswa</th>
                                    <th>Waktu Tap</th>
                                    <th>Status Kehadiran</th>
                                    <th>Keterangan / Guru</th>
                                    <th style="text-align: right;">Aksi Cepat</th>
                                </tr>
                            </thead>
                            <tbody id="roster-tbody">
                                @forelse($roster as $index => $row)
                                    <tr id="student-row-{{ $row['person_id'] }}">
                                        <td style="font-weight: 700;">{{ $index + 1 }}</td>
                                        <td style="font-family: monospace; font-weight: 700;">{{ $row['identifier_number'] ?? '-' }}</td>
                                        <td style="font-weight: 700;">{{ $row['name'] }}</td>
                                        <td id="time-{{ $row['person_id'] }}" style="font-family: monospace;">{{ $row['time'] ?? '-' }}</td>
                                        <td id="status-col-{{ $row['person_id'] }}">
                                            @if($row['status'] === 'present')
                                                <span class="theme-badge" style="background: #D1FAE5; color: #065F46;">Hadir</span>
                                            @elseif($row['status'] === 'late')
                                                <span class="theme-badge" style="background: #FEF3C7; color: #92400E;">Terlambat</span>
                                            @elseif($row['status'] === 'sick')
                                                <span class="theme-badge" style="background: #DBEAFE; color: #1E40AF;">Sakit</span>
                                            @elseif($row['status'] === 'excused')
                                                <span class="theme-badge" style="background: #F3E8FF; color: #6B21A8;">Izin</span>
                                            @elseif($row['status'] === 'absent')
                                                <span class="theme-badge" style="background: #FEE2E2; color: #991B1B;">Alpa</span>
                                            @else
                                                <span class="theme-badge" style="background: #F1F5F9; color: #475569;">Belum Tap</span>
                                            @endif
                                        </td>
                                        <td id="remarks-{{ $row['person_id'] }}" style="font-size: 0.8125rem;">
                                            @if($row['is_substitute'])
                                                <span style="color: #92400E; font-weight: 700;">Guru Pengganti: {{ $row['substitute_teacher'] }}</span>
                                            @else
                                                <span style="color: var(--text-muted);">{{ $row['remarks'] ?? '-' }}</span>
                                            @endif
                                        </td>
                                        <td style="text-align: right; white-space: nowrap;">
                                            <button type="button" class="theme-btn theme-btn-outline" style="padding: 0.25rem 0.6rem; font-size: 0.75rem;" onclick="markManualStudent({{ $row['person_id'] }}, 'present')">Hadir</button>
                                            <button type="button" class="theme-btn theme-btn-outline" style="padding: 0.25rem 0.6rem; font-size: 0.75rem;" onclick="markManualStudent({{ $row['person_id'] }}, 'sick')">Sakit</button>
                                            <button type="button" class="theme-btn theme-btn-outline" style="padding: 0.25rem 0.6rem; font-size: 0.75rem;" onclick="markManualStudent({{ $row['person_id'] }}, 'excused')">Izin</button>
                                            <button type="button" class="theme-btn theme-btn-outline" style="padding: 0.25rem 0.6rem; font-size: 0.75rem;" onclick="markManualStudent({{ $row['person_id'] }}, 'absent')">Alpa</button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" style="text-align: center; color: var(--text-muted); padding: 2.5rem;">
                                            Tidak ada siswa terdaftar pada kelas ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        @endif
    </div>

    @if($activeSession && $isSessionOpen)
        <script>
            const sessionId = {{ $activeSession->id }};
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const tapUrl = "{{ route('scan.subject.tap', $subject->unique_code) }}";
            const markManualUrl = "{{ route('scan.subject.mark-manual', $subject->unique_code) }}";

            // Web Audio API Synthesizers for Scan Chimes
            const audioCtx = new (window.AudioContext || window.webkitAudioContext)();

            function playSound(type) {
                try {
                    const osc = audioCtx.createOscillator();
                    const gain = audioCtx.createGain();
                    osc.connect(gain);
                    gain.connect(audioCtx.destination);

                    if (type === 'success') {
                        osc.frequency.setValueAtTime(587.33, audioCtx.currentTime); // D5
                        osc.frequency.setValueAtTime(880, audioCtx.currentTime + 0.1); // A5
                        gain.gain.setValueAtTime(0.3, audioCtx.currentTime);
                        gain.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.35);
                        osc.start();
                        osc.stop(audioCtx.currentTime + 0.35);
                    } else if (type === 'late') {
                        osc.frequency.setValueAtTime(440, audioCtx.currentTime);
                        osc.frequency.setValueAtTime(349.23, audioCtx.currentTime + 0.15);
                        gain.gain.setValueAtTime(0.3, audioCtx.currentTime);
                        gain.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.4);
                        osc.start();
                        osc.stop(audioCtx.currentTime + 0.4);
                    } else {
                        // Error
                        osc.type = 'sawtooth';
                        osc.frequency.setValueAtTime(150, audioCtx.currentTime);
                        gain.gain.setValueAtTime(0.4, audioCtx.currentTime);
                        gain.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.3);
                        osc.start();
                        osc.stop(audioCtx.currentTime + 0.3);
                    }
                } catch (e) {
                    // Audio context requires user interaction
                }
            }

            function setFeedback(msg, color) {
                const el = document.getElementById('tap-feedback');
                el.innerText = msg;
                el.style.color = color;
            }

            async function handleTapSubmit(e) {
                e.preventDefault();
                const input = document.getElementById('card-input');
                const val = input.value.trim();
                if (!val) return;

                input.value = '';
                setFeedback('Memproses scan...', '#64748B');

                try {
                    const res = await fetch(tapUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({
                            session_id: sessionId,
                            card_uid: val
                        })
                    });

                    const data = await res.json();

                    if (!res.ok || !data.success) {
                        playSound('error');
                        setFeedback('❌ ' + (data.message || 'Presensi gagal.'), '#EF4444');
                        return;
                    }

                    // Success
                    const person = data.person;
                    if (data.status === 'late') {
                        playSound('late');
                        setFeedback(`⚠️ ${data.message}`, '#F59E0B');
                    } else {
                        playSound('success');
                        setFeedback(`✅ ${data.message}`, '#10B981');
                    }

                    // Update DOM row
                    updateStudentRow(person.id, data.status, person.time, person.is_substitute, person.substitute_teacher);

                } catch (err) {
                    playSound('error');
                    setFeedback('❌ Terjadi kesalahan jaringan.', '#EF4444');
                } finally {
                    input.focus();
                }
            }

            function updateStudentRow(personId, status, timeStr, isSub, subName) {
                const statusCol = document.getElementById(`status-col-${personId}`);
                const timeCol = document.getElementById(`time-${personId}`);
                const remarksCol = document.getElementById(`remarks-${personId}`);

                if (timeCol && timeStr) timeCol.innerText = timeStr;

                if (statusCol) {
                    if (status === 'present') {
                        statusCol.innerHTML = '<span class="theme-badge" style="background: #D1FAE5; color: #065F46;">Hadir</span>';
                    } else if (status === 'late') {
                        statusCol.innerHTML = '<span class="theme-badge" style="background: #FEF3C7; color: #92400E;">Terlambat</span>';
                    } else if (status === 'sick') {
                        statusCol.innerHTML = '<span class="theme-badge" style="background: #DBEAFE; color: #1E40AF;">Sakit</span>';
                    } else if (status === 'excused') {
                        statusCol.innerHTML = '<span class="theme-badge" style="background: #F3E8FF; color: #6B21A8;">Izin</span>';
                    } else if (status === 'absent') {
                        statusCol.innerHTML = '<span class="theme-badge" style="background: #FEE2E2; color: #991B1B;">Alpa</span>';
                    }
                }

                if (remarksCol && isSub) {
                    remarksCol.innerHTML = `<span style="color: #92400E; font-weight: 700;">Guru Pengganti: ${subName || ''}</span>`;
                }

                // Recalculate stats from DOM
                recalculateStats();
            }

            async function markManualStudent(personId, status) {
                try {
                    const res = await fetch(markManualUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({
                            session_id: sessionId,
                            person_id: personId,
                            status: status
                        })
                    });

                    const data = await res.json();
                    if (res.ok && data.success) {
                        playSound('success');
                        const now = new Date();
                        const timeStr = String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0');
                        updateStudentRow(personId, status, timeStr, false, null);
                        setFeedback(`Status manual tersimpan (${status}).`, '#10B981');
                    } else {
                        setFeedback(data.message || 'Gagal mengubah status', '#EF4444');
                    }
                } catch (e) {
                    setFeedback('Terjadi kesalahan koneksi', '#EF4444');
                }
            }

            function recalculateStats() {
                const rows = document.querySelectorAll('#roster-tbody tr');
                let counts = { present: 0, late: 0, sick: 0, excused: 0, absent: 0, unmarked: 0 };

                rows.forEach(r => {
                    const text = r.innerText.toLowerCase();
                    if (text.includes('hadir') && !text.includes('belum tap')) counts.present++;
                    else if (text.includes('terlambat')) counts.late++;
                    else if (text.includes('sakit')) counts.sick++;
                    else if (text.includes('izin')) counts.excused++;
                    else if (text.includes('alpa')) counts.absent++;
                    else counts.unmarked++;
                });

                document.getElementById('stat-present').innerText = counts.present;
                document.getElementById('stat-late').innerText = counts.late;
                document.getElementById('stat-excused').innerText = counts.sick + counts.excused;
                document.getElementById('stat-absent').innerText = counts.absent;
                document.getElementById('stat-unmarked').innerText = counts.unmarked;
            }

            // Keep card input always focused
            window.addEventListener('click', (e) => {
                const target = e.target;
                if (!['BUTTON', 'SELECT', 'INPUT', 'A'].includes(target.tagName)) {
                    document.getElementById('card-input')?.focus();
                }
            });
        </script>
    @endif
</body>
</html>
