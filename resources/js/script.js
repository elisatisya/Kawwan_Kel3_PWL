document.addEventListener('DOMContentLoaded', () => {
    initLandingMenu();
    setupSidebarToggle('dokterMenuToggle', 'dokterSidebar', 'dokterBackdrop');
    setupSidebarToggle('pemilikMenuToggle', 'pemilikSidebar', 'pemilikBackdrop');
    setupSidebarToggle('adminMenuToggle', 'adminSidebar', 'adminBackdrop');
    initSmoothScroll();
    initPasswordToggles();
    initStatCounters();
    initDokterCharts();
    initAdminCharts();
    initFallbackImages();
    initKaderArtikelApi();
    initHewanJenisLainnya();
});

function initLandingMenu() {
    const menuToggle = document.getElementById('menuToggle');
    const navLinks = document.getElementById('navLinks');

    if (!menuToggle || !navLinks) {
        return;
    }

    menuToggle.addEventListener('click', (e) => {
        e.stopPropagation();
        const isOpen = navLinks.classList.toggle('show');

        menuToggle.setAttribute('aria-expanded', String(isOpen));
        menuToggle.setAttribute(
            'aria-label',
            isOpen ? 'Tutup menu' : 'Buka menu'
        );

        const icon = menuToggle.querySelector('i');
        if (icon) {
            icon.classList.toggle('fa-bars', !isOpen);
            icon.classList.toggle('fa-xmark', isOpen);
        }
    });

    navLinks.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            navLinks.classList.remove('show');
            menuToggle.setAttribute('aria-expanded', 'false');
            menuToggle.setAttribute('aria-label', 'Buka menu');

            const icon = menuToggle.querySelector('i');
            if (icon) {
                icon.classList.remove('fa-xmark');
                icon.classList.add('fa-bars');
            }
        });
    });

    document.addEventListener('click', (e) => {
        if (
            navLinks.classList.contains('show') &&
            !navLinks.contains(e.target) &&
            !menuToggle.contains(e.target)
        ) {
            navLinks.classList.remove('show');
            menuToggle.setAttribute('aria-expanded', 'false');
            menuToggle.setAttribute('aria-label', 'Buka menu');

            const icon = menuToggle.querySelector('i');
            if (icon) {
                icon.classList.remove('fa-xmark');
                icon.classList.add('fa-bars');
            }
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && navLinks.classList.contains('show')) {
            navLinks.classList.remove('show');
            menuToggle.setAttribute('aria-expanded', 'false');
            menuToggle.setAttribute('aria-label', 'Buka menu');

            const icon = menuToggle.querySelector('i');
            if (icon) {
                icon.classList.remove('fa-xmark');
                icon.classList.add('fa-bars');
            }
        }
    });
}

function setupSidebarToggle(toggleId, sidebarId, backdropId) {
    const toggle = document.getElementById(toggleId);
    const sidebar = document.getElementById(sidebarId);
    const backdrop = document.getElementById(backdropId);

    if (!toggle || !sidebar) {
        return;
    }

    const setSidebarState = (open) => {
        sidebar.classList.toggle('is-open', open);
        if (backdrop) {
            backdrop.classList.toggle('is-visible', open);
        }
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? 'Tutup navigasi' : 'Buka navigasi');

        const icon = toggle.querySelector('i');
        if (icon) {
            icon.classList.toggle('fa-bars', !open);
            icon.classList.toggle('fa-xmark', open);
        }

        if (window.innerWidth <= 860) {
            document.body.classList.toggle('sidebar-locked', open);
        }
    };

    toggle.addEventListener('click', (e) => {
        e.stopPropagation();
        const isOpen = sidebar.classList.contains('is-open');
        setSidebarState(!isOpen);
    });

    if (backdrop) {
        backdrop.addEventListener('click', () => {
            setSidebarState(false);
        });
    }

    sidebar.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            if (window.innerWidth <= 860) {
                setSidebarState(false);
            }
        });
    });

    document.addEventListener('click', (e) => {
        if (
            sidebar.classList.contains('is-open') &&
            !sidebar.contains(e.target) &&
            !toggle.contains(e.target)
        ) {
            setSidebarState(false);
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && sidebar.classList.contains('is-open')) {
            setSidebarState(false);
        }
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth > 860 && sidebar.classList.contains('is-open')) {
            setSidebarState(false);
        }
    });
}

function initSmoothScroll() {
    document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
        anchor.addEventListener('click', function (e) {
            const targetId = this.getAttribute('href');
            if (!targetId || targetId === '#') return;

            const targetElement = document.querySelector(targetId);
            if (targetElement) {
                e.preventDefault();
                const navbar = document.querySelector('.navbar');
                const navHeight = navbar ? navbar.offsetHeight : 70;
                const elementPosition = targetElement.getBoundingClientRect().top;
                const offsetPosition = elementPosition + window.pageYOffset - navHeight - 10;

                window.scrollTo({
                    top: offsetPosition,
                    behavior: 'smooth',
                });
            }
        });
    });
}

function initPasswordToggles() {
    const passwordToggles = document.querySelectorAll('.password-toggle');
    passwordToggles.forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-target') || (btn.id === 'togglePassword' ? 'password' : null);
            if (!targetId) return;

            const input = document.getElementById(targetId);
            if (!input) return;

            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';

            const icon = btn.querySelector('i');
            if (icon) {
                icon.classList.toggle('fa-eye', !isPassword);
                icon.classList.toggle('fa-eye-slash', isPassword);
            }
        });
    });

    const legacyButtons = document.querySelectorAll('.kw-password-toggle-btn, .kw-auth-show-btn');
    legacyButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-target');
            if (!targetId) return;

            const input = document.getElementById(targetId);
            if (!input) return;

            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';

            if (btn.classList.contains('kw-auth-show-btn')) {
                btn.textContent = isPassword ? 'HIDE' : 'SHOW';
            } else {
                btn.classList.toggle('is-revealed', isPassword);
            }
        });
    });
}

function initStatCounters() {
    document.querySelectorAll('.dokter-stat-value[data-count], .pemilik-stat-value[data-count]').forEach((el) => {
        const target = parseInt(el.dataset.count, 10);
        if (Number.isNaN(target) || target === 0) return;

        const duration = 700;
        const start = performance.now();

        const tick = (now) => {
            const progress = Math.min((now - start) / duration, 1);
            el.textContent = Math.round(target * progress);
            if (progress < 1) requestAnimationFrame(tick);
        };

        el.textContent = '0';
        requestAnimationFrame(tick);
    });
}

function initDokterCharts() {
    const container = document.getElementById('dokterChartContainer');
    const sumber = document.getElementById('dokterChartData');
    const rawJson = container?.dataset?.chart || sumber?.textContent;
    if (!rawJson || typeof Chart === 'undefined') return;

    const grafik = JSON.parse(rawJson);

    Chart.defaults.font.family = "'Inter', sans-serif";
    Chart.defaults.color = '#81766E';

    const harian = document.getElementById('chartHarian');
    if (harian) {
        new Chart(harian, {
            type: 'line',
            data: {
                labels: grafik.harian.labels,
                datasets: [{
                    label: 'Pemeriksaan',
                    data: grafik.harian.data,
                    borderColor: '#FF6B00',
                    backgroundColor: 'rgba(255, 107, 0, 0.10)',
                    pointBackgroundColor: '#FF6B00',
                    pointRadius: 4,
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.35,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#F2EBE6' } },
                    x: { grid: { display: false } },
                },
            },
        });
    }

    const hewan = document.getElementById('chartHewan');
    if (hewan) {
        const palet = ['#FF6B00', '#181310', '#F3A66B', '#81766E', '#B84A00', '#F3DCC9'];
        const labels = grafik.hewan.labels;
        const data = grafik.hewan.data.map(Number);
        const total = data.reduce((a, b) => a + b, 0);

        new Chart(hewan, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: data,
                    backgroundColor: labels.map((_, i) => palet[i % palet.length]),
                    borderWidth: 3,
                    borderColor: '#FFFFFF',
                    hoverOffset: 6,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: {
                    legend: { position: 'bottom', labels: { usePointStyle: true, padding: 14 } },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => {
                                const nilai = Number(ctx.parsed);
                                const persen = total ? Math.round((nilai / total) * 100) : 0;
                                return ` ${ctx.label}: ${nilai} pemeriksaan (${persen}%)`;
                            },
                        },
                    },
                },
            },
        });
    }
}

function initAdminCharts() {
    const sumber = document.getElementById('adminChartData');
    if (!sumber || typeof Chart === 'undefined') return;

    let grafik;
    try {
        grafik = JSON.parse(sumber.textContent);
    } catch (e) {
        return;
    }

    Chart.defaults.font.family = "'Inter', sans-serif";
    Chart.defaults.color = '#81766E';

    // 1. Chart Registrasi & Verifikasi 7 Hari Terakhir
    const ctxRegistrasi = document.getElementById('chartRegistrasi');
    if (ctxRegistrasi && grafik.registrasi) {
        new Chart(ctxRegistrasi, {
            type: 'bar',
            data: {
                labels: grafik.registrasi.labels,
                datasets: [
                    {
                        type: 'bar',
                        label: 'Pendaftar Baru',
                        data: grafik.registrasi.pendaftar,
                        backgroundColor: '#F3DCC9',
                        borderColor: '#FF6B00',
                        borderWidth: 1,
                        borderRadius: 6,
                        maxBarThickness: 28,
                    },
                    {
                        type: 'line',
                        label: 'Diverifikasi',
                        data: grafik.registrasi.terverifikasi,
                        borderColor: '#FF6B00',
                        backgroundColor: 'rgba(255, 107, 0, 0.15)',
                        borderWidth: 2.5,
                        pointBackgroundColor: '#FF6B00',
                        pointRadius: 4,
                        fill: false,
                        tension: 0.3,
                    }
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: { usePointStyle: true, boxWidth: 8, padding: 14 }
                    },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 },
                        grid: { color: '#F2EBE6' },
                    },
                    x: {
                        grid: { display: false },
                    },
                },
            },
        });
    }

    // 2. Chart Komposisi Status Akun
    const ctxStatus = document.getElementById('chartStatus');
    if (ctxStatus && grafik.status) {
        const paletStatus = ['#1E6B37', '#FF6B00', '#DC2626', '#81766E'];
        const total = grafik.status.data.reduce((a, b) => Number(a) + Number(b), 0);

        new Chart(ctxStatus, {
            type: 'doughnut',
            data: {
                labels: grafik.status.labels,
                datasets: [{
                    data: grafik.status.data,
                    backgroundColor: paletStatus,
                    borderWidth: 3,
                    borderColor: '#FFFFFF',
                    hoverOffset: 6,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { usePointStyle: true, padding: 14 }
                    },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => {
                                const val = Number(ctx.parsed);
                                const pct = total ? Math.round((val / total) * 100) : 0;
                                return ` ${ctx.label}: ${val} pengguna (${pct}%)`;
                            },
                        },
                    },
                },
            },
        });
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('profilForm');
    if (!form) return;

    const input = document.getElementById('profilFoto');
    const preview = document.getElementById('profilFotoPreview');
    const inisial = document.getElementById('profilFotoInisial');
    const editables = form.querySelectorAll('[data-edit]');

    const setEditing = (on) => {
        form.classList.toggle('is-editing', on);
        editables.forEach((el) => { el.disabled = !on; });
    };

    setEditing(form.classList.contains('is-editing'));

    const editBtn = document.getElementById('profilEditBtn');
    if (editBtn) editBtn.addEventListener('click', () => setEditing(true));

    if (input) {
        input.addEventListener('change', () => {
            const file = input.files[0];
            if (!file) return;
            preview.src = URL.createObjectURL(file);
            preview.hidden = false;
            if (inisial) inisial.hidden = true;
        });
    }
});

/* ===== KADER: dropdown hewan mengikuti pemilik ===== */
document.addEventListener('DOMContentLoaded', () => {
    const sumber = document.getElementById('kaderHewanData');
    const pemilik = document.getElementById('kaderPemilik');
    const hewan = document.getElementById('kaderHewan');

    if (!pemilik || !hewan) return;

    const rawHewan = pemilik.dataset.hewan || sumber?.textContent;
    if (!rawHewan) return;

    const data = JSON.parse(rawHewan);

    const isiHewan = () => {
        const daftar = data[pemilik.value] || [];
        const terpilih = hewan.dataset.selected || '';

        hewan.innerHTML = '';

        const kosong = document.createElement('option');
        kosong.value = '';
        kosong.textContent = !pemilik.value
            ? 'Pilih pemilik dulu'
            : (daftar.length ? 'Pilih hewan' : 'Pemilik belum punya data hewan');
        hewan.appendChild(kosong);

        daftar.forEach((h) => {
            const opt = document.createElement('option');
            opt.value = h.id;
            opt.textContent = h.ras ? `${h.jenis} (${h.ras})` : h.jenis;
            if (String(h.id) === String(terpilih)) opt.selected = true;
            hewan.appendChild(opt);
        });

        hewan.disabled = daftar.length === 0;
    };

    pemilik.addEventListener('change', () => {
        hewan.dataset.selected = '';
        isiHewan();
    });

    isiHewan();
});

