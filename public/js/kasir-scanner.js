/**
 * LapangIn Web POS - Kasir QR Code Scanner & Token Manual Handler (Sprint 4)
 * Mengintegrasikan html5-qrcode untuk pemindaian kamera dan verifikasi tiket instan.
 */

class KasirScanner {
    constructor() {
        this.html5QrCode = null;
        this.isScanning = false;
        this.currentCameraId = null;
        this.cameras = [];
        this.isProcessing = false;
        this.audioCtx = null;

        // Elements
        this.readerContainerId = 'qr-reader';
        this.cameraSelect = document.getElementById('camera-select');
        this.btnStart = document.getElementById('btn-start-camera');
        this.btnStop = document.getElementById('btn-stop-camera');
        this.cameraBadge = document.getElementById('camera-status-badge');
        this.manualForm = document.getElementById('form-token-manual');
        this.manualInput = document.getElementById('manual-token-input');
        this.modal = document.getElementById('booking-modal');

        this.init();
    }

    init() {
        // Inisialisasi Audio Context untuk efek suara beep saat scan berhasil
        this.initAudio();

        // Setup manual token input (uppercase & 6 karakter)
        if (this.manualInput) {
            this.manualInput.addEventListener('input', (e) => {
                e.target.value = e.target.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 6);
            });
        }

        // Setup form manual token submit
        if (this.manualForm) {
            this.manualForm.addEventListener('submit', (e) => {
                e.preventDefault();
                const token = this.manualInput ? this.manualInput.value.trim() : '';
                if (!token) {
                    this.showNotification('Harap masukkan token manual!', 'warning');
                    return;
                }
                this.lookupTicket(token);
            });
        }

        // Setup shortcut keyboard (F2 untuk fokus input token manual, Esc untuk tutup modal)
        document.addEventListener('keydown', (e) => {
            if (e.key === 'F2') {
                e.preventDefault();
                if (this.manualInput) {
                    this.manualInput.focus();
                    this.manualInput.select();
                }
            } else if (e.key === 'Escape') {
                this.closeModal();
            }
        });

        // Setup html5-qrcode cameras jika pustaka tersedia
        this.initCameraDevices();

        // Setup event listener tombol kamera
        if (this.btnStart) {
            this.btnStart.addEventListener('click', () => this.startScanning());
        }
        if (this.btnStop) {
            this.btnStop.addEventListener('click', () => this.stopScanning());
        }
        if (this.cameraSelect) {
            this.cameraSelect.addEventListener('change', (e) => {
                this.currentCameraId = e.target.value;
                if (this.isScanning) {
                    this.stopScanning().then(() => this.startScanning());
                }
            });
        }

        // Setup modal close buttons
        const closeButtons = document.querySelectorAll('[data-close-modal]');
        closeButtons.forEach(btn => {
            btn.addEventListener('click', () => this.closeModal());
        });

        // Setup validasi uang diterima pada modal check-in QR
        this.currentRemainingDue = 0;
        this.currentTicketValid = false;
        const checkinForm = document.getElementById('modal-checkin-form');
        const amountInput = document.getElementById('modal-input-amount');
        const metodeRadios = document.querySelectorAll('#modal-checkin-form input[name="metode"]');

