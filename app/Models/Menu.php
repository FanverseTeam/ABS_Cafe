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

class Menu extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    protected $table = 'menu';

    protected $fillable = [
        'category_id', 'name', 'variant_group', 'variant_label',
        'description', 'price', 'image',
        'is_available', 'is_best_seller', 'sold_count',
        'merged_into_menu_id',
    ];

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

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function mergedInto(): BelongsTo
    {
        return $this->belongsTo(self::class, 'merged_into_menu_id');
    }

    public function mergedFrom(): HasMany
    {
        return $this->hasMany(self::class, 'merged_into_menu_id')->withTrashed();
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    // ─── Variant group helpers ─────────────────────────────────────────────

    /**
     * Returns all menu rows that share the same variant_group (including self),
     * ordered by variant_label. Returns a collection containing only self
     * when this menu has no variant_group.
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
     * Whether this menu belongs to a visual variant group.
     */
    public function hasVariantGroup(): bool
    {
        return filled($this->variant_group);
    }

    // ─── Availability ──────────────────────────────────────────────────────

    public function isHabis(): bool
    {
        return ! $this->is_available;
    }

    public function getIsHabisAttribute(): bool
    {
        return $this->isHabis();
    }

    // ─── Display & File helpers ──────────────────────────────────────────

    public function getImageAttribute(?string $value): ?string
    {
        if (! $value) {
            return null;
        }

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

    public function imageUrl(): ?string
    {
        return $this->image;
    }

    public function getGambarAttribute(): ?string
    {
        return $this->imageUrl();
    }

    public function getFotoAttribute(): ?string
    {
        return $this->imageUrl();
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->imageUrl();
    }

    /**
     * Upload foto menu dengan logika yang sama seperti upload foto landing page:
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
     * Delete the uploaded image file from public/images/menus or legacy public storage.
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
     * Extract public-relative path (e.g. 'images/menus/file.jpg') from a stored image URL/path.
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
     * Extract storage-relative path (e.g. 'menus/file.jpg') from a stored image URL/path.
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
     * Price label shown to customers.
     * When part of a group, shows the price of this specific item.
     */
    public function customerPriceLabel(): string
    {
        return 'Rp '.number_format((float) $this->price, 0, ',', '.');
    }

    /**
     * Display name used in order lines.
     * Returns the full menu name (which already includes the variant label).
     */
    public function orderLineName(): string
    {
        return $this->name;
    }

    public function variantNameList(): string
    {
        if ($this->variant_group) {
            $siblings = $this->groupSiblings();

            return $siblings->pluck('variant_label')->filter()->implode(' / ');
        }

        return $this->variant_label ?: '';
    }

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
     * Base name without the parenthetical label, e.g. "Latte" from "Latte (Ice)".
     * Falls back to variant_group if set, otherwise returns the full name.
     */
    public function variantBaseName(): string
    {
        if ($this->variant_group) {
            return $this->variant_group;
        }

        return trim((string) preg_replace('/\s*\([^)]*\)\s*$/', '', $this->name));
    }

    /**
     * Display name for catalog cards/tables: uses the group base name when
     * multiple variants exist in the same variant_group.
     */
    public function catalogDisplayName(): string
    {
        if ($this->hasVariantGroup() && $this->groupSiblings()->count() > 1) {
            return $this->variantBaseName();
        }

        return $this->name;
    }

    /**
     * All variant labels belonging to this menu or its variant group.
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

    // ─── Scopes ────────────────────────────────────────────────────────────

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_available', true);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when($term, fn ($q) => $q->where('name', 'like', "%{$term}%")
            ->orWhere('description', 'like', "%{$term}%"));
    }

    /**
     * Scope to get only the "primary" representative of each variant group,
     * useful for listing menus without duplicates when grouping in PHP/JS.
     * Returns menus without a group + the first (alphabetically) of each group.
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

    // ─── Activity log ──────────────────────────────────────────────────────

    public function activityLabel(): string
    {
        return $this->name;
    }

    public function activityModule(): string
    {
        return 'Menu';
    }
}
