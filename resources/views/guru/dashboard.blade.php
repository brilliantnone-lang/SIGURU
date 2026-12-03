@extends('layouts.app')

@section('title', 'Dashboard Guru')

@section('content')
<div class="guru-dashboard">

    <div class="dashboard-header">
        <h2>Hallo, {{ $guru->user->name ?? Auth::user()->name }}!</h2>
        <p>Selamat mengajar hari ini, berikut ringkasan dari aktivitas anda hari ini</p>
        <div class="dashboard-date">
            <i class="bi bi-calendar2-week-fill"></i>
            <span>{{ now()->locale('id')->translatedFormat('l, d F Y') }}</span>
        </div>
    </div>

    {{-- BLOK PEMBERITAHUAN EVENT HARI INI --}}
    @if(isset($eventHariIni) && $eventHariIni->count() > 0)
    <div style="background:#eff9f4; border:1px solid #b9d9c8; padding:15px; border-radius:11px; margin-bottom:20px; display:flex; gap:12px; align-items:center;">
        <div style="background:#d8eee2; color:#299b6b; width:38px; height:38px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:20px;">
            <i class="bi bi-calendar-event-fill"></i>
        </div>
        <div>
            <h5 style="margin:0 0 3px; color:#0A4C2E; font-weight:700; font-size:14px;">Info Event Sekolah</h5>
            @foreach($eventHariIni as $ev)
            <div style="font-size:12px; color:#39765f;">
                Anda terlibat dalam kegiatan: <strong>{{ $ev->nama_event }}</strong>. Jadwal mengajar reguler di jam tersebut ditiadakan.
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Statistik --}}
    <div class="dashboard-stats">
        <div class="stat-card">
            <div class="stat-icon stat-green"><i class="bi bi-clock-history"></i></div>
            <div class="stat-info">
                <span class="stat-label">Jam Mengajar Hari Ini</span>
                <div class="stat-number">{{ $totalJadwalHariIni }}</div>
                <small>Sesi hari ini</small>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-blue"><i class="bi bi-journals"></i></div>
            <div class="stat-info">
                <span class="stat-label">Jurnal Terisi Hari Ini</span>
                <div class="stat-number">{{ $totalJurnalHariIni }}<span class="stat-total">/{{ $totalJadwalHariIni }}</span></div>
                <small>{{ max(0, $totalJadwalHariIni - $totalJurnalHariIni) }} jurnal menunggu untuk diisi</small>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-orange"><i class="bi bi-mortarboard-fill"></i></div>
            <div class="stat-info">
                <span class="stat-label">Total Jurnal Sampai Hari Ini</span>
                <div class="stat-number">{{ $totalJurnalSampaiHariIni }}<span class="stat-total">/{{ $totalTargetSampaiHariIni }}</span></div>
                <small>{{ max(0, $totalTargetSampaiHariIni - $totalJurnalSampaiHariIni) }} jurnal menunggu untuk diisi</small>
            </div>
        </div>
    </div>

    {{-- Jadwal Mengajar --}}
    <div class="schedule-card">
        <div class="schedule-heading">
            <div class="schedule-heading-icon"><i class="bi bi-calendar2-check"></i></div>
            <div>
                <h3>Jadwal Mengajar Hari Ini</h3>
                <p>Kelola kegiatan belajar mengajar Anda hari ini</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="schedule-table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Kelas &amp; Mata Pelajaran</th>
                        <th>Status Jurnal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($jadwalHariIni as $j)
                    @php
                    $sudahIsi = in_array($j->id, $jurnalHariIni);
                    @endphp
                    <tr>
                        <td>
                            <strong>Jam ke-{{ $j->jam_mulai_ke }} - {{ $j->jam_selesai_ke }}</strong>
                            <small>{{ $j->mataPelajaran->nama_mata_pelajaran ?? '-' }}</small>
                        </td>
                        <td>
                            <div class="subject-info">
                                <div class="subject-icon"><i class="bi bi-book-half"></i></div>
                                <div>
                                    <strong>Kelas {{ $j->kelas->nama_kelas ?? '-' }}</strong>
                                    <small>{{ $j->mataPelajaran->nama_mata_pelajaran ?? '-' }}</small>
                                </div>
                            </div>
                        </td>
                        <td>
                            @if($sudahIsi)
                            <span class="journal-status status-done"><i class="bi bi-circle-fill"></i> Sudah Diisi</span>
                            @else
                            <span class="journal-status status-pending"><i class="bi bi-circle-fill"></i> Belum Diisi</span>
                            @endif
                        </td>
                        <td>
                            @if($sudahIsi)
                            <a href="{{ route('guru.jurnal-harian') }}" class="schedule-action action-view">Lihat Jurnal <i class="bi bi-arrow-right"></i></a>
                            @else
                            <a href="{{ route('guru.tambah-jurnal', ['jadwal_id' => $j->id, 'tanggal' => now()->format('Y-m-d')]) }}"
                                class="schedule-action action-fill">
                                Isi Jurnal <i class="bi bi-arrow-right"></i>
                            </a>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" style="text-align:center; padding:30px; color:#888;">
                            @if(isset($eventHariIni) && $eventHariIni->count() > 0)
                            Tidak ada jadwal mengajar karena Anda mengikuti Event Sekolah.
                            @else
                            Tidak ada jadwal mengajar hari ini.
                            @endif
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- PENGINGAT JURNAL (SEMESTER AKTIF) --}}
    @if($pengingat->count() > 0)
    <div class="reminder-card">
        <div class="reminder-header">
            <div class="reminder-header-icon">
                <i class="bi bi-bell-fill"></i>
            </div>
            <div class="reminder-header-text">
                <h3>Pengingat Jurnal Mengajar</h3>
                <p>Anda memiliki <strong>{{ $pengingat->count() }}</strong> jurnal yang belum diisi. Yuk, lengkapi sekarang!</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="reminder-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Kelas</th>
                        <th>Jam</th>
                        <th>Mata Pelajaran</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($pengingat as $p)
                    <tr>
                        <td class="reminder-date">
                            <strong>{{ \Carbon\Carbon::parse($p->tanggal)->translatedFormat('d M Y') }}</strong>
                            <small>{{ \Carbon\Carbon::parse($p->tanggal)->translatedFormat('l') }}</small>
                        </td>
                        <td>
                            <strong>{{ $p->kelas }}</strong>
                        </td>
                        <td>
                            Jam ke-{{ $p->jam_mulai_ke }}-{{ $p->jam_selesai_ke }}
                        </td>
                        <td>{{ $p->mapel }}</td>
                        <td>
                            <a href="{{ route('guru.tambah-jurnal', ['tanggal' => $p->tanggal ?? date('Y-m-d'), 'jadwal_id' => $p->jadwal_id ?? $p->id]) }}"
                                class="reminder-fill-btn">
                                Isi Jurnal <i class="bi bi-arrow-right"></i>
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- PENGINGAT JURNAL (SEMESTER LALU) --}}
    @if(isset($pengingatLalu) && $pengingatLalu->count() > 0)
    <div class="reminder-card" style="border-color: #fca5a5; margin-top: 20px;">
        <div class="reminder-header" style="background: #fef2f2; border-bottom-color: #fca5a5;">
            <div class="reminder-header-icon" style="background: #ef4444; color: #fff;">
                <i class="bi bi-exclamation-octagon-fill"></i>
            </div>
            <div class="reminder-header-text">
                <h3 style="color: #991b1b;">Pengingat Jurnal Semester Lalu</h3>
                <p style="color: #b91c1c;">Anda memiliki <strong>{{ $pengingatLalu->count() }}</strong> jurnal terlewat dari semester sebelumnya. Mohon segera dilengkapi!</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="reminder-table">
                <thead style="background: #fef2f2;">
                    <tr>
                        <th style="color: #991b1b; border-bottom-color: #fca5a5;">Tanggal</th>
                        <th style="color: #991b1b; border-bottom-color: #fca5a5;">Semester</th>
                        <th style="color: #991b1b; border-bottom-color: #fca5a5;">Kelas</th>
                        <th style="color: #991b1b; border-bottom-color: #fca5a5;">Mata Pelajaran</th>
                        <th style="color: #991b1b; border-bottom-color: #fca5a5;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($pengingatLalu as $pl)
                    <tr>
                        <td class="reminder-date">
                            <strong style="color: #b91c1c;">{{ \Carbon\Carbon::parse($pl->tanggal)->translatedFormat('d M Y') }}</strong>
                        </td>
                        <td><span style="font-size: 10px; background: #fee2e2; color: #991b1b; padding: 3px 8px; border-radius: 4px;">{{ $pl->semester }}</span></td>
                        <td><strong>{{ $pl->kelas }}</strong></td>
                        <td>{{ $pl->mapel }}</td>
                        <td>
                            <a href="{{ route('guru.tambah-jurnal', ['tanggal' => $pl->tanggal, 'jadwal_id' => $pl->jadwal_id]) }}" class="reminder-fill-btn" style="background: #fca5a5; border-color: #ef4444; color: #7f1d1d;">
                                Isi Jurnal <i class="bi bi-arrow-right"></i>
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

