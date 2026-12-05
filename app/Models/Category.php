<?php

namespace App\Models;

use App\Support\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Model untuk mengelola kategori menu kafe beserta pencatatan log aktivitasnya.
 */
class Category extends Model
{
    use HasFactory, LogsActivity;

    /**
     * Nama tabel database yang digunakan oleh model ini.
     *
     * @var string
     */
    protected $table = 'kategori';

    /**
     * Daftar atribut yang dapat diisi secara massal (mass assignment).
     *
     * @var list<string>
     */
    protected $fillable = ['name', 'icon', 'order', 'description', 'is_active'];

    /**
     * Mendefinisikan konversi tipe data atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'order' => 'integer',
        ];
    }

    /**
     * Relasi ke daftar item menu yang termasuk dalam kategori ini.
     */
    public function menus(): HasMany
    {
        return $this->hasMany(Menu::class);
    }

    /**
     * Accessor untuk menghasilkan slug URL dari nama kategori.
     */
    public function getSlugAttribute(): string
    {
        return Str::slug($this->name);
    }

    /**
     * Query scope untuk mencari kategori berdasarkan kata kunci nama.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when($term, fn ($q) => $q->where('name', 'like', "%{$term}%"));
    }

    /**
     * Mengembalikan label identitas record untuk kebutuhan pencatatan log aktivitas.
     */
    public function activityLabel(): string
    {
        return $this->name;
    }

    /**
     * Mengembalikan nama modul untuk kebutuhan pencatatan log aktivitas.
     */
    public function activityModule(): string
    {
        return 'Kategori Menu';
    }
}
