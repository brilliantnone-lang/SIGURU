<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CoverJurnal extends Model
{
    protected $table = 'cover_jurnal';

    protected $fillable = [
        'admin_id',
        'nama_sekolah',
        'npsw',
        'alamat',
        'logo',
        'tahun_ajaran',
        'semester',
        'tanggal_mulai',
        'tanggal_selesai',
        'is_aktif', // <-- Tambahan
        'nama_kepsek',
        'nip_kepsek'
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'is_aktif' => 'boolean',
    ];

    public function admin()
    {
        return $this->belongsTo(Admin::class);
    }

    public function jurnal()
    {
        return $this->hasMany(Journal::class);
    }
}
