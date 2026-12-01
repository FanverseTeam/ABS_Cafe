/**
 * ABS CAFE - JAVASCRIPT ADMIN INTERACTION (JS ONLY)
 * Fitur:
 *  - Modal trigger & toggle
 *  - Toast alert otomatis
 *  - Konfirmasi dialog hapus
 *  - Format mata uang Rupiah
 *  - Mobile drawer toggle
 *  - Cetak nota kasir
 */

// Format Rupiah Helper
function formatRupiah(angka) {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0,
    maximumFractionDigits: 0
  }).format(angka);
}

// Format Tanggal Indonesia
function formatTanggalIndo(dateStr) {
  if (!dateStr) return '-';
  const date = new Date(dateStr);
  return new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  }).format(date) + ' WIB';
}

// Toast Notification
function showToast(pesan, tipe = 'success') {
  let container = document.getElementById('toast-container');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toast-container';
    container.className = 'fixed bottom-5 right-5 z-50 flex flex-col gap-2 max-w-sm';
    document.body.appendChild(container);
  }

  const toast = document.createElement('div');
  const bgClass = tipe === 'success' ? 'bg-[#775533]' : (tipe === 'error' ? 'bg-[#775533]' : (tipe === 'warning' ? 'bg-[#D4954D]' : 'bg-[#290024]'));
  const textClass = tipe === 'warning' ? 'text-midnight' : 'text-beige';
  const btnClass = tipe === 'warning' ? 'text-midnight/70 hover:text-midnight' : 'text-beige/80 hover:text-beige';
  toast.className = `${bgClass} ${textClass} px-4 py-3 rounded-2xl shadow-xl flex items-center justify-between gap-3 text-xs md:text-sm font-medium transform transition-all duration-300 translate-y-3 opacity-0`;
  toast.innerHTML = `
    <span>${pesan}</span>
    <button onclick="this.parentElement.remove()" class="${btnClass}">&times;</button>
  `;

  container.appendChild(toast);

  // Trigger animation
  setTimeout(() => {
    toast.classList.remove('translate-y-3', 'opacity-0');
  }, 10);

  // Auto remove
  setTimeout(() => {
    toast.classList.add('opacity-0', 'translate-y-2');
    setTimeout(() => toast.remove(), 300);
  }, 3500);
}

// Modal Handlers
function openModal(modalId) {
  const modal = document.getElementById(modalId);
  if (modal) {
    modal.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
  }
}

function closeModal(modalId) {
  const modal = document.getElementById(modalId);
  if (modal) {
    modal.classList.add('hidden');
    document.body.classList.remove('overflow-hidden');
  }
}

// Confirm Delete Dialog Helper
function confirmAction(pesan, formElement) {
  if (confirm(pesan || 'Apakah Anda yakin ingin melanjutkan tindakan ini?')) {
    formElement.submit();
  }
  return false;
}

// Print Receipt
function printNota() {
  window.print();
}

const pendingFileProcessing = new WeakMap();
const processedInputFiles = new WeakMap();
const pendingInputResolvers = new WeakMap();

function isHeicImageFile(file) {
  return Boolean(
    file && (
      /\.(heic|heif)$/i.test(file.name) ||
      file.type === 'image/heic' ||
      file.type === 'image/heif'
    )
  );
}

function isProcessableImageFile(file) {
  if (!file) {
    return false;
  }

  const isSvg = file.type === 'image/svg+xml' || /\.svg$/i.test(file.name);
  if (isSvg) {
    return false;
  }

  return /^image\//i.test(file.type) ||
    /\.(jpe?g|png|webp|bmp|gif|avif|jfif|heic|heif|tiff?)$/i.test(file.name);
}

function canvasHasTransparency(ctx, width, height) {
  if (!ctx || !width || !height) {
    return false;
  }

  try {
    const stepX = Math.max(1, Math.floor(width / 12));
    const stepY = Math.max(1, Math.floor(height / 12));
    for (let y = 0; y < height; y += stepY) {
      for (let x = 0; x < width; x += stepX) {
        const pixel = ctx.getImageData(x, y, 1, 1).data;
        if (pixel[3] < 250) {
          return true;
        }
      }
    }

    const corners = [
      [0, 0],
      [width - 1, 0],
      [0, height - 1],
      [width - 1, height - 1],
    ];
    for (const [cx, cy] of corners) {
      const pixel = ctx.getImageData(cx, cy, 1, 1).data;
      if (pixel[3] < 250) {
        return true;
      }
    }
  } catch (e) {
    return false;
  }

  return false;
}