/* ===== KADER: modal pembatalan booking & konfirmasi form ===== */
document.addEventListener('DOMContentLoaded', () => {
    let bookingCancelForm = null;
    const modal = document.getElementById('bookingCancelModal');
    const backBtn = document.getElementById('bookingModalBackBtn');
    const confirmBtn = document.getElementById('bookingModalConfirmBtn');

    const openBookingModal = (button) => {
        if (!modal) return;
        bookingCancelForm = button.closest('form');
        modal.classList.add('show');
    };

    const closeBookingModal = () => {
        if (!modal) return;
        modal.classList.remove('show');
        bookingCancelForm = null;
    };

    const confirmBookingCancel = () => {
        if (bookingCancelForm) {
            bookingCancelForm.submit();
        }
    };

    window.openBookingModal = openBookingModal;
    window.closeBookingModal = closeBookingModal;
    window.confirmBookingCancel = confirmBookingCancel;

    document.querySelectorAll('[data-action="open-booking-modal"]').forEach((btn) => {
        btn.addEventListener('click', () => openBookingModal(btn));
    });

    if (backBtn) {
        backBtn.addEventListener('click', closeBookingModal);
    }

    if (confirmBtn) {
        confirmBtn.addEventListener('click', confirmBookingCancel);
    }

    if (modal) {
        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                closeBookingModal();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                closeBookingModal();
            }
        });
    }

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmed === 'true') {
                return;
            }
            const message = form.getAttribute('data-confirm');
            if (message) {
                event.preventDefault();
                window.kawwanConfirm({
                    title: 'Konfirmasi Tindakan',
                    message: message,
                    type: 'warning',
                    confirmText: 'Ya, Lanjutkan',
                    cancelText: 'Batal',
                    onConfirm: () => {
                        form.dataset.confirmed = 'true';
                        form.submit();
                    },
                });
            }
        });
    });
});

/* ===== PEMILIK: kalkulasi estimasi biaya pemesanan antrean ===== */
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('pemilikBookingForm');
    const totalEl = document.getElementById('pemilikTotalEstimasi');

    if (!form || !totalEl) return;

    const checkboxes = form.querySelectorAll('input[name="layanan_ids[]"][data-biaya]');

    const hitungTotal = () => {
        let total = 0;
        checkboxes.forEach((cb) => {
            if (cb.checked) {
                total += parseInt(cb.getAttribute('data-biaya') || '0', 10);
            }
        });
        totalEl.textContent = 'Rp ' + total.toLocaleString('id-ID');
    };

    checkboxes.forEach((cb) => {
        cb.addEventListener('change', hitungTotal);
    });

    hitungTotal();
});

/* ===== GLOBAL TOAST & CONFIRM DIALOG HELPERS ===== */
function ensureKawwanOverlayDOM() {
    if (!document.getElementById('kawwanToastContainer')) {
        const toastContainer = document.createElement('div');
        toastContainer.className = 'kawwan-toast-container';
        toastContainer.id = 'kawwanToastContainer';
        document.body.appendChild(toastContainer);
    }

    if (!document.getElementById('kawwanConfirmBackdrop')) {
        const backdrop = document.createElement('div');
        backdrop.className = 'kawwan-dialog-backdrop';
        backdrop.id = 'kawwanConfirmBackdrop';
        backdrop.innerHTML = `
            <div class="kawwan-dialog type-primary" id="kawwanConfirmDialog">
                <div class="kawwan-dialog-header">
                    <span class="kawwan-dialog-tag" id="kawwanConfirmTag">Konfirmasi</span>
                    <h3 class="kawwan-dialog-title" id="kawwanConfirmTitle">Konfirmasi Tindakan</h3>
                    <button type="button" class="pemilik-modal-close kawwan-dialog-close" id="kawwanConfirmCancelBtn" title="Tutup" aria-label="Tutup">&times;</button>
                </div>
                <div class="kawwan-dialog-body">
                    <p class="kawwan-dialog-desc" id="kawwanConfirmMessage">Apakah Anda yakin ingin melanjutkan tindakan ini?</p>
                    <div class="kawwan-dialog-box" id="kawwanConfirmDetail" style="display: none;"></div>
                </div>
                <div class="kawwan-dialog-actions">
                    <button type="button" class="btn btn-primary btn-sm" id="kawwanConfirmOkBtn">Lanjutkan</button>
                </div>
            </div>
        `;
        document.body.appendChild(backdrop);
    }
}

window.kawwanToast = function (message, type = 'success', title = null) {
    ensureKawwanOverlayDOM();
    const container = document.getElementById('kawwanToastContainer');
    if (!container) return;

    const titles = {
        success: 'Berhasil',
        warning: 'Perhatian',
        error: 'Terjadi Kesalahan',
        info: 'Informasi',
    };

    const toast = document.createElement('div');
    toast.className = `kawwan-toast is-${type}`;
    toast.innerHTML = `
        <div class="kawwan-toast-header">
            <span class="kawwan-toast-badge">${titles[type] || 'Notifikasi'}</span>
            <button type="button" class="kawwan-toast-close" aria-label="Tutup notifikasi">&times;</button>
        </div>
        ${title ? `<p class="kawwan-toast-title">${title}</p>` : ''}
        <p class="kawwan-toast-message">${message}</p>
        <div class="kawwan-toast-progress"></div>
    `;

    container.appendChild(toast);

    const closeToast = () => {
        toast.classList.add('is-hiding');
        setTimeout(() => toast.remove(), 320);
    };

    toast.querySelector('.kawwan-toast-close').addEventListener('click', closeToast);
    setTimeout(closeToast, 4500);
};

window.kawwanConfirm = function ({
    title = 'Konfirmasi Tindakan',
    message = 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
    detail = null,
    type = 'primary',
    confirmText = 'Lanjutkan',
    cancelText = 'Batal',
    onConfirm = null,
}) {
    ensureKawwanOverlayDOM();
    const backdrop = document.getElementById('kawwanConfirmBackdrop');
    const dialog = document.getElementById('kawwanConfirmDialog');
    const tagEl = document.getElementById('kawwanConfirmTag');
    const titleEl = document.getElementById('kawwanConfirmTitle');
    const msgEl = document.getElementById('kawwanConfirmMessage');
    const detailEl = document.getElementById('kawwanConfirmDetail');
    const cancelBtn = document.getElementById('kawwanConfirmCancelBtn');
    const okBtn = document.getElementById('kawwanConfirmOkBtn');

    if (!backdrop) return;

    dialog.className = `kawwan-dialog type-${type}`;

    const tags = {
        success: 'Persetujuan',
        danger: 'Tindakan Berisiko',
        warning: 'Peringatan',
        primary: 'Konfirmasi',
    };
    tagEl.textContent = tags[type] || 'Konfirmasi';

    titleEl.textContent = title;
    msgEl.innerHTML = message;

    if (detail) {
        detailEl.innerHTML = detail;
        detailEl.style.display = 'block';
    } else {
        detailEl.style.display = 'none';
    }

    cancelBtn.className = 'pemilik-modal-close kawwan-dialog-close';
    cancelBtn.innerHTML = '&times;';
    cancelBtn.title = cancelText;
    cancelBtn.setAttribute('aria-label', cancelText);
    okBtn.textContent = confirmText;

    if (type === 'danger') {
        okBtn.className = 'btn btn-danger btn-sm';
    } else if (type === 'success') {
        okBtn.className = 'btn btn-action is-approve btn-sm';
    } else {
        okBtn.className = 'btn btn-primary btn-sm';
    }

    backdrop.classList.add('is-open');

    const cleanup = () => {
        backdrop.classList.remove('is-open');
        cancelBtn.onclick = null;
        okBtn.onclick = null;
    };

    cancelBtn.onclick = cleanup;
    okBtn.onclick = () => {
        cleanup();
        if (typeof onConfirm === 'function') {
            onConfirm();
        }
    };

    backdrop.onclick = (e) => {
        if (e.target === backdrop) {
            cleanup();
        }
    };
};

function detectCurrentRoleLabel() {
    const roleEl = document.querySelector('.admin-user-role, .dokter-user-role, .pemilik-user-role');
    if (roleEl && roleEl.textContent.trim()) {
        return roleEl.textContent.trim().toLowerCase();
    }
    const path = window.location.pathname;
    if (path.startsWith('/dokter')) return 'dokter hewan';
    if (path.startsWith('/kader')) return 'kader puskesmas';
    if (path.startsWith('/pemilik')) return 'pemilik hewan';
    return 'administrator';
}

window.confirmLogout = function (customRole = null, formElement = null) {
    const roleName = (customRole || detectCurrentRoleLabel()).toLowerCase();
    const targetForm =
        formElement ||
        document.getElementById('formLogout') ||
        document.querySelector('form.admin-logout, form.dokter-logout, form.pemilik-logout');

    window.kawwanConfirm({
        title: 'Konfirmasi Keluar',
        message: `Apakah Anda yakin ingin mengakhiri sesi ${roleName} dan keluar dari sistem?`,
        type: 'warning',
        confirmText: 'Ya, Keluar',
        cancelText: 'Tetap di Sini',
        onConfirm: () => {
            if (targetForm) {
                targetForm.dataset.confirmed = 'true';
                targetForm.submit();
            }
        },
    });
};

document.addEventListener('DOMContentLoaded', () => {
    ensureKawwanOverlayDOM();

    document.querySelectorAll('form.dokter-logout, form.pemilik-logout, form.admin-logout').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (form.dataset.confirmed === 'true') {
                return;
            }
            e.preventDefault();
            const roleLabel = form.getAttribute('data-role') || detectCurrentRoleLabel();
            window.confirmLogout(roleLabel, form);
        });
    });
});

/* ===== LANDING PAGE: MODAL DETAIL LAYANAN KAWWAN ===== */
const KAWWAN_LAYANAN_DATA = {
    hewan: {
        tag: "Data Hewan Peliharaan",
        title: "Manajemen Data Hewan",
        desc: "Simpan profil lengkap hewan kesayangan Anda, mulai dari nama, jenis, ras, jenis kelamin, tanggal lahir, hingga ciri fisik. Data ini akan otomatis terhubung dengan setiap proses antrean dan catatan rekam medis dokter.",
        jam: "Akses 24 Jam Mandiri",
        hari: "Tersedia Setiap Hari",
        dokter: "Terkoneksi ke Dokter & Kader",
        akses: "Data Terproteksi & Akurat",
        url: "/pemilik/hewan",
        actionText: "Buka Kelola Data Hewan",
        loginText: "Login untuk Kelola Data",
        points: [
            "Pencatatan identitas resmi anabul untuk kepastian riwayat medis.",
            "Kemudahan mendaftarkan lebih dari satu hewan dalam satu akun.",
            "Mempercepat verifikasi oleh kader saat tiba di klinik/puskesmas.",
            "Pembaruan data hewan kapan saja tanpa birokrasi rumit."
        ]
    },
    antrean: {
        tag: "Pemesanan Jadwal & Antrean",
        title: "Pemesanan Antrean Online",
        desc: "Pilih tanggal, jam operasional, dan dokter spesialis yang bertugas secara real-time. Dapatkan estimasi antrean yang jelas sehingga Anda tidak perlu menunggu lama di ruang tunggu puskeswan.",
        jam: "08.00 - 15.30 WIB",
        hari: "Senin s/d Sabtu",
        dokter: "drh. Amanda / drh. Reza",
        akses: "Sistem Kuota Terintegrasi",
        url: "/pemilik/jadwal",
        actionText: "Lihat Jadwal & Pesan Antrean",
        loginText: "Login untuk Pesan Antrean",
        points: [
            "Melihat kuota pasien yang masih tersedia pada setiap sesi layanan.",
            "Pilih layanan yang diinginkan: Vaksinasi, Pemeriksaan Umum, atau Konsultasi.",
            "Konfirmasi status pemesanan secara transparan dan terdata aman.",
            "Pemberitahuan nomor antrean langsung di perangkat Anda."
        ]
    },
    riwayat: {
        tag: "Catatan Medis & Pemeriksaan",
        title: "Rekam Medis Digital Hewan",
        desc: "Pantau riwayat kesehatan, diagnosa penyakit, tindakan medis, resep obat, serta catatan khusus dari dokter hewan pemeriksa yang tersimpan secara terstruktur dan aman.",
        jam: "Akses Riwayat 24 Jam",
        hari: "Tersedia Kapan Saja",
        dokter: "Diverifikasi Tim Dokter Resmi",
        akses: "Privasi Terjaga Antar Pemilik",
        url: "/pemilik/pemesanan",
        actionText: "Lihat Riwayat Pemeriksaan",
        loginText: "Login untuk Lihat Riwayat",
        points: [
            "Riwayat catatan medis tersimpan permanen dan tidak hilang.",
            "Melihat rincian tindakan dan instruksi perawatan dari dokter.",
            "Mempermudah penanganan saat pemeriksaan berkala atau rujukan.",
            "Hanya bisa diakses oleh pemilik hewan yang bersangkutan."
        ]
    }
};

window.openLayananModal = function(key) {
    const data = KAWWAN_LAYANAN_DATA[key];
    if (!data) return;

    const modal = document.getElementById('modalLayanan');
    if (!modal) return;

    const tagEl = document.getElementById('modalLayananTag');
    const titleEl = document.getElementById('modalLayananTitle');
    const descEl = document.getElementById('modalLayananDesc');
    const jamEl = document.getElementById('modalLayananJam');
    const hariEl = document.getElementById('modalLayananHari');
    const dokterEl = document.getElementById('modalLayananDokter');
    const aksesEl = document.getElementById('modalLayananAkses');

    if (tagEl) tagEl.textContent = data.tag;
    if (titleEl) titleEl.textContent = data.title;
    if (descEl) descEl.textContent = data.desc;
    if (jamEl) jamEl.textContent = data.jam;
    if (hariEl) hariEl.textContent = data.hari;
    if (dokterEl) dokterEl.textContent = data.dokter;
    if (aksesEl) aksesEl.textContent = data.akses;

    const actionBtn = document.getElementById('modalActionBtn');
    const actionText = document.getElementById('modalActionText');
    if (actionBtn && actionText) {
        actionBtn.href = data.url;
        actionText.textContent = data.actionText;
    }

    const loginText = document.getElementById('modalLoginText');
    if (loginText) {
        loginText.textContent = data.loginText || "Login untuk Akses";
    }

    const pointsList = document.getElementById('modalLayananPoints');
    if (pointsList) {
        pointsList.innerHTML = '';
        data.points.forEach(point => {
            const li = document.createElement('li');
            li.textContent = point;
            pointsList.appendChild(li);
        });
    }

    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
};

