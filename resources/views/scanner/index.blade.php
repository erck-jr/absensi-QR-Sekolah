<x-app-layout>
    <x-slot name="title">Absensi QR Scanner</x-slot>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('QR Scanner Absensi') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <x-material-card title="QR Scanner Absensi" icon="qr_code_scanner" color="purple">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    
                    <!-- Left: Scanner -->
                    <div>
                        <div class="mb-4">
                            <label for="shift_id" class="block mb-2 text-sm font-medium text-gray-900">Pilih Shift</label>
                            <select id="shift_id" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-purple-500 focus:border-purple-500 block w-full p-2.5">
                                @foreach($shifts as $shift)
                                    <option value="{{ $shift->id }}">{{ $shift->name }} ({{ $shift->check_in_time }} - {{ $shift->check_out_time }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-4">
                            <label class="block mb-2 text-sm font-medium text-gray-900">Mode Absensi</label>
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" id="mode-in" data-mode="in" class="mode-btn flex items-center justify-center p-3 rounded-lg border-2 border-emerald-200 bg-white text-emerald-700 hover:bg-emerald-50 transition-all duration-200">
                                    <span class="material-icons mr-2">login</span> Masuk
                                </button>
                                <button type="button" id="mode-out" data-mode="out" class="mode-btn flex items-center justify-center p-3 rounded-lg border-2 border-orange-200 bg-white text-orange-700 hover:bg-orange-50 transition-all duration-200">
                                    <span class="material-icons mr-2">logout</span> Pulang
                                </button>
                            </div>
                            <input type="hidden" id="scan_mode" value="in">
                        </div>

                        <div id="reader" width="100%" class="rounded-lg overflow-hidden border-2 border-dashed border-gray-300 mb-4"></div>

                        <!-- Manual Input Form -->
                        <div class="mt-4 pt-4 border-t border-gray-200">
                            <label for="manual_code" class="block mb-2 text-sm font-medium text-gray-900">Input Manual (Jika Lensa Bermasalah)</label>
                            <div class="flex gap-2">
                                <input type="text" id="manual_code" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-purple-500 focus:border-purple-500 block w-full p-2.5" placeholder="Masukkan Kode Unik" autocomplete="off">
                                <button type="button" id="btn-manual-submit" class="text-white bg-purple-600 hover:bg-purple-700 focus:ring-4 focus:ring-purple-300 font-medium rounded-lg text-sm px-5 py-2.5 focus:outline-none">Submit</button>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Result -->
                    <div>
                        <h3 class="text-lg font-bold mb-4 text-gray-800 border-b pb-2">Hasil Scan Terakhir</h3>
                        
                        <div id="result-card" class="hidden p-6 bg-white border border-gray-200 rounded-lg shadow-sm">
                            <h5 id="res-name" class="mb-2 text-2xl font-bold tracking-tight text-gray-900">Nama Siswa</h5>
                            <p id="res-time" class="mb-3 font-normal text-gray-700 flex items-center">
                                <span class="material-icons text-sm mr-1">schedule</span> Waktu: 07:00:00
                            </p>
                            <span id="res-status" class="bg-green-100 text-green-800 text-xs font-medium mr-2 px-2.5 py-0.5 rounded">Tepat Waktu</span>
                        </div>

                        <div id="error-alert" class="hidden p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50" role="alert">
                            <div class="flex items-center">
                                <span class="material-icons mr-2">error</span>
                                <div>
                                    <span class="font-medium">Error!</span> <span id="error-message"></span>
                                </div>
                            </div>
                        </div>
                        
                        <div id="success-alert" class="hidden p-4 mb-4 text-sm text-green-800 rounded-lg bg-green-50" role="alert">
                            <div class="flex items-center">
                                <span class="material-icons mr-2">check_circle</span>
                                <div>
                                    <span class="font-medium">Sukses!</span> <span id="success-text"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </x-material-card>
        </div>
    </div>

    @push('scripts')
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
    <script>
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const shiftDropdown = document.getElementById('shift_id');
        const modeHidden = document.getElementById('scan_mode');
        const modeButtons = document.querySelectorAll('.mode-btn');

        // Mode Toggling Logic
        modeButtons.forEach(btn => {
            btn.addEventListener('click', function() {
                const mode = this.getAttribute('data-mode');
                setScanMode(mode);
                if (manualCodeInput) {
                    manualCodeInput.focus({ preventScroll: true });
                }
            });
        });

        function setScanMode(mode) {
            modeHidden.value = mode;
            localStorage.setItem('last_scan_mode', mode);
            
            modeButtons.forEach(btn => {
                const btnMode = btn.getAttribute('data-mode');
                if (btnMode === mode) {
                    if (mode === 'in') {
                        btn.classList.remove('border-emerald-200', 'text-emerald-700', 'bg-white');
                        btn.classList.add('border-emerald-600', 'bg-emerald-600', 'text-white');
                    } else {
                        btn.classList.remove('border-orange-200', 'text-orange-700', 'bg-white');
                        btn.classList.add('border-orange-600', 'bg-orange-600', 'text-white');
                    }
                } else {
                    if (btnMode === 'in') {
                        btn.classList.add('border-emerald-200', 'text-emerald-700', 'bg-white');
                        btn.classList.remove('border-emerald-600', 'bg-emerald-600', 'text-white');
                    } else {
                        btn.classList.add('border-orange-200', 'text-orange-700', 'bg-white');
                        btn.classList.remove('border-orange-600', 'bg-orange-600', 'text-white');
                    }
                }
            });
        }

        // Restore shift and mode selection from localStorage
        document.addEventListener('DOMContentLoaded', function() {
            const savedShiftId = localStorage.getItem('last_active_shift_id');
            if (savedShiftId) {
                shiftDropdown.value = savedShiftId;
            }

            const savedMode = localStorage.getItem('last_scan_mode') || 'in';
            setScanMode(savedMode);

            if (manualCodeInput) {
                manualCodeInput.focus({ preventScroll: true });
            }
        });

        // Save shift selection to localStorage
        shiftDropdown.addEventListener('change', function() {
            localStorage.setItem('last_active_shift_id', this.value);
            if (manualCodeInput) {
                manualCodeInput.focus({ preventScroll: true });
            }
        });

        // Manual & Hardware Barcode Scanner Input Logic
        const manualCodeInput = document.getElementById('manual_code');
        const manualSubmitBtn = document.getElementById('btn-manual-submit');
        let scanTimer = null;
        let lastInputTime = 0;
        let fastKeyCount = 0;
        let lastValueLength = 0;
        let lastAutoSubmittedAt = 0;
        let lastScanSource = 'camera';

        let globalBuffer = '';
        let globalLastKeyTime = 0;
        let globalFastKeyCount = 0;
        let globalScanTimer = null;

        const UUID_LENGTH = 36;
        const UUID_REGEX = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i;
        const SCAN_CHAR_INTERVAL_MS = 100; // Interval antar karakter dari mesin barcode
        const SCAN_IDLE_SUBMIT_MS = 180;   // Jeda tunggu setelah karakter terakhir (untuk scanner tanpa Enter)

        function resetManualTracker() {
            if (scanTimer) {
                clearTimeout(scanTimer);
                scanTimer = null;
            }
            lastInputTime = 0;
            fastKeyCount = 0;
            lastValueLength = 0;
        }

        function resetGlobalTracker() {
            if (globalScanTimer) {
                clearTimeout(globalScanTimer);
                globalScanTimer = null;
            }
            globalBuffer = '';
            globalLastKeyTime = 0;
            globalFastKeyCount = 0;
        }

        function submitManualCode(isAuto = false) {
            const code = manualCodeInput.value.trim();
            resetManualTracker();

            if (code) {
                manualCodeInput.value = '';
                if (isAuto) {
                    lastAutoSubmittedAt = Date.now();
                }
                lastScanSource = 'hardware';
                processScan(code);
            } else if (!isAuto) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Peringatan',
                        text: 'Silakan masukkan kode unik terlebih dahulu!',
                        timer: 2000,
                        showConfirmButton: false
                    });
                } else {
                    alert('Silakan masukkan kode unik terlebih dahulu!');
                }
            }
        }

        function flushGlobalScan(isAuto = true) {
            const code = globalBuffer.trim();
            resetGlobalTracker();

            if (code) {
                manualCodeInput.value = '';
                resetManualTracker();
                if (isAuto) {
                    lastAutoSubmittedAt = Date.now();
                }
                lastScanSource = 'hardware';
                processScan(code);
            }
        }

        manualSubmitBtn.addEventListener('click', function() {
            submitManualCode(false);
        });

        // Deteksi otomatis input di box manual (mendukung scanner dengan Enter, Tab, Paste, maupun tanpa Enter)
        manualCodeInput.addEventListener('input', function(e) {
            if (scanTimer) {
                clearTimeout(scanTimer);
                scanTimer = null;
            }

            const rawValue = this.value;
            const trimmed = rawValue.trim();
            const now = Date.now();
            const delta = now - lastInputTime;
            const addedChars = rawValue.length - lastValueLength;
            lastValueLength = rawValue.length;

            if (!trimmed) {
                resetManualTracker();
                return;
            }

            // Deteksi input cepat dari mesin barcode atau paste
            if (e.inputType === 'insertFromPaste' || addedChars >= 3) {
                fastKeyCount = Math.max(fastKeyCount, 4);
            } else if (lastInputTime > 0 && delta <= SCAN_CHAR_INTERVAL_MS && addedChars > 0) {
                fastKeyCount++;
            } else if (delta > SCAN_CHAR_INTERVAL_MS) {
                fastKeyCount = 0;
            }

            lastInputTime = now;

            // 1. Jika format cocok dengan UUID lengkap (36 karakter), proses otomatis
            //    Diberi jeda singkat 80ms untuk menyerap karakter Enter/Tab susulan jika ada
            if (UUID_REGEX.test(trimmed) || (trimmed.length >= UUID_LENGTH && fastKeyCount >= 3)) {
                scanTimer = setTimeout(() => submitManualCode(true), 80);
                return;
            }

            // 2. Untuk kode non-UUID dari mesin barcode tanpa karakter Enter
            if (fastKeyCount >= 3 && trimmed.length >= 4) {
                scanTimer = setTimeout(() => submitManualCode(true), SCAN_IDLE_SUBMIT_MS);
            }
        });

        // Tangani karakter terminator pada input manual (Enter, Tab, Ctrl+J / Ctrl+M)
        manualCodeInput.addEventListener('keydown', function(e) {
            const hasValue = this.value.trim().length > 0;
            const isCtrlTerminator = e.ctrlKey && (e.key.toLowerCase() === 'j' || e.key.toLowerCase() === 'm');
            const isTerminator = e.key === 'Enter' || e.key === 'Tab' || isCtrlTerminator;

            if (!hasValue && isTerminator && (Date.now() - lastAutoSubmittedAt < 500)) {
                e.preventDefault();
                return;
            }

            if (e.key === 'Enter' || (e.key === 'Tab' && hasValue) || (isCtrlTerminator && hasValue)) {
                e.preventDefault();
                submitManualCode(false);
            }
        });

        // Listener global agar mesin barcode tetap terbaca meskipun kursor tidak fokus di kotak input manual
        document.addEventListener('keydown', function(e) {
            const target = e.target;
            if (target === manualCodeInput) return;

            const isEditableTarget = target && (
                target.tagName === 'INPUT' ||
                target.tagName === 'TEXTAREA' ||
                target.isContentEditable
            );
            if (isEditableTarget) return;

            const isCtrlTerminator = e.ctrlKey && (e.key.toLowerCase() === 'j' || e.key.toLowerCase() === 'm');
            const isTerminator = e.key === 'Enter' || e.key === 'Tab' || isCtrlTerminator;

            if (isTerminator) {
                // Abaikan terminator susulan tepat setelah auto-submit
                if (!globalBuffer && (Date.now() - lastAutoSubmittedAt < 500)) {
                    e.preventDefault();
                    e.stopPropagation();
                    return;
                }

                if (globalBuffer.length >= 4 || globalFastKeyCount >= 2) {
                    e.preventDefault();
                    e.stopPropagation();
                    flushGlobalScan(false);
                } else {
                    resetGlobalTracker();
                }
                return;
            }

            // Tangkap karakter tunggal yang dicetak oleh keyboard/barcode scanner
            if (e.key && e.key.length === 1 && !e.ctrlKey && !e.altKey && !e.metaKey) {
                // Jangan mulai buffer jika diawali spasi (mis. user menekan Space pada tombol)
                if (!globalBuffer && e.key === ' ') return;

                const now = Date.now();
                const delta = now - globalLastKeyTime;

                if (globalBuffer.length > 0 && delta <= SCAN_CHAR_INTERVAL_MS) {
                    globalFastKeyCount++;
                    e.preventDefault(); // Cegah tombol/select terpicu saat burst scan berlangsung
                } else if (globalBuffer.length > 0 && delta > SCAN_CHAR_INTERVAL_MS) {
                    resetGlobalTracker();
                }

                globalBuffer += e.key;
                globalLastKeyTime = now;

                if (globalScanTimer) {
                    clearTimeout(globalScanTimer);
                    globalScanTimer = null;
                }

                const trimmedBuffer = globalBuffer.trim();
                if (UUID_REGEX.test(trimmedBuffer)) {
                    globalScanTimer = setTimeout(() => flushGlobalScan(true), 80);
                } else if (globalFastKeyCount >= 3 && trimmedBuffer.length >= 4) {
                    globalScanTimer = setTimeout(() => flushGlobalScan(true), SCAN_IDLE_SUBMIT_MS);
                } else {
                    // Reset buffer jika bukan rangkaian ketikan cepat scanner
                    globalScanTimer = setTimeout(() => resetGlobalTracker(), SCAN_IDLE_SUBMIT_MS);
                }
            }
        });

        function processScan(decodedText) {
            const cleanCode = String(decodedText || '').trim();
            if (!cleanCode) return;

            // Prevent multiple scans
            if (window.isScanning) return;
            window.isScanning = true;

            // Audio Feedback
            let audio = new Audio('https://www.soundjay.com/buttons/beep-01a.mp3'); // Simple beep
            audio.play().catch(e => console.log('Audio playback blocked'));

            const shiftId = shiftDropdown.value;
            const scanMode = modeHidden.value;

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Memproses Absensi...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
            }

            fetch("{{ route('scanner.store') }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                    "X-CSRF-TOKEN": csrfToken
                },
                body: JSON.stringify({
                    unique_code: cleanCode,
                    shift_id: shiftId,
                    mode: scanMode
                })
            })
            .then(response => response.json())
            .then(data => {
                if(data.status === 'success' || data.status === 'warning') {
                    showResult(data.data, data.status, data.message);
                } else {
                    showError(data.message);
                }
            })
            .catch(error => {
                showError("Terjadi kesalahan koneksi.");
            })
            .finally(() => {
                setTimeout(() => {
                    window.isScanning = false;
                    if (lastScanSource === 'hardware' && manualCodeInput) {
                        manualCodeInput.focus({ preventScroll: true });
                    }
                }, 2000); // 2 seconds cooldown
            });
        }

        function onScanSuccess(decodedText, decodedResult) {
            lastScanSource = 'camera';
            processScan(decodedText);
        }

        function onScanFailure(error) {
            // handle scan failure, usually better to ignore and keep scanning.
            // console.warn(`Code scan error = ${error}`);
        }

        let html5QrcodeScanner = new Html5QrcodeScanner(
            "reader",
            { fps: 10, qrbox: {width: 250, height: 250} },
            /* verbose= */ false);
        html5QrcodeScanner.render(onScanSuccess, onScanFailure);

        function showResult(data, status, message) {
            document.getElementById('error-alert').classList.add('hidden');
            
            if (data) {
                document.getElementById('result-card').classList.remove('hidden');
                document.getElementById('res-name').innerText = data.name;
                document.getElementById('res-time').innerText = 'Waktu: ' + data.time;
                document.getElementById('res-status').innerText = data.status;
                
                // Color updates based on status
                const statusBadge = document.getElementById('res-status');
                if (data.status === 'Terlambat' || data.status === 'Pulang Cepat') {
                    statusBadge.className = "bg-red-100 text-red-800 text-xs font-medium mr-2 px-2.5 py-0.5 rounded";
                } else if (data.status === 'Tepat Waktu' || data.status === 'Pulang Normal') {
                    statusBadge.className = "bg-green-100 text-green-800 text-xs font-medium mr-2 px-2.5 py-0.5 rounded";
                } else {
                    statusBadge.className = "bg-yellow-100 text-yellow-800 text-xs font-medium mr-2 px-2.5 py-0.5 rounded";
                }
            } else {
                 document.getElementById('result-card').classList.add('hidden');
            }

            const successAlert = document.getElementById('success-alert');
            document.getElementById('success-text').innerText = message;
            successAlert.classList.remove('hidden');
            
            // Auto hide success after 3s
            setTimeout(() => {
                successAlert.classList.add('hidden');
            }, 3000);

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: status === 'warning' ? 'warning' : 'success',
                    title: status === 'warning' ? 'Perhatian' : 'Berhasil',
                    text: message,
                    timer: 2500,
                    showConfirmButton: false,
                    didClose: () => {
                        if (lastScanSource === 'hardware' && manualCodeInput) {
                            manualCodeInput.focus({ preventScroll: true });
                        }
                    }
                });
            }
        }

        function showError(msg) {
            document.getElementById('result-card').classList.add('hidden');
            document.getElementById('success-alert').classList.add('hidden');
            const errAlert = document.getElementById('error-alert');
            document.getElementById('error-message').innerText = msg;
            errAlert.classList.remove('hidden');
             setTimeout(() => {
                errAlert.classList.add('hidden');
            }, 3000);

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal',
                    text: msg,
                    timer: 2500,
                    showConfirmButton: false,
                    didClose: () => {
                        if (lastScanSource === 'hardware' && manualCodeInput) {
                            manualCodeInput.focus({ preventScroll: true });
                        }
                    }
                });
            }
        }
    </script>
    @endpush
</x-app-layout>
