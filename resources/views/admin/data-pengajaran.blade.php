@extends('layouts.app')

@section('title', 'Data Pengajaran - Jurnal Mengajar Guru')

@section('content')

<div class="pengajaran-heading-row">
    <div>
        <h1>Data Pengajaran</h1>
        <p class="subtitle">Hubungkan Guru, Kelas, dan Mata Pelajaran</p>
    </div>
    <a href="{{ route('admin.pengajaran.create') }}" class="add-pengajaran-button" style="text-decoration: none;">
        <span aria-hidden="true">＋</span> Tambah Data
    </a>
</div>

@if(session('success'))
<div
    style="background:#dcfce7;color:#166534;padding:12px 16px;border-radius:8px;margin-bottom:20px;border:1px solid #bbf7d0;">
    {{ session('success') }}
</div>
@endif
@if(session('error'))
<div
    style="background:#fee2e2;color:#991b1b;padding:12px 16px;border-radius:8px;margin-bottom:20px;border:1px solid #fecaca;">
    {{ session('error') }}
</div>
@endif

@php
    // Data asli tetap dipakai untuk membentuk pilihan filter.
    $jadwalAsli = collect($jadwal ?? []);

    $semesterOptions = $jadwalAsli
        ->filter(fn ($item) => $item->coverJurnal)
        ->map(fn ($item) => [
            'value' => $item->coverJurnal->tahun_ajaran . '|' . $item->coverJurnal->semester,
            'label' => $item->coverJurnal->tahun_ajaran . ' - ' . $item->coverJurnal->semester,
        ])
        ->unique('value')
        ->values();

    $guruOptions = $jadwalAsli
        ->filter(fn ($item) => $item->guru && $item->guru->user)
        ->map(fn ($item) => [
            'value' => $item->guru->id,
            'label' => $item->guru->user->name,
        ])
        ->unique('value')
        ->sortBy('label')
        ->values();

    $filterSemester = request('semester', '');
    $filterGuru = request('guru', '');

    $jadwalTampil = $jadwalAsli
        ->filter(function ($item) use ($filterSemester, $filterGuru) {
            $semesterItem = $item->coverJurnal
                ? $item->coverJurnal->tahun_ajaran . '|' . $item->coverJurnal->semester
                : '';

            $guruItem = $item->guru ? (string) $item->guru->id : '';

            if ($filterSemester !== '' && $semesterItem !== $filterSemester) {
                return false;
            }

            if ($filterGuru !== '' && $guruItem !== (string) $filterGuru) {
                return false;
            }

            return true;
        })
        ->values();
@endphp

