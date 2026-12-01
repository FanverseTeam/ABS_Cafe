<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class PenjagaKasir extends Model
{
    use HasFactory;

    protected $table = 'penjaga_kasir';

    protected $fillable = [
        'name',
        'bagian',
        'phone',
        'status',
    ];

    /**
     * Pastikan tabel penjaga_kasir tersedia agar fitur manajemen staf tetap berjalan.
     */
    public static function ensureTableExists(): void
    {
        if (Schema::hasTable('penjaga_kasir')) {
            return;
        }

        Schema::create('penjaga_kasir', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('bagian', 30)->default('kasir');
            $table->string('phone', 30)->nullable();
            $table->string('status', 20)->default('aktif');
            $table->timestamps();
        });
    }

    public function bagianLabel(): string
    {
        return match (strtolower((string) $this->bagian)) {
            'kitchen' => 'Kitchen',
            'barista' => 'Barista',
            default => 'Kasir',
        };
    }

    /**
     * Scope untuk mengambil penjaga kasir dengan status aktif.
     *
     * @param  Builder<PenjagaKasir>  $query
     * @return Builder<PenjagaKasir>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'aktif')->orderBy('name');
    }

    /**
     * Scope untuk mengambil staf kasir aktif (bagian kasir).
     *
     * @param  Builder<PenjagaKasir>  $query
     * @return Builder<PenjagaKasir>
     */
    public function scopeActiveKasir(Builder $query): Builder
    {
        return $query->where('status', 'aktif')
            ->where(function ($q) {
                $q->where('bagian', 'kasir')->orWhereNull('bagian');
            })
            ->orderBy('name');
    }

    public function isActive(): bool
    {
        return $this->status === 'aktif';
    }

    public function getUsernameAttribute(): string
    {
        return strtolower(preg_replace('/[^a-zA-Z0-9_]/', '_', (string) $this->name));
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        $first = isset($words[0]) && $words[0] !== '' ? mb_substr($words[0], 0, 1) : 'K';
        $second = isset($words[1]) && $words[1] !== '' ? mb_substr($words[1], 0, 1) : '';

        return mb_strtoupper($first.$second);
    }
}
