<?php

namespace App\Models;

use App\Support\HeicConverter;
use App\Support\ImageOptimizer;
use App\Support\LogsActivity;
use App\Support\PublicStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Model untuk mengelola data menu makanan dan minuman beserta varian, foto, dan status ketersediaan.
 */
class Menu extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    /**
     * Nama tabel database yang digunakan oleh model ini.
     *
     * @var string
     */
    protected $table = 'menu';

    /**
     * Daftar atribut yang dapat diisi secara massal (mass assignment).
     *
     * @var list<string>
     */
    protected $fillable = [
        'category_id', 'name', 'variant_group', 'variant_label',
        'description', 'price', 'image',
        'is_available', 'is_best_seller', 'sold_count',
        'merged_into_menu_id',
    ];

    /**
     * Mendefinisikan konversi tipe data atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_available' => 'boolean',
            'is_best_seller' => 'boolean',
            'sold_count' => 'integer',
            'merged_into_menu_id' => 'integer',
        ];
    }

    /**
     * Relasi ke kategori yang menaungi menu ini.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Relasi ke menu induk tujuan apabila menu ini digabungkan (merged).
     */
    public function mergedInto(): BelongsTo
    {
        return $this->belongsTo(self::class, 'merged_into_menu_id');
    }

    /**
     * Relasi ke daftar menu lama yang digabungkan ke dalam menu ini.
     */
    public function mergedFrom(): HasMany
    {
        return $this->hasMany(self::class, 'merged_into_menu_id')->withTrashed();
    }

    /**
     * Relasi ke daftar penanda favorit pengguna untuk menu ini.
     */
    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    // ─── Helper grup varian ────────────────────────────────────────────────

    /**
     * Mengembalikan seluruh baris menu dalam satu variant_group yang sama (termasuk diri sendiri),
     * diurutkan berdasarkan variant_label. Mengembalikan koleksi berisi diri sendiri saja
     * apabila menu ini tidak memiliki variant_group.
     *
     * @return Collection<int, static>
     */
    public function groupSiblings(): Collection
    {
        if (! $this->variant_group) {
            return collect([$this]);
        }

        return static::where('variant_group', $this->variant_group)
            ->orderBy('variant_label')
            ->get();
    }

    /**
     * Memeriksa apakah menu ini tergabung dalam grup varian visual.
     */
    public function hasVariantGroup(): bool
    {
        return filled($this->variant_group);
    }

    // ─── Ketersediaan ──────────────────────────────────────────────────────

    /**
     * Memeriksa apakah menu sedang habis atau tidak tersedia.
     */
    public function isHabis(): bool
    {
        return ! $this->is_available;
    }

    /**
     * Accessor untuk atribut is_habis.
     */
    public function getIsHabisAttribute(): bool
    {
        return $this->isHabis();
    }

    // ─── Helper tampilan & berkas ──────────────────────────────────────────

    /**
     * Accessor untuk menormalkan path atau URL gambar menu menjadi URL publik yang valid.
     */
    public function getImageAttribute(?string $value): ?string
    {
        if (! $value) {
            return null;
        }

        // Jika tersimpan sebagai URL penuh, cek apakah menunjuk ke storage lokal agar host mengikuti aplikasi
        if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://')) {
            $localStoragePath = self::extractStoragePath($value);
            if ($localStoragePath) {
                return asset('storage/'.$localStoragePath);
            }

            return $value;
        }

        if (str_starts_with($value, '/images/') || str_starts_with($value, 'images/') || str_starts_with($value, '/storage/') || str_starts_with($value, 'storage/')) {
            return asset(ltrim($value, '/'));
        }

        return PublicStorage::url($value);
    }

    /**
     * Mengembalikan URL gambar menu yang sudah dinormalkan.
     */
    public function imageUrl(): ?string
    {
        return $this->image;
    }

    /**
     * Accessor alias untuk mendapatkan URL gambar menu.
     */
    public function getGambarAttribute(): ?string
    {
        return $this->imageUrl();
    }

    /**
     * Accessor alias untuk mendapatkan URL foto menu.
     */
    public function getFotoAttribute(): ?string
    {
        return $this->imageUrl();
    }

    /**
     * Accessor alias untuk mendapatkan URL photo_url menu.
     */
    public function getPhotoUrlAttribute(): ?string
    {
        return $this->imageUrl();
    }

    /**
     * Mengunggah foto menu dengan logika yang sama seperti foto landing page:
     * konversi HEIC (bila ada), pindahkan langsung ke public/images/menus, lalu
     * auto-crop 1:1 di tempat bila ekstensi GD tersedia.
     */
    public function updateImageFile(UploadedFile $file): string
    {
        $this->deleteImageFile();

        $converted = HeicConverter::convertUploadedFile($file);
        $rawExt = preg_replace('/[^a-z0-9]/i', '', (string) $converted->getClientOriginalExtension());
        $extension = strtolower($rawExt ?: 'jpg');
        $slug = Str::slug($this->name) ?: 'menu';
        $filename = $slug.'_'.time().'_'.substr(md5(uniqid('', true)), 0, 8).'.'.$extension;

        $targetDir = public_path('images/menus');
        if (! File::isDirectory($targetDir)) {
            File::makeDirectory($targetDir, 0755, true);
        }

        $destinationPath = $targetDir.DIRECTORY_SEPARATOR.$filename;
        $converted->move($targetDir, $filename);

        ImageOptimizer::cropSquareFileInPlace($destinationPath);

        $url = '/images/menus/'.$filename;
        $this->attributes['image'] = $url;

        return $url;
    }

    /**
     * Menghapus file gambar yang diunggah dari public/images/menus atau storage publik lama.
     */
    public function deleteImageFile(): void
    {
        $currentImage = $this->getRawOriginal('image') ?? ($this->attributes['image'] ?? null);
        if (! $currentImage) {
            return;
        }

        $publicPath = self::extractPublicImagePath($currentImage);
        if ($publicPath) {
            $fullPublicPath = public_path($publicPath);
            if (File::isFile($fullPublicPath)) {
                File::delete($fullPublicPath);
            }

            return;
        }

        $relativePath = self::extractStoragePath($currentImage);
        if ($relativePath && PublicStorage::exists($relativePath)) {
            PublicStorage::delete($relativePath);
        }
    }

    /**
     * Mengekstrak path relatif folder public (misalnya 'images/menus/file.jpg') dari URL atau path gambar.
     */
    public static function extractPublicImagePath(?string $imageUrl): ?string
    {
        if (! $imageUrl) {
            return null;
        }

        if (preg_match('#(?:/|^)(images/menus/[^?\#]+)#', $imageUrl, $m)) {
            return $m[1];
        }

        return null;
    }

    /**
     * Mengekstrak path relatif storage (misalnya 'menus/file.jpg') dari URL atau path gambar.
     */
    public static function extractStoragePath(?string $imageUrl): ?string
    {
        if (! $imageUrl) {
            return null;
        }

        if (preg_match('#(?:/storage/|^storage/)(menus/[^?\#]+)#', $imageUrl, $m)) {
            return $m[1];
        }

        if (str_starts_with($imageUrl, 'menus/')) {
            return $imageUrl;
        }

        return null;
    }

    /**
     * Label harga yang ditampilkan ke pelanggan.
     * Jika bagian dari grup varian, tetap menampilkan harga item spesifik ini.
     */
    public function customerPriceLabel(): string
    {
        return 'Rp '.number_format((float) $this->price, 0, ',', '.');
    }

    /**
     * Nama tampilan yang digunakan pada baris item pesanan.
     * Mengembalikan nama menu lengkap (yang sudah mencakup label varian).
     */
    public function orderLineName(): string
    {
        return $this->name;
    }

    /**
     * Menghasilkan daftar label varian yang digabungkan dengan pemisah garis miring.
     */
    public function variantNameList(): string
    {
        if ($this->variant_group) {
            $siblings = $this->groupSiblings();

            return $siblings->pluck('variant_label')->filter()->implode(' / ');
        }

        return $this->variant_label ?: '';
    }

    /**
     * Menghasilkan label rentang harga apabila varian dalam grup memiliki harga berbeda.
     */
    public function priceRangeLabel(): string
    {
        if ($this->variant_group) {
            $siblings = $this->groupSiblings();
            $prices = $siblings->pluck('price');
            $min = (float) $prices->min();
            $max = (float) $prices->max();

            if ($min !== $max && $max > 0) {
                return 'Rp '.number_format($min, 0, ',', '.').' - Rp '.number_format($max, 0, ',', '.');
            }
        }

        return 'Rp '.number_format((float) $this->price, 0, ',', '.');
    }

    /**
     * Nama dasar menu tanpa label dalam tanda kurung, misalnya "Latte" dari "Latte (Ice)".
     * Menggunakan variant_group jika tersedia, atau mengembalikan nama lengkap.
     */
    public function variantBaseName(): string
    {
        if ($this->variant_group) {
            return $this->variant_group;
        }

        return trim((string) preg_replace('/\s*\([^)]*\)\s*$/', '', $this->name));
    }

    /**
     * Nama tampilan untuk kartu atau tabel katalog: memakai nama dasar grup
     * ketika terdapat lebih dari satu varian dalam variant_group yang sama.
     */
    public function catalogDisplayName(): string
    {
        if ($this->hasVariantGroup() && $this->groupSiblings()->count() > 1) {
            return $this->variantBaseName();
        }

        return $this->name;
    }

    /**
     * Mengembalikan seluruh label varian yang dimiliki menu ini atau grup variannya.
     *
     * @return array<int, string>
     */
    public function variantLabels(): array
    {
        if ($this->hasVariantGroup()) {
            return $this->groupSiblings()
                ->pluck('variant_label')
                ->filter(fn ($label) => filled($label))
                ->unique()
                ->values()
                ->all();
        }

        return filled($this->variant_label) ? [$this->variant_label] : [];
    }

    // ─── Query scope ───────────────────────────────────────────────────────

    /**
     * Query scope untuk memfilter menu yang sedang tersedia.
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_available', true);
    }

    /**
     * Query scope untuk mencari menu berdasarkan nama atau deskripsi.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when($term, fn ($q) => $q->where('name', 'like', "%{$term}%")
            ->orWhere('description', 'like', "%{$term}%"));
    }

    /**
     * Scope untuk mengambil hanya satu perwakilan utama dari setiap grup varian,
     * berguna saat menampilkan daftar menu tanpa duplikasi pada pengelompokan PHP/JS.
     * Mengembalikan menu tanpa grup ditambah baris pertama tiap grup.
     */
    public function scopeGroupRepresentative(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereNull('variant_group')
                ->orWhereRaw('id IN (
                    SELECT MIN(id) FROM menu
                    WHERE variant_group IS NOT NULL
                    AND deleted_at IS NULL
                    GROUP BY variant_group
                )');
        });
    }

    // ─── Log aktivitas ─────────────────────────────────────────────────────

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
        return 'Menu';
    }
}
