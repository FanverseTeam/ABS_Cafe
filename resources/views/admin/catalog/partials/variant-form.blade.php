@php
    $currentMenu = $menu ?? null;
    $existingVariants = [];

    if (is_array(old('variant_items'))) {
        foreach (old('variant_items') as $oldItem) {
            $label = trim((string) ($oldItem['label'] ?? ''));
            if ($label !== '' || ! empty($oldItem['price'])) {
                $existingVariants[] = [
                    'id' => $oldItem['id'] ?? null,
                    'label' => $label,
                    'price' => $oldItem['price'] ?? '',
                ];
            }
        }
    } elseif ($currentMenu && $currentMenu->variant_group) {
        $siblings = $currentMenu->groupSiblings();
        if ($siblings->count() > 1 || $currentMenu->variant_label) {
            foreach ($siblings as $sibling) {
                $rawLabel = trim((string) ($sibling->variant_label ?? ''));
                if ($siblings->count() === 1 && str_contains($rawLabel, ',')) {
                    foreach (array_filter(array_map('trim', explode(',', $rawLabel))) as $splitLabel) {
                        $existingVariants[] = [
                            'id' => null,
                            'label' => $splitLabel,
                            'price' => (int) $sibling->price,
                        ];
                    }
                } elseif ($rawLabel !== '') {
                    $existingVariants[] = [
                        'id' => $sibling->id,
                        'label' => $rawLabel,
                        'price' => (int) $sibling->price,
                    ];
                }
            }
        }
    }
@endphp

<div class="rounded-2xl border border-cafe-beige/70 bg-[#F2F5E2]/50 p-4 space-y-3" id="variant-items-section">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
            <h5 class="text-xs font-bold text-cafe-dark">Daftar Varian &amp; Harga Khusus</h5>
            <p class="text-[10px] text-cafe-muted">Tambahkan varian (misal Hot, Ice, Large) beserta harga khususnya. Jika menu hanya memiliki 1 harga tanpa varian, kosongkan bagian ini.</p>
        </div>
        <button type="button"
                id="add-variant-row-btn"
                class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-xl bg-cafe-dark hover:bg-cafe-brown text-cafe-cream text-[11px] font-semibold transition-all cursor-pointer shrink-0">
            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
            <span>Tambah Varian</span>
        </button>
    </div>

    <div id="variant-rows-container" class="space-y-2.5">
        @foreach($existingVariants as $idx => $vItem)
            <div class="variant-row grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end bg-white/70 p-3 rounded-xl border border-cafe-beige/80">
                <input type="hidden" name="variant_items[{{ $idx }}][id]" value="{{ $vItem['id'] ?? '' }}">
                <div class="sm:col-span-5">
                    <label class="block text-[11px] font-semibold text-cafe-dark mb-1">Nama Varian</label>
                    <input type="text"
                           name="variant_items[{{ $idx }}][label]"
                           value="{{ $vItem['label'] }}"
                           placeholder="Misal: Hot, Ice, Large"
                           class="variant-row-label w-full bg-[#F2F5E2] focus:bg-beige text-xs text-cafe-dark px-3 py-2 rounded-lg border border-cafe-beige focus:border-cafe-gold focus:outline-none">
                </div>
                <div class="sm:col-span-5">
                    <label class="variant-price-title block text-[11px] font-semibold text-cafe-dark mb-1">
                        Harga Khusus {{ $vItem['label'] !== '' ? $vItem['label'] : 'Varian' }} (Rp)
                    </label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-[11px] font-bold text-cafe-muted">Rp</span>
                        <input type="number"
                               name="variant_items[{{ $idx }}][price]"
                               value="{{ $vItem['price'] }}"
                               min="0"
                               step="500"
                               placeholder="17000"
                               class="variant-row-price w-full bg-[#F2F5E2] focus:bg-beige text-xs text-cafe-dark pl-9 pr-3 py-2 rounded-lg border border-cafe-beige focus:border-cafe-gold focus:outline-none">
                    </div>
                </div>
                <div class="sm:col-span-2 flex justify-end">
                    <button type="button"
                            onclick="removeVariantRow(this)"
                            class="w-full sm:w-auto inline-flex items-center justify-center gap-1 px-2.5 py-2 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-[11px] font-semibold transition-colors cursor-pointer">
                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        <span>Hapus</span>
                    </button>
                </div>
            </div>
        @endforeach
    </div>

    <p id="variant-empty-hint" class="text-[11px] text-cafe-muted italic {{ count($existingVariants) > 0 ? 'hidden' : '' }}">
        Belum ada varian ditambahkan. Klik <strong>+ Tambah Varian</strong> untuk menambahkan varian beserta harga khususnya.
    </p>
</div>