{{-- Filter Data Pengajaran: mengikuti layout filter Rekapitulasi Absensi --}}
<form action="{{ url()->current() }}" method="GET" class="rekap-filter pengajaran-filter">
    <div class="filter-field">
        <label for="filter-semester">Semester</label>
        <select id="filter-semester" name="semester">
            <option value="">Semua Semester</option>
            @foreach($semesterOptions as $semesterOption)
                <option value="{{ $semesterOption['value'] }}" {{ $filterSemester === $semesterOption['value'] ? 'selected' : '' }}>
                    {{ $semesterOption['label'] }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="filter-field">
        <label for="filter-guru">Guru</label>
        <select id="filter-guru" name="guru">
            <option value="">Semua Guru</option>
            @foreach($guruOptions as $guruOption)
                <option value="{{ $guruOption['value'] }}" {{ (string) $filterGuru === (string) $guruOption['value'] ? 'selected' : '' }}>
                    {{ $guruOption['label'] }}
                </option>
            @endforeach
        </select>
    </div>

    <button type="submit" class="bahan-filter-button">
        <i class="bi bi-search"></i> Tampilkan
    </button>
</form>

<div class="pengajaran-table-card">
    <div class="pengajaran-table-wrap">
        <table class="pengajaran-table">
            <thead>
                <tr>
                    <th>Semester</th>
                    <th>Guru</th>
                    <th>Kelas</th>
                    <th>Mata Pelajaran</th>
                    <th>Hari</th>
                    <th>Jam Pelajaran</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($jadwalTampil as $j)
                <tr>
                    <td style="font-weight:600; color:#0A4C2E;">
                        @if($j->coverJurnal)
                        {{ $j->coverJurnal->tahun_ajaran }} - {{ $j->coverJurnal->semester }}
                        @else
                        <span style="color:red; font-size:9px;">Belum diatur</span>
                        @endif
                    </td>
                    <td>{{ $j->guru->user->name ?? '-' }}</td>
                    <td>{{ $j->kelas->nama_kelas ?? '-' }}</td>
                    <td>{{ $j->mataPelajaran->nama_mata_pelajaran ?? '-' }}</td>
                    <td>{{ ucfirst($j->hari) }}</td>
                    <td>
                        Jam ke-{{ $j->jam_mulai_ke }}@if($j->jam_selesai_ke != $j->jam_mulai_ke) s/d
                        {{ $j->jam_selesai_ke }}@endif
                    </td>
                    <td>
                        <div class="pengajaran-actions">
                            <a href="{{ route('admin.pengajaran.edit', $j->id) }}" class="table-action edit"
                                title="Edit data">
                                <i class="bi bi-pencil-fill"></i>
                            </a>

                            {{-- Hapus Jadwal Pengajaran --}}
                            <form action="{{ route('admin.pengajaran.destroy', $j->id) }}" method="POST"
                                class="delete-form" style="display:inline; margin:0; padding:0;">
                                @csrf
                                @method('DELETE')

                                <button type="button" class="table-action delete" title="Hapus data"
                                    onclick="showDeleteModal(this)">
                                    <i class="bi bi-trash3"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="text-align:center; padding:40px; color:#888;">Belum ada data pengajaran.
                        Silakan tambah baru.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pengajaran-table-footer">
        <span>Menampilkan {{ $jadwalTampil->count() }} dari {{ $jadwalAsli->count() }} data pengajaran</span>
    </div>
</div>

{{-- POPUP KONFIRMASI HAPUS PENGAJARAN --}}
<div class="delete-modal-overlay" id="deleteModal" style="display: none;">
    <div class="delete-modal">
        <div class="delete-modal-header"></div>

        <div class="delete-modal-content">
            <div class="delete-icon">
                <i class="bi bi-trash"></i>
            </div>

            <h3>Hapus Jadwal?</h3>
            <p>Apakah kamu yakin ingin menghapus jadwal pengajaran ini?</p>

            <div class="delete-modal-actions">
                <button type="button" class="delete-cancel-button" onclick="closeDeleteModal()">
                    Batal
                </button>

                <button type="button" class="delete-confirm-button" onclick="confirmDelete()">
                    Hapus
                </button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('styles')
<style>
    /* Filter dengan konsep dan tampilan yang sama seperti Rekapitulasi Absensi */
    .pengajaran-filter {
        display: grid;
        grid-template-columns: 1fr 1fr auto;
        align-items: end;
        gap: 12px;
        margin-bottom: 16px;
        padding: 12px;
        background: #fff;
        border: 1px solid #e0e7e4;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(27, 55, 43, 0.05);
    }

    .pengajaran-filter .filter-field {
        display: flex;
        flex-direction: column;
        min-width: 0;
        gap: 5px;
    }

    .pengajaran-filter .filter-field label {
        color: #40534b;
        font-size: 11px;
        font-weight: 600;
    }

    .pengajaran-filter .filter-field select {
        width: 100%;
        min-width: 0;
        height: 34px;
        padding: 0 9px;
        color: #46574f;
        background: #fff;
        border: 1px solid #dce4e0;
        border-radius: 5px;
        font: inherit;
        font-size: 11px;
        outline: none;
    }

    .pengajaran-filter .filter-field select:focus {
        border-color: #24734e;
        box-shadow: 0 0 0 2px rgba(36, 115, 78, 0.1);
    }

    .pengajaran-filter .bahan-filter-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        min-width: 95px;
        height: 34px;
        padding: 0 13px;
        color: #fff;
        background: #145b3c;
        border: none;
        border-radius: 5px;
        font: inherit;
        font-size: 11px;
        font-weight: 600;
        cursor: pointer;
    }

    .pengajaran-filter .bahan-filter-button:hover {
        background: #10482f;
    }

    @media (max-width: 900px) {
        .pengajaran-filter {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .pengajaran-filter .bahan-filter-button {
            grid-column: 1 / -1;
            justify-self: start;
        }
    }

    @media (max-width: 520px) {
        .pengajaran-filter {
            grid-template-columns: 1fr;
        }

        .pengajaran-filter .bahan-filter-button {
            grid-column: auto;
            width: 100%;
        }
    }

    /* ====== CSS khusus halaman Data Pengajaran ====== */

    /* HEADER - MENGIKUTI STANDAR DATA COVER */
    .pengajaran-heading-row {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 15px;
        margin-bottom: 18px;
    }

    .pengajaran-heading-row h1 {
        margin: 0 0 5px;
        font-size: 26px;
        font-weight: 650;
        color: #111111;
    }

    .pengajaran-heading-row .subtitle {
        margin: 0;
        font-size: 12px;
        color: #555555;
    }

    .add-pengajaran-button {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 8px 12px;
        border: 0;
        border-radius: 5px;
        background: #39765f;
        color: #FFFFFF;
        text-decoration: none;
        font-family: inherit;
        font-size: 12px;
        font-weight: 500;
        white-space: nowrap;
        cursor: pointer;
        transition: background .15s ease;
    }

    .add-pengajaran-button:hover {
        background: #285b46;
        color: #FFFFFF;
    }


    .pengajaran-table-card {
        width: 100%;
        padding: 10px 12px 16px;
        border: 1px solid #E1ECE6;
        border-radius: 8px;
        background: #FFFFFF;
    }

    .pengajaran-table-wrap {
        width: 100%;
        overflow-x: auto;
    }

    .pengajaran-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
        color: #173D2B;
        font-size: 10px;
        white-space: normal;
    }

    .pengajaran-table thead {
        background: #E8F6F0;
    }

    .pengajaran-table th {
        padding: 10px 8px;
        color: #0A4C2E;
        text-align: left;
        font-size: 9px;
        font-weight: 700;
    }

    .pengajaran-table th:last-child {
        text-align: center;
    }

    .pengajaran-table td {
        padding: 10px 8px;
        border-bottom: 1px solid #E8EFEB;
        vertical-align: middle;
        overflow-wrap: anywhere;
    }

    .pengajaran-table tbody tr:nth-child(even) {
        background: #FAFCFB;
    }

    /* Lebar kolom */
    .pengajaran-table th:nth-child(1),
    .pengajaran-table td:nth-child(1) {
        width: 20%;
    }

    .pengajaran-table th:nth-child(2),
    .pengajaran-table td:nth-child(2) {
        width: 12%;
    }

    .pengajaran-table th:nth-child(3),
    .pengajaran-table td:nth-child(3) {
        width: 17%;
    }

    .pengajaran-table th:nth-child(4),
    .pengajaran-table td:nth-child(4) {
        width: 10%;
    }

    .pengajaran-table th:nth-child(5),
    .pengajaran-table td:nth-child(5) {
        width: 18%;
    }

    .pengajaran-table th:nth-child(6),
    .pengajaran-table td:nth-child(6) {
        width: 10%;
        text-align: center;
    }

    .pengajaran-actions {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 8px;
    }

    .table-action {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 31px;
        height: 31px;
        padding: 0;
        border: 1px solid;
        border-radius: 7px;
        background: #fff;
        font-size: 15px;
        line-height: 1;
        cursor: pointer;
        transition: background .15s ease;
    }

    .table-action.edit {
        border-color: #aebfb5;
        color: #39765f;
    }

    .table-action.delete {
        border-color: #ff7777;
        color: #ff3333;
    }

    .table-action:hover {
        background: #f4f8f5;
    }

    .pengajaran-table-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-top: 16px;
        color: #40574F;
        font-size: 10px;
    }

    /* POPUP KONFIRMASI HAPUS */
    .delete-modal-overlay {
        position: fixed;
        inset: 0;
        z-index: 9999;
        display: flex;
        justify-content: center;
        align-items: center;
        background: rgba(0, 0, 0, 0.25);
    }

    .delete-modal {
        width: 90%;
        max-width: 470px;
        background: #fff;
        border-radius: 22px;
        overflow: hidden;
        box-shadow: 0 8px 30px rgba(0, 0, 0, 0.15);
        animation: modalAppear 0.25s ease;
    }

    .delete-modal-header {
        height: 30px;
        background: #FF0000;
    }

    .delete-modal-content {
        padding: 10px 20px 20px;
        text-align: center;
    }

    .delete-icon {
        font-size: 65px;
        color: #FF0000;
        margin-bottom: 8px;
    }

    .delete-modal-content h3 {
        color: #FF0000;
        font-size: 27px;
        font-weight: bold;
        margin: 0 0 10px;
    }

    .delete-modal-content p {
        color: #666;
        margin-bottom: 20px;
    }

    .delete-modal-actions {
        display: flex;
        justify-content: center;
        gap: 12px;
    }

    .delete-cancel-button,
    .delete-confirm-button {
        width: 120px;
        height: 48px;
        border: none;
        border-radius: 16px;
        font-size: 17px;
        font-weight: bold;
        cursor: pointer;
        transition: background 0.2s;
    }

    .delete-cancel-button {
        background: #eee;
        color: #555;
    }

    .delete-cancel-button:hover {
        background: #ddd;
    }

    .delete-confirm-button {
        background: #FF0000;
        color: #fff;
    }

    .delete-confirm-button:hover {
        background: #cc0000;
    }

    @keyframes modalAppear {
        from {
            transform: scale(0.92);
            opacity: 0;
        }

        to {
            transform: scale(1);
            opacity: 1;
        }
    }


    @media (max-width: 700px) {
        .pengajaran-heading-row {
            align-items: flex-start;
            flex-direction: row;
            justify-content: space-between;
            gap: 10px;
        }

        .pengajaran-heading-row>div {
            min-width: 0;
        }

        .pengajaran-heading-row h1 {
            font-size: 22px;
        }

        .add-pengajaran-button {
            flex-shrink: 0;
        }

        .pengajaran-table-card {
            padding: 8px;
        }

        .pengajaran-table {
            min-width: 650px;
        }

        .pengajaran-table-footer {
            align-items: flex-start;
            flex-direction: column;
        }
    }
</style>
@endpush

@push('scripts')
<script>
    let selectedDeleteForm = null;

    function showDeleteModal(button) {
        selectedDeleteForm = button.closest('form');
        document.getElementById('deleteModal').style.display = 'flex';
    }

    function closeDeleteModal() {
        document.getElementById('deleteModal').style.display = 'none';
        selectedDeleteForm = null;
    }

    function confirmDelete() {
        if (selectedDeleteForm) {
            selectedDeleteForm.submit();
        }
    }

    document.getElementById('deleteModal').addEventListener('click', function(event) {
        if (event.target === this) {
            closeDeleteModal();
        }
    });
</script>
@endpush