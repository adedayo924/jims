/**
 * Barcode & QR Code Scanner Engine
 * Supports phone cameras (rear/front + torch) and hardware USB/Bluetooth barcode readers.
 */
(function (window, document) {
    'use strict';

    var modal = null;
    var video = null;
    var canvas = null;
    var ctx = null;
    var statusEl = null;
    var feedbackEl = null;
    var switchCamBtn = null;
    var toggleTorchBtn = null;
    var continuousWrap = null;
    var continuousChk = null;
    var manualInput = null;
    var manualBtn = null;
    var closeBtn = null;

    var stream = null;
    var currentTrack = null;
    var animationFrameId = null;
    var barcodeDetector = null;
    var isScanning = false;
    var facingMode = 'environment';
    var availableCameras = [];
    var currentCameraIndex = 0;
    var torchEnabled = false;

    var activeCallback = null;
    var isContinuous = false;
    var lastScannedCode = '';
    var lastScanTimestamp = 0;

    /* Web Audio Sound Synthesizer for POS Scan Beep */
    var audioCtx = null;
    function playScanBeep() {
        try {
            var AudioContextClass = window.AudioContext || window.webkitAudioContext;
            if (!AudioContextClass) { return; }
            if (!audioCtx) { audioCtx = new AudioContextClass(); }
            if (audioCtx.state === 'suspended') { audioCtx.resume(); }

            var osc = audioCtx.createOscillator();
            var gain = audioCtx.createGain();
            osc.connect(gain);
            gain.connect(audioCtx.destination);

            osc.type = 'sine';
            osc.frequency.setValueAtTime(1400, audioCtx.currentTime);
            gain.gain.setValueAtTime(0.25, audioCtx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.08);

            osc.start(audioCtx.currentTime);
            osc.stop(audioCtx.currentTime + 0.08);
        } catch (e) {
            // Audio context not allowed or not supported
        }

        if (navigator.vibrate) {
            try { navigator.vibrate(70); } catch (e) { }
        }
    }

    /* 1D Barcode Scanline Decoder Fallback (EAN-13, UPC-A, Code-128) */
    var FallbackDecoder = {
        decode: function (canvasElement, context) {
            var width = canvasElement.width;
            var height = canvasElement.height;
            if (width < 50 || height < 50) { return null; }

            // Sample 5 horizontal scanlines across the middle
            var scanlines = [
                Math.floor(height * 0.40),
                Math.floor(height * 0.45),
                Math.floor(height * 0.50),
                Math.floor(height * 0.55),
                Math.floor(height * 0.60)
            ];

            for (var s = 0; s < scanlines.length; s++) {
                var y = scanlines[s];
                var imgData = context.getImageData(0, y, width, 1).data;
                var luminance = new Uint8Array(width);
                var sum = 0;

                for (var x = 0; x < width; x++) {
                    var idx = x * 4;
                    // Standard luminance formula
                    var lum = Math.floor(0.299 * imgData[idx] + 0.587 * imgData[idx + 1] + 0.114 * imgData[idx + 2]);
                    luminance[x] = lum;
                    sum += lum;
                }

                // Adaptive thresholding
                var avg = sum / width;
                var threshold = avg * 0.88;

                // Run-length encoding of bars (1) and spaces (0)
                var runs = [];
                var currentColor = luminance[0] < threshold ? 1 : 0;
                var currentRun = 1;

                for (var x = 1; x < width; x++) {
                    var color = luminance[x] < threshold ? 1 : 0;
                    if (color === currentColor) {
                        currentRun++;
                    } else {
                        runs.push({ color: currentColor, length: currentRun });
                        currentColor = color;
                        currentRun = 1;
                    }
                }
                runs.push({ color: currentColor, length: currentRun });

                var eanResult = this.decodeEan13(runs);
                if (eanResult) { return eanResult; }

                var c39Result = this.decodeCode39(runs);
                if (c39Result) { return c39Result; }

                var reversedRuns = runs.slice().reverse();
                var eanRev = this.decodeEan13(reversedRuns);
                if (eanRev) { return eanRev; }

                var c39Rev = this.decodeCode39(reversedRuns);
                if (c39Rev) { return c39Rev; }
            }

            return null;
        },

        decodeCode39: function (runs) {
            // Code 39: each char = 9 elements (bar-space-...-bar), 3 wide + 6 narrow, separated by 1 narrow space.
            var TABLE = {
                '000110100': '0', '100100001': '1', '001100001': '2', '101100000': '3',
                '000110001': '4', '100110000': '5', '001110000': '6', '000100101': '7',
                '100100100': '8', '001100100': '9', '100001001': 'A', '001001001': 'B',
                '101001000': 'C', '000011001': 'D', '100011000': 'E', '001011000': 'F',
                '000001101': 'G', '100001100': 'H', '001001100': 'I', '000011100': 'J',
                '100000011': 'K', '001000011': 'L', '101000010': 'M', '000010011': 'N',
                '100010010': 'O', '001010010': 'P', '000000111': 'Q', '100000110': 'R',
                '001000110': 'S', '000010110': 'T', '110000001': 'U', '011000001': 'V',
                '111000000': 'W', '010010001': 'X', '110010000': 'Y', '011010000': 'Z',
                '010000101': '-', '110000100': '.', '011000100': ' ', '010101000': '$',
                '010100010': '/', '010001010': '+', '000101010': '%', '010010100': '*'
            };

            if (runs.length < 29) { return null; }

            function matchChar(idx) {
                if (idx + 8 >= runs.length || runs[idx].color !== 1) { return null; }
                var lengths = [];
                for (var k = 0; k < 9; k++) {
                    lengths.push(runs[idx + k].length);
                }
                var sorted = lengths.slice().sort(function (a, b) { return a - b; });
                var narrowMax = sorted[5];
                var wideMin = sorted[6];
                if (wideMin <= narrowMax) { return null; }
                var threshold = (narrowMax + wideMin) / 2;
                var bits = '';
                var wideCount = 0;
                for (var m = 0; m < 9; m++) {
                    var isWide = lengths[m] > threshold;
                    bits += isWide ? '1' : '0';
                    if (isWide) { wideCount++; }
                }
                if (wideCount !== 3) { return null; }
                return TABLE[bits] || null;
            }

            for (var i = 0; i <= runs.length - 29; i++) {
                if (matchChar(i) !== '*') { continue; }
                var chars = [];
                var pos = i + 9;
                var foundEnd = false;

                while (pos + 9 < runs.length) {
                    if (runs[pos].color !== 0) { break; }
                    pos += 1; // inter-character narrow space
                    var ch = matchChar(pos);
                    if (!ch) { break; }
                    if (ch === '*') {
                        foundEnd = chars.length >= 2;
                        break;
                    }
                    chars.push(ch);
                    pos += 9;
                }

                if (foundEnd) {
                    return chars.join('');
                }
            }

            return null;
        },

        decodeEan13: function (runs) {
            // EAN-13 pattern: 3 start + 24 (6 left digits * 4) + 5 middle + 24 (6 right digits * 4) + 3 end = 59 runs
            if (runs.length < 59) { return null; }

            var L_PATTERNS = [
                '3211', '2221', '2122', '1411', '1132', '1231', '1114', '1312', '1213', '3112'
            ];
            var G_PATTERNS = [
                '1123', '1222', '2212', '1141', '2311', '1321', '4111', '2131', '3121', '2113'
            ];
            var R_PATTERNS = [
                '3211', '2221', '2122', '1411', '1132', '1231', '1114', '1312', '1213', '3112'
            ];

            var FIRST_DIGIT_PARITY = [
                'LLLLLL', 'LLGLGG', 'LLGGLG', 'LLGGGL', 'LGLLGG',
                'LGGLLG', 'LGGGLL', 'LGLGLG', 'LGLGGL', 'LGGLGL'
            ];

            // Scan through runs searching for start guard pattern (bar-space-bar roughly 1:1:1)
            for (var i = 0; i <= runs.length - 59; i++) {
                if (runs[i].color !== 1 || runs[i + 1].color !== 0 || runs[i + 2].color !== 1) {
                    continue;
                }
                var mod = (runs[i].length + runs[i + 1].length + runs[i + 2].length) / 3;
                if (mod < 1) { continue; }

                // Check center guard pattern at i + 27 (space-bar-space-bar-space)
                var centerIdx = i + 27;
                if (runs[centerIdx].color !== 0 || runs[centerIdx + 1].color !== 1 ||
                    runs[centerIdx + 2].color !== 0 || runs[centerIdx + 3].color !== 1 ||
                    runs[centerIdx + 4].color !== 0) {
                    continue;
                }

                // Decode left 6 digits
                var leftDigits = [];
                var parityString = '';
                var validLeft = true;

                for (var d = 0; d < 6; d++) {
                    var rIdx = i + 3 + (d * 4);
                    var totalDigitWidth = runs[rIdx].length + runs[rIdx + 1].length + runs[rIdx + 2].length + runs[rIdx + 3].length;
                    var dMod = totalDigitWidth / 7;
                    if (dMod <= 0) { validLeft = false; break; }

                    var pattern = '' +
                        Math.round(runs[rIdx].length / dMod) +
                        Math.round(runs[rIdx + 1].length / dMod) +
                        Math.round(runs[rIdx + 2].length / dMod) +
                        Math.round(runs[rIdx + 3].length / dMod);

                    var lMatch = L_PATTERNS.indexOf(pattern);
                    var gMatch = G_PATTERNS.indexOf(pattern);

                    if (lMatch !== -1) {
                        leftDigits.push(lMatch);
                        parityString += 'L';
                    } else if (gMatch !== -1) {
                        leftDigits.push(gMatch);
                        parityString += 'G';
                    } else {
                        validLeft = false;
                        break;
                    }
                }

                if (!validLeft) { continue; }

                var firstDigit = FIRST_DIGIT_PARITY.indexOf(parityString);
                if (firstDigit === -1) { continue; }

                // Decode right 6 digits
                var rightDigits = [];
                var validRight = true;

                for (var d = 0; d < 6; d++) {
                    var rIdx = centerIdx + 5 + (d * 4);
                    var totalDigitWidth = runs[rIdx].length + runs[rIdx + 1].length + runs[rIdx + 2].length + runs[rIdx + 3].length;
                    var dMod = totalDigitWidth / 7;
                    if (dMod <= 0) { validRight = false; break; }

                    var pattern = '' +
                        Math.round(runs[rIdx].length / dMod) +
                        Math.round(runs[rIdx + 1].length / dMod) +
                        Math.round(runs[rIdx + 2].length / dMod) +
                        Math.round(runs[rIdx + 3].length / dMod);

                    var rMatch = R_PATTERNS.indexOf(pattern);
                    if (rMatch !== -1) {
                        rightDigits.push(rMatch);
                    } else {
                        validRight = false;
                        break;
                    }
                }

                if (!validRight) { continue; }

                var allDigits = [firstDigit].concat(leftDigits).concat(rightDigits);
                if (allDigits.length !== 13) { continue; }

                // Checksum calculation (Modulo 10, alternating 1 and 3)
                var sum = 0;
                for (var k = 0; k < 12; k++) {
                    sum += allDigits[k] * (k % 2 === 0 ? 1 : 3);
                }
                var checksum = (10 - (sum % 10)) % 10;
                if (checksum === allDigits[12]) {
                    return allDigits.join('');
                }
            }

            return null;
        }
    };

    function initDom() {
        modal = document.getElementById('barcodeScannerModal');
        video = document.getElementById('barcodeVideo');
        canvas = document.getElementById('barcodeCanvas');
        if (canvas) { ctx = canvas.getContext('2d', { willReadFrequently: true }); }

        statusEl = document.getElementById('barcodeStatus');
        feedbackEl = document.getElementById('barcodeScanFeedback');
        switchCamBtn = document.getElementById('btnSwitchCamera');
        toggleTorchBtn = document.getElementById('btnToggleTorch');
        continuousWrap = document.getElementById('continuousModeWrap');
        continuousChk = document.getElementById('chkContinuousScan');
        manualInput = document.getElementById('manualBarcodeInput');
        manualBtn = document.getElementById('btnSubmitManualBarcode');
        closeBtn = document.getElementById('closeBarcodeScanner');

        // Check native BarcodeDetector support
        if ('BarcodeDetector' in window) {
            try {
                barcodeDetector = new window.BarcodeDetector({
                    formats: [
                        'ean_13', 'ean_8', 'upc_a', 'upc_e',
                        'code_128', 'code_39', 'code_93',
                        'qr_code', 'itf', 'data_matrix'
                    ]
                });
            } catch (e) {
                barcodeDetector = null;
            }
        }

        bindEvents();
    }

    function bindEvents() {
        if (closeBtn) {
            closeBtn.addEventListener('click', closeScanner);
        }

        if (modal) {
            modal.addEventListener('cancel', function (e) {
                e.preventDefault();
                closeScanner();
            });
        }

        if (switchCamBtn) {
            switchCamBtn.addEventListener('click', switchCamera);
        }

        if (toggleTorchBtn) {
            toggleTorchBtn.addEventListener('click', toggleTorch);
        }

        if (manualBtn && manualInput) {
            var handleManual = function () {
                var code = manualInput.value.trim();
                if (code.length >= 2) {
                    onDetected(code);
                    manualInput.value = '';
                }
            };
            manualBtn.addEventListener('click', handleManual);
            manualInput.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    handleManual();
                }
            });
        }
    }

    function getVideoConstraints(level) {
        if (level === 0) {
            if (availableCameras.length > 1 && availableCameras[currentCameraIndex]) {
                return {
                    audio: false,
                    video: {
                        deviceId: { exact: availableCameras[currentCameraIndex].deviceId },
                        width: { ideal: 1280 },
                        height: { ideal: 720 }
                    }
                };
            }
            return {
                audio: false,
                video: {
                    facingMode: { ideal: facingMode },
                    width: { ideal: 1280 },
                    height: { ideal: 720 }
                }
            };
        }

        if (level === 1) {
            if (availableCameras.length > 1 && availableCameras[currentCameraIndex]) {
                return {
                    audio: false,
                    video: { deviceId: { ideal: availableCameras[currentCameraIndex].deviceId } }
                };
            }
            return {
                audio: false,
                video: { facingMode: { ideal: facingMode } }
            };
        }

        return {
            audio: false,
            video: true
        };
    }

    function formatCameraError(err) {
        var name = err && err.name ? err.name : '';
        if (name === 'NotAllowedError' || name === 'PermissionDeniedError') {
            return 'Camera permission was denied. Allow camera access in browser settings or enter code manually below.';
        }
        if (name === 'NotFoundError' || name === 'DevicesNotFoundError') {
            return 'No camera detected on this device. Enter code manually below.';
        }
        if (name === 'NotReadableError' || name === 'TrackStartError') {
            return 'Camera is currently in use by another app. Close it and try again, or enter code manually.';
        }
        if (name === 'SecurityError') {
            return 'Camera blocked by browser security or Permissions-Policy. Ensure HTTPS is active.';
        }
        return 'Camera unavailable (' + (name || 'unknown error') + '). Enter code manually below.';
    }

    function startCamera(fallbackLevel) {
        var level = typeof fallbackLevel === 'number' ? fallbackLevel : 0;

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            if (statusEl) {
                statusEl.textContent = window.isSecureContext === false
                    ? 'Camera requires HTTPS (secure connection). Open via HTTPS or enter code manually below.'
                    : 'Camera not supported in this browser. Please use manual entry.';
            }
            return;
        }

        var constraints = getVideoConstraints(level);

        if (statusEl) {
            statusEl.textContent = 'Starting camera...';
        }

        navigator.mediaDevices.getUserMedia(constraints)
            .then(function (mediaStream) {
                if (!modal || !modal.open) {
                    mediaStream.getTracks().forEach(function (t) { t.stop(); });
                    return;
                }

                stream = mediaStream;
                if (!video) { return; }
                video.srcObject = stream;
                video.setAttribute('playsinline', 'true');
                var playPromise = video.play();
                if (playPromise && typeof playPromise.catch === 'function') {
                    playPromise.catch(function () { });
                }

                currentTrack = stream.getVideoTracks()[0];
                checkTorchCapability(currentTrack);
                enumerateCameras();

                if (statusEl) {
                    statusEl.textContent = 'Position barcode or QR code inside the box';
                }

                isScanning = true;
                requestAnimationFrame(scanLoop);
            })
            .catch(function (err) {
                var name = err && err.name ? err.name : '';
                var canRetry = level < 2 && (
                    name === 'OverconstrainedError' ||
                    name === 'ConstraintNotSatisfiedError' ||
                    name === 'NotFoundError' ||
                    name === 'AbortError'
                );

                if (canRetry) {
                    startCamera(level + 1);
                    return;
                }

                console.warn('Camera access error:', err);
                if (statusEl) {
                    statusEl.textContent = formatCameraError(err);
                }
            });
    }

    function checkTorchCapability(track) {
        if (!track || !toggleTorchBtn) { return; }
        try {
            var capabilities = track.getCapabilities ? track.getCapabilities() : {};
            if (capabilities.torch) {
                toggleTorchBtn.style.display = 'inline-flex';
                torchEnabled = false;
                toggleTorchBtn.textContent = '💡 Flash';
            } else {
                toggleTorchBtn.style.display = 'none';
            }
        } catch (e) {
            toggleTorchBtn.style.display = 'none';
        }
    }

    function toggleTorch() {
        if (!currentTrack) { return; }
        try {
            torchEnabled = !torchEnabled;
            currentTrack.applyConstraints({
                advanced: [{ torch: torchEnabled }]
            }).then(function () {
                toggleTorchBtn.textContent = torchEnabled ? '🔦 Flash On' : '💡 Flash';
            }).catch(function () {
                torchEnabled = !torchEnabled;
            });
        } catch (e) { }
    }

    function enumerateCameras() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.enumerateDevices) { return; }
        navigator.mediaDevices.enumerateDevices().then(function (devices) {
            availableCameras = devices.filter(function (d) { return d.kind === 'videoinput'; });
            if (currentTrack && typeof currentTrack.getSettings === 'function') {
                var activeDeviceId = currentTrack.getSettings().deviceId;
                if (activeDeviceId) {
                    var idx = availableCameras.findIndex(function (d) { return d.deviceId === activeDeviceId; });
                    if (idx !== -1) {
                        currentCameraIndex = idx;
                    }
                }
            }
            if (switchCamBtn) {
                switchCamBtn.style.display = availableCameras.length > 1 ? 'inline-flex' : 'none';
            }
        }).catch(function () { });
    }

    function switchCamera() {
        if (availableCameras.length > 1) {
            currentCameraIndex = (currentCameraIndex + 1) % availableCameras.length;
        } else {
            facingMode = facingMode === 'environment' ? 'user' : 'environment';
        }

        stopCameraStream();
        startCamera();
    }

    function stopCameraStream() {
        isScanning = false;
        if (animationFrameId) {
            cancelAnimationFrame(animationFrameId);
            animationFrameId = null;
        }
        if (stream) {
            stream.getTracks().forEach(function (track) {
                track.stop();
            });
            stream = null;
            currentTrack = null;
        }
        if (video) {
            video.srcObject = null;
        }
    }

    function scanLoop() {
        if (!isScanning || !video || video.readyState < 2) {
            if (isScanning) {
                animationFrameId = requestAnimationFrame(scanLoop);
            }
            return;
        }

        // 1. Try Native BarcodeDetector (Fast, GPU Accelerated)
        if (barcodeDetector) {
            barcodeDetector.detect(video)
                .then(function (barcodes) {
                    if (barcodes && barcodes.length > 0) {
                        var code = barcodes[0].rawValue || barcodes[0].data;
                        if (code) {
                            onDetected(code);
                            return;
                        }
                    }
                    if (isScanning) {
                        animationFrameId = requestAnimationFrame(scanLoop);
                    }
                })
                .catch(function () {
                    // Fall back to canvas if detector throws
                    scanWithCanvas();
                });
            return;
        }

        // 2. Fallback to Canvas scanline pattern decoder
        scanWithCanvas();
    }

    function scanWithCanvas() {
        if (!canvas || !ctx || !video) {
            if (isScanning) { animationFrameId = requestAnimationFrame(scanLoop); }
            return;
        }

        canvas.width = 640;
        canvas.height = 480;
        ctx.drawImage(video, 0, 0, 640, 480);

        var detected = FallbackDecoder.decode(canvas, ctx);
        if (detected) {
            onDetected(detected);
            return;
        }

        if (isScanning) {
            animationFrameId = requestAnimationFrame(scanLoop);
        }
    }

    function onDetected(code) {
        code = String(code).trim();
        if (!code) { return; }

        var now = Date.now();
        // Ignore duplicate scans of identical code within 1.5 seconds
        if (code === lastScannedCode && (now - lastScanTimestamp) < 1500) {
            if (isScanning) {
                animationFrameId = requestAnimationFrame(scanLoop);
            }
            return;
        }

        lastScannedCode = code;
        lastScanTimestamp = now;

        // Visual and Audio feedback
        playScanBeep();
        if (feedbackEl) {
            feedbackEl.classList.add('active');
            setTimeout(function () { feedbackEl.classList.remove('active'); }, 220);
        }
        if (statusEl) {
            statusEl.textContent = 'Scanned: ' + code;
        }

        if (typeof activeCallback === 'function') {
            activeCallback(code);
        }

        // Check if Continuous Mode is active
        var continuous = (continuousChk && continuousChk.checked) || isContinuous;
        if (!continuous) {
            setTimeout(closeScanner, 300);
        } else {
            // Pause 1.2s before continuing next scan
            isScanning = false;
            setTimeout(function () {
                if (modal && modal.open) {
                    isScanning = true;
                    if (statusEl) {
                        statusEl.textContent = 'Ready for next barcode...';
                    }
                    animationFrameId = requestAnimationFrame(scanLoop);
                }
            }, 1200);
        }
    }

    function openScanner(options) {
        options = options || {};
        activeCallback = options.onScan || null;
        isContinuous = !!options.continuous;

        if (!modal) { initDom(); }
        if (!modal) {
            alert('Barcode scanner modal not found.');
            return;
        }

        var titleEl = document.getElementById('barcodeModalTitle');
        if (titleEl && options.title) {
            titleEl.textContent = options.title;
        }

        if (continuousWrap) {
            continuousWrap.style.display = options.showContinuousToggle ? 'inline-flex' : 'none';
        }
        if (continuousChk) {
            continuousChk.checked = isContinuous;
        }
        if (manualInput) {
            manualInput.value = '';
        }

        try {
            if (typeof modal.showModal === 'function') {
                modal.showModal();
            } else {
                modal.setAttribute('open', '');
            }
        } catch (e) {
            modal.setAttribute('open', '');
        }

        startCamera();
    }

    function closeScanner() {
        stopCameraStream();
        if (modal) {
            try {
                if (typeof modal.close === 'function') {
                    modal.close();
                } else {
                    modal.removeAttribute('open');
                }
            } catch (e) {
                modal.removeAttribute('open');
            }
        }
    }

    /* ============================================================
       HARDWARE BARCODE READER AUTO-DETECTION (USB / BLUETOOTH)
       ============================================================ */
    var hwBuffer = '';
    var hwLastTime = 0;
    var hwKeyCount = 0;

    function initHardwareScanner() {
        window.addEventListener('keydown', function (e) {
            var now = Date.now();
            var dt = now - hwLastTime;
            hwLastTime = now;

            // Enter key terminates barcode transmission
            if (e.key === 'Enter') {
                if (hwBuffer.length >= 3 && hwKeyCount >= 3) {
                    var avgInterval = (now - (hwLastTime - (dt * hwKeyCount))) / hwKeyCount;
                    // Hardware barcode scanners type fast: < 45ms per character
                    if (avgInterval < 55) {
                        e.preventDefault();
                        e.stopPropagation();

                        var scannedBarcode = hwBuffer;
                        hwBuffer = '';
                        hwKeyCount = 0;

                        handleHardwareBarcode(scannedBarcode);
                        return;
                    }
                }
                hwBuffer = '';
                hwKeyCount = 0;
                return;
            }

            // Normal printable character
            if (e.key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) {
                if (dt > 100) {
                    // Too slow for a hardware scanner -> reset buffer
                    hwBuffer = e.key;
                    hwKeyCount = 1;
                } else {
                    hwBuffer += e.key;
                    hwKeyCount++;
                }
            } else if (e.key !== 'Shift') {
                hwBuffer = '';
                hwKeyCount = 0;
            }
        }, true);
    }

    function handleHardwareBarcode(code) {
        code = String(code).trim();
        if (!code) { return; }

        playScanBeep();

        // If on POS page:
        if (typeof window.posLookupBarcode === 'function') {
            window.posLookupBarcode(code);
            return;
        }

        // If a barcode input is active or present on the page:
        var activeInput = document.activeElement;
        if (activeInput && (activeInput.id === 'barcode' || activeInput.name === 'barcode' || activeInput.type === 'search')) {
            activeInput.value = code;
            activeInput.dispatchEvent(new Event('input', { bubbles: true }));
            activeInput.dispatchEvent(new Event('change', { bubbles: true }));
            return;
        }

        var pageBarcodeInput = document.getElementById('barcode');
        if (pageBarcodeInput) {
            pageBarcodeInput.value = code;
            pageBarcodeInput.dispatchEvent(new Event('input', { bubbles: true }));
            pageBarcodeInput.dispatchEvent(new Event('change', { bubbles: true }));
            if (typeof window.showToast === 'function') {
                window.showToast('Barcode scanned: ' + code, 'success');
            }
        }
    }

    /* Initialize on DOM load */
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initDom();
            initHardwareScanner();
        });
    } else {
        initDom();
        initHardwareScanner();
    }

    /* Export API */
    window.BarcodeScanner = {
        open: openScanner,
        close: closeScanner,
        beep: playScanBeep
    };

})(window, document);