window.closeLayananModal = function() {
    const modal = document.getElementById('modalLayanan');
    if (modal) {
        modal.classList.remove('active');
    }
    document.body.style.overflow = '';
};

window.confirmLoginFirst = function(fiturName) {
    if (window.kawwanToast) {
        window.kawwanToast(`Silakan login terlebih dahulu untuk mengakses ${fiturName}.`, 'warning', 'Login Diperlukan');
    }
    return true;
};

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        window.closeLayananModal();
    }
});

/* ============================================================
   PEMBAYARAN ONLINE — Toggle metode & info rekening/QR
   ============================================================ */

/** Data rekening / no. e-wallet (sesuaikan di sini) */
const KAWWAN_PAYMENT_INFO = {
    qris: {
        type: 'qris',
    },
    gopay: {
        type: 'transfer',
        label: 'Nomor GoPay',
        no: '0812-3456-7890',
        name: 'KAWWAN Puskesmas',
    },
    ovo: {
        type: 'transfer',
        label: 'Nomor OVO',
        no: '0812-3456-7890',
        name: 'KAWWAN Puskesmas',
    },
    dana: {
        type: 'transfer',
        label: 'Nomor DANA',
        no: '0812-3456-7890',
        name: 'KAWWAN Puskesmas',
    },
    transfer_bca: {
        type: 'transfer',
        label: 'No. Rekening BCA',
        no: '1234567890',
        name: 'KAWWAN Puskesmas',
    },
    transfer_bri: {
        type: 'transfer',
        label: 'No. Rekening BRI',
        no: '0987654321',
        name: 'KAWWAN Puskesmas',
    },
    transfer_mandiri: {
        type: 'transfer',
        label: 'No. Rekening Mandiri',
        no: '1122334455',
        name: 'KAWWAN Puskesmas',
    },
    transfer_bni: {
        type: 'transfer',
        label: 'No. Rekening BNI',
        no: '5544332211',
        name: 'KAWWAN Puskesmas',
    },
};

function togglePayInfo(selectEl, pemesananId) {
    const val = selectEl.value;
    const infoPanel  = document.getElementById('pay-info-'     + pemesananId);
    const qrWrap     = document.getElementById('pay-qr-'       + pemesananId);
    const transWrap  = document.getElementById('pay-transfer-' + pemesananId);
    const rekLabel   = document.getElementById('pay-rek-label-'+ pemesananId);
    const rekNo      = document.getElementById('pay-rek-no-'   + pemesananId);
    const rekName    = document.getElementById('pay-rek-name-' + pemesananId);
    const submitBtn  = document.getElementById('pay-btn-'      + pemesananId);

    if (!infoPanel || !val) {
        if (infoPanel) infoPanel.style.display = 'none';
        if (submitBtn) submitBtn.style.display = 'none';
        return;
    }

    const info = KAWWAN_PAYMENT_INFO[val];
    if (!info) return;

    // Tampilkan panel utama
    infoPanel.style.display = 'block';
    submitBtn.style.display  = 'inline-flex';

    if (info.type === 'qris') {
        qrWrap.style.display    = 'block';
        transWrap.style.display = 'none';
    } else {
        qrWrap.style.display    = 'none';
        transWrap.style.display = 'block';
        rekLabel.textContent    = info.label;
        rekNo.textContent       = info.no;
        rekName.textContent     = 'a.n. ' + info.name;
    }
}

window.togglePayInfo = togglePayInfo;

// File input label feedback
document.addEventListener('change', function (e) {
    if (e.target && e.target.classList.contains('pay-file-input')) {
        const form = e.target.closest('form');
        if (!form) return;
        const fnameEl = form.querySelector('.pay-file-name');
        if (fnameEl) {
            fnameEl.textContent = e.target.files[0]
                ? e.target.files[0].name
                : 'Belum ada file dipilih';
        }
    }
});

/* ===== LOGOUT OTOMATIS: keluar jika tidak ada aktivitas (semua role) ===== */
document.addEventListener('DOMContentLoaded', () => {
    // 1. Setelah dialihkan ke halaman login/landing, beri tahu bahwa sesi berakhir.
    //    Bagian ini sengaja di atas pengecekan form logout, karena halaman login
    //    tidak punya form logout.
    if (sessionStorage.getItem('kawwanSesiHabis')) {
        sessionStorage.removeItem('kawwanSesiHabis');
        window.kawwanToast(
            'Sesi Anda berakhir karena tidak ada aktivitas. Silakan masuk kembali.',
            'warning',
            'Sesi Berakhir'
        );
    }

    // 2. Batas diam sebelum keluar otomatis, dalam DETIK (ubah angka ini saja)
    const BATAS_DETIK = 900; // 900 = 15 menit. Untuk tes: 20

    const formKeluar =
        document.getElementById('formLogout') ||
        document.querySelector('form[action$="/logout"]');

    if (!formKeluar) return; // halaman login/landing tidak ikut menghitung

    let timer;
    const mulaiLagi = () => {
        clearTimeout(timer);
        timer = setTimeout(() => {
            sessionStorage.setItem('kawwanSesiHabis', '1'); // penanda untuk pesan
            formKeluar.dataset.confirmed = 'true';
            formKeluar.submit();
        }, BATAS_DETIK * 1000);
    };

    ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart'].forEach((ev) => {
        window.addEventListener(ev, mulaiLagi, { passive: true });
    });

    mulaiLagi();
});


/* ============================================================
   GAMBAR FALLBACK AMAN (TANPA INLINE ONERROR)
   ============================================================ */
function initFallbackImages() {
    document.querySelectorAll('img[data-fallback-src]').forEach((img) => {
        const applyFallback = () => {
            const fallback = img.getAttribute('data-fallback-src');
            if (fallback && img.getAttribute('src') !== fallback) {
                img.setAttribute('src', fallback);
            }
        };

        img.addEventListener('error', applyFallback, { once: true });

        if (img.complete && img.naturalWidth === 0) {
            applyFallback();
        }
    });
}

/* ============================================================
   FITUR ARTIKEL BERBASIS NEWSDATA.IO API (ROLE KADER)
   ============================================================ */
function initKaderArtikelApi() {
    const panel = document.getElementById('kaderArtikelApi');
    if (!panel) {
        return;
    }

    const searchUrl = panel.dataset.searchUrl;
    const importUrl = panel.dataset.importUrl;
    const csrfToken = panel.dataset.csrf;
        const defaultImg = panel.dataset.defaultImg || '/images/klinik-hewan.png';

    const keywordInput = document.getElementById('api-keyword');
    const searchBtn = document.getElementById('btn-search-api');
    const statusEl = document.getElementById('api-status');
    const resultsEl = document.getElementById('api-results');
    const tagButtons = Array.from(panel.querySelectorAll('.kawwan-tag-btn'));

    if (!keywordInput || !searchBtn || !statusEl || !resultsEl) {
        return;
    }

    const escapeHtml = (str) => String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    const setStatus = (message, type = 'info') => {
        statusEl.textContent = message;
        statusEl.className = 'kawwan-api-status is-visible is-' + type;
    };

    let nomorPencarian = 0;

    async function cariArtikel(keyword) {
        const q = String(keyword || '').trim() || 'kesehatan hewan';
        keywordInput.value = q;

        const idPencarian = ++nomorPencarian;

        searchBtn.disabled = true;
        setStatus('Mengambil data artikel dari internet...', 'loading');
        resultsEl.innerHTML = '';

        try {
            const res = await fetch(`${searchUrl}?q=${encodeURIComponent(q)}`, {
                headers: { Accept: 'application/json' },
            });
            const json = await res.json();

            if (idPencarian !== nomorPencarian) {
                return;
            }

            if (!res.ok) {
                throw new Error(json.message || 'Gagal mengambil artikel dari API.');
            }

            const items = (Array.isArray(json.data) ? json.data : [])
                .filter((item, i, semua) => semua.findIndex((x) => x.link === item.link) === i);

            if (!items.length) {
                setStatus('Artikel tidak ditemukan untuk kata kunci tersebut. Coba topik lain.', 'empty');
                return;
            }

            setStatus(`Ditemukan ${items.length} artikel untuk topik "${q}":`, 'success');

            items.forEach((item, idx) => {
                const card = document.createElement('article');
                card.className = 'kawwan-article-card';

                const imgSrc = item.gambar || defaultImg;
                const sumberText = item.sumber || 'Sumber Eksternal';
                const ringkasanText = (item.ringkasan || 'Baca selengkapnya pada situs sumber.').slice(0, 120);

                card.innerHTML = `
                    <div class="kawwan-article-media">
                        <img src="${escapeHtml(imgSrc)}" alt="${escapeHtml(item.judul)}" data-fallback-src="${escapeHtml(defaultImg)}">
                    </div>
                    <div class="kawwan-article-body">
                        <small class="kawwan-article-source">
                            <i class="fa-solid fa-globe"></i> ${escapeHtml(sumberText)}
                        </small>
                        <h4 class="kawwan-article-title">
                            <a href="${escapeHtml(item.link)}" target="_blank" rel="noopener noreferrer">
                                ${escapeHtml(item.judul)}
                            </a>
                        </h4>
                        <p class="kawwan-article-excerpt">${escapeHtml(ringkasanText)}${ringkasanText.length >= 120 ? '...' : ''}</p>
                    </div>
                    <div class="kawwan-article-footer">
                        <button type="button"
                                id="btn-imp-${idx}"
                                class="kawwan-btn-primary kawwan-btn-import ${item.sudah_diimpor ? 'is-imported' : ''}"
                                ${item.sudah_diimpor ? 'disabled' : ''}>
                            <i class="fa-solid ${item.sudah_diimpor ? 'fa-check' : 'fa-download'}"></i>
                            <span>${item.sudah_diimpor ? 'Sudah Diimpor' : 'Impor & Publish'}</span>
                        </button>
                    </div>
                `;

                resultsEl.appendChild(card);

                const imgEl = card.querySelector('img[data-fallback-src]');
                if (imgEl) {
                    imgEl.addEventListener('error', () => {
                        if (imgEl.getAttribute('src') !== defaultImg) {
                            imgEl.setAttribute('src', defaultImg);
                        }
                    }, { once: true });
                }

                if (!item.sudah_diimpor) {
                    const btn = card.querySelector(`#btn-imp-${idx}`);
                    const qLower = q.toLowerCase();
                    const inferredKategori = qLower.includes('vaksin') || qLower.includes('rabies')
                        ? 'Vaksinasi'
                        : qLower.includes('nutrisi') || qLower.includes('makan')
                            ? 'Nutrisi'
                            : qLower.includes('rawat')
                                ? 'Perawatan'
                                : 'Kesehatan';

                    btn.addEventListener('click', async () => {
                        btn.disabled = true;
                        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>Menyimpan...</span>';

                        try {
                            const impRes = await fetch(importUrl, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    Accept: 'application/json',
                                    'X-CSRF-TOKEN': csrfToken,
                                },
                                body: JSON.stringify({
                                    judul: item.judul,
                                    link: item.link,
                                    sumber: item.sumber || null,
                                    ringkasan: item.ringkasan || null,
                                    gambar: item.gambar || null,
                                    kategori: inferredKategori,
                                    status: 'published',
                                }),
                            });

                            const impJson = await impRes.json();

                            if (!impRes.ok) {
                                const errMsg = impJson.message || 'Gagal mengimpor artikel.';
                                throw new Error(errMsg);
                            }

                            btn.classList.add('is-imported');
                            btn.innerHTML = '<i class="fa-solid fa-check"></i> <span>Sudah Diimpor</span>';
                            setStatus(`Artikel "${item.judul}" berhasil diimpor & dipublikasikan. Memuat ulang daftar...`, 'success');
                            setTimeout(() => window.location.reload(), 900);
                        } catch (err) {
                            btn.disabled = false;
                            btn.innerHTML = '<i class="fa-solid fa-download"></i> <span>Impor & Publish</span>';
                            setStatus(err.message || 'Terjadi kesalahan saat mengimpor artikel.', 'error');
                        }
                    });
                }
            });
        } catch (err) {
            setStatus(err.message || 'Gagal terhubung ke server.', 'error');
        } finally {
            searchBtn.disabled = false;
        }
    }

    searchBtn.addEventListener('click', () => cariArtikel(keywordInput.value));

    keywordInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            cariArtikel(keywordInput.value);
        }
    });

    tagButtons.forEach((tagBtn) => {
        tagBtn.addEventListener('click', () => {
            tagButtons.forEach((b) => b.classList.remove('is-active'));
            tagBtn.classList.add('is-active');
            cariArtikel(tagBtn.dataset.q || 'kesehatan hewan');
        });
    });
}


/* ============================================================
   MODAL TAMBAH / EDIT HEWAN (PEMILIK HEWAN)
   ============================================================ */
