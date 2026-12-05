<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model untuk mencatat riwayat aktivitas pengguna pada tabel log_aktivitas.
 */
class ActivityLog extends Model
{
    /**
     * Nama tabel database yang digunakan oleh model ini.
     *
     * @var string
     */
    protected $table = 'log_aktivitas';

    /**
     * Daftar atribut yang dapat diisi secara massal (mass assignment).
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_name',
        'role',
        'activity',
        'activity_type',
        'ip_address',
    ];
}
