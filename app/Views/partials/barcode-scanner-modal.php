<dialog id="barcodeScannerModal" class="barcode-modal" aria-labelledby="barcodeModalTitle">
    <div class="barcode-modal-content">
        <div class="barcode-modal-header">
            <h2 id="barcodeModalTitle">📷 Scan Barcode</h2>
            <button type="button" id="closeBarcodeScanner" class="barcode-modal-close" aria-label="Close scanner">&times;</button>
        </div>

        <div class="barcode-viewfinder-wrap">
            <video id="barcodeVideo" playsinline autoplay muted></video>
            <canvas id="barcodeCanvas" style="display: none;"></canvas>

            <div class="barcode-reticle">
                <div class="reticle-corner top-left"></div>
                <div class="reticle-corner top-right"></div>
                <div class="reticle-corner bottom-left"></div>
                <div class="reticle-corner bottom-right"></div>
                <div class="reticle-laser"></div>
            </div>

            <div id="barcodeScanFeedback" class="barcode-feedback"></div>
        </div>

        <div class="barcode-controls">
            <button type="button" id="btnSwitchCamera" class="btn btn-sm" title="Switch camera">
                🔄 Switch Camera
            </button>
            <button type="button" id="btnToggleTorch" class="btn btn-sm" style="display: none;" title="Toggle flashlight">
                💡 Flash
            </button>
            <label class="barcode-mode-label" id="continuousModeWrap" style="display: none;">
                <input type="checkbox" id="chkContinuousScan">
                <span>Continuous Scan</span>
            </label>
        </div>

        <div class="barcode-status" id="barcodeStatus">
            Position barcode or QR code inside the box
        </div>

        <div class="barcode-manual-row">
            <input type="text" id="manualBarcodeInput" placeholder="Or enter barcode / SKU..." autocomplete="off">
            <button type="button" id="btnSubmitManualBarcode" class="btn btn-primary btn-sm">Submit</button>
        </div>
    </div>
</dialog>
