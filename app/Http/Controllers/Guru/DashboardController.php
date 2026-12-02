<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\Journal;
use App\Models\CoverJurnal; // Tetap dipanggil untuk jaga-jaga
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $guru = Guru::where('user_id', $user->id)->first();
        if (!$guru) return redirect('/')->with('error', 'Data guru tidak ditemukan.');

        $hariIni = Carbon::now();
        $tanggalHariIni = $hariIni->format('Y-m-d');
        $namaHari = strtolower($hariIni->locale('id')->translatedFormat('l'));

        // ============================================================
        // 1. JADWAL & JURNAL HARI INI
        // ============================================================
        // 🔧 Ambil jadwal hari ini BESERTA data Cover Jurnal-nya
        $jadwalHariIni = Jadwal::with(['kelas', 'mataPelajaran', 'coverJurnal'])
            ->where('guru_id', $guru->id)
            ->where('hari', $namaHari)
            ->orderBy('jam_mulai_ke')
            ->get();

        $jurnalHariIni = Journal::where('guru_id', $guru->id)
            ->where('tanggal', $tanggalHariIni)
            ->pluck('jadwal_id')
            ->toArray();

        $totalJadwalHariIni = $jadwalHariIni->count();
        $totalJurnalHariIni = count($jurnalHariIni);

        // ============================================================
        // 2. HITUNG TARGET DINAMIS (Berdasarkan Cover di Jadwal Hari Ini)
        // ============================================================
        $totalTargetSampaiHariIni = 0;
        $totalJurnalSampaiHariIni = 0;

        // Ambil Cover Jurnal pertama yang ditemukan dari jadwal hari ini (sebagai acuan semester)
        $jadwalPertama = $jadwalHariIni->first();
        $coverAktif = $jadwalPertama ? $jadwalPertama->coverJurnal : null;

        if ($coverAktif) {
            $coverAktifId = $coverAktif->id;

            $mulai = Carbon::parse($coverAktif->tanggal_mulai)->startOfDay();
            $batasAkhir = $hariIni->copy()->endOfDay();

            $selesaiCover = Carbon::parse($coverAktif->tanggal_selesai)->endOfDay();
            if ($batasAkhir->gt($selesaiCover)) {
                $batasAkhir = $selesaiCover;
            }

            // Hanya hitung jadwal yang terikat dengan Cover Aktif ini
            $semuaJadwalGuru = Jadwal::where('guru_id', $guru->id)
                ->where('cover_jurnal_id', $coverAktifId)
                ->get();

            foreach ($semuaJadwalGuru as $jadwal) {
                $hariJadwal = strtolower($jadwal->hari);
                
                // Carbon dayOfWeek: 1=Senin, 2=Selasa, 3=Rabu...
                $indexHari = [
                    'senin' => 1, 'selasa' => 2, 'rabu' => 3,
                    'kamis' => 4, 'jumat' => 5, 'sabtu' => 6
                ][$hariJadwal] ?? null;

                if ($indexHari === null) continue;

                // Looping hitung jumlah hari dari mulai semester s/d hari ini
                $jumlahMinggu = 0;
                $current = $mulai->copy();
                
                while ($current->lte($batasAkhir)) {
                    if ($current->dayOfWeek === $indexHari) {
                        $jumlahMinggu++;
                    }
                    $current->addDay();
                }
                
                $totalTargetSampaiHariIni += $jumlahMinggu;
            }

            // Hitung jurnal yang SUDAH diisi
            $totalJurnalSampaiHariIni = Journal::where('guru_id', $guru->id)
                ->where('cover_jurnal_id', $coverAktifId)
                ->where('tanggal', '<=', $tanggalHariIni)
                ->count();
        }

        // ============================================================
        // 3. PENGINGAT — Berdasarkan Cover Jurnal
        // ============================================================
        $pengingat = collect();

        if ($coverAktif) {
            $mulaiSemester = Carbon::parse($coverAktif->tanggal_mulai)->startOfDay();
            $kemarin = $hariIni->copy()->subDay()->endOfDay();
            $batasAkhir = $kemarin;

            $selesaiCover = Carbon::parse($coverAktif->tanggal_selesai)->endOfDay();
            if ($batasAkhir->gt($selesaiCover)) {
                $batasAkhir = $selesaiCover;
            }

            if ($mulaiSemester->lte($batasAkhir)) {
                $semuaJadwalGuru = Jadwal::with(['kelas', 'mataPelajaran'])
                    ->where('guru_id', $guru->id)
                    ->where('cover_jurnal_id', $coverAktifId)
                    ->get();

                foreach ($semuaJadwalGuru as $jadwal) {
                    $indexHari = [
                        'senin' => 1, 'selasa' => 2, 'rabu' => 3,
                        'kamis' => 4, 'jumat' => 5, 'sabtu' => 6,
                    ][strtolower($jadwal->hari)] ?? null;

                    if (!$indexHari) continue;

                    $current = $mulaiSemester->copy();
                    while ($current->lte($batasAkhir)) {
                        if ($current->dayOfWeek === $indexHari) {
                            $sudahIsi = Journal::where('guru_id', $guru->id)
                                ->where('jadwal_id', $jadwal->id)
                                ->where('tanggal', $current->format('Y-m-d'))
                                ->exists();

                            if (!$sudahIsi) {
                                $pengingat->push((object) [
                                    'jadwal_id' => $jadwal->id,
                                    'tanggal' => $current->format('Y-m-d'),
                                    'kelas' => $jadwal->kelas->nama_kelas ?? '-',
                                    'mapel' => $jadwal->mataPelajaran->nama_mata_pelajaran ?? '-',
                                    'jam_mulai_ke' => $jadwal->jam_mulai_ke,
                                    'jam_selesai_ke' => $jadwal->jam_selesai_ke,
                                ]);
                            }
                        }
                        $current->addDay();
                    }
                }

                $pengingat = $pengingat->sortBy('tanggal')->values();
            }
        }

        return view('guru.dashboard', compact(
            'guru',
            'jadwalHariIni',
            'jurnalHariIni',
            'totalJadwalHariIni',
            'totalJurnalHariIni',
            'totalJurnalSampaiHariIni',
            'totalTargetSampaiHariIni',
            'pengingat'
        ));
    }
}