async function decodeImageForCanvas(file) {
  if (typeof createImageBitmap === 'function') {
    try {
      const bitmap = await createImageBitmap(file);
      return {
        source: bitmap,
        width: bitmap.width,
        height: bitmap.height,
        cleanup: () => {
          if (typeof bitmap.close === 'function') {
            bitmap.close();
          }
        },
      };
    } catch (e) {
      // Fallback to Image() below
    }
  }

  const img = await new Promise((resolve, reject) => {
    const url = URL.createObjectURL(file);
    const el = new Image();
    el.onload = () => {
      URL.revokeObjectURL(url);
      resolve(el);
    };
    el.onerror = () => {
      URL.revokeObjectURL(url);
      reject(new Error('decode'));
    };
    el.src = url;
  });

  return {
    source: img,
    width: img.naturalWidth || img.width,
    height: img.naturalHeight || img.height,
    cleanup: () => {},
  };
}

/**
 * Konversi, auto-crop (opsional 1:1), dan kompres foto di browser sebelum diunggah.
 * Mendukung file ukuran berapapun dan rasio berapapun agar aman melewati batas upload server.
 */
async function compressImageFile(file, maxSize = 1600, quality = 0.88, options = {}) {
  try {
    if (typeof maxSize === 'object' && maxSize !== null) {
      options = maxSize;
      maxSize = options.maxSize ?? 1600;
      quality = options.quality ?? 0.88;
    }

    if (!file || !isProcessableImageFile(file)) {
      return file;
    }

    const squareCrop = Boolean(options.squareCrop);
    const targetMaxBytes = options.targetMaxBytes ?? (1400 * 1024);

    let workingFile = file;
    if (isHeicImageFile(workingFile) && typeof window.heic2any === 'function') {
      try {
        const convertedBlob = await window.heic2any({
          blob: workingFile,
          toType: 'image/jpeg',
          quality: 0.9,
        });
        const blobResult = Array.isArray(convertedBlob) ? convertedBlob[0] : convertedBlob;
        const newName = workingFile.name.replace(/\.(heic|heif)$/i, '.jpg');
        workingFile = new File([blobResult], newName, { type: 'image/jpeg', lastModified: Date.now() });
      } catch (err) {
        console.warn('Konversi HEIC client-side dilewati, akan dicoba di server:', err);
      }
    }

    const decoded = await decodeImageForCanvas(workingFile);
    try {
      const w = decoded.width;
      const h = decoded.height;
      if (!w || !h) {
        return workingFile;
      }

      const sx = squareCrop ? Math.floor((w - Math.min(w, h)) / 2) : 0;
      const sy = squareCrop ? Math.floor((h - Math.min(w, h)) / 2) : 0;
      const sw = squareCrop ? Math.min(w, h) : w;
      const sh = squareCrop ? Math.min(w, h) : h;

      if (!squareCrop && workingFile.size < 400 * 1024 && Math.max(sw, sh) <= maxSize) {
        return workingFile;
      }

      const attempts = [
        [maxSize, quality, true],
        [maxSize, 0.78, false],
        [1200, 0.72, false],
        [960, 0.65, false],
        [720, 0.56, false],
      ];

      let bestBlob = null;
      let bestType = 'image/jpeg';

      for (const [dimLimit, q, allowPng] of attempts) {
        const scale = Math.min(1, dimLimit / Math.max(sw, sh));
        const targetW = Math.max(1, Math.round(sw * scale));
        const targetH = Math.max(1, Math.round(sh * scale));

        const canvas = document.createElement('canvas');
        canvas.width = targetW;
        canvas.height = targetH;
        const ctx = canvas.getContext('2d');
        if (!ctx) {
          return workingFile;
        }

        ctx.drawImage(decoded.source, sx, sy, sw, sh, 0, 0, targetW, targetH);

        const isSourcePng = /png|gif|webp/i.test(workingFile.type) || /\.(png|gif|webp)$/i.test(workingFile.name);
        const keepPng = allowPng && isSourcePng && canvasHasTransparency(ctx, targetW, targetH);
        const outType = keepPng ? 'image/png' : 'image/jpeg';

        if (!keepPng) {
          ctx.globalCompositeOperation = 'destination-over';
          ctx.fillStyle = '#ffffff';
          ctx.fillRect(0, 0, targetW, targetH);
          ctx.globalCompositeOperation = 'source-over';
        }

        const blob = await new Promise((resolve) => canvas.toBlob(resolve, outType, q));
        if (!blob) {
          continue;
        }

        bestBlob = blob;
        bestType = outType;

        if (blob.size <= targetMaxBytes) {
          break;
        }
      }

      if (!bestBlob) {
        return workingFile;
      }

      if (!squareCrop && workingFile.size <= targetMaxBytes && bestBlob.size >= workingFile.size) {
        return workingFile;
      }

      const ext = bestType === 'image/png' ? 'png' : 'jpg';
      const baseName = workingFile.name.includes('.')
        ? workingFile.name.replace(/\.[^.]+$/, '')
        : workingFile.name;
      const newName = `${baseName}.${ext}`;

      return new File([bestBlob], newName, { type: bestType, lastModified: Date.now() });
    } finally {
      decoded.cleanup();
    }
  } catch (e) {
    console.warn('Kompres foto gagal, memakai file asli:', e);
    return file;
  }
}

