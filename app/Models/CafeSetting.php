<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model untuk menyimpan dan mengelola konfigurasi aplikasi kafe pada tabel pengaturan.
 */
class CafeSetting extends Model
{
    /**
     * Nama tabel database yang digunakan oleh model ini.
     *
     * @var string
     */
    protected $table = 'pengaturan';

    /**
     * Daftar atribut yang dapat diisi secara massal (mass assignment).
     *
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'value',
        'group',
    ];

    /**
     * Mengambil nilai pengaturan berdasarkan kunci, atau nilai default jika tidak ditemukan.
     *
     * @param  string  $key  Kunci pengaturan yang dicari.
     * @param  mixed  $default  Nilai cadangan jika kunci tidak ada.
     * @return mixed
     */
    public static function get(string $key, $default = null)
    {
        $setting = static::where('key', $key)->first();

        return $setting ? $setting->value : $default;
    }

    /**
     * Menyimpan atau memperbarui nilai pengaturan berdasarkan kunci.
     *
     * @param  string  $key  Kunci pengaturan.
     * @param  mixed  $value  Nilai pengaturan yang disimpan.
     */
    public static function set(string $key, $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
