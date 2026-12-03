<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\Journal;
use App\Models\CoverJurnal;
use App\Models\EventSekolah;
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

        $hariMap = [
            'monday' => 'senin', 'tuesday' => 'selasa', 'wednesday' => 'rabu',
            'thursday' => 'kamis', 'friday' => 'jumat', 'saturday' => 'sabtu', 'sunday' => 'minggu'
        ];
        $namaHari = $hariMap[strtolower($hariIni->format('l'))] ?? strtolower($hariIni->format('l'));

        // ============================================================
        // 1. CEK EVENT HARI INI
        // ============================================================
        $eventHariIni = EventSekolah::where(function ($q) use ($tanggalHariIni, $namaHari) {
            $q->where(function ($sub) use ($tanggalHariIni) {
                $sub->where('is_rutin', false)
                    ->whereDate('tanggal_mulai', '<=', $tanggalHariIni)
                    ->where(function ($sub2) use ($tanggalHariIni) {
                        $sub2->whereDate('tanggal_selesai', '>=', $tanggalHariIni)
                            ->orWhereNull('tanggal_selesai');
                    });
            })
            ->orWhere(function ($sub) use ($namaHari) {
                $sub->where('is_rutin', true)->where('hari_rutin', $namaHari);
            });
        })
        ->where(function ($q) use ($guru) {
            $q->where('is_all_guru', true)
              ->orWhereHas('gurus', function ($sub) use ($guru) {
                  $sub->where('guru_id', $guru->id);
              });
        })->get();

        // ============================================================
        // 2. JADWAL & JURNAL HARI INI
        // ============================================================
        $jadwalHariIni = Jadwal::with(['kelas', 'mataPelajaran', 'coverJurnal'])
            ->where('guru_id', $guru->id)
            ->where('hari', $namaHari)
            ->orderBy('jam_mulai_ke')
            ->get();

        // 🔧 LOGIKA SEDERHANA: Jika ada event, jadwal dikosongkan
        if ($eventHariIni->count() > 0) {
            $jadwalHariIni = collect(); // Kosongkan jadwal
        }

        $jurnalHariIni = Journal::where('guru_id', $guru->id)
            ->where('tanggal', $tanggalHariIni)
            ->pluck('jadwal_id')
            ->toArray();

        $totalJadwalHariIni = $jadwalHariIni->count();
        $totalJurnalHariIni = count(array_intersect($jurnalHariIni, $jadwalHariIni->pluck('id')->toArray()));

        // ============================================================
        // 3. HITUNG TARGET DINAMIS
        // ============================================================
        $totalTargetSampaiHariIni = 0;
        $totalJurnalSampaiHariIni = 0;

        $jadwalPertama = $jadwalHariIni->first();
        $coverAktif = $jadwalPertama ? $jadwalPertama->coverJurnal : null;

        if (!$coverAktif && $eventHariIni->count() > 0) {
            $jadwalLain = Jadwal::where('guru_id', $guru->id)->whereNotNull('cover_jurnal_id')->first();
            if ($jadwalLain) $coverAktif = $jadwalLain->coverJurnal;
        }

        if ($coverAktif) {
            $coverAktifId = $coverAktif->id;
            $mulai = Carbon::parse($coverAktif->tanggal_mulai)->startOfDay();
            $batasAkhir = $hariIni->copy()->endOfDay();
            $selesaiCover = Carbon::parse($coverAktif->tanggal_selesai)->endOfDay();

            if ($batasAkhir->gt($selesaiCover)) $batasAkhir = $selesaiCover;

            $semuaJadwalGuru = Jadwal::where('guru_id', $guru->id)
                ->where('cover_jurnal_id', $coverAktifId)
                ->get();

            foreach ($semuaJadwalGuru as $jadwal) {
                $indexHari = [
                    'senin' => 1, 'selasa' => 2, 'rabu' => 3,
                    'kamis' => 4, 'jumat' => 5, 'sabtu' => 6
                ][strtolower($jadwal->hari)] ?? null;

                if ($indexHari === null) continue;

                $jumlahMinggu = 0;
                $current = $mulai->copy();

                while ($current->lte($batasAkhir)) {
                    if ($current->dayOfWeek === $indexHari) {
                        $isEvent = EventSekolah::where(function ($q) use ($current) {
                            $q->where(function ($sub) use ($current) {
                                $sub->where('is_rutin', false)
                                    ->whereDate('tanggal_mulai', '<=', $current->format('Y-m-d'))
                                    ->where(function ($sub2) use ($current) {
                                        $sub2->whereDate('tanggal_selesai', '>=', $current->format('Y-m-d'))
                                            ->orWhereNull('tanggal_selesai');
                                    });
                            });
                        })->where(function ($q) use ($guru) {
                            $q->where('is_all_guru', true)
                                ->orWhereHas('gurus', function ($sub) use ($guru) {
                                    $sub->where('guru_id', $guru->id);
                                });
                        })->exists();

                        if (!$isEvent) $jumlahMinggu++;
                    }
                    $current->addDay();
                }
                $totalTargetSampaiHariIni += $jumlahMinggu;
            }

            $totalJurnalSampaiHariIni = Journal::where('guru_id', $guru->id)
                ->where('cover_jurnal_id', $coverAktifId)
                ->where('tanggal', '<=', $tanggalHariIni)
                ->count();
        }

        // ============================================================
        // 4. PENGINGAT (Sederhanakan Logika Event)
        // ============================================================
        $pengingat = collect();
        $pengingatLalu = collect();

        if ($coverAktif) {
            $mulaiSemester = Carbon::parse($coverAktif->tanggal_mulai)->startOfDay();
            $kemarin = $hariIni->copy()->subDay()->endOfDay();
            $batasAkhir = $kemarin;

            $selesaiCover = Carbon::parse($coverAktif->tanggal_selesai)->endOfDay();
            if ($batasAkhir->gt($selesaiCover)) $batasAkhir = $selesaiCover;

            if ($mulaiSemester->lte($batasAkhir)) {
                $semuaJadwalGuru = Jadwal::with(['kelas', 'mataPelajaran'])
                    ->where('guru_id', $guru->id)
                    ->where('cover_jurnal_id', $coverAktif->id)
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
                            // Cek event sederhana
                            $isEvent = EventSekolah::where(function ($q) use ($current) {
                                $q->where('is_rutin', false)
                                    ->whereDate('tanggal_mulai', '<=', $current->format('Y-m-d'))
                                    ->where(function ($sub2) use ($current) {
                                        $sub2->whereDate('tanggal_selesai', '>=', $current->format('Y-m-d'))
                                            ->orWhereNull('tanggal_selesai');
                                    });
                            })->where(function ($q) use ($guru) {
                                $q->where('is_all_guru', true)
                                  ->orWhereHas('gurus', function ($sub) use ($guru) {
                                      $sub->where('guru_id', $guru->id);
                                  });
                            })->exists();

                            if (!$isEvent) {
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
                        }
                        $current->addDay();
                    }
                }
                $pengingat = $pengingat->sortBy('tanggal')->values();
            }
        }

        // Pengingat Semester Lalu
        $coverLalu = CoverJurnal::where('id', '!=', $coverAktif->id ?? 0)
            ->where('tanggal_selesai', '<', $tanggalHariIni)
            ->orderBy('tanggal_mulai', 'desc')->get();

        foreach ($coverLalu as $cLalu) {
            $mulaiLalu = Carbon::parse($cLalu->tanggal_mulai)->startOfDay();
            $batasLalu = Carbon::parse($cLalu->tanggal_selesai)->endOfDay();

            $jadwalLalu = Jadwal::with(['kelas', 'mataPelajaran'])
                ->where('guru_id', $guru->id)
                ->where('cover_jurnal_id', $cLalu->id)
                ->get();

            foreach ($jadwalLalu as $jadwal) {
                $indexHari = [
                    'senin' => 1, 'selasa' => 2, 'rabu' => 3,
                    'kamis' => 4, 'jumat' => 5, 'sabtu' => 6,
                ][strtolower($jadwal->hari)] ?? null;

                if (!$indexHari) continue;

                $current = $mulaiLalu->copy();
                while ($current->lte($batasLalu)) {
                    if ($current->dayOfWeek === $indexHari) {
                        $sudahIsi = Journal::where('guru_id', $guru->id)
                            ->where('jadwal_id', $jadwal->id)
                            ->where('tanggal', $current->format('Y-m-d'))
                            ->exists();

                        if (!$sudahIsi) {
                            $pengingatLalu->push((object) [
                                'jadwal_id' => $jadwal->id,
                                'tanggal' => $current->format('Y-m-d'),
                                'kelas' => $jadwal->kelas->nama_kelas ?? '-',
                                'mapel' => $jadwal->mataPelajaran->nama_mata_pelajaran ?? '-',
                                'jam_mulai_ke' => $jadwal->jam_mulai_ke,
                                'jam_selesai_ke' => $jadwal->jam_selesai_ke,
                                'semester' => $cLalu->tahun_ajaran . ' - ' . $cLalu->semester,
                            ]);
                        }
                    }
                    $current->addDay();
                }
            }
        }
        $pengingatLalu = $pengingatLalu->sortBy('tanggal')->values();

        return view('guru.dashboard', compact(
            'guru',
            'jadwalHariIni',
            'jurnalHariIni',
            'totalJadwalHariIni',
            'totalJurnalHariIni',
            'totalJurnalSampaiHariIni',
            'totalTargetSampaiHariIni',
            'pengingat',
            'pengingatLalu',
            'eventHariIni'
        ));
    }
}