function openHewanModal() {
    const modal = document.getElementById('modalHewan');
    const form = document.getElementById('formModalHewan');
    if (!modal) return;

    if (form) {
        form.action = modal.dataset.storeUrl || form.action;
        const methodInput = document.getElementById('modalHewanMethod');
        if (methodInput) methodInput.value = 'POST';
        document.getElementById('modalHewanTitle').textContent = 'Tambah Hewan Baru';
        document.getElementById('modalHewanDesc').textContent = 'Lengkapi data dasar hewan peliharaan Anda.';
        document.getElementById('modalHewanSubmitBtn').textContent = 'Simpan Hewan';

        const jenisEl = document.getElementById('jenis');
        const lainnyaEl = document.getElementById('jenis_lainnya');
        const lainnyaGroup = document.getElementById('jenisLainnyaGroup');
        if (jenisEl) jenisEl.value = '';
        if (lainnyaEl) {
            lainnyaEl.value = '';
            lainnyaEl.required = false;
        }
        if (lainnyaGroup) lainnyaGroup.hidden = true;
        if (document.getElementById('ras')) document.getElementById('ras').value = '';
        if (document.getElementById('jenis_kelamin')) document.getElementById('jenis_kelamin').value = '';
        if (document.getElementById('tanggal_lahir')) document.getElementById('tanggal_lahir').value = '';
    }

    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
}

function openEditHewanModal(triggerBtn) {
    const modal = document.getElementById('modalHewan');
    const form = document.getElementById('formModalHewan');
    if (!modal || !form || !triggerBtn) return;

    let data = {};
    try {
        data = JSON.parse(triggerBtn.getAttribute('data-hewan') || '{}');
    } catch {
        return;
    }

    form.action = data.update_url || '';
    const methodInput = document.getElementById('modalHewanMethod');
    if (methodInput) methodInput.value = 'PUT';
    document.getElementById('modalHewanTitle').textContent = 'Edit Data Hewan';
    document.getElementById('modalHewanDesc').textContent = 'Perbarui informasi hewan peliharaan yang dipilih.';
    document.getElementById('modalHewanSubmitBtn').textContent = 'Simpan Perubahan';

    const jenisStandar = ['Kucing', 'Anjing', 'Kelinci', 'Burung'];
    const jenisSelect = document.getElementById('jenis');
    const lainnyaGroup = document.getElementById('jenisLainnyaGroup');
    const lainnyaInput = document.getElementById('jenis_lainnya');
    const rawJenis = String(data.jenis || '').trim();
    const matched = jenisStandar.find((j) => j.toLowerCase() === rawJenis.toLowerCase());

    if (jenisSelect) {
        if (matched) {
            jenisSelect.value = matched;
            if (lainnyaGroup) lainnyaGroup.hidden = true;
            if (lainnyaInput) {
                lainnyaInput.value = '';
                lainnyaInput.required = false;
            }
        } else if (rawJenis) {
            jenisSelect.value = 'Lainnya';
            if (lainnyaGroup) lainnyaGroup.hidden = false;
            if (lainnyaInput) {
                lainnyaInput.value = rawJenis.toLowerCase() === 'lainnya' ? '' : rawJenis;
                lainnyaInput.required = true;
            }
        }
    }

    if (document.getElementById('ras')) document.getElementById('ras').value = data.ras || '';
    if (document.getElementById('jenis_kelamin')) document.getElementById('jenis_kelamin').value = data.jenis_kelamin || '';
    if (document.getElementById('tanggal_lahir')) document.getElementById('tanggal_lahir').value = data.tanggal_lahir || '';

    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
}

function closeHewanModal() {
    const modal = document.getElementById('modalHewan');
    if (!modal) return;
    const redirectUrl = modal.getAttribute('data-edit-redirect');
    if (redirectUrl) {
        window.location.href = redirectUrl;
        return;
    }
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
}

window.openHewanModal = openHewanModal;
window.openEditHewanModal = openEditHewanModal;
window.closeHewanModal = closeHewanModal;

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && document.getElementById('modalHewan')?.classList.contains('is-open')) {
        closeHewanModal();
    }
});


/* ============================================================
   TOGGLE INPUT "JENIS HEWAN LAINNYA" (PEMILIK HEWAN)
   ============================================================ */
function initHewanJenisLainnya() {
    const jenisSelect = document.getElementById('jenis');
    const lainnyaGroup = document.getElementById('jenisLainnyaGroup');
    const lainnyaInput = document.getElementById('jenis_lainnya');

    if (!jenisSelect || !lainnyaGroup || !lainnyaInput) {
        return;
    }

    const syncVisibility = (shouldFocus = false) => {
        const isLainnya = jenisSelect.value.toLowerCase() === 'lainnya';
        lainnyaGroup.hidden = !isLainnya;
        lainnyaInput.required = isLainnya;

        if (isLainnya && shouldFocus) {
            lainnyaInput.focus();
        } else if (!isLainnya) {
            lainnyaInput.value = '';
        }
    };

    syncVisibility(false);
    jenisSelect.addEventListener('change', () => syncVisibility(true));
}


/* ============================================================
   MODAL PEMBAYARAN ONLINE (PEMILIK HEWAN)
   ============================================================ */
function openBayarModal(triggerBtn) {
    const modal = document.getElementById('modalBayar');
    const form = document.getElementById('modalBayarForm');
    if (!modal || !form || !triggerBtn) return;

    const jumlah = parseInt(triggerBtn.dataset.jumlah || '0', 10);
    const formattedRp = 'Rp ' + jumlah.toLocaleString('id-ID');

    form.action = triggerBtn.dataset.action || '';
    modal.dataset.cekVoucherUrl = triggerBtn.dataset.cekVoucherUrl || '';
    modal.dataset.baseJumlah = String(jumlah);

    document.getElementById('payModalJumlahInput').value = String(jumlah);
    document.getElementById('payModalHewan').textContent = triggerBtn.dataset.hewan || '-';
    document.getElementById('payModalJadwal').textContent = triggerBtn.dataset.jadwal || '-';
    document.getElementById('payModalLayanan').textContent = triggerBtn.dataset.layanan || '-';
    document.getElementById('payModalTotal').textContent = formattedRp;

    const subtotalEl = document.getElementById('payModalSubtotal');
    const breakdownEl = document.getElementById('payModalBreakdown');
    if (subtotalEl) subtotalEl.textContent = formattedRp;
    if (breakdownEl) breakdownEl.hidden = true;

    clearVoucherBayar();

    const metodeSelect = document.getElementById('payModalMetode');
    if (metodeSelect) metodeSelect.value = '';
    updateModalPayInfo('');

    const fileInput = document.getElementById('payModalBukti');
    const fileName = document.getElementById('payModalFileName');
    const preview = document.getElementById('payModalPreview');
    if (fileInput) fileInput.value = '';
    if (fileName) fileName.textContent = 'Klik untuk memilih gambar bukti (JPG, PNG, WEBP)';
    if (preview) {
        preview.hidden = true;
        preview.removeAttribute('src');
    }

    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
}

function getBayarVoucherList() {
    const modal = document.getElementById('modalBayar');
    if (!modal) return [];
    try {
        const parsed = JSON.parse(modal.dataset.vouchers || '[]');
        return Array.isArray(parsed) ? parsed : [];
    } catch {
        return [];
    }
}

function renderVoucherChipsBayar(selectedMetode = '') {
    const wrap = document.getElementById('payVoucherChips');
    if (!wrap) return;

    const list = getBayarVoucherList();
    if (!list.length) {
        wrap.hidden = true;
        wrap.innerHTML = '';
        return;
    }

    const activeUserVoucherId = document.getElementById('payModalUserVoucherId')?.value || '';
    const activeKode = (document.getElementById('payModalKodeVoucherHidden')?.value || '').toUpperCase();

    wrap.hidden = false;
    wrap.innerHTML = '';

    list.forEach((item) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'pay-voucher-chip';

        const syaratMetode = Array.isArray(item.syarat_metode_pembayaran) ? item.syarat_metode_pembayaran : [];
        const isMethodSpecific = syaratMetode.length > 0;
        const isEligibleMethod = !isMethodSpecific || (selectedMetode && syaratMetode.includes(selectedMetode));

        const isActive = (item.user_voucher_id && String(item.user_voucher_id) === activeUserVoucherId)
            || (!item.user_voucher_id && item.kode && item.kode.toUpperCase() === activeKode);

        if (isActive) {
            btn.classList.add('is-active');
        }
        if (isMethodSpecific && selectedMetode && !isEligibleMethod) {
            btn.classList.add('is-ineligible');
        }

        const labelSyarat = Array.isArray(item.metode_labels) && item.metode_labels.length
            ? `Khusus ${item.metode_labels.join(', ')}`
            : (item.tipe_label || 'Promo');
        const sisaLabel = item.sisa_pakai_user !== null && item.sisa_pakai_user !== undefined
            ? ` · Sisa ${item.sisa_pakai_user}x`
            : '';

        btn.title = `${item.nama || item.kode} (-${item.diskon_persen}% · ${labelSyarat}${sisaLabel})`;
        btn.innerHTML = `<span class="pay-voucher-chip-top"><strong>${escapeHtmlSimple(item.kode)}</strong> <span class="pay-voucher-chip-disc">-${item.diskon_persen}%</span></span><small class="pay-voucher-chip-meta">${escapeHtmlSimple((item.nama || labelSyarat) + sisaLabel)}</small>`;
        btn.addEventListener('click', () => {
            const metodeSelect = document.getElementById('payModalMetode');
            if (isMethodSpecific && syaratMetode.length === 1 && metodeSelect && metodeSelect.value !== syaratMetode[0]) {
                metodeSelect.value = syaratMetode[0];
                const uvHidden = document.getElementById('payModalUserVoucherId');
                const kodeHiddenEl = document.getElementById('payModalKodeVoucherHidden');
                if (uvHidden) uvHidden.value = '';
                if (kodeHiddenEl) kodeHiddenEl.value = '';
                updateModalPayInfo(syaratMetode[0]);
            }
            const inputKode = document.getElementById('payModalKodeVoucherInput');
            if (inputKode) inputKode.value = item.kode || '';
            cekVoucherBayar(item.user_voucher_id || null, item.kode || '');
        });

        wrap.appendChild(btn);
    });
}

function escapeHtmlSimple(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function showVoucherFeedback(message, isSuccess) {
    const el = document.getElementById('payVoucherFeedback');
    if (!el) return;
    if (!message) {
        el.hidden = true;
        el.textContent = '';
        el.className = 'pay-voucher-feedback';
        return;
    }
    el.hidden = false;
    el.textContent = message;
    el.className = 'pay-voucher-feedback ' + (isSuccess ? 'is-success' : 'is-error');
}

function clearVoucherBayar(preserveInput = false, feedbackMsg = '', isSuccess = false) {
    const modal = document.getElementById('modalBayar');
    const baseJumlah = parseInt(modal?.dataset?.baseJumlah || '0', 10);
    const formattedRp = 'Rp ' + baseJumlah.toLocaleString('id-ID');

    const uvInput = document.getElementById('payModalUserVoucherId');
    const kodeHidden = document.getElementById('payModalKodeVoucherHidden');
    const kodeInput = document.getElementById('payModalKodeVoucherInput');
    const clearBtn = document.getElementById('payClearVoucherBtn');
    const jumlahInput = document.getElementById('payModalJumlahInput');
    const totalEl = document.getElementById('payModalTotal');
    const breakdownEl = document.getElementById('payModalBreakdown');

    if (uvInput) uvInput.value = '';
    if (kodeHidden) kodeHidden.value = '';
    if (!preserveInput && kodeInput) kodeInput.value = '';
    if (clearBtn) clearBtn.hidden = true;
    if (jumlahInput) jumlahInput.value = String(baseJumlah);
    if (totalEl) totalEl.textContent = formattedRp;
    if (breakdownEl) breakdownEl.hidden = true;

    const metode = document.getElementById('payModalMetode')?.value || '';
    renderVoucherChipsBayar(metode);
    showVoucherFeedback(feedbackMsg, isSuccess);
}

function applyKodeVoucherBayar() {
    const kode = (document.getElementById('payModalKodeVoucherInput')?.value || '').trim().toUpperCase();
    if (!kode) {
        clearVoucherBayar(false, 'Masukkan kode voucher terlebih dahulu.', false);
        return;
    }
    cekVoucherBayar(null, kode);
}

async function cekVoucherBayar(userVoucherId = null, kodeVoucher = '') {
    const modal = document.getElementById('modalBayar');
    const form = document.getElementById('modalBayarForm');
    const cekUrl = modal?.dataset?.cekVoucherUrl || '';
    if (!modal || !form || !cekUrl) return;

    const metode = document.getElementById('payModalMetode')?.value || '';
    const token = form.querySelector('input[name="_token"]')?.value || '';

    try {
        const res = await fetch(cekUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': token,
            },
            body: JSON.stringify({
                metode: metode,
                kode_voucher: kodeVoucher,
                user_voucher_id: userVoucherId,
            }),
        });

        const data = await res.json();

        if (!res.ok || !data.valid) {
            clearVoucherBayar(true, data.pesan || 'Voucher tidak dapat diterapkan.', false);
            return;
        }

        const uvInput = document.getElementById('payModalUserVoucherId');
        const kodeHidden = document.getElementById('payModalKodeVoucherHidden');
        const kodeInput = document.getElementById('payModalKodeVoucherInput');
        const clearBtn = document.getElementById('payClearVoucherBtn');
        const jumlahInput = document.getElementById('payModalJumlahInput');
        const totalEl = document.getElementById('payModalTotal');
        const breakdownEl = document.getElementById('payModalBreakdown');
        const subtotalEl = document.getElementById('payModalSubtotal');
        const diskonEl = document.getElementById('payModalDiskonText');

        if (uvInput) uvInput.value = data.user_voucher_id ? String(data.user_voucher_id) : '';
        if (kodeHidden) kodeHidden.value = data.voucher_kode || '';
        if (kodeInput && data.voucher_kode) kodeInput.value = data.voucher_kode;
        if (clearBtn) clearBtn.hidden = false;
        if (jumlahInput) jumlahInput.value = String(data.nominal_akhir ?? 0);
        if (totalEl) totalEl.textContent = 'Rp ' + Number(data.nominal_akhir ?? 0).toLocaleString('id-ID');

        if (breakdownEl && subtotalEl && diskonEl) {
            if (Number(data.nominal_diskon ?? 0) > 0) {
                breakdownEl.hidden = false;
                subtotalEl.textContent = 'Rp ' + Number(data.nominal_awal ?? 0).toLocaleString('id-ID');
                diskonEl.textContent = '-Rp ' + Number(data.nominal_diskon ?? 0).toLocaleString('id-ID');
            } else {
                breakdownEl.hidden = true;
            }
        }

        renderVoucherChipsBayar(metode);
        showVoucherFeedback(data.pesan || 'Voucher berhasil diterapkan.', true);
    } catch {
        clearVoucherBayar(true, 'Gagal memeriksa kode voucher. Coba lagi.', false);
    }
}

