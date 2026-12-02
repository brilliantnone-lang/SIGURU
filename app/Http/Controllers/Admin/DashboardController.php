<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\Guru;
use App\Models\MataPelajaran;
use App\Models\Kelas;
use App\Models\Murid;
use App\Models\Attendance;
use App\Models\ModulAjar;
use App\Models\Jadwal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        // ============================================================
        // 1. SETUP TANGGAL & HARI (Anti Gagal)
        // ============================================================
        $hariIni = Carbon::now();
        $tanggalHariIni = $hariIni->format('Y-m-d');
        
        // 🔧 Mapping manual untuk memastikan nama hari sesuai database (huruf kecil)
        $hariMap = [
            'monday' => 'senin', 'tuesday' => 'selasa', 'wednesday' => 'rabu',
            'thursday' => 'kamis', 'friday' => 'jumat', 'saturday' => 'sabtu', 'sunday' => 'minggu'
        ];
        $namaHari = $hariMap[strtolower($hariIni->format('l'))] ?? strtolower($hariIni->format('l'));

        // ============================================================
        // 2. STATISTIK UTAMA
        // ============================================================
        $totalJurnal = Journal::count();
        $totalGuru = Guru::count();
        $totalMapel = MataPelajaran::count();
        $totalKelas = Kelas::count();
        $totalMurid = Murid::count();

        // ============================================================
        // 3. REKAP ABSENSI HARI INI
        // ============================================================
        $absenHariIni = Attendance::join('journal', 'attendances.journal_id', '=', 'journal.id')
                                  ->where('journal.tanggal', $tanggalHariIni)
                                  ->select(
                                      DB::raw('SUM(CASE WHEN attendances.status_kehadiran = "hadir" THEN 1 ELSE 0 END) as hadir'),
                                      DB::raw('SUM(CASE WHEN attendances.status_kehadiran = "sakit" THEN 1 ELSE 0 END) as sakit'),
                                      DB::raw('SUM(CASE WHEN attendances.status_kehadiran = "izin" THEN 1 ELSE 0 END) as izin'),
                                      DB::raw('SUM(CASE WHEN attendances.status_kehadiran = "alpa" THEN 1 ELSE 0 END) as alpa')
                                  )->first();

        // ============================================================
        // 4. PENGINGAT JURNAL (Guru yang punya jadwal hari ini tapi belum isi jurnal)
        // ============================================================
        // Ambil SEMUA jadwal hari ini
        $jadwalHariIni = Jadwal::with('guru.user')
                               ->where('hari', $namaHari)
                               ->get();
        
        $guruBelumIsi = collect();

        // Cek satu per satu jadwal hari ini
        foreach ($jadwalHariIni as $jadwal) {
            // Apakah di jadwal spesifik ini, di tanggal hari ini, sudah ada jurnalnya?
            $sudahIsi = Journal::where('jadwal_id', $jadwal->id)
                               ->where('tanggal', $tanggalHariIni)
                               ->exists();

            // Jika belum ada, dan nama guru belum masuk list, tambahkan ke list
            if (!$sudahIsi && $jadwal->guru && $jadwal->guru->user) {
                if (!$guruBelumIsi->contains($jadwal->guru->user->name)) {
                    $guruBelumIsi->push($jadwal->guru->user->name);
                }
            }
        }

        // ============================================================
        // 5. JURNAL TERBARU (5 data terakhir)
        // ============================================================
        $jurnalTerbaru = Journal::with(['guru.user', 'kelas', 'jadwal.mataPelajaran'])
                                ->orderBy('tanggal', 'desc')
                                ->orderBy('created_at', 'desc')
                                ->take(5)
                                ->get();

        // ============================================================
        // 6. BAHAN AJAR TERBARU (5 data terakhir)
        // ============================================================
        $bahanAjarTerbaru = ModulAjar::with(['guru.user', 'guru.mataPelajaran'])
                                     ->orderBy('created_at', 'desc')
                                     ->take(5)
                                     ->get();

        return view('admin.dashboard', compact(
            'totalJurnal', 'totalGuru', 'totalMapel', 'totalKelas', 'totalMurid',
            'absenHariIni', 'guruBelumIsi', 'jurnalTerbaru', 'bahanAjarTerbaru'
        ));
    }
}