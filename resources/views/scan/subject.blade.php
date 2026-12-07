@php
    $schoolName = $school?->name ?? config('app.name', 'SchoolAbsen');
    $schoolTz = $timezone ?? config('app.timezone', 'Asia/Jakarta');
    $tzShort = str_contains($schoolTz, 'Makassar') || str_contains($schoolTz, 'Ujung_Pandang')
        ? 'WITA'
        : (str_contains($schoolTz, 'Jayapura') ? 'WIT' : 'WIB');
    $dayNames = __('scanner.subject.days');
    $subjectI18n = __('scanner.subject');
    $completedCount = $stats['present'] + $stats['late'] + $stats['sick'] + $stats['excused'] + $stats['absent'];
    $progressPct = $stats['total'] > 0 ? round(($completedCount / $stats['total']) * 100) : 0;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full" data-theme="{{ $theme }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('scanner.subject.page_title', ['subject' => $subject->name, 'code' => $subject->unique_code]) }}</title>

    @vite(['resources/css/scan.css'])

    <style>
        /* =====================================================================
           CLASSROOM SCANNER DESIGN SYSTEM — 3 THEMES (PLAYFUL, MODERN DARK, RETRO)
           Aligned with /scan kiosk themes. Zero emoji icons, crisp SVG iconography.
           ===================================================================== */

        /* ---------------- THEME 1: PLAYFUL (NEO-BRUTALISM) ---------------- */
        [data-theme="playful"] {
            --bg-canvas: #FFF4DC;
            --surface: #FFFFFF;
            --surface-alt: #FFFDF7;
            --surface-muted: #F4ECDA;
            --ink: #1F1633;
            --muted: #6B6384;
            --border: #1F1633;
            --border-w: 3px;
            --shadow-card: 6px 6px 0 #1F1633;
            --shadow-sm: 3px 3px 0 #1F1633;
            --shadow-btn: 0 4px 0 #1F1633;
            --radius-card: 1.5rem;
            --radius-control: 0.95rem;
            --primary: #7C5CFF;
            --primary-fg: #FFFFFF;
            --sun: #FFD23F;
            --sky: #4CC9F0;
            --mint: #3DDC97;
            --pink: #FF6B9D;
            --tang: #FF8A3D;
            --clock-bg: #1F1633;
            --clock-fg: #FFD23F;
            --font-sans: ui-rounded, "SF Pro Rounded", "Nunito", "Varela Round", "Trebuchet MS", system-ui, sans-serif;
            --font-display: ui-rounded, "SF Pro Rounded", "Nunito", system-ui, sans-serif;
            --font-mono: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        }
        [data-theme="playful"] body {
            background-color: var(--bg-canvas);
            background-image: radial-gradient(rgba(31, 22, 51, 0.12) 1.5px, transparent 1.5px);
            background-size: 24px 24px;
            color: var(--ink);
            font-family: var(--font-sans);
        }

        /* ---------------- THEME 2: MODERN DARK (SLATE & INDIGO) ---------------- */
        [data-theme="modern_dark"] {
            --bg-canvas: #020617;
            --surface: #0F172A;
            --surface-alt: #1E293B;
            --surface-muted: rgba(30, 41, 59, 0.65);
            --ink: #F8FAFC;
            --muted: #94A3B8;
            --border: #1E293B;
            --border-w: 1px;
            --shadow-card: 0 18px 40px -18px rgba(2, 6, 23, 0.75);
            --shadow-sm: 0 4px 12px rgba(2, 6, 23, 0.35);
            --shadow-btn: 0 2px 6px rgba(2, 6, 23, 0.45);
            --radius-card: 1.25rem;
            --radius-control: 0.75rem;
            --primary: #4F46E5;
            --primary-fg: #FFFFFF;
            --sun: #F59E0B;
            --sky: #38BDF8;
            --mint: #10B981;
            --pink: #EF4444;
            --tang: #F97316;
            --clock-bg: rgba(30, 41, 59, 0.9);
            --clock-fg: #A5B4FC;
            --font-sans: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            --font-display: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            --font-mono: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        }
        [data-theme="modern_dark"] body {
            background-color: var(--bg-canvas);
            background-image: radial-gradient(ellipse 80% 50% at 50% -10%, rgba(79, 70, 229, 0.14), transparent 70%);
            color: var(--ink);
            font-family: var(--font-sans);
        }

        /* ---------------- THEME 3: RETRO (VINTAGE PAPER & BRASS) ---------------- */
        [data-theme="retro"] {
            --bg-canvas: #F4E9D0;
            --surface: #FBF3DF;
            --surface-alt: #FFFDF6;
            --surface-muted: #EBDCB9;
            --ink: #3A2A1F;
            --muted: #6A5646;
            --border: #3A2A1F;
            --border-w: 2.5px;
            --shadow-card: inset 0 0 0 4px #FBF3DF, inset 0 0 0 5px #3A2A1F, 5px 5px 0 rgba(58, 42, 31, 0.32);
            --shadow-sm: 3px 3px 0 rgba(58, 42, 31, 0.35);
            --shadow-btn: 0 3px 0 #3A2A1F;
            --radius-card: 0.75rem;
            --radius-control: 0.55rem;
            --primary: #2C7A78;
            --primary-fg: #FFF8E8;
            --sun: #E3A82B;
            --sky: #346F8C;
            --mint: #3F7D3F;
            --pink: #A6372A;
            --tang: #C9531C;
            --clock-bg: #2B2118;
            --clock-fg: #FBE7A1;
            --font-sans: Georgia, "Times New Roman", serif;
            --font-display: "Rockwell", Georgia, "Times New Roman", serif;
            --font-mono: "Courier New", Courier, monospace;
        }
        [data-theme="retro"] body {
            background-color: var(--bg-canvas);
            background-image:
                radial-gradient(ellipse 80% 60% at 50% 0%, rgba(255, 255, 255, 0.4), transparent 70%),
                repeating-linear-gradient(0deg, rgba(58, 42, 31, 0.018) 0, rgba(58, 42, 31, 0.018) 1px, transparent 1px, transparent 4px);
            color: var(--ink);
            font-family: var(--font-sans);
        }

        /* ---------------- SHARED PRIMITIVES ---------------- */
        .cs-panel {
            background: var(--surface);
            border: var(--border-w) solid var(--border);
            border-radius: var(--radius-card);
            box-shadow: var(--shadow-card);
            color: var(--ink);
        }

        .cs-subpanel {
            background: var(--surface-alt);
            border: max(1px, calc(var(--border-w) - 1px)) solid var(--border);
            border-radius: var(--radius-control);
            color: var(--ink);
        }

        .cs-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            border: var(--border-w) solid var(--border);
            border-radius: var(--radius-control);
            box-shadow: var(--shadow-btn);
            font-weight: 800;
            cursor: pointer;
            text-decoration: none;
            transition: transform 0.1s ease, box-shadow 0.1s ease, background-color 0.15s ease;
        }
        [data-theme="playful"] .cs-btn:hover:not(:disabled),
        [data-theme="retro"] .cs-btn:hover:not(:disabled) {
            transform: translateY(-1px);
        }
        [data-theme="playful"] .cs-btn:active:not(:disabled),
        [data-theme="retro"] .cs-btn:active:not(:disabled) {
            transform: translateY(2px);
            box-shadow: none;
        }
        [data-theme="modern_dark"] .cs-btn:hover:not(:disabled) {
            filter: brightness(1.1);
        }

        .cs-btn-primary { background: var(--primary); color: var(--primary-fg); border-color: var(--border); }
        [data-theme="modern_dark"] .cs-btn-primary { border-color: #6366F1; }

        .cs-btn-warning { background: var(--sun); color: #1F1633; border-color: var(--border); }
        .cs-btn-danger { background: var(--pink); color: #FFFFFF; border-color: var(--border); }
        .cs-btn-ghost { background: var(--surface-alt); color: var(--ink); border-color: var(--border); }

        .cs-input, .cs-select {
            background: var(--surface-alt);
            color: var(--ink);
            border: var(--border-w) solid var(--border);
            border-radius: var(--radius-control);
            font-weight: 700;
            outline: none;
            transition: box-shadow 0.15s ease, border-color 0.15s ease;
        }
        .cs-input:focus, .cs-select:focus {
            box-shadow: 0 0 0 3px rgba(124, 92, 255, 0.35);
        }
        [data-theme="modern_dark"] .cs-input:focus,
        [data-theme="modern_dark"] .cs-select:focus {
            border-color: #6366F1;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.3);
        }

        .cs-clock-pill {
            background: var(--clock-bg);
            color: var(--clock-fg);
            font-family: var(--font-mono);
            border-radius: 0.75rem;
            border: max(1px, calc(var(--border-w) - 1px)) solid var(--border);
            font-variant-numeric: tabular-nums;
        }

        .cs-retro-stripes {
            display: none;
        }
        [data-theme="retro"] .cs-retro-stripes {
            display: block;
            height: 8px;
            background: linear-gradient(90deg, #C9531C 0 33.3%, #E3A82B 33.3% 66.6%, #2C7A78 66.6%);
            border-bottom: 2px solid #3A2A1F;
        }

        /* ---------------- THEME-AWARE STATUS BADGES ---------------- */
        .cs-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.22rem 0.6rem;
            border-radius: 0.5rem;
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.02em;
            white-space: nowrap;
        }
        [data-theme="playful"] .cs-badge,
        [data-theme="retro"] .cs-badge {
            border: 2px solid var(--border);
        }
        [data-theme="modern_dark"] .cs-badge {
            border: 1px solid currentColor;
        }

        /* Light Themes (Playful & Retro) Badge Colors */
        .badge-present { background: #D1FAE5; color: #065F46; }
        .badge-late { background: #FEF3C7; color: #92400E; }
        .badge-sick { background: #DBEAFE; color: #1E40AF; }
        .badge-excused { background: #EDE9FE; color: #5B21B6; }
        .badge-absent { background: #FEE2E2; color: #991B1B; }
        .badge-unmarked { background: #F1F5F9; color: #475569; }
        .badge-primary-pill { background: var(--primary); color: var(--primary-fg); }

        /* Dark Theme (Modern Dark) Native Translucent Badges */
        [data-theme="modern_dark"] .badge-present { background: rgba(16, 185, 129, 0.15); color: #6EE7B7; border-color: rgba(16, 185, 129, 0.4); }
        [data-theme="modern_dark"] .badge-late { background: rgba(245, 158, 11, 0.15); color: #FCD34D; border-color: rgba(245, 158, 11, 0.4); }
        [data-theme="modern_dark"] .badge-sick { background: rgba(56, 189, 248, 0.15); color: #7DD3FC; border-color: rgba(56, 189, 248, 0.4); }
        [data-theme="modern_dark"] .badge-excused { background: rgba(168, 85, 247, 0.15); color: #D8B4FE; border-color: rgba(168, 85, 247, 0.4); }
        [data-theme="modern_dark"] .badge-absent { background: rgba(239, 68, 68, 0.15); color: #FCA5A5; border-color: rgba(239, 68, 68, 0.4); }
        [data-theme="modern_dark"] .badge-unmarked { background: rgba(148, 163, 184, 0.12); color: #94A3B8; border-color: rgba(148, 163, 184, 0.3); }

        /* Segmented Quick Action Buttons */
        .cs-act-btn {
            padding: 0.3rem 0.55rem;
            font-size: 0.72rem;
            font-weight: 800;
            border-radius: 0.45rem;
            border: 1.5px solid var(--border);
            background: var(--surface-alt);
            color: var(--muted);
            cursor: pointer;
            transition: all 0.12s ease;
        }
        .cs-act-btn:hover {
            color: var(--ink);
            background: var(--surface-muted);
        }
        .cs-act-btn.is-active[data-act="present"] { background: #10B981; color: #FFFFFF; border-color: #059669; }
        .cs-act-btn.is-active[data-act="sick"] { background: #3B82F6; color: #FFFFFF; border-color: #2563EB; }
        .cs-act-btn.is-active[data-act="excused"] { background: #8B5CF6; color: #FFFFFF; border-color: #7C3AED; }
        .cs-act-btn.is-active[data-act="absent"] { background: #EF4444; color: #FFFFFF; border-color: #DC2626; }

        /* Filter Chips */
        .cs-chip {
            padding: 0.32rem 0.7rem;
            font-size: 0.75rem;
            font-weight: 800;
            border-radius: 9999px;
            border: 1.5px solid var(--border);
            background: var(--surface-alt);
            color: var(--muted);
            cursor: pointer;
            transition: all 0.12s ease;
        }
        .cs-chip.is-active {
            background: var(--primary);
            color: var(--primary-fg);
            border-color: var(--primary);
        }
        [data-theme="playful"] .cs-chip.is-active,
        [data-theme="retro"] .cs-chip.is-active {
            border-color: var(--border);
        }

        /* Table Row & Divider */
        .cs-table-wrap {
            border: max(1px, calc(var(--border-w) - 1px)) solid var(--border);
            border-radius: var(--radius-control);
            overflow: hidden;
        }
        .cs-table th {
            background: var(--surface-muted);
            color: var(--muted);
            font-size: 0.7rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-bottom: max(1px, calc(var(--border-w) - 1px)) solid var(--border);
        }
        .cs-table td {
            border-bottom: 1px solid rgba(148, 163, 184, 0.18);
        }
        .cs-table tr:last-child td {
            border-bottom: none;
        }
        .cs-table tbody tr:hover {
            background: var(--surface-muted);
        }

        .tabular-nums { font-variant-numeric: tabular-nums; }
    </style>
</head>
<body class="min-h-screen flex flex-col antialiased selection:bg-indigo-500 selection:text-white">
    <div class="cs-retro-stripes" aria-hidden="true"></div>

    {{-- TOP KIOSK STATUS BAR --}}
    <header class="px-4 pt-4 md:px-8 md:pt-5">
        <div class="cs-panel max-w-7xl mx-auto px-4 py-3 md:px-6 md:py-3.5 flex flex-wrap items-center justify-between gap-4">
            {{-- Left: School & Subject Identity --}}
            <div class="flex items-center gap-3.5 min-w-0">
                <div
                    class="w-11 h-11 rounded-xl flex items-center justify-center shrink-0"
                    style="background: var(--primary); color: var(--primary-fg); border: max(1px, calc(var(--border-w) - 1px)) solid var(--border);"
                >
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-extrabold uppercase tracking-wider" style="color: var(--muted);">{{ $schoolName }}</span>
                        <span class="cs-badge badge-primary-pill">{{ $subject->code }}</span>
                        <span class="text-xs font-mono opacity-75" style="color: var(--muted);">#{{ $subject->unique_code }}</span>
                    </div>
                    <h1 class="text-lg md:text-xl font-black tracking-tight truncate">{{ __('scanner.subject.heading', ['subject' => $subject->name]) }}</h1>
                </div>
            </div>

            {{-- Center: Live Clock in School Timezone --}}
            <div class="hidden md:flex flex-col items-center">
                <div class="cs-clock-pill px-4 py-1 text-xl font-black tracking-wider flex items-center gap-1.5">
                    <span id="live-clock">--:--:--</span>
                    <span class="text-xs opacity-75">{{ $tzShort }}</span>
                </div>
                <span class="text-xs font-bold mt-1" style="color: var(--muted);">{{ $currentDate }}</span>
            </div>

            {{-- Right: Language Switcher, Audio Mute, Session Pill & Back --}}
            <div class="flex items-center gap-2.5">
                <x-language-switcher :variant="$theme === 'modern_dark' ? 'dark' : 'light'" />

                <button
                    type="button"
                    id="mute-toggle-btn"
                    onclick="toggleAudioMute()"
                    title="{{ __('scanner.subject.toggle_audio') }}"
                    class="cs-btn cs-btn-ghost p-2.5"
                    aria-label="{{ __('scanner.subject.toggle_audio') }}"
                >
                    <svg id="icon-sound-on" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z" />
                    </svg>
                    <svg id="icon-sound-off" class="w-4 h-4 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2" />
                    </svg>
                </button>

                @if($activeSession && $isSessionOpen)
                    <span class="cs-badge badge-present">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        {{ __('scanner.subject.status_open') }}
                    </span>
                @else
                    <span class="cs-badge badge-unmarked">
                        <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                        {{ __('scanner.subject.status_locked') }}
                    </span>
                @endif

                <a href="{{ route('filament.admin.resources.timetable-sessions.index') }}" class="cs-btn cs-btn-ghost px-3.5 py-2 text-xs">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    <span>{{ __('scanner.subject.back_to_schedule') }}</span>
                </a>
            </div>
        </div>
    </header>

    {{-- SESSION & TEACHER TOOLBAR --}}
    <div class="px-4 md:px-8 pt-4">
        <div class="cs-subpanel max-w-7xl mx-auto px-4 py-3 md:px-5 flex flex-wrap items-center justify-between gap-4">
            <form method="GET" action="{{ url("/scan/{$subject->unique_code}") }}" class="flex flex-wrap items-center gap-2.5">
                <label for="session_id" class="text-xs font-extrabold uppercase tracking-wider" style="color: var(--muted);">
                    {{ __('scanner.subject.class_session_label') }}
                </label>
                <select name="session_id" id="session_id" onchange="this.form.submit()" class="cs-select px-3 py-1.5 text-sm">
                    @foreach($allSessions as $s)
                        <option value="{{ $s->id }}" {{ $activeSession?->id === $s->id ? 'selected' : '' }}>
                            {{ $s->classGroup?->name ?? __('scanner.subject.no_class') }} — {{ $dayNames[$s->day_of_week] ?? $s->day_of_week }} ({{ substr($s->start_time, 0, 5) }} - {{ substr($s->end_time, 0, 5) }})
                        </option>
                    @endforeach
                </select>
            </form>

            @if($activeSession)
                <div class="flex flex-wrap items-center gap-3 text-xs">
                    <div class="flex flex-col md:items-end">
                        <div>
                            <span style="color: var(--muted);">{{ __('scanner.subject.assigned_teacher_label') }}</span>
                            <strong class="ml-1">{{ $activeSession->teacher?->name ?? __('scanner.subject.unassigned_teacher') }}</strong>
                        </div>
                        <div class="mt-0.5 flex items-center gap-1.5">
                            <span style="color: var(--muted);">{{ __('scanner.subject.logged_in_as') }}</span>
                            <strong>{{ $currentPerson?->name ?? $currentUser->name }}</strong>
                            @if($isPrimaryTeacher)
                                <span class="cs-badge badge-present">{{ __('scanner.subject.role_primary') }}</span>
                            @else
                                <span class="cs-badge badge-late">{{ __('scanner.subject.role_not_primary') }}</span>
                            @endif
                        </div>
                    </div>

                    @if($isSessionOpen)
                        <form method="POST" action="{{ route('scan.subject.toggle', $subject->unique_code) }}" onsubmit="return confirm(@js(__('scanner.subject.close_session_confirm')))">
                            @csrf
                            <input type="hidden" name="session_id" value="{{ $activeSession->id }}">
                            <input type="hidden" name="action" value="close">
                            <button type="submit" class="cs-btn cs-btn-danger px-3.5 py-2 text-xs">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 10a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z" />
                                </svg>
                                <span>{{ __('scanner.subject.close_session') }}</span>
                            </button>
                        </form>
                    @endif
                </div>
            @endif
        </div>
    </div>

    {{-- MAIN WORKSPACE --}}
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 md:px-8 py-5 space-y-5">
        {{-- Flash Messages --}}
        @if(session('success'))
            <div class="cs-subpanel px-4 py-3 flex items-center gap-3 badge-present" role="status">
                <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span class="text-sm font-bold">{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="cs-subpanel px-4 py-3 flex items-center gap-3 badge-absent" role="alert">
                <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <span class="text-sm font-bold">{{ session('error') }}</span>
            </div>
        @endif

        @if(! $activeSession)
            {{-- EMPTY STATE: NO TIMETABLE SESSIONS --}}
            <div class="cs-panel p-10 text-center max-w-xl mx-auto mt-6">
                <div class="w-16 h-16 rounded-2xl mx-auto mb-4 flex items-center justify-center cs-subpanel">
                    <svg class="w-8 h-8" style="color: var(--muted);" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </div>
                <h2 class="text-xl font-black mb-2">{{ __('scanner.subject.empty_schedule_title') }}</h2>
                <p class="text-sm leading-relaxed" style="color: var(--muted);">
                    {{ __('scanner.subject.empty_schedule_body', ['subject' => $subject->name]) }}
                </p>
            </div>
        @elseif(! $isSessionOpen)
            {{-- SESSION GATE: CLOSED --}}
            <div class="cs-panel p-8 md:p-10 text-center max-w-2xl mx-auto mt-4">
                <div
                    class="w-16 h-16 rounded-2xl mx-auto mb-5 flex items-center justify-center"
                    style="background: var(--surface-muted); border: max(1px, calc(var(--border-w) - 1px)) solid var(--border);"
                >
                    <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                </div>
                <h2 class="text-2xl font-black tracking-tight mb-2">{{ __('scanner.subject.session_closed_title') }}</h2>
                <p class="text-sm max-w-lg mx-auto mb-6 leading-relaxed" style="color: var(--muted);">
                    {{ __('scanner.subject.session_closed_body_before') }} <strong>{{ $activeSession->classGroup?->name }}</strong>
                    ({{ substr($activeSession->start_time, 0, 5) }} - {{ substr($activeSession->end_time, 0, 5) }} {{ $tzShort }})
                    {{ __('scanner.subject.session_closed_body_after') }}
                </p>

                @if($isPrimaryTeacher)
                    <form method="POST" action="{{ route('scan.subject.toggle', $subject->unique_code) }}">
                        @csrf
                        <input type="hidden" name="session_id" value="{{ $activeSession->id }}">
                        <input type="hidden" name="action" value="open">
                        <button type="submit" class="cs-btn cs-btn-primary px-6 py-3.5 text-sm md:text-base">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z" />
                            </svg>
                            <span>{{ __('scanner.subject.open_as_primary') }}</span>
                        </button>
                    </form>
                @else
                    <div class="cs-subpanel badge-late p-4 text-left max-w-lg mx-auto mb-6">
                        <div class="flex items-start gap-3">
                            <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <div class="text-xs md:text-sm leading-relaxed">
                                <div class="font-black mb-1">{{ __('scanner.subject.substitute_auth_title') }}</div>
                                {{ __('scanner.subject.substitute_auth_body', [
                                    'user' => $currentPerson?->name ?? $currentUser->name,
                                    'teacher' => $activeSession->teacher?->name ?? __('scanner.subject.other_teacher'),
                                ]) }}
                            </div>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('scan.subject.toggle', $subject->unique_code) }}" onsubmit="return confirm(@js(__('scanner.subject.open_as_substitute_confirm')))">
                        @csrf
                        <input type="hidden" name="session_id" value="{{ $activeSession->id }}">
                        <input type="hidden" name="action" value="open_substitute">
                        <button type="submit" class="cs-btn cs-btn-warning px-6 py-3.5 text-sm md:text-base">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            <span>{{ __('scanner.subject.open_as_substitute') }}</span>
                        </button>
                    </form>
                @endif
            </div>
        @else
            {{-- OPEN SESSION: 2-COLUMN KIOSK WORKSPACE --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                {{-- LEFT COLUMN: LIVE RESULT CARD + SCAN INPUT + SUMMARY COUNTERS --}}
                <div class="lg:col-span-5 space-y-5">
                    {{-- Active Session Banner --}}
                    <div class="cs-subpanel px-4 py-3 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0"></span>
                            <div class="min-w-0">
                                <div class="text-sm font-black truncate">{{ __('scanner.subject.class_label', ['class' => $activeSession->classGroup?->name]) }}</div>
                                <div class="text-xs" style="color: var(--muted);">
                                    {{ substr($activeSession->start_time, 0, 5) }} - {{ substr($activeSession->end_time, 0, 5) }} {{ $tzShort }}
                                    &bull;
                                    {{ $openedAsSubstitute ? __('scanner.subject.role_substitute') : __('scanner.subject.role_primary') }}
                                </div>
                            </div>
                        </div>
                        <span class="cs-badge {{ $openedAsSubstitute ? 'badge-late' : 'badge-present' }}">
                            {{ $openedAsSubstitute ? __('scanner.subject.badge_substitute') : __('scanner.subject.badge_primary') }}
                        </span>
                    </div>

                    {{-- Live Scan Result Card (Idle -> Feedback on Tap/Mark) --}}
                    <div id="result-card" class="cs-panel p-6 min-h-[220px] flex flex-col items-center justify-center text-center transition-all">
                        <div id="result-idle" class="space-y-3">
                            <div
                                class="w-16 h-16 rounded-2xl mx-auto flex items-center justify-center"
                                style="background: var(--surface-muted); border: max(1px, calc(var(--border-w) - 1px)) solid var(--border);"
                            >
                                <svg class="w-8 h-8" style="color: var(--primary);" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-lg font-black">{{ __('scanner.subject.tap_card_title') }}</h2>
                                <p class="text-xs mt-1 max-w-xs mx-auto" style="color: var(--muted);">
                                    {{ __('scanner.subject.tap_card_subtitle', ['class' => $activeSession->classGroup?->name]) }}
                                </p>
                            </div>
                        </div>

                        <div id="result-active" class="hidden w-full text-left space-y-4">
                            <div class="flex items-center gap-3.5">
                                <div
                                    id="result-avatar"
                                    class="w-14 h-14 rounded-2xl flex items-center justify-center text-lg font-black shrink-0"
                                    style="background: var(--primary); color: var(--primary-fg); border: max(1px, calc(var(--border-w) - 1px)) solid var(--border);"
                                >
                                    --
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span id="result-badge" class="cs-badge badge-present">{{ __('scanner.subject.statuses.present') }}</span>
                                        <span id="result-time" class="text-xs font-mono font-bold tabular-nums" style="color: var(--muted);">--:--</span>
                                    </div>
                                    <h3 id="result-name" class="text-lg font-black truncate mt-1">-</h3>
                                    <p id="result-nis" class="text-xs font-mono" style="color: var(--muted);">{{ __('scanner.subject.nis_placeholder') }}</p>
                                </div>
                            </div>
                            <div id="result-message" class="cs-subpanel px-3.5 py-2.5 text-xs font-bold"></div>
                        </div>
                    </div>

                    {{-- Scan Input Bar --}}
                    <form id="tap-form" onsubmit="handleTapSubmit(event)" class="cs-panel p-3 flex items-center gap-2.5">
                        <div class="pl-2 shrink-0" style="color: var(--muted);">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                            </svg>
                        </div>
                        <input
                            type="text"
                            id="card-input"
                            class="cs-input flex-1 px-3 py-2 text-sm font-mono"
                            placeholder="{{ __('scanner.subject.input_placeholder') }}"
                            autofocus
                            autocomplete="off"
                        >
                        <button type="submit" class="cs-btn cs-btn-primary px-4 py-2 text-xs">
                            {{ __('scanner.subject.submit_button') }}
                        </button>
                    </form>

                    {{-- Attendance Progress & Summary Grid --}}
                    <div class="cs-panel p-4 space-y-3.5">
                        <div class="flex items-center justify-between text-xs font-extrabold">
                            <span style="color: var(--muted);">{{ __('scanner.subject.progress_title') }}</span>
                            <span id="progress-label" class="tabular-nums">{{ $completedCount }} / {{ $stats['total'] }} ({{ $progressPct }}%)</span>
                        </div>
                        <div class="w-full h-2.5 rounded-full overflow-hidden" style="background: var(--surface-muted);">
                            <div
                                id="progress-bar"
                                class="h-full rounded-full transition-all duration-300"
                                style="width: {{ $progressPct }}%; background: var(--primary);"
                            ></div>
                        </div>

                        <div class="grid grid-cols-3 gap-2.5 pt-1">
                            <div class="cs-subpanel p-2.5 text-center">
                                <div class="text-[11px] font-extrabold uppercase" style="color: var(--muted);">{{ __('scanner.subject.stat_total') }}</div>
                                <div class="text-xl font-black tabular-nums mt-0.5" id="stat-total">{{ $stats['total'] }}</div>
                            </div>
                            <div class="cs-subpanel p-2.5 text-center">
                                <div class="text-[11px] font-extrabold uppercase text-emerald-500">{{ __('scanner.subject.stat_present') }}</div>
                                <div class="text-xl font-black tabular-nums mt-0.5 text-emerald-500" id="stat-present">{{ $stats['present'] }}</div>
                            </div>
                            <div class="cs-subpanel p-2.5 text-center">
                                <div class="text-[11px] font-extrabold uppercase text-amber-500">{{ __('scanner.subject.stat_late') }}</div>
                                <div class="text-xl font-black tabular-nums mt-0.5 text-amber-500" id="stat-late">{{ $stats['late'] }}</div>
                            </div>
                            <div class="cs-subpanel p-2.5 text-center">
                                <div class="text-[11px] font-extrabold uppercase text-sky-500">{{ __('scanner.subject.stat_sick_excused') }}</div>
                                <div class="text-xl font-black tabular-nums mt-0.5 text-sky-500" id="stat-excused">{{ $stats['sick'] + $stats['excused'] }}</div>
                            </div>
                            <div class="cs-subpanel p-2.5 text-center">
                                <div class="text-[11px] font-extrabold uppercase text-rose-500">{{ __('scanner.subject.stat_absent') }}</div>
                                <div class="text-xl font-black tabular-nums mt-0.5 text-rose-500" id="stat-absent">{{ $stats['absent'] }}</div>
                            </div>
                            <div class="cs-subpanel p-2.5 text-center">
                                <div class="text-[11px] font-extrabold uppercase" style="color: var(--muted);">{{ __('scanner.subject.stat_unmarked') }}</div>
                                <div class="text-xl font-black tabular-nums mt-0.5" style="color: var(--muted);" id="stat-unmarked">{{ $stats['unmarked'] }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- RIGHT COLUMN: STUDENT ROSTER TABLE --}}
                <div class="lg:col-span-7">
                    <div class="cs-panel p-5 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 class="text-base md:text-lg font-black">
                                    {{ __('scanner.subject.roster_title', ['class' => $activeSession->classGroup?->name]) }}
                                </h2>
                                <p class="text-xs mt-0.5" style="color: var(--muted);">
                                    {{ __('scanner.subject.roster_subtitle') }}
                                </p>
                            </div>
                        </div>

                        {{-- Search & Filter Controls --}}
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="relative flex-1 min-w-[200px]">
                                <input
                                    type="search"
                                    id="roster-search"
                                    oninput="filterRoster()"
                                    placeholder="{{ __('scanner.subject.search_placeholder') }}"
                                    class="cs-input w-full pl-9 pr-3 py-1.5 text-xs"
                                >
                                <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" style="color: var(--muted);" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="{{ __('scanner.subject.filter_aria_label') }}">
                                <button type="button" class="cs-chip is-active" data-filter="all" onclick="setRosterFilter('all', this)">{{ __('scanner.subject.filter_all') }}</button>
                                <button type="button" class="cs-chip" data-filter="unmarked" onclick="setRosterFilter('unmarked', this)">{{ __('scanner.subject.filter_unmarked') }}</button>
                                <button type="button" class="cs-chip" data-filter="present" onclick="setRosterFilter('present', this)">{{ __('scanner.subject.filter_present') }}</button>
                                <button type="button" class="cs-chip" data-filter="late" onclick="setRosterFilter('late', this)">{{ __('scanner.subject.filter_late') }}</button>
                                <button type="button" class="cs-chip" data-filter="other" onclick="setRosterFilter('other', this)">{{ __('scanner.subject.filter_other') }}</button>
                            </div>
                        </div>

                        {{-- Roster Table --}}
                        <div class="cs-table-wrap overflow-x-auto max-h-[560px] overflow-y-auto">
                            <table class="cs-table w-full text-left border-collapse text-sm">
                                <thead class="sticky top-0 z-10">
                                    <tr>
                                        <th class="px-3.5 py-2.5 w-10">{{ __('scanner.subject.col_no') }}</th>
                                        <th class="px-3.5 py-2.5">{{ __('scanner.subject.col_student') }}</th>
                                        <th class="px-3.5 py-2.5">{{ __('scanner.subject.col_time') }}</th>
                                        <th class="px-3.5 py-2.5">{{ __('scanner.subject.col_status') }}</th>
                                        <th class="px-3.5 py-2.5 text-right">{{ __('scanner.subject.col_actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody id="roster-tbody">
                                    @forelse($roster as $index => $row)
                                        <tr
                                            id="student-row-{{ $row['person_id'] }}"
                                            data-status="{{ $row['status'] }}"
                                            data-search="{{ strtolower($row['name'].' '.($row['identifier_number'] ?? '')) }}"
                                            data-name="{{ $row['name'] }}"
                                            data-nis="{{ $row['identifier_number'] ?? '-' }}"
                                        >
                                            <td class="px-3.5 py-3 text-xs font-bold tabular-nums" style="color: var(--muted);">{{ $index + 1 }}</td>
                                            <td class="px-3.5 py-3">
                                                <div class="font-bold leading-tight">{{ $row['name'] }}</div>
                                                <div class="text-xs font-mono mt-0.5 flex flex-wrap items-center gap-2" style="color: var(--muted);">
                                                    <span>{{ $row['identifier_number'] ?? '-' }}</span>
                                                    <span id="remarks-{{ $row['person_id'] }}">
                                                        @if($row['is_substitute'])
                                                            <span class="font-sans font-bold text-amber-500">&bull; {{ __('scanner.subject.substitute_prefix') }} {{ $row['substitute_teacher'] }}</span>
                                                        @elseif($row['remarks'])
                                                            <span class="font-sans">&bull; {{ $row['remarks'] }}</span>
                                                        @endif
                                                    </span>
                                                </div>
                                            </td>
                                            <td id="time-{{ $row['person_id'] }}" class="px-3.5 py-3 font-mono text-xs font-bold tabular-nums">
                                                {{ $row['time'] ?? '-' }}
                                            </td>
                                            <td id="status-col-{{ $row['person_id'] }}" class="px-3.5 py-3">
                                                @if($row['status'] === 'present')
                                                    <span class="cs-badge badge-present">{{ __('scanner.subject.statuses.present') }}</span>
                                                @elseif($row['status'] === 'late')
                                                    <span class="cs-badge badge-late">{{ __('scanner.subject.statuses.late') }}</span>
                                                @elseif($row['status'] === 'sick')
                                                    <span class="cs-badge badge-sick">{{ __('scanner.subject.statuses.sick') }}</span>
                                                @elseif($row['status'] === 'excused')
                                                    <span class="cs-badge badge-excused">{{ __('scanner.subject.statuses.excused') }}</span>
                                                @elseif($row['status'] === 'absent')
                                                    <span class="cs-badge badge-absent">{{ __('scanner.subject.statuses.absent') }}</span>
                                                @else
                                                    <span class="cs-badge badge-unmarked">{{ __('scanner.subject.statuses.unmarked') }}</span>
                                                @endif
                                            </td>
                                            <td class="px-3.5 py-3 text-right whitespace-nowrap">
                                                <div class="inline-flex items-center gap-1" data-actions-for="{{ $row['person_id'] }}">
                                                    <button type="button" class="cs-act-btn {{ $row['status'] === 'present' ? 'is-active' : '' }}" data-act="present" onclick="markManualStudent({{ $row['person_id'] }}, 'present')">{{ __('scanner.subject.statuses.present') }}</button>
                                                    <button type="button" class="cs-act-btn {{ $row['status'] === 'sick' ? 'is-active' : '' }}" data-act="sick" onclick="markManualStudent({{ $row['person_id'] }}, 'sick')">{{ __('scanner.subject.statuses.sick') }}</button>
                                                    <button type="button" class="cs-act-btn {{ $row['status'] === 'excused' ? 'is-active' : '' }}" data-act="excused" onclick="markManualStudent({{ $row['person_id'] }}, 'excused')">{{ __('scanner.subject.statuses.excused') }}</button>
                                                    <button type="button" class="cs-act-btn {{ $row['status'] === 'absent' ? 'is-active' : '' }}" data-act="absent" onclick="markManualStudent({{ $row['person_id'] }}, 'absent')">{{ __('scanner.subject.statuses.absent') }}</button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="px-4 py-10 text-center text-sm" style="color: var(--muted);">
                                                {{ __('scanner.subject.empty_students') }}
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </main>

    <script>
        const schoolTimezone = @json($schoolTz);
        const tzShortLabel = @json($tzShort);
        const subjectI18n = @json($subjectI18n);

        // Live Clock in School Timezone
        (function initClock() {
            const clockEl = document.getElementById('live-clock');
            if (!clockEl) return;

            const fmt = new Intl.DateTimeFormat(subjectI18n.js.date_locale || 'id-ID', {
                timeZone: schoolTimezone,
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false,
            });

            const tick = () => {
                clockEl.textContent = fmt.format(new Date()).replace(/\./g, ':');
            };
            tick();
            setInterval(tick, 1000);
        })();

        // Mute state persistence
        let isMuted = localStorage.getItem('classroom_scan_muted') === '1';
        function syncMuteIcons() {
            const on = document.getElementById('icon-sound-on');
            const off = document.getElementById('icon-sound-off');
            if (!on || !off) return;
            on.classList.toggle('hidden', isMuted);
            off.classList.toggle('hidden', !isMuted);
        }
        function toggleAudioMute() {
            isMuted = !isMuted;
            localStorage.setItem('classroom_scan_muted', isMuted ? '1' : '0');
            syncMuteIcons();
        }
        syncMuteIcons();
    </script>

    @if($activeSession && $isSessionOpen)
        <script>
            const sessionId = {{ $activeSession->id }};
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const tapUrl = "{{ route('scan.subject.tap', $subject->unique_code) }}";
            const markManualUrl = "{{ route('scan.subject.mark-manual', $subject->unique_code) }}";
            let activeRosterFilter = 'all';

            const STATUS_META = {
                present: { label: subjectI18n.statuses.present, cls: 'badge-present' },
                late: { label: subjectI18n.statuses.late, cls: 'badge-late' },
                sick: { label: subjectI18n.statuses.sick, cls: 'badge-sick' },
                excused: { label: subjectI18n.statuses.excused, cls: 'badge-excused' },
                absent: { label: subjectI18n.statuses.absent, cls: 'badge-absent' },
                unmarked: { label: subjectI18n.statuses.unmarked, cls: 'badge-unmarked' },
                error: { label: subjectI18n.statuses.error, cls: 'badge-absent' },
            };

            let audioCtx = null;
            function playSound(type) {
                if (isMuted) return;
                try {
                    if (!audioCtx) {
                        audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                    }
                    const osc = audioCtx.createOscillator();
                    const gain = audioCtx.createGain();
                    osc.connect(gain);
                    gain.connect(audioCtx.destination);

                    if (type === 'success') {
                        osc.frequency.setValueAtTime(587.33, audioCtx.currentTime);
                        osc.frequency.setValueAtTime(880, audioCtx.currentTime + 0.1);
                        gain.gain.setValueAtTime(0.25, audioCtx.currentTime);
                        gain.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.3);
                        osc.start();
                        osc.stop(audioCtx.currentTime + 0.3);
                    } else if (type === 'late') {
                        osc.frequency.setValueAtTime(440, audioCtx.currentTime);
                        osc.frequency.setValueAtTime(349.23, audioCtx.currentTime + 0.14);
                        gain.gain.setValueAtTime(0.25, audioCtx.currentTime);
                        gain.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.35);
                        osc.start();
                        osc.stop(audioCtx.currentTime + 0.35);
                    } else {
                        osc.type = 'sawtooth';
                        osc.frequency.setValueAtTime(160, audioCtx.currentTime);
                        gain.gain.setValueAtTime(0.3, audioCtx.currentTime);
                        gain.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.25);
                        osc.start();
                        osc.stop(audioCtx.currentTime + 0.25);
                    }
                } catch (e) {
                    // AudioContext requires user gesture in some browsers
                }
            }

            function renderResultCard(payload) {
                const idle = document.getElementById('result-idle');
                const active = document.getElementById('result-active');
                const avatar = document.getElementById('result-avatar');
                const badge = document.getElementById('result-badge');
                const timeEl = document.getElementById('result-time');
                const nameEl = document.getElementById('result-name');
                const nisEl = document.getElementById('result-nis');
                const msgEl = document.getElementById('result-message');

                if (!idle || !active) return;

                idle.classList.add('hidden');
                active.classList.remove('hidden');

                const meta = STATUS_META[payload.status] || STATUS_META.error;
                const displayName = payload.name || subjectI18n.js.unknown_card;
                const initials = displayName
                    .split(/\s+/)
                    .filter(Boolean)
                    .slice(0, 2)
                    .map((p) => p[0].toUpperCase())
                    .join('') || '!';

                avatar.textContent = initials;
                badge.className = `cs-badge ${meta.cls}`;
                badge.textContent = meta.label;
                timeEl.textContent = payload.time ? `${payload.time} ${tzShortLabel}` : '';
                nameEl.textContent = displayName;
                nisEl.textContent = payload.nis ? `${subjectI18n.js.nis_prefix} ${payload.nis}` : subjectI18n.js.id_not_found;
                msgEl.textContent = payload.message || '';
            }

            function getCurrentSchoolTimeHm() {
                return new Intl.DateTimeFormat('en-GB', {
                    timeZone: schoolTimezone,
                    hour: '2-digit',
                    minute: '2-digit',
                    hour12: false,
                }).format(new Date());
            }

            async function handleTapSubmit(e) {
                e.preventDefault();
                const input = document.getElementById('card-input');
                const val = input.value.trim();
                if (!val) return;

                input.value = '';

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
                            card_uid: val,
                        }),
                    });

                    const data = await res.json();

                    if (!res.ok || !data.success) {
                        playSound('error');
                        renderResultCard({
                            status: 'error',
                            name: data.person?.name || val,
                            nis: data.person?.class ? `${subjectI18n.js.class_prefix} ${data.person.class}` : null,
                            time: getCurrentSchoolTimeHm(),
                            message: data.message || subjectI18n.js.tap_failed,
                        });
                        return;
                    }

                    const person = data.person;
                    playSound(data.status === 'late' ? 'late' : 'success');

                    renderResultCard({
                        status: data.status,
                        name: person.name,
                        nis: person.identifier_number,
                        time: person.time,
                        message: data.message,
                    });

                    updateStudentRow(person.id, data.status, person.time, person.is_substitute, person.substitute_teacher);
                } catch (err) {
                    playSound('error');
                    renderResultCard({
                        status: 'error',
                        name: subjectI18n.js.network_error_title,
                        nis: null,
                        time: getCurrentSchoolTimeHm(),
                        message: subjectI18n.js.network_error_body,
                    });
                } finally {
                    input.focus();
                }
            }

            function updateStudentRow(personId, status, timeStr, isSub, subName) {
                const row = document.getElementById(`student-row-${personId}`);
                const statusCol = document.getElementById(`status-col-${personId}`);
                const timeCol = document.getElementById(`time-${personId}`);
                const remarksCol = document.getElementById(`remarks-${personId}`);
                const actionsWrap = document.querySelector(`[data-actions-for="${personId}"]`);

                if (row) {
                    row.dataset.status = status;
                }
                if (timeCol && timeStr) {
                    timeCol.textContent = timeStr;
                }
                if (statusCol) {
                    const meta = STATUS_META[status] || STATUS_META.unmarked;
                    statusCol.innerHTML = `<span class="cs-badge ${meta.cls}">${meta.label}</span>`;
                }
                if (remarksCol && isSub) {
                    remarksCol.innerHTML = `<span class="font-sans font-bold text-amber-500">&bull; ${subjectI18n.js.substitute_prefix} ${subName || ''}</span>`;
                }
                if (actionsWrap) {
                    actionsWrap.querySelectorAll('.cs-act-btn').forEach((btn) => {
                        btn.classList.toggle('is-active', btn.dataset.act === status);
                    });
                }

                recalculateStats();
                filterRoster();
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
                            status: status,
                        }),
                    });

                    const data = await res.json();
                    if (res.ok && data.success) {
                        playSound(status === 'late' ? 'late' : 'success');
                        const timeStr = getCurrentSchoolTimeHm();
                        const row = document.getElementById(`student-row-${personId}`);
                        updateStudentRow(personId, status, timeStr, false, null);

                        if (row) {
                            renderResultCard({
                                status: status,
                                name: row.dataset.name,
                                nis: row.dataset.nis,
                                time: timeStr,
                                message: `${subjectI18n.js.manual_saved_prefix} (${(STATUS_META[status] || {}).label || status}).`,
                            });
                        }
                    } else {
                        playSound('error');
                        renderResultCard({
                            status: 'error',
                            name: subjectI18n.js.manual_failed_title,
                            nis: null,
                            time: getCurrentSchoolTimeHm(),
                            message: data.message || subjectI18n.js.manual_failed_body,
                        });
                    }
                } catch (e) {
                    playSound('error');
                }
            }

            function recalculateStats() {
                const rows = document.querySelectorAll('#roster-tbody tr[data-status]');
                const counts = { present: 0, late: 0, sick: 0, excused: 0, absent: 0, unmarked: 0 };

                rows.forEach((r) => {
                    const st = r.dataset.status || 'unmarked';
                    if (counts[st] !== undefined) {
                        counts[st]++;
                    } else {
                        counts.unmarked++;
                    }
                });

                const total = rows.length;
                const done = counts.present + counts.late + counts.sick + counts.excused + counts.absent;
                const pct = total > 0 ? Math.round((done / total) * 100) : 0;

                document.getElementById('stat-total').textContent = total;
                document.getElementById('stat-present').textContent = counts.present;
                document.getElementById('stat-late').textContent = counts.late;
                document.getElementById('stat-excused').textContent = counts.sick + counts.excused;
                document.getElementById('stat-absent').textContent = counts.absent;
                document.getElementById('stat-unmarked').textContent = counts.unmarked;

                const progLabel = document.getElementById('progress-label');
                const progBar = document.getElementById('progress-bar');
                if (progLabel) progLabel.textContent = `${done} / ${total} (${pct}%)`;
                if (progBar) progBar.style.width = `${pct}%`;
            }

            function setRosterFilter(filter, btnEl) {
                activeRosterFilter = filter;
                document.querySelectorAll('.cs-chip').forEach((c) => c.classList.remove('is-active'));
                if (btnEl) btnEl.classList.add('is-active');
                filterRoster();
            }

            function filterRoster() {
                const query = (document.getElementById('roster-search')?.value || '').trim().toLowerCase();
                const rows = document.querySelectorAll('#roster-tbody tr[data-status]');

                rows.forEach((r) => {
                    const st = r.dataset.status || 'unmarked';
                    const hay = r.dataset.search || '';
                    const matchesSearch = !query || hay.includes(query);
                    let matchesFilter = true;

                    if (activeRosterFilter === 'other') {
                        matchesFilter = st === 'sick' || st === 'excused' || st === 'absent';
                    } else if (activeRosterFilter !== 'all') {
                        matchesFilter = st === activeRosterFilter;
                    }

                    r.classList.toggle('hidden', !(matchesSearch && matchesFilter));
                });
            }

            // Keep RFID input focused when clicking non-interactive areas
            window.addEventListener('click', (e) => {
                const target = e.target;
                if (target && !target.closest('button, select, input, a, form')) {
                    document.getElementById('card-input')?.focus();
                }
            });
        </script>
    @endif
</body>
</html>