        if (amountInput) {
            amountInput.addEventListener('input', () => this.validateModalCash());
        }
        metodeRadios.forEach(radio => {
            radio.addEventListener('change', () => this.validateModalCash());
        });
        if (checkinForm) {
            checkinForm.addEventListener('submit', (e) => {
                if (!this.validateModalCash()) {
                    e.preventDefault();
                }
            });
        }
    }

    initAudio() {
        try {
            const AudioContext = window.AudioContext || window.webkitAudioContext;
            if (AudioContext) {
                this.audioCtx = new AudioContext();
            }
        } catch (e) {
            console.warn('AudioContext tidak didukung:', e);
        }
    }

    playBeep() {
        if (!this.audioCtx) return;
        try {
            if (this.audioCtx.state === 'suspended') {
                this.audioCtx.resume();
            }
            const osc = this.audioCtx.createOscillator();
            const gain = this.audioCtx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(880, this.audioCtx.currentTime); // 880Hz A5
            gain.gain.setValueAtTime(0.2, this.audioCtx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.01, this.audioCtx.currentTime + 0.15);
            osc.connect(gain);
            gain.connect(this.audioCtx.destination);
            osc.start();
            osc.stop(this.audioCtx.currentTime + 0.15);
        } catch (e) {
            console.warn('Gagal membunyikan beep:', e);
        }
    }

    setCameraUnavailableState(badgeText, selectText, title, description) {
        this.updateCameraStatus(badgeText, 'offline');

        if (this.cameraSelect) {
            this.cameraSelect.innerHTML = '';
            const opt = document.createElement('option');
            opt.value = '';
            opt.text = selectText;
            this.cameraSelect.appendChild(opt);
            this.cameraSelect.disabled = true;
        }

        const frame = document.getElementById('scanner-viewfinder-frame');
        const laser = document.getElementById('scanner-laser');
        const hints = document.getElementById('scanner-overlay-hints');
        if (frame) frame.classList.add('hidden');
        if (laser) laser.classList.add('hidden');
        if (hints) hints.classList.add('hidden');

        if (this.btnStop) this.btnStop.classList.add('hidden');
        if (this.btnStart) this.btnStart.classList.remove('hidden');

        const readerElem = document.getElementById(this.readerContainerId);
        if (readerElem) {
            readerElem.innerHTML = `
                <div class="p-6 text-center flex flex-col items-center justify-center gap-3 text-slate-200 max-w-sm">
                    <svg class="w-10 h-10 text-slate-400 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10.66 6H14a2 2 0 0 1 2 2v2.5l5.248-3.062A.5.5 0 0 1 22 7.87v8.196"/><path d="M16 16a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h2"/><path d="m2 2 20 20"/></svg>
                    <div class="space-y-1">
                        <h3 class="font-bold text-sm text-white">${title}</h3>
                        <p class="text-xs text-slate-300 leading-relaxed">${description}</p>
                    </div>
                </div>
            `;
        }
    }

    async initCameraDevices() {
        if (typeof Html5Qrcode === 'undefined') {
            console.warn('Pustaka Html5Qrcode belum dimuat.');
            this.setCameraUnavailableState(
                'Pemindai Kamera Offline',
                'Kamera tidak tersedia',
                'Kamera Pemindai Tidak Tersedia',
                'Modul kamera belum termuat. Silakan gunakan Token Manual 6 Karakter (F2) di bawah ini.'
            );
            return;
        }

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            this.setCameraUnavailableState(
                'Kamera Tidak Didukung',
                'Akses kamera diblokir/non-HTTPS',
                'Akses Kamera Tidak Tersedia',
                'Browser memblokir akses kamera (pastikan koneksi HTTPS dan izin kamera aktif), atau gunakan Token Manual 6 Karakter (F2) di bawah ini.'
            );
            return;
        }

        try {
            const timeoutPromise = new Promise((_, reject) =>
                setTimeout(() => reject(new Error('CameraTimeout')), 5000)
            );
            this.cameras = await Promise.race([Html5Qrcode.getCameras(), timeoutPromise]);
            if (this.cameras && this.cameras.length > 0) {
                if (this.cameraSelect) {
                    this.cameraSelect.disabled = false;
                    this.cameraSelect.innerHTML = '';
                    this.cameras.forEach((camera, index) => {
                        const opt = document.createElement('option');
                        opt.value = camera.id;
                        opt.text = camera.label || `Kamera ${index + 1}`;
                        this.cameraSelect.appendChild(opt);
                    });
                }
                // Pilih kamera belakang/environment secara default jika tersedia
                const backCamera = this.cameras.find(c => c.label && /back|belakang|rear|environment/i.test(c.label));
                this.currentCameraId = backCamera ? backCamera.id : this.cameras[0].id;
                if (this.cameraSelect) {
                    this.cameraSelect.value = this.currentCameraId;
                }

                // Otomatis nyalakan kamera
                this.startScanning();
            } else {
                this.setCameraUnavailableState(
                    'Tidak Ada Kamera',
                    'Tidak ada kamera terdeteksi',
                    'Perangkat Kamera Tidak Ditemukan',
                    'Tidak ada kamera yang terpasang. Gunakan Token Manual 6 Karakter (F2) di bawah ini untuk check-in.'
                );
            }
        } catch (err) {
            console.warn('Gagal membaca perangkat kamera:', err);
            const isPermissionDenied = err.name === 'NotAllowedError'
                || String(err).includes('NotAllowedError')
                || String(err).includes('Permission denied');
            if (isPermissionDenied) {
                this.setCameraUnavailableState(
                    'Izin Kamera Diblokir',
                    'Izin kamera diblokir',
                    'Izin Akses Kamera Ditolak Browser',
                    'Klik ikon Gembok di bilah URL untuk mengizinkan kamera lalu refresh, atau gunakan Token Manual 6 Karakter (F2) di bawah ini.'
                );
                this.showNotification('Izin kamera diblokir browser. Klik ikon Gembok di bilah URL, ubah Kamera ke "Izinkan", lalu refresh.', 'error');
            } else {
                this.setCameraUnavailableState(
                    'Kamera Tidak Ditemukan',
                    'Kamera tidak ditemukan',
                    'Kamera Tidak Ditemukan',
                    'Kamera tidak dapat diakses dari perangkat ini. Gunakan Token Manual 6 Karakter (F2) di bawah ini untuk check-in.'
                );
            }
        }
    }

    async startScanning() {
        if (typeof Html5Qrcode === 'undefined') {
            this.showNotification('Modul kamera belum termuat. Gunakan Token Manual 6 Karakter (F2).', 'error');
            return;
        }
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            this.showNotification('Browser tidak mendukung atau memblokir akses kamera. Gunakan Token Manual 6 Karakter (F2).', 'error');
            return;
        }
        const readerElem = document.getElementById(this.readerContainerId);
        if (!readerElem) return;

        if (this.isScanning) {
            return;
        }

        this.updateCameraStatus('Menghubungkan Kamera...', 'offline');
        readerElem.innerHTML = '';

        const frame = document.getElementById('scanner-viewfinder-frame');
        const laser = document.getElementById('scanner-laser');
        const hints = document.getElementById('scanner-overlay-hints');
        if (frame) frame.classList.remove('hidden');
        if (laser) laser.classList.remove('hidden');
        if (hints) hints.classList.remove('hidden');

        try {
            if (!this.html5QrCode) {
                this.html5QrCode = new Html5Qrcode(this.readerContainerId);
            }

            const cameraId = this.currentCameraId || (this.cameraSelect ? this.cameraSelect.value : null);
            const cameraConfig = cameraId ? { deviceId: { exact: cameraId } } : { facingMode: "environment" };

            const config = {
                fps: 12,
                qrbox: { width: 250, height: 250 },
                aspectRatio: 1.0,
            };

            await this.html5QrCode.start(
                cameraConfig,
                config,
                (decodedText, decodedResult) => {
                    this.onScanSuccess(decodedText, decodedResult);
                },
                (errorMessage) => {
                    // scanning in progress, no QR code yet
                }
            );

            this.isScanning = true;
            this.updateCameraStatus('Kamera Aktif & Memindai', 'active');
            if (this.btnStart) this.btnStart.classList.add('hidden');
            if (this.btnStop) this.btnStop.classList.remove('hidden');
        } catch (err) {
            console.error('Error saat memulai scanner:', err);
            this.updateCameraStatus('Izin Kamera Diblokir', 'offline');

            const isPermissionDenied = err.name === 'NotAllowedError'
                || String(err).includes('NotAllowedError')
                || String(err).includes('Permission denied');

            if (isPermissionDenied) {
                this.showNotification('Izin kamera diblokir browser. Klik ikon Gembok di bilah URL, ubah Kamera ke "Izinkan", lalu refresh.', 'error');
                const readerElem = document.getElementById(this.readerContainerId);
                if (readerElem) {
                    readerElem.innerHTML = `
                        <div class="p-6 text-center flex flex-col items-center justify-center gap-3 bg-red-50 text-red-900 rounded-2xl border border-red-200">
                            <svg class="w-9 h-9 text-red-600 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.66 6H14a2 2 0 0 1 2 2v2.5l5.248-3.062A.5.5 0 0 1 22 7.87v8.196"/><path d="M16 16a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h2"/><path d="m2 2 20 20"/></svg>
                            <div class="space-y-1">
                                <h3 class="font-bold text-sm">Izin Akses Kamera Ditolak Browser</h3>
                                <p class="text-xs text-red-700 max-w-sm">
                                    Browser memblokir kamera untuk domain ini. Klik ikon <strong>Gembok 🔒</strong> di sebelah kiri alamat web URL (address bar), ubah <strong>Camera</strong> menjadi <strong>Allow (Izinkan)</strong>, lalu muat ulang halaman.
                                </p>
                            </div>
                            <button type="button" onclick="location.reload()" class="px-4 py-2 bg-red-600 text-white rounded-xl text-xs font-bold hover:bg-red-700 transition">
                                Muat Ulang Halaman
                            </button>
                        </div>
                    `;
                }
            } else {
                this.showNotification('Tidak dapat mengakses kamera: ' + (err.message || err), 'error');
            }
        }
    }

    async stopScanning() {
        if (this.html5QrCode && this.isScanning) {
            try {
                await this.html5QrCode.stop();
                this.isScanning = false;
                this.updateCameraStatus('Kamera Dimatikan', 'offline');
                if (this.btnStart) this.btnStart.classList.remove('hidden');
                if (this.btnStop) this.btnStop.classList.add('hidden');
            } catch (err) {
                console.error('Error saat mematikan scanner:', err);
            }
        }
    }

    updateCameraStatus(text, status) {
        if (!this.cameraBadge) return;
        this.cameraBadge.innerHTML = '';

        const dot = document.createElement('span');
        dot.className = `w-2 h-2 rounded-full ${status === 'active' ? 'bg-[#416900] animate-pulse' : 'bg-[#ba1a1a]'}`;

        const label = document.createElement('span');
        label.textContent = text;

        this.cameraBadge.appendChild(dot);
        this.cameraBadge.appendChild(label);

        if (status === 'active') {
            this.cameraBadge.className = 'flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#acf847] text-[#102000] text-[11px] font-extrabold';
        } else {
            this.cameraBadge.className = 'flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#ffdad6] text-[#ba1a1a] text-[11px] font-bold';
        }
    }

    onScanSuccess(decodedText, decodedResult) {
        if (this.isProcessing) return;
        this.isProcessing = true;

        this.playBeep();

        // Ambil clean code (jika kode berbentuk URL penuh, ambil path terakhir atau parameter)
        let cleanCode = decodedText.trim();
        try {
            if (cleanCode.startsWith('http://') || cleanCode.startsWith('https://')) {
                const url = new URL(cleanCode);
                cleanCode = url.searchParams.get('code') || url.pathname.split('/').pop() || cleanCode;
            }
        } catch (e) {
            // keep cleanCode as is
        }

        // Tampilkan notifikasi scan
        this.showNotification(`QR Terdeteksi: ${cleanCode}`, 'info');

        // Lakukan lookup tiket ke server
        this.lookupTicket(cleanCode);
    }

    async lookupTicket(code) {
        this.showLoading(true);

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
            const response = await fetch(`/kasir/ticket/lookup?code=${encodeURIComponent(code)}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken || '',
                }
            });

            const data = await response.json();

            this.showLoading(false);

            if (response.ok && data.success && data.jadwal) {
                const j = data.jadwal;
                const ticketCode = j.kode_qr || j.token_manual || code;
                const targetUrl = data.detail_url
                    || `/kasir?code=${encodeURIComponent(ticketCode)}&id=${encodeURIComponent(j.id)}`;

                this.showNotification('Tiket ditemukan! Mengarahkan ke Check-in & Validasi...', 'info');
                await this.stopScanning();
                window.location.href = targetUrl;
            } else {
                const errorMsg = (data.message && !data.message.includes('SQLSTATE')) 
                    ? data.message 
                    : 'Tiket tidak ditemukan! Pastikan QR Code atau 6 karakter token manual sudah sesuai.';
                this.showNotification(errorMsg, 'error');
                // Beri jeda 2 detik sebelum mengizinkan scan berikutnya
                setTimeout(() => {
                    this.isProcessing = false;
                }, 2000);
            }
        } catch (err) {
            this.showLoading(false);
            console.error('Error saat lookup tiket:', err);
            this.showNotification('Terjadi kesalahan jaringan saat memvalidasi tiket.', 'error');
            setTimeout(() => {
                this.isProcessing = false;
            }, 2000);
        }
    }

    openModal(data) {
        if (!this.modal) return;
        const j = data.jadwal;

        const setText = (id, val) => {
            const el = document.getElementById(id);
            if (el) el.textContent = val ?? '-';
        };

        // Populate fields secara aman
        setText('modal-booking-code', j.kode_qr || j.token_manual || j.id);
        setText('modal-token-manual', j.token_manual || '-');
        setText('modal-customer-name', j.nama_penyewa || '-');
        setText('modal-customer-phone', j.no_hp || '-');
        setText('modal-court-name', j.nama_lapangan || '-');
        setText('modal-court-category', j.kategori || '-');
        setText('modal-schedule-date', j.tanggal || '-');
        setText('modal-schedule-time', `${j.jam_mulai} - ${j.jam_selesai} WIB`);

        // Financials & Pelunasan status
        setText('modal-total-price', this.formatRupiah(j.total_harga));
        setText('modal-dp-paid', this.formatRupiah(j.dp_paid));
        setText('modal-remaining-due', this.formatRupiah(j.sisa_tagihan));

        const isCancelledBooking = Boolean(data.is_cancelled || j.status === 'dibatalkan' || j.status === 'cancelled');
        const isPaidFull = !isCancelledBooking && Number(j.sisa_tagihan ?? 0) <= 0;

        const dpRow = document.getElementById('modal-dp-row');
        const remainingRow = document.getElementById('modal-remaining-row');
        const paidFullBadge = document.getElementById('modal-paid-full-badge');
        const paidFullRow = document.getElementById('modal-paid-full-row');
        const paymentMethodWrapper = document.getElementById('modal-payment-method-wrapper');

        if (isPaidFull) {
            if (dpRow) dpRow.classList.add('hidden');
            if (remainingRow) remainingRow.classList.add('hidden');
            if (paidFullBadge) paidFullBadge.classList.remove('hidden');
            if (paidFullRow) paidFullRow.classList.remove('hidden');
        } else {
            if (dpRow) dpRow.classList.remove('hidden');
            if (remainingRow) remainingRow.classList.remove('hidden');
            if (paidFullBadge) paidFullBadge.classList.add('hidden');
            if (paidFullRow) paidFullRow.classList.add('hidden');
        }

        // Form checkin action
        const checkinForm = document.getElementById('modal-checkin-form');
        if (checkinForm) {
            checkinForm.action = data.checkin_url || `/kasir/checkin/${j.id}`;
        }

        // Sisa tagihan input & state validasi kasir
        this.currentRemainingDue = Number(j.sisa_tagihan ?? 0);
        this.currentTicketValid = !(isCancelledBooking || data.is_duplicate || data.is_expired);

        const amountInput = document.getElementById('modal-input-amount');
        if (amountInput) {
            amountInput.value = this.currentRemainingDue;
        }

        // Setup Cetak Struk Thermal Button (hanya aktif jika sudah check-in / lunas)
        const btnPrintStruk = document.getElementById('modal-btn-print-struk');
        if (btnPrintStruk) {
            if (j.id && (j.checked_in_at || this.currentRemainingDue <= 0)) {
                btnPrintStruk.href = `/kasir/struk/${j.id}`;
                btnPrintStruk.classList.remove('hidden');
            } else {
                btnPrintStruk.classList.add('hidden');
            }
        }

        // Setup Warning Box & Status Badges
        const statusBadge = document.getElementById('modal-status-badge');
        const warningContainer = document.getElementById('modal-warning-container');
        const warningTitle = document.getElementById('modal-warning-title');
        const warningMessage = document.getElementById('modal-warning-message');
        const btnConfirmCheckin = document.getElementById('modal-btn-confirm-checkin');
        const paymentSection = document.getElementById('modal-payment-section');

        if (warningContainer) warningContainer.classList.add('hidden');
        if (btnConfirmCheckin) {
            btnConfirmCheckin.removeAttribute('disabled');
            btnConfirmCheckin.classList.remove('opacity-50', 'cursor-not-allowed');
        }

        if (isCancelledBooking) {
            // TIKET DIBATALKAN
            if (statusBadge) {
                statusBadge.className = 'px-2.5 sm:px-3 py-1 rounded-full text-[10px] sm:text-xs font-black uppercase tracking-wider bg-[#ba1a1a] text-white border border-red-700 shadow-xs whitespace-nowrap shrink-0';
                statusBadge.textContent = 'RESERVASI DIBATALKAN';
            }

            if (warningContainer) {
                warningContainer.classList.remove('hidden');
                warningContainer.className = 'p-4 rounded-xl bg-red-100 border-2 border-red-400 flex items-start gap-3 text-red-950';
            }
            if (warningTitle) warningTitle.textContent = 'PERINGATAN: RESERVASI SUDAH DIBATALKAN!';
            if (warningMessage) {
                const dendaText = j.catatan_kasir ? ` Catatan: ${j.catatan_kasir}` : '';
                warningMessage.textContent = `Reservasi ini telah dibatalkan. Slot jadwal telah dilepas kembali ke publik. Dilarang melayani check-in untuk tiket ini.${dendaText}`;
            }

            if (btnConfirmCheckin) {
                btnConfirmCheckin.setAttribute('disabled', 'true');
                btnConfirmCheckin.classList.add('opacity-50', 'cursor-not-allowed');
            }
            if (paymentSection) paymentSection.classList.add('hidden');
        } else if (data.is_duplicate) {
            // TIKET DUPLIKAT (SUDAH DIPAKAI)
            if (statusBadge) {
                statusBadge.className = 'px-2.5 sm:px-3 py-1 rounded-full text-[10px] sm:text-xs font-black uppercase tracking-wider bg-[#ffdad6] text-[#ba1a1a] border border-[#ba1a1a]/30 whitespace-nowrap shrink-0';
                statusBadge.textContent = 'DUPLIKAT / SUDAH DIGUNAKAN';
            }

            if (warningContainer) {
                warningContainer.classList.remove('hidden');
                warningContainer.className = 'p-4 rounded-xl bg-[#ffdad6] border border-[#ba1a1a] flex items-start gap-3 text-[#ba1a1a]';
            }
            if (warningTitle) warningTitle.textContent = 'Tiket Sudah Pernah Di-Check In!';
            if (warningMessage) warningMessage.textContent = 'Tiket ini telah ditukarkan sebelumnya di kasir. Reservasi sudah berstatus lunas / terverifikasi. Tidak dapat melakukan check-in ganda.';

            if (btnConfirmCheckin) {
                btnConfirmCheckin.setAttribute('disabled', 'true');
                btnConfirmCheckin.classList.add('opacity-50', 'cursor-not-allowed');
            }
            if (paymentSection) paymentSection.classList.add('hidden');
        } else if (data.is_expired) {
            // TIKET KEDALUWARSA
            if (statusBadge) {
                statusBadge.className = 'px-2.5 sm:px-3 py-1 rounded-full text-[10px] sm:text-xs font-black uppercase tracking-wider bg-[#ffdad6] text-[#ba1a1a] border border-[#ba1a1a]/30 whitespace-nowrap shrink-0';
                statusBadge.textContent = 'TIKET KEDALUWARSA';
            }

            if (warningContainer) {
                warningContainer.classList.remove('hidden');
                warningContainer.className = 'p-4 rounded-xl bg-[#ffdad6] border border-[#ba1a1a] flex items-start gap-3 text-[#ba1a1a]';
            }
            if (warningTitle) warningTitle.textContent = 'Tiket Telah Kedaluwarsa!';
            if (warningMessage) warningMessage.textContent = `Tanggal jadwal tiket (${j.tanggal}) telah lewat atau reservasi telah dibatalkan. Tiket ini tidak lagi berlaku untuk check-in.`;

            if (btnConfirmCheckin) {
                btnConfirmCheckin.setAttribute('disabled', 'true');
                btnConfirmCheckin.classList.add('opacity-50', 'cursor-not-allowed');
            }
            if (paymentSection) paymentSection.classList.add('hidden');
        } else {
            // TIKET VALID
            if (statusBadge) {
                statusBadge.className = 'px-2.5 sm:px-3 py-1 rounded-full text-[10px] sm:text-xs font-black uppercase tracking-wider bg-[#acf847] text-[#102000] border border-[#416900]/30 whitespace-nowrap shrink-0';
                statusBadge.textContent = 'TIKET VALID';
            }

            if (paymentSection) paymentSection.classList.remove('hidden');
            if (paymentMethodWrapper) {
                if (this.currentRemainingDue <= 0) {
                    paymentMethodWrapper.classList.add('hidden');
                } else {
                    paymentMethodWrapper.classList.remove('hidden');
                }
            }
            this.validateModalCash();
        }

        // Tampilkan modal
        this.modal.classList.remove('hidden');
    }

    validateModalCash() {
        const cashWrapper = document.getElementById('modal-cash-wrapper');
        const amountInput = document.getElementById('modal-input-amount');
        const changeBox = document.getElementById('modal-change-box');
        const changeLabel = document.getElementById('modal-change-label');
        const changeValue = document.getElementById('modal-change-value');
        const cashError = document.getElementById('modal-cash-error');
        const btnConfirm = document.getElementById('modal-btn-confirm-checkin');
        const selectedMetode = document.querySelector('#modal-checkin-form input[name="metode"]:checked')?.value || 'tunai';

        if (!this.currentTicketValid) {
            return false;
        }

        const due = Number(this.currentRemainingDue || 0);
        if (due <= 0) {
            if (cashWrapper) cashWrapper.classList.add('hidden');
            if (cashError) cashError.classList.add('hidden');
            if (amountInput) amountInput.value = 0;
            if (btnConfirm) {
                btnConfirm.removeAttribute('disabled');
                btnConfirm.classList.remove('opacity-50', 'cursor-not-allowed');
            }
            return true;
        }

        if (selectedMetode !== 'tunai') {
            if (cashWrapper) cashWrapper.classList.add('hidden');
            if (cashError) cashError.classList.add('hidden');
            if (amountInput) amountInput.value = due;
            if (btnConfirm) {
                btnConfirm.removeAttribute('disabled');
                btnConfirm.classList.remove('opacity-50', 'cursor-not-allowed');
            }
            return true;
        }

        if (cashWrapper) cashWrapper.classList.remove('hidden');
        const received = Number(amountInput ? amountInput.value : 0);

        if (!Number.isFinite(received) || received < due) {
            const kurang = Math.max(0, due - (Number.isFinite(received) ? received : 0));
            if (changeBox) changeBox.className = 'p-2.5 rounded-xl bg-red-50 border border-red-300 flex flex-col justify-center';
            if (changeLabel) {
                changeLabel.className = 'text-[10px] font-black uppercase tracking-wider text-[#ba1a1a]';
                changeLabel.textContent = 'Uang Kurang!';
            }
            if (changeValue) {
                changeValue.className = 'text-base font-black text-[#ba1a1a]';
                changeValue.textContent = '- ' + this.formatRupiah(kurang);
            }
            if (cashError) {
                cashError.textContent = `Uang diterima kurang ${this.formatRupiah(kurang)} dari total sisa tagihan ${this.formatRupiah(due)}.`;
                cashError.classList.remove('hidden');
            }
            if (btnConfirm) {
                btnConfirm.setAttribute('disabled', 'true');
                btnConfirm.classList.add('opacity-50', 'cursor-not-allowed');
            }
            return false;
        }

        const change = Math.max(0, received - due);
        if (changeBox) changeBox.className = 'p-2.5 rounded-xl bg-white border border-[#dce9ff] flex flex-col justify-center';
        if (changeLabel) {
            changeLabel.className = 'text-[10px] font-bold uppercase tracking-wider text-[#474651]';
            changeLabel.textContent = 'Kembalian';
        }
        if (changeValue) {
            changeValue.className = 'text-base font-black text-[#416900]';
            changeValue.textContent = this.formatRupiah(change);
        }
        if (cashError) cashError.classList.add('hidden');
        if (btnConfirm) {
            btnConfirm.removeAttribute('disabled');
            btnConfirm.classList.remove('opacity-50', 'cursor-not-allowed');
        }
        return true;
    }

    closeModal() {
        if (!this.modal) return;
        this.modal.classList.add('hidden');
        // Reset processing lock
        setTimeout(() => {
            this.isProcessing = false;
        }, 1000);
    }

    formatRupiah(number) {
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            minimumFractionDigits: 0
        }).format(number || 0).replace('Rp', 'Rp ');
    }

    showLoading(isLoading) {
        const spinner = document.getElementById('scanner-loading-spinner');
        if (spinner) {
            if (isLoading) {
                spinner.classList.remove('hidden');
            } else {
                spinner.classList.add('hidden');
            }
        }
    }

    showNotification(message, type = 'info') {
        const toast = document.getElementById('scanner-toast');
        if (!toast) return;

        const text = document.getElementById('scanner-toast-text');
        const icon = document.getElementById('scanner-toast-icon');

        text.textContent = message;

        if (type === 'error') {
            toast.className = 'fixed bottom-4 inset-x-4 sm:inset-x-auto sm:bottom-6 sm:right-6 z-50 flex items-center gap-3 px-4 sm:px-5 py-3.5 rounded-2xl text-white shadow-xl transition-all';
            toast.style.backgroundColor = '#ba1a1a';
            toast.style.color = '#ffffff';
            icon.innerHTML = '<svg class="w-5 h-5 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>';
        } else if (type === 'warning') {
            toast.className = 'fixed bottom-4 inset-x-4 sm:inset-x-auto sm:bottom-6 sm:right-6 z-50 flex items-center gap-3 px-4 sm:px-5 py-3.5 rounded-2xl text-white shadow-xl transition-all';
            toast.style.backgroundColor = '#9a5b00';
            toast.style.color = '#ffffff';
            icon.innerHTML = '<svg class="w-5 h-5 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>';
        } else {
            toast.className = 'fixed bottom-4 inset-x-4 sm:inset-x-auto sm:bottom-6 sm:right-6 z-50 flex items-center gap-3 px-4 sm:px-5 py-3.5 rounded-2xl text-white shadow-xl transition-all';
            toast.style.backgroundColor = '#1a146b';
            toast.style.color = '#ffffff';
            icon.innerHTML = '<svg class="w-5 h-5 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>';
        }

        toast.classList.remove('hidden');
        setTimeout(() => {
            toast.classList.add('hidden');
        }, 4000);
    }
}

// Inisialisasi Scanner saat dokumen siap
document.addEventListener('DOMContentLoaded', () => {
    window.kasirScanner = new KasirScanner();
});