function closeBayarModal() {
    const modal = document.getElementById('modalBayar');
    if (!modal) return;
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
}

function updateModalPayInfo(val) {
    const infoPanel = document.getElementById('payModalInfoPanel');
    const qrWrap = document.getElementById('payModalQrWrap');
    const transferWrap = document.getElementById('payModalTransferWrap');
    const rekLabel = document.getElementById('payModalRekLabel');
    const rekNo = document.getElementById('payModalRekNo');
    const rekName = document.getElementById('payModalRekName');
    const copyBtn = document.getElementById('payCopyBtn');

    if (!infoPanel) return;

    renderVoucherChipsBayar(val);

    const activeUv = document.getElementById('payModalUserVoucherId')?.value || '';
    const activeKode = document.getElementById('payModalKodeVoucherHidden')?.value || '';
    if (activeUv || activeKode) {
        cekVoucherBayar(activeUv ? parseInt(activeUv, 10) : null, activeKode);
    } else if (val) {
        const promoMetode = getBayarVoucherList().find((item) =>
            item.tipe === 'metode_pembayaran'
            && Array.isArray(item.syarat_metode_pembayaran)
            && item.syarat_metode_pembayaran.includes(val)
        );
        if (promoMetode) {
            const inputKode = document.getElementById('payModalKodeVoucherInput');
            if (inputKode) inputKode.value = promoMetode.kode || '';
            cekVoucherBayar(promoMetode.user_voucher_id || null, promoMetode.kode || '');
        }
    }

    const info = KAWWAN_PAYMENT_INFO[val];
    if (!val || !info) {
        infoPanel.hidden = true;
        if (qrWrap) qrWrap.hidden = true;
        if (transferWrap) transferWrap.hidden = true;
        return;
    }

    infoPanel.hidden = false;
    if (copyBtn) {
        copyBtn.innerHTML = '<i class="fa-regular fa-copy"></i> <span>Salin</span>';
        copyBtn.classList.remove('is-copied');
    }

    if (info.type === 'qris') {
        if (qrWrap) qrWrap.hidden = false;
        if (transferWrap) transferWrap.hidden = true;
    } else {
        if (qrWrap) qrWrap.hidden = true;
        if (transferWrap) transferWrap.hidden = false;
        if (rekLabel) rekLabel.textContent = info.label;
        if (rekNo) rekNo.textContent = info.no;
        if (rekName) rekName.textContent = 'a.n. ' + info.name;
    }
}

function copyRekeningNo() {
    const rekNo = document.getElementById('payModalRekNo')?.textContent?.trim();
    const copyBtn = document.getElementById('payCopyBtn');
    if (!rekNo || !copyBtn) return;

    const cleanNo = rekNo.replace(/[^0-9]/g, '') || rekNo;
    navigator.clipboard?.writeText(cleanNo).then(() => {
        copyBtn.innerHTML = '<i class="fa-solid fa-check"></i> <span>Tersalin</span>';
        copyBtn.classList.add('is-copied');
        setTimeout(() => {
            copyBtn.innerHTML = '<i class="fa-regular fa-copy"></i> <span>Salin</span>';
            copyBtn.classList.remove('is-copied');
        }, 1800);
    });
}

window.openBayarModal = openBayarModal;
window.closeBayarModal = closeBayarModal;
window.updateModalPayInfo = updateModalPayInfo;
window.copyRekeningNo = copyRekeningNo;
window.applyKodeVoucherBayar = applyKodeVoucherBayar;
window.clearVoucherBayar = clearVoucherBayar;

function bindProofPreview(inputEl, fileNameId, previewId) {
    const file = inputEl.files?.[0];
    const fileName = document.getElementById(fileNameId);
    const preview = document.getElementById(previewId);

    if (file) {
        if (fileName) fileName.textContent = file.name;
        if (preview && file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = (ev) => {
                preview.src = ev.target.result;
                preview.hidden = false;
            };
            reader.readAsDataURL(file);
        }
    } else {
        if (fileName) fileName.textContent = 'Klik untuk memilih gambar bukti (JPG, PNG, WEBP)';
        if (preview) {
            preview.hidden = true;
            preview.removeAttribute('src');
        }
    }
}

document.addEventListener('change', (e) => {
    if (e.target && e.target.id === 'payModalBukti') {
        bindProofPreview(e.target, 'payModalFileName', 'payModalPreview');
    } else if (e.target && e.target.id === 'kdRefundBuktiInput') {
        bindProofPreview(e.target, 'kdRefundFileName', 'kdRefundBuktiPreview');
    }
});

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && document.getElementById('modalBayar')?.classList.contains('is-open')) {
        closeBayarModal();
    }
});


/* ============================================================
   MODAL DETAIL PEMESANAN, PEMBAYARAN & AKSI (ROLE KADER)
   ============================================================ */
function openKaderDetailModal(triggerBtn) {
    const modal = document.getElementById('kaderDetailModal');
    if (!modal || !triggerBtn) return;

    let data = null;
    try {
        data = JSON.parse(triggerBtn.getAttribute('data-detail') || '{}');
    } catch {
        return;
    }

    // 1. Informasi Pemesanan
    const statusBadge = document.getElementById('kdStatusBadge');
    if (statusBadge) {
        statusBadge.textContent = data.status_label || '-';
        statusBadge.className = 'booking-status booking-status-' + (data.status || 'menunggu');
    }

    document.getElementById('kdPemilik').textContent = data.pemilik || '-';
    document.getElementById('kdHewan').textContent = data.hewan || '-';
    document.getElementById('kdJadwal').textContent = `${data.tanggal || '-'} · ${data.waktu || '-'}`;
    document.getElementById('kdLayanan').textContent = Array.isArray(data.layanan) && data.layanan.length
        ? data.layanan.join(', ')
        : 'Pelayanan Umum';
    document.getElementById('kdAntrean').textContent = Array.isArray(data.antrean) && data.antrean.length
        ? data.antrean.join(', ')
        : 'Belum diterbitkan';

    // 2. Informasi & Aksi Pembayaran
    const pay = data.pembayaran;
    const payBadge = document.getElementById('kdPayBadge');
    const payEmpty = document.getElementById('kdPayEmpty');
    const payContent = document.getElementById('kdPayContent');
    const proofWrap = document.getElementById('kdProofWrap');
    const proofLink = document.getElementById('kdProofLink');
    const proofImg = document.getElementById('kdProofImg');
    const rejectNote = document.getElementById('kdPayRejectNote');
    const payActionsWrap = document.getElementById('kdPayActionsWrap');
    const verifyForm = document.getElementById('kdVerifyForm');
    const rejectForm = document.getElementById('kdRejectForm');
    const rejectTextarea = document.getElementById('kdRejectCatatan');

    if (rejectForm) rejectForm.hidden = true;
    if (rejectTextarea) rejectTextarea.value = '';

    if (!pay) {
        if (data.is_gratis) {
            payBadge.textContent = 'Gratis';
            payBadge.className = 'booking-payment-label booking-paid';
            payEmpty.textContent = 'Layanan gratis (Rp 0) — tidak memerlukan transfer. Kader dapat langsung memverifikasi pesanan untuk menerbitkan nomor antrean.';
        } else {
            payBadge.textContent = 'Belum Dibayar';
            payBadge.className = 'booking-payment-label booking-unpaid';
            payEmpty.textContent = 'Pemilik hewan belum mengirimkan pembayaran untuk booking ini.';
        }
        payEmpty.hidden = false;
        payContent.hidden = true;
    } else {
        payEmpty.hidden = true;
        payContent.hidden = false;

        if (pay.status === 'lunas') {
            payBadge.textContent = 'Lunas';
            payBadge.className = 'booking-payment-label booking-paid';
        } else if (pay.status === 'menunggu_verifikasi') {
            payBadge.textContent = 'Menunggu Verifikasi';
            payBadge.className = 'booking-payment-label booking-unpaid';
        } else if (pay.status === 'dikembalikan') {
            payBadge.textContent = 'Dikembalikan';
            payBadge.className = 'booking-payment-label booking-paid';
        } else {
            payBadge.textContent = 'Ditolak';
            payBadge.className = 'booking-payment-label booking-unpaid';
        }

        document.getElementById('kdPayJumlah').textContent = pay.jumlah || '-';
        document.getElementById('kdPayMetode').textContent = pay.metode || '-';
        document.getElementById('kdPayWaktu').textContent = pay.dibayar_at || '-';

        const kdPayVoucherWrap = document.getElementById('kdPayVoucherWrap');
        const kdPayVoucher = document.getElementById('kdPayVoucher');
        if (kdPayVoucherWrap && kdPayVoucher) {
            if (pay.voucher_info) {
                kdPayVoucherWrap.hidden = false;
                kdPayVoucher.textContent = pay.voucher_info;
            } else {
                kdPayVoucherWrap.hidden = true;
                kdPayVoucher.textContent = '-';
            }
        }

        if (pay.bukti_url) {
            proofWrap.hidden = false;
            proofLink.href = pay.bukti_url;
            proofImg.src = pay.bukti_url;
        } else {
            proofWrap.hidden = true;
            proofLink.href = '#';
            proofImg.removeAttribute('src');
        }

        if (pay.status === 'ditolak' && pay.catatan) {
            rejectNote.hidden = false;
            rejectNote.textContent = 'Alasan penolakan: ' + pay.catatan;
        } else {
            rejectNote.hidden = true;
            rejectNote.textContent = '';
        }

        if (pay.status === 'menunggu_verifikasi') {
            payActionsWrap.hidden = false;
            verifyForm.action = pay.verifikasi_url || '';
            rejectForm.action = pay.tolak_url || '';
        } else {
            payActionsWrap.hidden = true;
        }
    }

    const refundInfo = document.getElementById('kdRefundInfo');
    const refundReqInfo = document.getElementById('kdRefundReqInfo');
    const refundProofWrap = document.getElementById('kdRefundProofWrap');
    const refundProofLink = document.getElementById('kdRefundProofLink');
    const refundProofImg = document.getElementById('kdRefundProofImg');
    const refundActionsWrap = document.getElementById('kdRefundActionsWrap');
    const refundForm = document.getElementById('kdRefundForm');

    refundInfo.hidden = true;
    if (refundReqInfo) refundReqInfo.hidden = true;
    if (refundProofWrap) refundProofWrap.hidden = true;
    refundActionsWrap.hidden = true;
    refundForm.hidden = true;
    refundForm.reset();

    const kdRefundFileName = document.getElementById('kdRefundFileName');
    const kdRefundPreview = document.getElementById('kdRefundBuktiPreview');
    if (kdRefundFileName) kdRefundFileName.textContent = 'Klik untuk memilih gambar bukti (JPG, PNG, WEBP)';
    if (kdRefundPreview) {
        kdRefundPreview.hidden = true;
        kdRefundPreview.removeAttribute('src');
    }

    if (pay && pay.status === 'dikembalikan' && pay.refund) {
        refundInfo.hidden = false;
        document.getElementById('kdRefundJumlah').textContent = pay.refund.jumlah;
        document.getElementById('kdRefundMetode').textContent = pay.refund.metode;
        document.getElementById('kdRefundNomor').textContent = pay.refund.nomor_rekening || '-';
        document.getElementById('kdRefundAtasNama').textContent = pay.refund.atas_nama || '-';
        document.getElementById('kdRefundTanggal').textContent = pay.refund.tanggal;
        document.getElementById('kdRefundCatatan').textContent = pay.refund.catatan;
        document.getElementById('kdRefundCetak').href = pay.refund_cetak_url || '#';

        if (refundProofWrap && pay.refund.bukti_url) {
            refundProofWrap.hidden = false;
            refundProofLink.href = pay.refund.bukti_url;
            refundProofImg.src = pay.refund.bukti_url;
        } else if (refundProofWrap) {
            refundProofWrap.hidden = true;
            refundProofLink.href = '#';
            refundProofImg.removeAttribute('src');
        }
    } else if (pay && pay.bisa_refund) {
        if (refundReqInfo && pay.tujuan_refund) {
            refundReqInfo.hidden = false;
            document.getElementById('kdRefundReqMetode').textContent = pay.tujuan_refund.metode_label || '-';
            document.getElementById('kdRefundReqNomor').textContent = pay.tujuan_refund.nomor_rekening || '-';
            document.getElementById('kdRefundReqAtasNama').textContent = pay.tujuan_refund.atas_nama || '-';
            document.getElementById('kdRefundReqCatatan').textContent = pay.tujuan_refund.catatan || '-';
        }

        refundActionsWrap.hidden = false;
        refundForm.action = pay.refund_url || '';
        document.getElementById('kdRefundJumlahInput').value = (pay.jumlah_angka !== undefined && pay.jumlah_angka !== null)
            ? pay.jumlah_angka
            : '';

        const metodeInput = document.getElementById('kdRefundMetodeInput');
        const nomorInput = document.getElementById('kdRefundNomorInput');
        const namaInput = document.getElementById('kdRefundAtasNamaInput');
        if (metodeInput && pay.tujuan_refund?.metode_kode) {
            metodeInput.value = pay.tujuan_refund.metode_kode;
        }
        if (nomorInput) {
            nomorInput.value = pay.tujuan_refund?.nomor_rekening || '';
        }
        if (namaInput) {
            namaInput.value = (pay.tujuan_refund?.atas_nama && pay.tujuan_refund.atas_nama !== '-')
                ? pay.tujuan_refund.atas_nama
                : (pay.default_atas_nama || '');
        }
    }

    // 3. Tindakan Status Booking (Verifikasi Pesanan, Batalkan)
    const statusSection = document.getElementById('kdStatusActionsSection');
    const statusActions = document.getElementById('kdStatusActions');
    const transisiEntries = Object.entries(data.transisi || {});
    const csrf = statusActions?.dataset.csrf || '';

    statusActions.innerHTML = '';

    if (transisiEntries.length > 0 && data.status_url) {
        statusSection.hidden = false;

        transisiEntries.forEach(([kode, label]) => {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = data.status_url;

            const confirmMsg = kode === 'dibatalkan'
                ? 'Yakin ingin membatalkan pemesanan ini?'
                : 'Verifikasi pesanan ini dan terbitkan nomor antrean sekarang?';

            form.addEventListener('submit', (e) => {
                if (form.dataset.confirmed === 'true') {
                    return;
                }
                e.preventDefault();
                const dialogType = kode === 'dibatalkan' ? 'danger' : 'primary';
                const dialogTitle = kode === 'dibatalkan'
                    ? 'Batalkan Pemesanan'
                    : 'Verifikasi Pesanan';
                const okLabel = kode === 'dibatalkan'
                    ? 'Ya, Batalkan'
                    : 'Ya, Verifikasi';

                window.kawwanConfirm({
                    title: dialogTitle,
                    message: confirmMsg,
                    type: dialogType,
                    confirmText: okLabel,
                    cancelText: 'Tutup',
                    onConfirm: () => {
                        form.dataset.confirmed = 'true';
                        form.submit();
                    },
                });
            });

            const btnClass = kode === 'dikonfirmasi'
                ? 'kader-modal-btn is-primary'
                : 'kader-modal-btn is-danger';

            const iconClass = kode === 'dikonfirmasi'
                ? 'fa-solid fa-check'
                : 'fa-solid fa-ban';

            form.innerHTML = `
                <input type="hidden" name="_token" value="${csrf}">
                <input type="hidden" name="_method" value="PATCH">
                <input type="hidden" name="status" value="${kode}">
                <button type="submit" class="${btnClass}">
                    <i class="${iconClass}"></i>
                    <span>${label}</span>
                </button>
            `;
            statusActions.appendChild(form);
        });
    } else {
        statusSection.hidden = true;
    }

    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
}

