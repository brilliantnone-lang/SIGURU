<?php

namespace App\Http\Controllers\Kepsek;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\ModulAjar;
use App\Models\Attendance;
use App\Models\Jadwal;
use App\Models\CoverJurnal;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $hariIni = Carbon::now();
        $tanggalHariIni = $hariIni->format('Y-m-d');

        // Mapping Hari
        $hariMap = [
            'monday' => 'senin', 'tuesday' => 'selasa', 'wednesday' => 'rabu',
            'thursday' => 'kamis', 'friday' => 'jumat', 'saturday' => 'sabtu', 'sunday' => 'minggu'
        ];
        $namaHari = $hariMap[strtolower($hariIni->format('l'))] ?? strtolower($hariIni->format('l'));

        // 🔧 1. Cari Cover Jurnal yang sedang aktif berdasarkan Jadwal Hari Ini
        $jadwalHariIni = Jadwal::where('hari', $namaHari)->first();
        $coverAktifId = $jadwalHariIni ? $jadwalHariIni->cover_jurnal_id : null;

        // 🔧 2. Statistik Dasar (Difilter berdasarkan Cover Jurnal Aktif)
        if ($coverAktifId) {
            $totalJurnal = Journal::where('cover_jurnal_id', $coverAktifId)->count();
            $jurnalHariIni = Journal::where('cover_jurnal_id', $coverAktifId)->where('tanggal', $tanggalHariIni)->count();
            $belumDivalidasi = Journal::where('cover_jurnal_id', $coverAktifId)->where('status_validasi', 'belum_valid')->count();
        } else {
            // Jika tidak ada jadwal hari ini (misal hari minggu), tampilkan 0
            $totalJurnal = 0;
            $jurnalHariIni = 0;
            $belumDivalidasi = 0;
        }
        
        $totalBahanAjar = ModulAjar::count(); // Bahan ajar mungkin tidak terikat cover, jadi biarkan total

        // 🔧 3. Ambil 10 Jurnal Terbaru (Khusus Semester Aktif)
        $jurnals = Journal::with(['guru.user', 'kelas', 'jadwal.mataPelajaran'])
                          ->when($coverAktifId, function ($query) use ($coverAktifId) {
                              return $query->where('cover_jurnal_id', $coverAktifId);
                          })
                          ->orderBy('tanggal', 'desc')
                          ->orderBy('created_at', 'desc')
                          ->take(10)
                          ->get();

        // 4. Data Grafik Absensi (4 Minggu Terakhir)
        $chartData = [];
        for ($i = 3; $i >= 0; $i--) {
            $startOfWeek = $hariIni->copy()->subWeeks($i)->startOfWeek();
            $endOfWeek = $hariIni->copy()->subWeeks($i)->endOfWeek();

            // 🔧 Filter Absensi berdasarkan Jurnal di Cover Aktif
            $absen = Attendance::join('journal', 'attendances.journal_id', '=', 'journal.id')
                               ->whereBetween('journal.tanggal', [$startOfWeek, $endOfWeek])
                               ->when($coverAktifId, function ($query) use ($coverAktifId) {
                                   return $query->where('journal.cover_jurnal_id', $coverAktifId);
                               })
                               ->select(
                                   DB::raw('SUM(CASE WHEN attendances.status_kehadiran = "hadir" THEN 1 ELSE 0 END) as hadir'),
                                   DB::raw('SUM(CASE WHEN attendances.status_kehadiran = "sakit" THEN 1 ELSE 0 END) as sakit'),
                                   DB::raw('SUM(CASE WHEN attendances.status_kehadiran = "izin" THEN 1 ELSE 0 END) as izin'),
                                   DB::raw('SUM(CASE WHEN attendances.status_kehadiran = "alpa" THEN 1 ELSE 0 END) as alpa')
                               )->first();

            $chartData[] = [
                'label' => 'Minggu ' . (4 - $i),
                'hadir' => (int) ($absen->hadir ?? 0),
                'sakit' => (int) ($absen->sakit ?? 0),
                'izin' => (int) ($absen->izin ?? 0),
                'alpa' => (int) ($absen->alpa ?? 0),
            ];
        }

        // Cari nilai maksimal dari total keseluruhan (Hadir+Sakit+Izin+Alpa) di tiap minggu
        $maxVal = 1;
        foreach ($chartData as $c) {
            $totalMingguIni = $c['hadir'] + $c['sakit'] + $c['izin'] + $c['alpa'];
            if ($totalMingguIni > $maxVal) {
                $maxVal = $totalMingguIni;
            }
        }

        return view('kepsek.dashboard', compact(
            'totalJurnal', 'totalBahanAjar', 'jurnalHariIni', 'belumDivalidasi', 
            'jurnals', 'chartData', 'maxVal'
        ));
    }
}