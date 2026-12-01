{{-- Dialog Konfirmasi & Notifikasi bergaya ABS Cafe (menggantikan alert() & confirm() bawaan browser) --}}
<style>
    #cafe-confirm-modal .cafe-confirm-icon-danger { background-color: rgba(185, 28, 28, 0.12); color: #B91C1C; }
    #cafe-confirm-modal .cafe-confirm-btn-danger { background-color: #B91C1C; color: #F2F5E2; }
    #cafe-confirm-modal .cafe-confirm-btn-danger:hover { background-color: #991B1B; }
    #cafe-confirm-modal .cafe-confirm-icon-primary { background-color: rgba(41, 0, 36, 0.10); color: #290024; }
    #cafe-confirm-modal .cafe-confirm-btn-primary { background-color: #290024; color: #F2F5E2; }
    #cafe-confirm-modal .cafe-confirm-btn-primary:hover { background-color: #775533; }
    #cafe-confirm-modal .cafe-confirm-icon-default { background-color: rgba(119, 85, 51, 0.12); color: #775533; }
    #cafe-confirm-modal .cafe-confirm-btn-default { background-color: #775533; color: #F2F5E2; }
    #cafe-confirm-modal .cafe-confirm-btn-default:hover { background-color: #290024; }
</style>
<div id="cafe-confirm-modal"
     class="fixed inset-0 z-[90] flex items-center justify-center p-4 sm:p-6 overflow-y-auto hidden"
     role="dialog" aria-modal="true" aria-labelledby="cafe-confirm-title">
    <div class="fixed inset-0 bg-[#290024]/45 backdrop-blur-sm transition-opacity" onclick="closeCafeConfirm()"></div>

    <div class="relative w-full max-w-md bg-[#F2F5E2] rounded-2xl shadow-2xl border border-[#E3DEA4] overflow-hidden z-10 p-6 space-y-4">
        <div class="flex items-start gap-3.5">
            <div id="cafe-confirm-icon-wrap"
                 class="w-10 h-10 rounded-2xl bg-[#775533]/12 text-[#775533] flex items-center justify-center shrink-0">
                <svg id="cafe-confirm-svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
            </div>
            <div class="min-w-0 flex-1">
                <h4 id="cafe-confirm-title" class="font-serif text-lg font-bold text-[#290024] leading-snug">Konfirmasi</h4>
                <p id="cafe-confirm-message" class="text-xs text-[#775533] mt-1 leading-relaxed whitespace-pre-line"></p>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-3 border-t border-[#E3DEA4]">
            <button type="button" id="cafe-confirm-cancel" onclick="closeCafeConfirm()"
                    class="px-4 py-2 rounded-full text-xs font-semibold text-[#290024] hover:bg-[#E3DEA4]/60 transition-colors cursor-pointer">
                Batal
            </button>
            <button type="button" id="cafe-confirm-accept" onclick="acceptCafeConfirm()"
                    class="px-5 py-2 rounded-full cafe-confirm-btn-default font-semibold text-xs shadow-sm inline-flex items-center gap-1.5 transition-colors cursor-pointer">
                <svg id="cafe-confirm-accept-svg" class="w-3.5 h-3.5 shrink-0 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"></svg>
                <span id="cafe-confirm-accept-label">Ya, Lanjutkan</span>
            </button>
        </div>
    </div>
</div>

<script>
    (function () {
        let pendingForm = null;
        let pendingResolve = null;
        let isAlertMode = false;

        const ICONS = {
            logout: '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
            danger: '<polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
            warning: '<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
            info: '<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>',
        };

        function openDialog(opts) {
            const modal = document.getElementById('cafe-confirm-modal');
            if (!modal) return;

            const titleEl = document.getElementById('cafe-confirm-title');
            const msgEl = document.getElementById('cafe-confirm-message');
            const cancelBtn = document.getElementById('cafe-confirm-cancel');
            const acceptBtn = document.getElementById('cafe-confirm-accept');
            const acceptLabelEl = document.getElementById('cafe-confirm-accept-label');
            const acceptSvgEl = document.getElementById('cafe-confirm-accept-svg');
            const iconWrap = document.getElementById('cafe-confirm-icon-wrap');
            const svgEl = document.getElementById('cafe-confirm-svg');

            titleEl.textContent = opts.title || 'Konfirmasi';
            msgEl.textContent = opts.message || '';
            cancelBtn.textContent = opts.cancelText || 'Batal';
            acceptLabelEl.textContent = opts.confirmText || 'Ya, Lanjutkan';

            isAlertMode = Boolean(opts.alertOnly);
            cancelBtn.classList.toggle('hidden', isAlertMode);

            const variant = opts.variant || 'default';
            if (variant === 'danger') {
                iconWrap.className = 'w-10 h-10 rounded-2xl cafe-confirm-icon-danger flex items-center justify-center shrink-0';
                acceptBtn.className = 'px-5 py-2 rounded-full cafe-confirm-btn-danger font-semibold text-xs shadow-sm inline-flex items-center gap-1.5 transition-colors cursor-pointer';
            } else if (variant === 'primary') {
                iconWrap.className = 'w-10 h-10 rounded-2xl cafe-confirm-icon-primary flex items-center justify-center shrink-0';
                acceptBtn.className = 'px-5 py-2 rounded-full cafe-confirm-btn-primary font-semibold text-xs shadow-sm inline-flex items-center gap-1.5 transition-colors cursor-pointer';
            } else {
                iconWrap.className = 'w-10 h-10 rounded-2xl cafe-confirm-icon-default flex items-center justify-center shrink-0';
                acceptBtn.className = 'px-5 py-2 rounded-full cafe-confirm-btn-default font-semibold text-xs shadow-sm inline-flex items-center gap-1.5 transition-colors cursor-pointer';
            }

            const iconKey = opts.icon || (variant === 'danger' ? 'danger' : (isAlertMode ? 'info' : 'warning'));
            svgEl.innerHTML = ICONS[iconKey] || ICONS.info;

            if (acceptSvgEl) {
                if (!isAlertMode && (variant === 'danger' || iconKey === 'logout')) {
                    acceptSvgEl.innerHTML = ICONS[variant === 'danger' ? 'danger' : 'logout'];
                    acceptSvgEl.classList.remove('hidden');
                } else {
                    acceptSvgEl.innerHTML = '';
                    acceptSvgEl.classList.add('hidden');
                }
            }

            modal.classList.remove('hidden');
            setTimeout(() => acceptBtn.focus(), 10);
        }

        window.cafeConfirm = function (optionsOrMessage, title) {
            const opts = typeof optionsOrMessage === 'string'
                ? { title: title || 'Konfirmasi', message: optionsOrMessage, confirmText: 'Ya, Lanjutkan', cancelText: 'Batal' }
                : (optionsOrMessage || {});

            return new Promise((resolve) => {
                pendingForm = null;
                pendingResolve = resolve;
                openDialog({ ...opts, alertOnly: false });
            });
        };

        window.cafeAlert = function (optionsOrMessage, title) {
            const opts = typeof optionsOrMessage === 'string'
                ? { title: title || 'Informasi', message: optionsOrMessage, confirmText: 'Mengerti', variant: 'primary', icon: 'info' }
                : { confirmText: 'Mengerti', variant: 'primary', icon: 'info', ...(optionsOrMessage || {}) };

            return new Promise((resolve) => {
                pendingForm = null;
                pendingResolve = resolve;
                openDialog({ ...opts, alertOnly: true });
            });
        };

        document.addEventListener('submit', function (event) {
            const form = event.target;
            if (!form.matches || !form.matches('form[data-cafe-confirm]')) {
                return;
            }

            event.preventDefault();
            pendingForm = form;
            pendingResolve = null;

            openDialog({
                title: form.getAttribute('data-cafe-confirm-title') || 'Keluar dari Sesi?',
                message: form.getAttribute('data-cafe-confirm-message') || 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
                confirmText: form.getAttribute('data-cafe-confirm-accept') || 'Ya, Lanjutkan',
                cancelText: form.getAttribute('data-cafe-confirm-cancel') || 'Batal',
                variant: form.getAttribute('data-cafe-confirm-variant') || 'default',
                icon: form.getAttribute('data-cafe-confirm-icon') || (form.getAttribute('data-cafe-confirm-variant') === 'danger' ? 'danger' : 'logout'),
                alertOnly: false,
            });
        }, true);

        window.closeCafeConfirm = function () {
            const modal = document.getElementById('cafe-confirm-modal');
            if (!modal || modal.classList.contains('hidden')) return;
            modal.classList.add('hidden');
            pendingForm = null;
            if (pendingResolve) {
                const res = pendingResolve;
                pendingResolve = null;
                res(isAlertMode ? undefined : false);
            }
        };

        window.acceptCafeConfirm = function () {
            const modal = document.getElementById('cafe-confirm-modal');
            if (modal) modal.classList.add('hidden');

            if (pendingForm) {
                const formToSubmit = pendingForm;
                pendingForm = null;
                formToSubmit.submit();
                return;
            }

            if (pendingResolve) {
                const res = pendingResolve;
                pendingResolve = null;
                res(isAlertMode ? undefined : true);
            }
        };

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                window.closeCafeConfirm();
            }
        });
    })();
</script>