function closeKaderDetailModal() {
    const modal = document.getElementById('kaderDetailModal');
    if (!modal) return;
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
}

function toggleKaderRejectForm(forceState = null) {
    const rejectForm = document.getElementById('kdRejectForm');
    const textarea = document.getElementById('kdRejectCatatan');
    if (!rejectForm) return;
    const nextOpen = forceState !== null ? forceState : rejectForm.hidden;
    rejectForm.hidden = !nextOpen;
    if (nextOpen && textarea) {
        textarea.focus();
    }
}

function toggleKaderRefundForm() {
    const refundForm = document.getElementById('kdRefundForm');
    if (!refundForm) return;
    refundForm.hidden = !refundForm.hidden;
}

window.openKaderDetailModal = openKaderDetailModal;
window.closeKaderDetailModal = closeKaderDetailModal;
window.toggleKaderRejectForm = toggleKaderRejectForm;
window.toggleKaderRefundForm = toggleKaderRefundForm;

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && document.getElementById('kaderDetailModal')?.classList.contains('is-open')) {
        closeKaderDetailModal();
    }
});

document.addEventListener('DOMContentLoaded', () => {
    const bookingPage = document.querySelector('.booking-page[data-auto-open-detail]');
    const targetId = bookingPage?.dataset.autoOpenDetail;
    if (!targetId) return;

    const triggerBtn = document.querySelector(`.booking-action-pay[data-pemesanan-id="${targetId}"]`);
    if (!triggerBtn) return;

    openKaderDetailModal(triggerBtn);

    if (bookingPage.dataset.autoOpenRefund === '1') {
        const refundForm = document.getElementById('kdRefundForm');
        if (refundForm && refundForm.hidden) {
            toggleKaderRefundForm();
        }
    }
});


/* ============================================================
   MODAL POPUP SEMUA ROLE: LAYANAN KADER, JADWAL/PEMERIKSAAN/RIWAYAT DOKTER
   ============================================================ */
function openTambahLayananModal() {
    const modal = document.getElementById('modalLayananKader');
    const form = document.getElementById('formLayananKaderModal');
    if (!modal || !form) return;

    form.action = modal.dataset.storeUrl || '';
    document.getElementById('modalLayananMethod').value = 'POST';
    document.getElementById('modalLayananKaderTitle').innerHTML = 'Tambah <span>Layanan</span>';
    document.getElementById('modalLayananKaderDesc').textContent = 'Masukkan informasi, harga, dan dokter yang menangani layanan baru.';
    document.getElementById('modalLayananSubmitBtn').innerHTML = '<i class="fa-solid fa-save"></i> <span>Simpan Layanan</span>';

    document.getElementById('mlNama').value = '';
    document.getElementById('mlDeskripsi').value = '';
    document.getElementById('mlBiaya').value = '0';
    document.getElementById('mlDurasi').value = '';
    document.querySelectorAll('#mlDokterList input[type="checkbox"]').forEach((cb) => {
        cb.checked = false;
    });

    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
}

function openEditLayananModal(triggerBtn) {
    const modal = document.getElementById('modalLayananKader');
    const form = document.getElementById('formLayananKaderModal');
    if (!modal || !form || !triggerBtn) return;

    let data = {};
    try {
        data = JSON.parse(triggerBtn.getAttribute('data-layanan') || '{}');
    } catch {
        return;
    }

    form.action = data.update_url || '';
    document.getElementById('modalLayananMethod').value = 'PUT';
    document.getElementById('modalLayananKaderTitle').innerHTML = 'Edit <span>Layanan</span>';
    document.getElementById('modalLayananKaderDesc').textContent = 'Perbarui informasi, harga, dan dokter yang menangani layanan.';
    document.getElementById('modalLayananSubmitBtn').innerHTML = '<i class="fa-solid fa-save"></i> <span>Simpan Perubahan</span>';

    document.getElementById('mlNama').value = data.nama || '';
    document.getElementById('mlDeskripsi').value = data.deskripsi || '';
    document.getElementById('mlBiaya').value = data.biaya ?? 0;
    document.getElementById('mlDurasi').value = data.durasi_menit ?? '';

    const selectedIds = Array.isArray(data.dokter_ids) ? data.dokter_ids.map(String) : [];
    document.querySelectorAll('#mlDokterList input[type="checkbox"]').forEach((cb) => {
        cb.checked = selectedIds.includes(String(cb.value));
    });

    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
}

function closeLayananKaderModal() {
    const modal = document.getElementById('modalLayananKader');
    if (!modal) return;
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
}

function openTambahJadwalDokterModal() {
    const modal = document.getElementById('modalJadwalDokter');
    const form = document.getElementById('formJadwalDokterModal');
    if (!modal || !form) return;

    form.action = modal.dataset.storeUrl || '';
    document.getElementById('djFormMethod').value = 'POST';
    document.getElementById('modalJadwalDokterTitle').innerHTML = 'Tambah <span>Jadwal Praktik</span>';
    document.getElementById('modalJadwalDokterDesc').textContent = 'Tentukan tanggal, jam praktik, kuota, dan status ketersediaan.';
    document.getElementById('djSubmitBtn').innerHTML = '<i class="fa-solid fa-save"></i> <span>Simpan Jadwal</span>';

    const todayStr = new Date().toISOString().slice(0, 10);
    document.getElementById('djTanggal').value = todayStr;
    document.getElementById('djMulai').value = '08:00';
    document.getElementById('djSelesai').value = '12:00';
    document.getElementById('djKuota').value = '15';
    document.getElementById('djStatus').value = 'tersedia';

    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
}

function openEditJadwalDokterModal(triggerBtn) {
    const modal = document.getElementById('modalJadwalDokter');
    const form = document.getElementById('formJadwalDokterModal');
    if (!modal || !form || !triggerBtn) return;

    let data = {};
    try {
        data = JSON.parse(triggerBtn.getAttribute('data-jadwal') || '{}');
    } catch {
        return;
    }

    form.action = data.update_url || '';
    document.getElementById('djFormMethod').value = 'PUT';
    document.getElementById('modalJadwalDokterTitle').innerHTML = 'Edit <span>Jadwal Praktik</span>';
    document.getElementById('modalJadwalDokterDesc').textContent = 'Perbarui tanggal, jam praktik, kuota, atau status jadwal.';
    document.getElementById('djSubmitBtn').innerHTML = '<i class="fa-solid fa-save"></i> <span>Simpan Perubahan</span>';

    document.getElementById('djTanggal').value = data.tanggal || '';
    document.getElementById('djMulai').value = data.waktu_mulai || '';
    document.getElementById('djSelesai').value = data.waktu_selesai || '';
    document.getElementById('djKuota').value = data.kuota ?? '';
    document.getElementById('djStatus').value = data.status || 'tersedia';

    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
}

function closeJadwalDokterModal() {
    const modal = document.getElementById('modalJadwalDokter');
    if (!modal) return;
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
}

function openPemeriksaanDokterModal(triggerBtn) {
    const modal = document.getElementById('modalPemeriksaanDokter');
    if (!modal || !triggerBtn) return;

    let data = {};
    try {
        data = JSON.parse(triggerBtn.getAttribute('data-pemeriksaan') || '{}');
    } catch {
        return;
    }

    document.getElementById('dpModalNomor').textContent = data.nomor || '-';
    const badge = document.getElementById('dpStatusBadge');
    if (badge) {
        badge.textContent = data.status_label || '-';
        badge.className = 'dokter-badge is-' + (data.status || 'menunggu');
    }

    document.getElementById('dpHewan').textContent = data.hewan || '-';
    document.getElementById('dpKelaminUmur').textContent = `${data.kelamin || '-'} · ${data.umur || '-'}`;
    document.getElementById('dpPemilik').textContent = data.pemilik || '-';
    document.getElementById('dpLayanan').textContent = data.layanan || '-';

    const waitingBox = document.getElementById('dpWaitingKaderBox');
    const mulaiWrap = document.getElementById('dpMulaiWrap');
    const mulaiForm = document.getElementById('dpMulaiForm');
    const simpanForm = document.getElementById('dpSimpanForm');
    const selesaiWrap = document.getElementById('dpSelesaiWrap');

    waitingBox.hidden = true;
    mulaiWrap.hidden = true;
    simpanForm.hidden = true;
    selesaiWrap.hidden = true;

    if (data.status === 'selesai') {
        selesaiWrap.hidden = false;
        const hasil = data.hasil || {};
        document.getElementById('dpViewKeluhan').textContent = hasil.keluhan || '-';
        document.getElementById('dpViewHasil').textContent = hasil.hasil_pemeriksaan || '-';
        document.getElementById('dpViewTindakan').textContent = hasil.tindakan || '-';
        document.getElementById('dpViewCatatan').textContent = hasil.catatan || '-';
        const cetakLink = document.getElementById('dpCetakLink');
        if (cetakLink) cetakLink.href = data.cetak_url || '#';
    } else if (data.status === 'menunggu' && !['dikonfirmasi', 'sedang_dilayani'].includes(data.booking_status)) {
        waitingBox.hidden = false;
    } else {
        if (data.status === 'menunggu') {
            mulaiWrap.hidden = false;
            mulaiForm.action = data.mulai_url || '';
        }
        simpanForm.hidden = false;
        simpanForm.action = data.simpan_url || '';
        const hasil = data.hasil || {};
        document.getElementById('dpKeluhan').value = hasil.keluhan || '';
        document.getElementById('dpHasil').value = hasil.hasil_pemeriksaan || '';
        document.getElementById('dpTindakan').value = hasil.tindakan || '';
        document.getElementById('dpCatatan').value = hasil.catatan || '';
    }

    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
}

function closePemeriksaanDokterModal() {
    const modal = document.getElementById('modalPemeriksaanDokter');
    if (!modal) return;
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
}

