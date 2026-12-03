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
use App\Models\EventSekolah; // 🔧 Tambah Import Event
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        // ============================================================
        // 1. SETUP TANGGAL & HARI
        // ============================================================
        $hariIni = Carbon::now();
        $tanggalHariIni = $hariIni->format('Y-m-d');
        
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
        // 4. PENGINGAT JURNAL (Dengan Filter Event Sekolah)
        // ============================================================
        $jadwalHariIni = Jadwal::with('guru.user')->where('hari', $namaHari)->get();
        $guruBelumIsi = collect();

        foreach ($jadwalHariIni as $jadwal) {
            // 🔧 Cek Event: Apakah guru ini sedang ada event di jam ini?
            $eventGuru = EventSekolah::where(function($q) use ($tanggalHariIni, $namaHari) {
                    $q->where(function($sub) use ($tanggalHariIni) {
                        $sub->where('is_rutin', false)
                            ->whereDate('tanggal_mulai', '<=', $tanggalHariIni)
                            ->where(function($sub2) use ($tanggalHariIni) {
                                $sub2->whereDate('tanggal_selesai', '>=', $tanggalHariIni)
                                     ->orWhereNull('tanggal_selesai');
                            });
                    })->orWhere(function($sub) use ($namaHari) {
                        $sub->where('is_rutin', true)->where('hari_rutin', $namaHari);
                    });
                })
                ->where(function($q) use ($jadwal) {
                    $q->where('is_all_guru', true)
                      ->orWhereHas('gurus', function($sub) use ($jadwal) {
                          $sub->where('guru_id', $jadwal->guru_id);
                      });
                })
                ->get();

            // Cek apakah jadwal ini bentrok dengan event (Full Day atau per jam)
            $isBentrokEvent = false;
            foreach ($eventGuru as $event) {
                if ($event->is_full_day) {
                    $isBentrokEvent = true;
                    break;
                }
                // Cek bentrok jam
                if ($jadwal->jam_mulai_ke <= $event->jam_selesai_ke && $jadwal->jam_selesai_ke >= $event->jam_mulai_ke) {
                    $isBentrokEvent = true;
                    break;
                }
            }

            // Jika jadwal ini bentrok dengan event, berarti guru tidak wajib isi jurnal di jam ini
            if ($isBentrokEvent) {
                continue; 
            }

            // Cek apakah guru sudah isi jurnal
            $sudahIsi = Journal::where('jadwal_id', $jadwal->id)
                               ->where('tanggal', $tanggalHariIni)
                               ->exists();

            // Jika belum isi, dan nama guru belum masuk list, tambahkan ke list pengingat
            if (!$sudahIsi && $jadwal->guru && $jadwal->guru->user) {
                if (!$guruBelumIsi->contains($jadwal->guru->user->name)) {
                    $guruBelumIsi->push($jadwal->guru->user->name);
                }
            }
        }

        // ============================================================
        // 5. JURNAL TERBARU
        // ============================================================
        $jurnalTerbaru = Journal::with(['guru.user', 'kelas', 'jadwal.mataPelajaran'])
                                ->orderBy('tanggal', 'desc')
                                ->orderBy('created_at', 'desc')
                                ->take(5)
                                ->get();

        // ============================================================
        // 6. BAHAN AJAR TERBARU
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