@push('scripts')
<script>
    (function () {
        const container = document.getElementById('variant-rows-container');
        const addBtn = document.getElementById('add-variant-row-btn');
        const emptyHint = document.getElementById('variant-empty-hint');
        const basePriceInput = document.getElementById('base-price-input') || document.querySelector('input[name="price"]');
        const basePriceHelper = document.getElementById('base-price-helper');
        const basePriceRequired = document.getElementById('base-price-required');
        const defaultHelperText = 'Dipakai jika menu tidak memiliki varian. Jika menambah varian di bawah, harga dasar otomatis dinonaktifkan.';
        const disabledHelperText = 'Harga Jual Dasar dinonaktifkan karena menu menggunakan harga khusus per varian di bawah.';

        if (!container || !addBtn) return;

        let rowIndex = container.querySelectorAll('.variant-row').length;

        function syncBasePriceState() {
            const rows = container.querySelectorAll('.variant-row');
            const hasVariants = rows.length > 0;

            if (emptyHint) {
                emptyHint.classList.toggle('hidden', hasVariants);
            }

            if (basePriceInput) {
                basePriceInput.disabled = hasVariants;
                basePriceInput.required = !hasVariants;
                if (hasVariants) {
                    const prices = Array.from(container.querySelectorAll('.variant-row-price'))
                        .map((el) => Number(el.value))
                        .filter((val) => Number.isFinite(val) && val > 0);
                    if (prices.length > 0) {
                        basePriceInput.value = Math.min(...prices);
                    }
                }
            }

            if (basePriceRequired) {
                basePriceRequired.classList.toggle('hidden', hasVariants);
            }

            if (basePriceHelper) {
                basePriceHelper.textContent = hasVariants ? disabledHelperText : defaultHelperText;
                basePriceHelper.classList.toggle('text-amber-700', hasVariants);
                basePriceHelper.classList.toggle('font-medium', hasVariants);
                basePriceHelper.classList.toggle('text-cafe-muted', !hasVariants);
            }
        }

        function bindRowEvents(row) {
            const labelEl = row.querySelector('.variant-row-label');
            const titleEl = row.querySelector('.variant-price-title');
            const priceEl = row.querySelector('.variant-row-price');

            if (labelEl && titleEl) {
                labelEl.addEventListener('input', () => {
                    const name = labelEl.value.trim();
                    titleEl.textContent = `Harga Khusus ${name || 'Varian'} (Rp)`;
                });
            }
            if (priceEl) {
                priceEl.addEventListener('input', syncBasePriceState);
            }
        }

        function createVariantRow(labelValue = '', priceValue = '') {
            const idx = rowIndex++;
            const defaultPrice = priceValue !== '' ? priceValue : (basePriceInput ? basePriceInput.value : '');
            const cleanLabel = String(labelValue || '').trim();
            const titleLabel = cleanLabel || 'Varian';

            const row = document.createElement('div');
            row.className = 'variant-row grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end bg-white/70 p-3 rounded-xl border border-cafe-beige/80';
            row.innerHTML = `
                <input type="hidden" name="variant_items[${idx}][id]" value="">
                <div class="sm:col-span-5">
                    <label class="block text-[11px] font-semibold text-cafe-dark mb-1">Nama Varian</label>
                    <input type="text"
                           name="variant_items[${idx}][label]"
                           value=""
                           placeholder="Misal: Hot, Ice, Large"
                           class="variant-row-label w-full bg-[#F2F5E2] focus:bg-beige text-xs text-cafe-dark px-3 py-2 rounded-lg border border-cafe-beige focus:border-cafe-gold focus:outline-none">
                </div>
                <div class="sm:col-span-5">
                    <label class="variant-price-title block text-[11px] font-semibold text-cafe-dark mb-1">Harga Khusus ${titleLabel} (Rp)</label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-[11px] font-bold text-cafe-muted">Rp</span>
                        <input type="number"
                               name="variant_items[${idx}][price]"
                               value=""
                               min="0"
                               step="500"
                               placeholder="17000"
                               class="variant-row-price w-full bg-[#F2F5E2] focus:bg-beige text-xs text-cafe-dark pl-9 pr-3 py-2 rounded-lg border border-cafe-beige focus:border-cafe-gold focus:outline-none">
                    </div>
                </div>
                <div class="sm:col-span-2 flex justify-end">
                    <button type="button"
                            onclick="removeVariantRow(this)"
                            class="w-full sm:w-auto inline-flex items-center justify-center gap-1 px-2.5 py-2 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-[11px] font-semibold transition-colors cursor-pointer">
                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        <span>Hapus</span>
                    </button>
                </div>
            `;

            row.querySelector('.variant-row-label').value = cleanLabel;
            row.querySelector('.variant-row-price').value = defaultPrice;
            container.appendChild(row);
            bindRowEvents(row);
            syncBasePriceState();

            if (typeof lucide !== 'undefined' && typeof lucide.createIcons === 'function') {
                lucide.createIcons();
            }

            return row;
        }

        window.removeVariantRow = function (btn) {
            const row = btn.closest('.variant-row');
            if (row) {
                row.remove();
                syncBasePriceState();
            }
        };

        container.querySelectorAll('.variant-row').forEach(bindRowEvents);
        syncBasePriceState();

        addBtn.addEventListener('click', () => {
            const row = createVariantRow('', '');
            const input = row.querySelector('.variant-row-label');
            if (input) input.focus();
        });
    })();
</script>
@endpush