function openRiwayatDokterModal(triggerBtn) {
    const modal = document.getElementById('modalRiwayatDokter');
    if (!modal || !triggerBtn) return;

    let data = {};
    try {
        data = JSON.parse(triggerBtn.getAttribute('data-riwayat') || '{}');
    } catch {
        return;
    }

    const esc = (str) => String(str ?? '-')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');

    document.getElementById('drModalHewan').textContent = data.hewan || '-';
    document.getElementById('drPemilik').textContent = data.pemilik || '-';
    document.getElementById('drTelepon').textContent = data.telepon || '-';
    document.getElementById('drKelamin').textContent = data.kelamin || '-';
    document.getElementById('drUmur').textContent = data.umur || '-';

    const listEl = document.getElementById('drRecordsList');
    listEl.innerHTML = '';

    const records = Array.isArray(data.records) ? data.records : [];
    if (!records.length) {
        listEl.innerHTML = '<div class="kader-detail-empty">Belum ada catatan pemeriksaan untuk hewan ini.</div>';
    } else {
        records.forEach((r) => {
            const card = document.createElement('div');
            card.className = 'kader-detail-section';
            const cetakBtn = r.cetak_url
                ? `<a href="${esc(r.cetak_url)}" target="_blank" class="booking-action-btn booking-action-pay"><i class="fa-solid fa-print"></i> Cetak</a>`
                : '';

            card.innerHTML = `
                <div class="kader-detail-section-head">
                    <h3><i class="fa-regular fa-calendar"></i> ${esc(r.tanggal)}</h3>
                    <div class="dr-record-head-actions">
                        <span class="dokter-badge is-${esc(r.status)}">${esc(r.status_label)}</span>
                        ${cetakBtn}
                    </div>
                </div>
                <div class="kader-detail-grid">
                    <div class="kader-detail-item is-full"><small>Keluhan</small><strong>${esc(r.keluhan)}</strong></div>
                    <div class="kader-detail-item is-full"><small>Hasil Pemeriksaan</small><strong>${esc(r.hasil_pemeriksaan)}</strong></div>
                    <div class="kader-detail-item is-full"><small>Tindakan</small><strong>${esc(r.tindakan)}</strong></div>
                    <div class="kader-detail-item is-full"><small>Catatan</small><strong>${esc(r.catatan)}</strong></div>
                </div>
            `;
            listEl.appendChild(card);
        });
    }

    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
}

function closeRiwayatDokterModal() {
    const modal = document.getElementById('modalRiwayatDokter');
    if (!modal) return;
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
}

window.openTambahLayananModal = openTambahLayananModal;
window.openEditLayananModal = openEditLayananModal;
window.closeLayananKaderModal = closeLayananKaderModal;
window.openTambahJadwalDokterModal = openTambahJadwalDokterModal;
window.openEditJadwalDokterModal = openEditJadwalDokterModal;
window.closeJadwalDokterModal = closeJadwalDokterModal;
window.openPemeriksaanDokterModal = openPemeriksaanDokterModal;
window.closePemeriksaanDokterModal = closePemeriksaanDokterModal;
window.openRiwayatDokterModal = openRiwayatDokterModal;
window.closeRiwayatDokterModal = closeRiwayatDokterModal;

document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    if (document.getElementById('modalLayananKader')?.classList.contains('is-open')) closeLayananKaderModal();
    if (document.getElementById('modalJadwalDokter')?.classList.contains('is-open')) closeJadwalDokterModal();
    if (document.getElementById('modalPemeriksaanDokter')?.classList.contains('is-open')) closePemeriksaanDokterModal();
    if (document.getElementById('modalRiwayatDokter')?.classList.contains('is-open')) closeRiwayatDokterModal();
    [
        'modalDetailArtikelKader',
        'modalDetailLayananKader',
        'modalDetailHewanPemilik',
        'modalDetailPemesananPemilik',
        'modalDetailJadwalPemilik',
        'modalDetailJadwalDokter',
        'modalDetailJadwalAdmin',
        'modalDetailPemesananAdmin',
    ].forEach((id) => {
        if (document.getElementById(id)?.classList.contains('is-open')) closeKawwanModal(id);
    });
});


/* ============================================================
   MODAL DETAIL + AKSI TERPADU DI SEMUA ROLE
   ============================================================ */
function parseTriggerJson(triggerBtn, attrName) {
    if (!triggerBtn) return null;
    try {
        return JSON.parse(triggerBtn.getAttribute(attrName) || '{}');
    } catch {
        return null;
    }
}

function openKawwanModal(id) {
    const modal = document.getElementById(id);
    if (!modal) return;
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
}

function closeKawwanModal(id) {
    const modal = document.getElementById(id);
    if (!modal) return;
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
}

function openDetailArtikelKaderModal(triggerBtn) {
    const data = parseTriggerJson(triggerBtn, 'data-artikel');
    if (!data) return;

    const badge = document.getElementById('daStatusBadge');
    if (badge) {
        badge.textContent = data.status_label || '-';
        badge.className = 'kawwan-status-badge ' + (data.status === 'published' ? 'is-published' : 'is-draft');
    }

    document.getElementById('daJudul').textContent = data.judul || '-';
    document.getElementById('daSumber').textContent = data.sumber || '-';
    document.getElementById('daKategori').textContent = data.kategori || '-';
    document.getElementById('daTanggal').textContent = data.tanggal || '-';
    document.getElementById('daDeskripsi').textContent = data.deskripsi || '-';

    const extLink = document.getElementById('daExternalLink');
    if (extLink) extLink.href = data.link || '#';

    const toggleForm = document.getElementById('daToggleForm');
    const nextStatusInput = document.getElementById('daNextStatus');
    const toggleBtn = document.getElementById('daToggleBtn');
    if (toggleForm) toggleForm.action = data.toggle_url || '';
    if (nextStatusInput) nextStatusInput.value = data.next_status || 'published';
    if (toggleBtn) {
        const isPub = data.status === 'published';
        toggleBtn.className = 'kader-modal-btn ' + (isPub ? 'is-warning' : 'is-primary');
        toggleBtn.innerHTML = isPub
            ? '<i class="fa-solid fa-eye-slash"></i> <span>Jadikan Draft</span>'
            : '<i class="fa-solid fa-globe"></i> <span>Publish Artikel</span>';
    }

    const deleteForm = document.getElementById('daDeleteForm');
    if (deleteForm) deleteForm.action = data.delete_url || '';

    openKawwanModal('modalDetailArtikelKader');
}

function closeDetailArtikelKaderModal() {
    closeKawwanModal('modalDetailArtikelKader');
}

function openDetailLayananKaderModal(triggerBtn) {
    const data = parseTriggerJson(triggerBtn, 'data-layanan');
    if (!data) return;

    const badge = document.getElementById('dlStatusBadge');
    if (badge) {
        badge.textContent = data.aktif ? 'Aktif' : 'Nonaktif';
        badge.className = 'layanan-badge ' + (data.aktif ? 'layanan-aktif' : 'layanan-nonaktif');
    }

    document.getElementById('dlNama').textContent = data.nama || '-';
    document.getElementById('dlHarga').textContent = data.biaya_label || '-';
    document.getElementById('dlDurasi').textContent = data.durasi_label || '-';
    document.getElementById('dlDokter').textContent = Array.isArray(data.dokter_names) && data.dokter_names.length
        ? data.dokter_names.join(', ')
        : 'Belum ditentukan';
    document.getElementById('dlDeskripsi').textContent = data.deskripsi || '-';

    const editBtn = document.getElementById('dlEditBtn');
    if (editBtn) {
        editBtn.onclick = () => {
            closeDetailLayananKaderModal();
            openEditLayananModal(triggerBtn);
        };
    }

    const statusForm = document.getElementById('dlStatusForm');
    const statusBtn = document.getElementById('dlStatusBtn');
    if (statusForm) statusForm.action = data.status_url || '';
    if (statusBtn) {
        statusBtn.className = 'kader-modal-btn ' + (data.aktif ? 'is-warning' : 'is-success');
        statusBtn.innerHTML = data.aktif
            ? '<i class="fa-solid fa-ban"></i> <span>Nonaktifkan Layanan</span>'
            : '<i class="fa-solid fa-check"></i> <span>Aktifkan Layanan</span>';
    }

    const deleteForm = document.getElementById('dlDeleteForm');
    if (deleteForm) {
        deleteForm.action = data.delete_url || '';
        deleteForm.setAttribute('data-confirm', `Yakin ingin menghapus layanan ${data.nama || ''}?`);
    }

    openKawwanModal('modalDetailLayananKader');
}

function closeDetailLayananKaderModal() {
    closeKawwanModal('modalDetailLayananKader');
}

function openDetailHewanPemilikModal(triggerBtn) {
    const data = parseTriggerJson(triggerBtn, 'data-hewan');
    if (!data) return;

    document.getElementById('dhJenis').textContent = data.jenis_label || '-';
    document.getElementById('dhRas').textContent = data.ras_label || '-';
    document.getElementById('dhKelamin').textContent = data.kelamin_label || '-';
    document.getElementById('dhUmur').textContent = data.umur_label || '-';
    document.getElementById('dhTglLahir').textContent = data.tanggal_lahir_label || '-';
    document.getElementById('dhRiwayat').textContent = data.riwayat_label || '-';

    const editBtn = document.getElementById('dhEditBtn');
    if (editBtn) {
        editBtn.onclick = () => {
            closeDetailHewanPemilikModal();
            openEditHewanModal(triggerBtn);
        };
    }

    const deleteForm = document.getElementById('dhDeleteForm');
    if (deleteForm) {
        deleteForm.action = data.delete_url || '';
        deleteForm.setAttribute('data-confirm', `Yakin ingin menghapus data hewan ${data.jenis || ''}?`);
    }

    openKawwanModal('modalDetailHewanPemilik');
}

function closeDetailHewanPemilikModal() {
    closeKawwanModal('modalDetailHewanPemilik');
}

function openDetailPemesananPemilikModal(triggerBtn) {
    const data = parseTriggerJson(triggerBtn, 'data-pemesanan');
    if (!data) return;

    const statusBadge = document.getElementById('ppStatusBadge');
    if (statusBadge) {
        statusBadge.textContent = data.status_label || '-';
        statusBadge.className = 'pemilik-badge ' + (data.badge_status || 'is-menunggu');
    }

    document.getElementById('ppHewan').textContent = data.hewan || '-';
    document.getElementById('ppAntrean').textContent = data.antrean || '-';
    document.getElementById('ppJadwal').textContent = data.jadwal || '-';
    document.getElementById('ppDokter').textContent = data.dokter || '-';
    document.getElementById('ppLayanan').textContent = data.layanan || '-';

    const payBadge = document.getElementById('ppPayBadge');
    if (payBadge) {
        payBadge.textContent = data.pay_status_label || 'Belum Dibayar';
        const payClass = (data.pay_status === 'lunas' || data.pay_status === 'gratis')
            ? 'is-tersedia'
            : (data.pay_status === 'dikembalikan'
                ? 'is-dikonfirmasi'
                : (data.pay_status === 'menunggu_verifikasi' || data.pay_status === 'ditolak' ? 'is-menunggu' : 'is-neutral'));
        payBadge.className = 'pemilik-badge ' + payClass;
    }

    document.getElementById('ppTotal').textContent = data.total_label || 'Rp 0';
    document.getElementById('ppMetode').textContent = data.pay_metode || '-';

    const rejectNote = document.getElementById('ppRejectNote');
    if (rejectNote) {
        if (data.pay_status === 'ditolak' && data.pay_catatan) {
            rejectNote.hidden = false;
            rejectNote.textContent = 'Alasan penolakan: ' + data.pay_catatan;
        } else {
            rejectNote.hidden = true;
            rejectNote.textContent = '';
        }
    }

    const refundReqInfo = document.getElementById('ppRefundReqInfo');
    if (refundReqInfo) {
        if (data.pay_status !== 'dikembalikan' && data.refund_tujuan) {
            refundReqInfo.hidden = false;
            refundReqInfo.textContent = `Tujuan refund tersimpan: ${data.refund_tujuan.metode_label} · ${data.refund_tujuan.nomor_rekening} (a.n. ${data.refund_tujuan.atas_nama}). Menunggu proses transfer oleh Kader.`;
        } else {
            refundReqInfo.hidden = true;
            refundReqInfo.textContent = '';
        }
    }

    const refundNote = document.getElementById('ppRefundNote');
    if (refundNote) {
        refundNote.hidden = !data.pay_refund;
        refundNote.textContent = data.pay_refund || '';
    }

    const refundProofWrap = document.getElementById('ppRefundProofWrap');
    const refundProofLink = document.getElementById('ppRefundProofLink');
    const refundProofImg = document.getElementById('ppRefundProofImg');
    const refundCetakBtn = document.getElementById('ppRefundCetakBtn');
    if (refundProofWrap) {
        if (data.refund_bukti_url || data.refund_cetak_url) {
            refundProofWrap.hidden = false;
            if (data.refund_bukti_url) {
                refundProofLink.hidden = false;
                refundProofLink.href = data.refund_bukti_url;
                refundProofImg.src = data.refund_bukti_url;
            } else {
                refundProofLink.hidden = true;
                refundProofLink.href = '#';
                refundProofImg.removeAttribute('src');
            }
            if (refundCetakBtn) {
                refundCetakBtn.hidden = !data.refund_cetak_url;
                refundCetakBtn.href = data.refund_cetak_url || '#';
            }
        } else {
            refundProofWrap.hidden = true;
            refundProofLink.href = '#';
            refundProofImg.removeAttribute('src');
            if (refundCetakBtn) refundCetakBtn.hidden = true;
        }
    }

    const bayarBtn = document.getElementById('ppBayarBtn');
    const bayarText = document.getElementById('ppBayarBtnText');
    const refundRekBtn = document.getElementById('ppRefundRekBtn');
    const refundRekBtnText = document.getElementById('ppRefundRekBtnText');
    const batalRefundBtn = document.getElementById('ppBatalRefundBtn');
    const batalForm = document.getElementById('ppBatalForm');
    const refundReqForm = document.getElementById('ppRefundReqForm');
    const noActions = document.getElementById('ppNoActionsEmpty');

    if (refundReqForm) {
        refundReqForm.hidden = true;
        refundReqForm.reset();
        refundReqForm.dataset.batalUrl = data.batal_url || '';
        refundReqForm.dataset.rekUrl = data.refund_rek_url || '';
        refundReqForm.dataset.defaultNama = data.default_nama || '';
        refundReqForm.dataset.defaultTelepon = data.default_telepon || '';

        const ppMetode = document.getElementById('ppRefundMetode');
        const ppNomor = document.getElementById('ppRefundNomor');
        const ppNama = document.getElementById('ppRefundAtasNama');
        const ppCatatan = document.getElementById('ppRefundCatatan');
        if (ppMetode) ppMetode.value = data.refund_tujuan?.metode_kode || '';
        if (ppNomor) ppNomor.value = data.refund_tujuan?.nomor_rekening || '';
        if (ppNama) ppNama.value = data.refund_tujuan?.atas_nama || data.default_nama || '';
        if (ppCatatan) ppCatatan.value = data.refund_tujuan?.catatan || '';
    }

    if (bayarBtn) {
        if (data.bisa_bayar) {
            bayarBtn.hidden = false;
            bayarBtn.dataset.action = data.bayar_url || '';
            bayarBtn.dataset.cekVoucherUrl = data.cek_voucher_url || '';
            bayarBtn.dataset.jumlah = String(data.total_biaya ?? 0);
            bayarBtn.dataset.hewan = data.hewan || '-';
            bayarBtn.dataset.jadwal = data.jadwal || '-';
            bayarBtn.dataset.layanan = data.layanan || '-';
            if (bayarText) bayarText.textContent = data.bayar_label || 'Bayar Sekarang';
            bayarBtn.onclick = () => {
                closeDetailPemesananPemilikModal();
                openBayarModal(bayarBtn);
            };
        } else {
            bayarBtn.hidden = true;
            bayarBtn.onclick = null;
        }
    }

    const showBatalDenganRefund = Boolean(data.bisa_batal && data.sudah_bayar);
    const showBatalLangsung = Boolean(data.bisa_batal && !data.sudah_bayar);
    const showIsiRekening = Boolean(data.bisa_isi_refund && !showBatalDenganRefund);

    if (batalRefundBtn) {
        batalRefundBtn.hidden = !showBatalDenganRefund;
    }

    if (refundRekBtn) {
        refundRekBtn.hidden = !showIsiRekening;
        if (refundRekBtnText) {
            refundRekBtnText.textContent = data.refund_tujuan ? 'Ubah Rekening Refund' : 'Isi Rekening Refund';
        }
    }

    if (batalForm) {
        if (showBatalLangsung) {
            batalForm.hidden = false;
            batalForm.action = data.batal_url || '';
        } else {
            batalForm.hidden = true;
        }
    }

    if (noActions) {
        noActions.hidden = Boolean(data.bisa_bayar || data.bisa_batal || data.bisa_isi_refund);
    }

    openKawwanModal('modalDetailPemesananPemilik');
}