async function compressFileInput(input) {
  if (!input || !input.files || !input.files[0]) {
    return null;
  }

  const currentFile = input.files[0];
  if (processedInputFiles.get(input) === currentFile) {
    return currentFile;
  }

  if (pendingFileProcessing.has(input)) {
    return pendingFileProcessing.get(input);
  }

  const squareCrop = input.dataset?.crop === '1:1' || input.getAttribute('data-crop') === '1:1';

  const task = (async () => {
    const processed = await compressImageFile(currentFile, 1600, 0.88, { squareCrop });
    if (processed && processed !== currentFile && typeof DataTransfer !== 'undefined') {
      try {
        const dt = new DataTransfer();
        dt.items.add(processed);
        input.files = dt.files;
      } catch (e) {
        processedInputFiles.set(input, currentFile);
        return currentFile;
      }
    }
    const finalFile = input.files[0] || processed || currentFile;
    processedInputFiles.set(input, finalFile);
    return finalFile;
  })();

  pendingFileProcessing.set(input, task);
  try {
    return await task;
  } finally {
    if (pendingFileProcessing.get(input) === task) {
      pendingFileProcessing.delete(input);
    }
    const resolver = pendingInputResolvers.get(input);
    if (typeof resolver === 'function') {
      pendingInputResolvers.delete(input);
      resolver();
    }
  }
}

document.addEventListener('DOMContentLoaded', () => {
  if (window.lucide) {
    window.lucide.createIcons();
  }

  // Handle flash messages from Laravel session
  const flashSuccess = document.querySelector('[data-flash-success]');
  if (flashSuccess) {
    showToast(flashSuccess.getAttribute('data-flash-success'), 'success');
  }
  const flashError = document.querySelector('[data-flash-error]');
  if (flashError) {
    showToast(flashError.getAttribute('data-flash-error'), 'error');
  }

  // Otomatis proses semua upload gambar (HEIC, ukuran berapapun, rasio berapapun, auto-crop 1:1 jika bertanda data-crop="1:1")
  document.addEventListener('change', async (e) => {
    const input = e.target;
    if (!input || input.type !== 'file' || !input.files || input.files.length === 0) return;

    const file = input.files[0];
    if (!isProcessableImageFile(file)) return;
    if (processedInputFiles.get(input) === file) return;

    const form = input.closest('form');
    const submitBtn = form?.querySelector('button[type="submit"]');
    const originalBtnText = submitBtn ? submitBtn.innerHTML : '';

    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.style.opacity = '0.7';
      submitBtn.innerHTML = '<span>Memproses foto...</span>';
    }

    try {
      await compressFileInput(input);
    } finally {
      if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.style.opacity = '1';
        submitBtn.innerHTML = originalBtnText;
      }
    }
  });

  // Pastikan form tidak terkirim sebelum proses optimasi/crop selesai
  document.addEventListener('submit', async (e) => {
    const form = e.target;
    if (!form || form.tagName !== 'FORM') return;

    const fileInputs = Array.from(form.querySelectorAll('input[type="file"]'));
    const pendingTasks = fileInputs
      .map((inp) => pendingFileProcessing.get(inp))
      .filter(Boolean);

    if (pendingTasks.length === 0) return;

    e.preventDefault();
    await Promise.allSettled(pendingTasks);
    form.submit();
  });
});