</div>

<style>
    /* ============================
       PENGINGAT JURNAL (TABEL)
    ============================ */
    .reminder-card {
        background: #fff;
        border: 1px solid #ffdcac;
        border-radius: 11px;
        overflow: hidden;
        box-shadow: 0 2px 3px rgba(0, 0, 0, .15);
        margin-bottom: 17px;
    }

    .reminder-header {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 14px 22px;
        background: #fff8ef;
        border-bottom: 1px solid #ffdcac;
    }

    .reminder-header-icon {
        width: 38px;
        height: 38px;
        min-width: 38px;
        display: flex;
        justify-content: center;
        align-items: center;
        border-radius: 9px;
        background: #ffbf66;
        color: #9c5a00;
        font-size: 21px;
    }

    .reminder-header-text h3 {
        margin: 0 0 3px;
        font-size: 18px;
        font-weight: 650;
        color: #b65300;
    }

    .reminder-header-text p {
        margin: 0;
        font-size: 11px;
        color: #c88b55;
    }

    .reminder-header-text p strong {
        color: #b65300;
        font-weight: 700;
    }

    .reminder-table {
        width: 100%;
        border-collapse: collapse;
    }

    .reminder-table thead {
        background: #fff8ef;
    }

    .reminder-table th {
        padding: 8px 15px;
        color: #a0683a;
        text-align: left;
        text-transform: uppercase;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
        border-bottom: 1px solid #ffdcac;
    }

    .reminder-table td {
        padding: 10px 15px;
        border-bottom: 1px solid #ffe8cc;
        font-size: 12px;
        vertical-align: middle;
    }

    .reminder-table tbody tr:last-child td {
        border-bottom: none;
    }

    .reminder-table tbody tr:hover {
        background: #fffbf5;
    }

    .reminder-date strong {
        display: block;
        font-size: 12px;
        font-weight: 650;
        color: #b65300;
    }

    .reminder-date small {
        display: block;
        margin-top: 2px;
        font-size: 10px;
        color: #c88b55;
    }

    .reminder-fill-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 7px 12px;
        border: 1px solid #cf6e2c;
        border-radius: 7px;
        background: #f0d5c0;
        color: #b64d00;
        font-size: 11px;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
        transition: background .15s ease;
    }

    .reminder-fill-btn:hover {
        background: #e6c1a3;
        color: #8f3d00;
    }

    @media (max-width: 760px) {
        .reminder-header {
            align-items: flex-start;
            flex-wrap: wrap;
            padding: 12px 14px;
        }

        .reminder-header-text {
            flex-basis: calc(100% - 55px);
        }

        .reminder-table {
            min-width: 600px;
        }

        .reminder-table th,
        .reminder-table td {
            padding: 8px 10px;
        }
    }

    .guru-dashboard {
        width: 100%;
        color: #222;
        font-family: inherit;
    }

    .dashboard-header {
        margin-bottom: 20px;
    }

    .dashboard-header h2 {
        font-size: 30px;
        font-weight: 650;
        margin: 0 0 8px;
        color: #111;
    }

    .dashboard-header p {
        font-size: 14px;
        color: #888;
        margin: 0 0 15px;
    }

    .dashboard-date {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        min-width: 198px;
        padding: 10px 12px;
        border: 1px solid #83c9a6;
        border-radius: 11px;
        color: #888;
        font-size: 12px;
    }

    .dashboard-date i {
        font-size: 21px;
    }

    .dashboard-stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 24px;
        margin-bottom: 20px;
    }

    .stat-card {
        min-height: 105px;
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 14px 12px;
        background: #fff;
        border: 1px solid #eee;
        border-radius: 12px;
        box-shadow: 0 2px 3px rgba(0, 0, 0, .20);
    }

    .stat-icon {
        width: 38px;
        height: 38px;
        min-width: 38px;
        display: flex;
        justify-content: center;
        align-items: center;
        border-radius: 50%;
        color: #fff;
        font-size: 21px;
    }

    .stat-green {
        background: #6bc9a2;
    }

    .stat-blue {
        background: #42bee9;
    }

    .stat-orange {
        background: #f57900;
    }

    .stat-info {
        min-width: 0;
    }

    .stat-label {
        display: block;
        font-size: 13px;
        font-weight: 600;
        color: #707070;
        margin-bottom: 1px;
    }

    .stat-number {
        font-size: 39px;
        font-weight: 650;
        line-height: 1.1;
        color: #050505;
    }

    .stat-total {
        font-size: 24px;
        color: #777;
        font-weight: 500;
    }

    .stat-info small {
        display: block;
        font-size: 10px;
        color: #aaa;
        white-space: nowrap;
    }

    .schedule-card {
        background: #fff;
        border: 1px solid #b9d0c5;
        border-radius: 11px;
        overflow: hidden;
        box-shadow: 0 2px 3px rgba(0, 0, 0, .18);
        margin-bottom: 17px;
    }

    .schedule-heading {
        min-height: 70px;
        padding: 14px 22px;
        display: flex;
        align-items: center;
        gap: 17px;
    }

    .schedule-heading-icon {
        font-size: 25px;
        color: #39765f;
    }

    .schedule-heading h3 {
        margin: 0 0 4px;
        font-size: 20px;
        font-weight: 650;
        color: #111;
    }

    .schedule-heading p {
        margin: 0;
        font-size: 11px;
        color: #999;
    }

    .schedule-table {
        width: 100%;
        border-collapse: collapse;
    }

    .schedule-table thead {
        background: #e1eee8;
    }

    .schedule-table th {
        padding: 7px 15px;
        color: #858585;
        text-align: left;
        text-transform: uppercase;
        font-size: 13px;
        font-weight: 650;
        white-space: nowrap;
    }

    .schedule-table td {
        padding: 10px 15px;
        border-bottom: 1px solid #eee;
        font-size: 12px;
        vertical-align: middle;
    }

    .schedule-table tbody tr:last-child td {
        border-bottom: none;
    }

    .schedule-table td strong {
        display: block;
        font-size: 12px;
        font-weight: 650;
        color: #222;
    }

    .schedule-table td small {
        display: block;
        margin-top: 3px;
        color: #999;
        font-size: 10px;
    }

    .subject-info {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 145px;
    }

    .subject-icon {
        width: 35px;
        height: 35px;
        min-width: 35px;
        display: flex;
        justify-content: center;
        align-items: center;
        border-radius: 7px;
        background: #a7e2ca;
        color: #fff;
        font-size: 23px;
    }

    .journal-status {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-width: 127px;
        padding: 10px 12px;
        border-radius: 8px;
        font-size: 12px;
        white-space: nowrap;
    }

    .journal-status i {
        font-size: 6px;
    }

    .status-done {
        color: #277d5b;
        background: #96ebc8;
    }

    .status-pending {
        color: #985000;
        background: #ff9a45;
    }

    .schedule-action {
        display: inline-flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        width: 126px;
        padding: 9px 11px;
        border: 1px solid;
        border-radius: 7px;
        text-decoration: none;
        font-size: 12px;
        white-space: nowrap;
    }

    .action-view {
        color: #39765f;
        background: #dce6e1;
        border-color: #7da894;
    }

    .action-fill {
        color: #b64d00;
        background: #f0d5c0;
        border-color: #cf6e2c;
    }

    .schedule-action:hover,
    .reminder-action:hover {
        filter: brightness(.96);
    }

    @media (max-width: 1050px) {
        .dashboard-stats {
            gap: 12px;
        }

        .stat-card {
            gap: 8px;
            padding: 12px 9px;
        }

        .stat-label {
            font-size: 12px;
        }

        .schedule-table th,
        .schedule-table td {
            padding-left: 10px;
            padding-right: 10px;
        }
    }

    @media (max-width: 760px) {
        .dashboard-header h2 {
            font-size: 25px;
        }

        .dashboard-stats {
            grid-template-columns: 1fr;
            gap: 12px;
        }

        .stat-card {
            min-height: 90px;
            padding: 14px;
        }

        .schedule-card {
            overflow-x: auto;
        }

        .schedule-table {
            min-width: 700px;
        }
    }
</style>
@endsection