function togglePemilikRefundForm(mode = 'rekening', forceOpen = null) {
    const form = document.getElementById('ppRefundReqForm');
    if (!form) return;

    const shouldOpen = forceOpen !== null ? forceOpen : (form.hidden || form.dataset.mode !== mode);
    form.hidden = !shouldOpen;
    if (!shouldOpen) return;

    form.dataset.mode = mode;
    const heading = document.getElementById('ppRefundFormHeading');
    const submitBtn = document.getElementById('ppRefundSubmitBtn');

    if (mode === 'batal') {
        form.action = form.dataset.batalUrl || '';
        form.setAttribute('data-confirm', 'Yakin ingin membatalkan pemesanan ini dan mengajukan pengembalian dana?');
        if (heading) heading.textContent = 'Batalkan Booking & Tujuan Pengembalian Dana';
        if (submitBtn) submitBtn.textContent = 'Batalkan & Ajukan Refund';
    } else {
        form.action = form.dataset.rekUrl || '';
        form.removeAttribute('data-confirm');
        if (heading) heading.textContent = 'Rekening / E-Wallet Tujuan Pengembalian Dana';
        if (submitBtn) submitBtn.textContent = 'Simpan Tujuan Refund';
    }
}

function prefillPemilikRefundNumber(metode) {
    const form = document.getElementById('ppRefundReqForm');
    const nomorInput = document.getElementById('ppRefundNomor');
    if (!form || !nomorInput) return;

    const ewallets = ['dana', 'gopay', 'ovo', 'shopeepay'];
    const telp = form.dataset.defaultTelepon || '';
    if (ewallets.includes(metode) && !nomorInput.value && telp) {
        nomorInput.value = telp;
    }
}

function closeDetailPemesananPemilikModal() {
    closeKawwanModal('modalDetailPemesananPemilik');
}

function openDetailRiwayatPemilikModal(triggerBtn) {
    const data = parseTriggerJson(triggerBtn, 'data-riwayat');
    if (!data) return;

    document.getElementById('rpHewan').textContent = data.hewan || '-';
    document.getElementById('rpAntrean').textContent = data.antrean || '-';
    document.getElementById('rpTanggal').textContent = data.tanggal || '-';
    document.getElementById('rpDokter').textContent = data.dokter || '-';
    document.getElementById('rpLayanan').textContent = data.layanan || '-';
    document.getElementById('rpKeluhan').textContent = data.keluhan || '-';
    document.getElementById('rpHasil').textContent = data.hasil || '-';
    document.getElementById('rpTindakan').textContent = data.tindakan || '-';
    document.getElementById('rpCatatan').textContent = data.catatan || '-';

    const cetakBtn = document.getElementById('rpCetakBtn');
    if (cetakBtn) {
        cetakBtn.href = data.cetak_url || '#';
    }

    openKawwanModal('modalDetailRiwayatPemilik');
}

function closeDetailRiwayatPemilikModal() {
    closeKawwanModal('modalDetailRiwayatPemilik');
}

function openDetailJadwalPemilikModal(triggerBtn) {
    const data = parseTriggerJson(triggerBtn, 'data-jadwal');
    if (!data) return;

    const badge = document.getElementById('jpStatusBadge');
    if (badge) {
        badge.textContent = data.tersedia ? 'Tersedia' : 'Penuh';
        badge.className = 'pemilik-badge ' + (data.tersedia ? 'is-tersedia' : 'is-menunggu');
    }

    document.getElementById('jpTanggal').textContent = data.tanggal || '-';
    document.getElementById('jpWaktu').textContent = data.waktu || '-';
    document.getElementById('jpDokter').textContent = data.dokter || '-';
    document.getElementById('jpKuota').textContent = `${data.kuota ?? '-'} (Sisa: ${data.sisa ?? '-'})`;
    document.getElementById('jpLayanan').textContent = data.layanan || '-';

    const pesanLink = document.getElementById('jpPesanLink');
    const fullNotice = document.getElementById('jpFullNotice');
    if (pesanLink) {
        if (data.tersedia) {
            pesanLink.hidden = false;
            pesanLink.href = data.pesan_url || '#';
        } else {
            pesanLink.hidden = true;
            pesanLink.href = '#';
        }
    }
    if (fullNotice) {
        fullNotice.hidden = Boolean(data.tersedia);
    }

    openKawwanModal('modalDetailJadwalPemilik');
}

function closeDetailJadwalPemilikModal() {
    closeKawwanModal('modalDetailJadwalPemilik');
}

function openDetailJadwalDokterModal(triggerBtn) {
    const data = parseTriggerJson(triggerBtn, 'data-jadwal');
    if (!data) return;

    const badge = document.getElementById('djdStatusBadge');
    if (badge) {
        badge.textContent = data.status_label || '-';
        badge.className = 'dokter-badge is-' + (data.status || 'tersedia');
    }

    document.getElementById('djdTanggal').textContent = data.tanggal_label || '-';
    document.getElementById('djdWaktu').textContent = data.waktu_label || '-';
    document.getElementById('djdKuota').textContent = data.kuota_label || '-';
    document.getElementById('djdTerpakai').textContent = data.terpakai_label || '-';

    const editBtn = document.getElementById('djdEditBtn');
    if (editBtn) {
        editBtn.onclick = () => {
            closeDetailJadwalDokterModal();
            openEditJadwalDokterModal(triggerBtn);
        };
    }

    const deleteForm = document.getElementById('djdDeleteForm');
    if (deleteForm) deleteForm.action = data.delete_url || '';

    openKawwanModal('modalDetailJadwalDokter');
}

function closeDetailJadwalDokterModal() {
    closeKawwanModal('modalDetailJadwalDokter');
}

function openDetailJadwalAdminModal(triggerBtn) {
    const data = parseTriggerJson(triggerBtn, 'data-jadwal');
    if (!data) return;

    const badge = document.getElementById('djaStatusBadge');
    if (badge) {
        badge.textContent = data.status_label || '-';
        const cls = data.status === 'tersedia' ? 'is-aktif' : (data.status === 'penuh' ? 'is-menunggu' : 'is-ditolak');
        badge.className = 'admin-status-badge ' + cls;
    }

    document.getElementById('djaTanggal').textContent = data.tanggal_label || '-';
    document.getElementById('djaWaktu').textContent = data.waktu_label || '-';
    document.getElementById('djaDokter').textContent = data.dokter_name || '-';
    document.getElementById('djaKuota').textContent = data.kuota_label || '-';
    document.getElementById('djaPemesanan').textContent = data.pemesanan_label || '-';

    const editBtn = document.getElementById('djaEditBtn');
    if (editBtn) {
        editBtn.onclick = () => {
            closeDetailJadwalAdminModal();
            if (typeof window.openEditJadwalModal === 'function') {
                window.openEditJadwalModal(data);
            }
        };
    }

    const deleteForm = document.getElementById('djaDeleteForm');
    if (deleteForm) deleteForm.action = data.delete_url || '';

    openKawwanModal('modalDetailJadwalAdmin');
}

function closeDetailJadwalAdminModal() {
    closeKawwanModal('modalDetailJadwalAdmin');
}

function openDetailPemesananAdminModal(triggerBtn) {
    const data = parseTriggerJson(triggerBtn, 'data-pemesanan');
    if (!data) return;

    const badge = document.getElementById('dpaStatusBadge');
    if (badge) {
        badge.textContent = data.status_label || '-';
        badge.className = 'pemilik-badge ' + (data.badge_class || 'is-menunggu');
    }

    document.getElementById('dpaPemilik').textContent = data.pemilik || '-';
    document.getElementById('dpaTelepon').textContent = data.telepon || '-';
    document.getElementById('dpaHewan').textContent = data.hewan || '-';
    document.getElementById('dpaAntrean').textContent = data.antrean || '-';
    document.getElementById('dpaJadwal').textContent = `${data.tanggal || '-'} · ${data.waktu || '-'}`;
    document.getElementById('dpaDokter').textContent = data.dokter || '-';
    document.getElementById('dpaPembayaran').textContent = data.pembayaran || '-';
    document.getElementById('dpaLayanan').textContent = data.layanan || '-';

    const statusForm = document.getElementById('dpaStatusForm');
    const statusSelect = document.getElementById('dpaStatusSelect');
    if (statusForm) statusForm.action = data.status_url || '';
    if (statusSelect) statusSelect.value = data.status || 'menunggu';

    openKawwanModal('modalDetailPemesananAdmin');
}

function closeDetailPemesananAdminModal() {
    closeKawwanModal('modalDetailPemesananAdmin');
}

window.openDetailArtikelKaderModal = openDetailArtikelKaderModal;
window.closeDetailArtikelKaderModal = closeDetailArtikelKaderModal;
window.openDetailLayananKaderModal = openDetailLayananKaderModal;
window.closeDetailLayananKaderModal = closeDetailLayananKaderModal;
window.openDetailHewanPemilikModal = openDetailHewanPemilikModal;
window.closeDetailHewanPemilikModal = closeDetailHewanPemilikModal;
window.openDetailPemesananPemilikModal = openDetailPemesananPemilikModal;
window.closeDetailPemesananPemilikModal = closeDetailPemesananPemilikModal;
window.openDetailRiwayatPemilikModal = openDetailRiwayatPemilikModal;
window.closeDetailRiwayatPemilikModal = closeDetailRiwayatPemilikModal;
window.togglePemilikRefundForm = togglePemilikRefundForm;
window.prefillPemilikRefundNumber = prefillPemilikRefundNumber;
window.openDetailJadwalPemilikModal = openDetailJadwalPemilikModal;
window.closeDetailJadwalPemilikModal = closeDetailJadwalPemilikModal;
window.openDetailJadwalDokterModal = openDetailJadwalDokterModal;
window.closeDetailJadwalDokterModal = closeDetailJadwalDokterModal;
window.openDetailJadwalAdminModal = openDetailJadwalAdminModal;
window.closeDetailJadwalAdminModal = closeDetailJadwalAdminModal;
window.openDetailPemesananAdminModal = openDetailPemesananAdminModal;
window.closeDetailPemesananAdminModal = closeDetailPemesananAdminModal;