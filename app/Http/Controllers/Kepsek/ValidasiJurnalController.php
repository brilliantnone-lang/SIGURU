<?php

namespace App\Http\Controllers\Kepsek;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\CoverJurnal;
use App\Models\Guru;
use App\Models\Jadwal;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ValidasiJurnalController extends Controller
{
    public function index()
    {
        $covers = CoverJurnal::orderBy('tahun_ajaran', 'desc')
            ->orderBy('semester', 'asc')
            ->get();

        $hariIni = Carbon::now()->format('Y-m-d');

        foreach ($covers as $cover) {
            // 🔧 CEK STATUS BERJALAN DARI TANGGAL COVER JURNAL
            if ($cover->tanggal_selesai && $hariIni > $cover->tanggal_selesai) {
                $cover->status_berjalan = false; // Selesai
            } else {
                $cover->status_berjalan = true; // Sedang Berjalan
            }
        }

        return view('kepsek.validasi-jurnal', compact('covers'));
    }

    public function show($id)
    {
        $cover = CoverJurnal::findOrFail($id);
        
        $hariIni = Carbon::now()->format('Y-m-d');
        $isSelesai = false;

        // 🔧 CEK STATUS SELESAI DARI TANGGAL COVER JURNAL
        if ($cover->tanggal_selesai && $hariIni > $cover->tanggal_selesai) {
            $isSelesai = true;
        }

        // Ambil guru yang punya jadwal di Cover ini
        $gurus = Guru::with('user', 'mataPelajaran')
            ->whereHas('jadwal', function ($q) use ($id) {
                $q->where('cover_jurnal_id', $id);
            })
            ->get();

        foreach ($gurus as $guru) {
            $jurnals = Journal::where('cover_jurnal_id', $id)
                ->where('guru_id', $guru->id)
                ->get();

            $guru->jumlah_jurnal = $jurnals->count();

            if ($jurnals->isEmpty()) {
                $guru->status_keseluruhan = 'kosong';
            } elseif ($jurnals->every(fn($j) => $j->status_validasi === 'valid')) {
                $guru->status_keseluruhan = 'valid';
            } elseif ($jurnals->contains(fn($j) => $j->status_validasi === 'menunggu_revisi')) {
                $guru->status_keseluruhan = 'menunggu_revisi';
            } elseif ($jurnals->contains(fn($j) => $j->status_validasi === 'sudah_revisi')) {
                $guru->status_keseluruhan = 'sudah_revisi';
            } else {
                $guru->status_keseluruhan = 'belum_valid';
            }
        }

        return view('kepsek.detail-validasi', compact('cover', 'gurus', 'isSelesai'));
    }

    public function jurnalGuru($cover_id, $guru_id)
    {
        $cover = CoverJurnal::findOrFail($cover_id);
        $guru = Guru::with('user', 'mataPelajaran')->findOrFail($guru_id);

        $hariIni = Carbon::now()->format('Y-m-d');
        $isSelesai = false;

        // 🔧 CEK STATUS SELESAI DARI TANGGAL COVER JURNAL
        if ($cover->tanggal_selesai && $hariIni > $cover->tanggal_selesai) {
            $isSelesai = true;
        }

        $jurnals = Journal::with(['kelas', 'jadwal.mataPelajaran'])
            ->where('cover_jurnal_id', $cover_id)
            ->where('guru_id', $guru_id)
            ->orderBy('tanggal', 'asc')
            ->get();

        $cek = $this->cekKelengkapanJurnal($cover, $guru);
        $isLengkap = $cek['lengkap'];
        $target = $cek['target'];
        $terisi = $cek['terisi'];

        $statusUtama = 'belum_valid';
        if ($jurnals->isNotEmpty()) {
            if ($jurnals->every(fn($j) => $j->status_validasi === 'valid')) {
                $statusUtama = 'valid';
            } elseif ($jurnals->contains(fn($j) => $j->status_validasi === 'menunggu_revisi')) {
                $statusUtama = 'menunggu_revisi';
            } elseif ($jurnals->contains(fn($j) => $j->status_validasi === 'sudah_revisi')) {
                $statusUtama = 'sudah_revisi';
            }
        }

        return view('kepsek.jurnal-guru', compact(
            'cover',
            'guru',
            'jurnals',
            'isSelesai',
            'isLengkap',
            'target',
            'terisi',
            'statusUtama'
        ));
    }

    public function validasiGuru(Request $request, $cover_id, $guru_id)
    {
        // 🔧 PERBAIKAN: Gunakan $cover_id bukan $id
        $cover = CoverJurnal::findOrFail($cover_id);
        $hariIni = Carbon::now()->format('Y-m-d');

        // Cegah validasi jika semester belum selesai
        if (!$cover->tanggal_selesai || $hariIni <= $cover->tanggal_selesai) {
            return redirect()->back()->with('error', 'Semester ini masih berjalan. Validasi hanya bisa dilakukan setelah tanggal selesai cover jurnal.');
        }

        $guru = Guru::findOrFail($guru_id);
        $cek = $this->cekKelengkapanJurnal($cover, $guru);
        
        if (!$cek['lengkap']) {
            return redirect()->back()->with('error', 'Jurnal guru ini belum lengkap. Terisi ' . $cek['terisi'] . ' dari target ' . $cek['target'] . '.');
        }

        $request->validate([
            'status_validasi' => 'required|in:valid,menunggu_revisi',
            'catatan_validasi' => 'nullable|string'
        ]);

        Journal::where('cover_jurnal_id', $cover_id)
            ->where('guru_id', $guru_id)
            ->update([
                'status_validasi' => $request->status_validasi,
                'catatan_validasi' => $request->catatan_validasi,
                'validator_id' => auth()->id(),
                'validated_at' => now(),
            ]);

        $pesan = $request->status_validasi === 'valid'
            ? 'Semua jurnal ' . $guru->user->name . ' berhasil divalidasi!'
            : 'Semua jurnal ' . $guru->user->name . ' ditandai untuk revisi.';

        return redirect()->route('kepsek.validasi-jurnal.show', $cover_id)
            ->with('success', $pesan);
    }

    public function detailJurnal($id)
    {
        $jurnal = Journal::with(['guru.user', 'guruPendamping.user', 'kelas', 'jadwal.mataPelajaran'])
            ->findOrFail($id);

        return view('kepsek.detail-jurnal', compact('jurnal'));
    }

    private function cekKelengkapanJurnal($cover, $guru)
    {
        $mulai = Carbon::parse($cover->tanggal_mulai ?? null)->startOfDay();
        $selesai = Carbon::parse($cover->tanggal_selesai ?? null)->endOfDay();

        if (!$mulai || !$selesai) {
            return ['lengkap' => false, 'target' => 0, 'terisi' => 0];
        }

        // Hanya hitung jadwal yang terikat dengan Cover ID ini!
        $semuaJadwal = Jadwal::where('guru_id', $guru->id)
            ->where('cover_jurnal_id', $cover->id)
            ->get();

        $target = 0;
        foreach ($semuaJadwal as $jadwal) {
            $indexHari = [
                'senin' => 1,
                'selasa' => 2,
                'rabu' => 3,
                'kamis' => 4,
                'jumat' => 5,
                'sabtu' => 6
            ][strtolower($jadwal->hari)] ?? 1;

            $current = $mulai->copy();
            while ($current->lte($selesai)) {
                if ($current->dayOfWeek === $indexHari) {
                    $target++;
                }
                $current->addDay();
            }
        }

        $terisi = Journal::where('guru_id', $guru->id)
            ->where('cover_jurnal_id', $cover->id)
            ->count();

        return [
            'lengkap' => $terisi >= $target,
            'target' => $target,
            'terisi' => $terisi
        ];
    }
}