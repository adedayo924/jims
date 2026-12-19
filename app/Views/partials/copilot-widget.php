<?php
$role = auth_role() ?? 'cashier';
$isManager = in_array($role, ['admin', 'manager'], true);
?>
<button type="button" id="copilotFab" class="copilot-fab no-print" aria-label="Open Jeilo AI Copilot" title="Ask Jeilo AI Copilot (Alt+K)">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l1.9 4.6L18.5 9.5l-4.6 1.9L12 16l-1.9-4.6L5.5 9.5l4.6-1.9L12 3z"></path><path d="M19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9L19 15z"></path></svg>
    <span>AI Copilot</span>
</button>

<div id="copilotOverlay" class="copilot-overlay no-print" aria-hidden="true"></div>

<aside id="copilotDrawer" class="copilot-drawer no-print" role="dialog" aria-modal="true" aria-labelledby="copilotTitle" aria-hidden="true">
    <header class="copilot-head">
        <div class="copilot-head-info">
            <span class="copilot-avatar" aria-hidden="true">AI</span>
            <div>
                <h2 id="copilotTitle">Jeilo AI Copilot</h2>
                <p class="copilot-subtitle">Voice &amp; text store assistant &middot; <?= e(ucfirst($role)) ?></p>
            </div>
        </div>
        <div class="copilot-head-actions">
            <button type="button" id="copilotVoiceOutBtn" class="btn btn-sm" aria-pressed="false" title="Toggle spoken voice replies">
                <span aria-hidden="true">&#128266;</span>
                <span class="copilot-tts-label">Speak Off</span>
            </button>
            <button type="button" id="copilotClearBtn" class="btn btn-sm" title="Clear conversation">Clear</button>
            <button type="button" id="copilotCloseBtn" class="copilot-close" aria-label="Close AI Copilot">&times;</button>
        </div>
    </header>

    <div id="copilotMessages" class="copilot-messages" aria-live="polite"></div>

    <div class="copilot-quick-chips" id="copilotQuickChips" aria-label="Quick prompts">
        <?php if ($isManager): ?>
            <button type="button" class="copilot-chip" data-copilot-prompt="Summarize today's profit">Today's profit</button>
            <button type="button" class="copilot-chip" data-copilot-prompt="Predict restocks">Predict restocks</button>
            <button type="button" class="copilot-chip" data-copilot-prompt="Flag expiring items">Expiring items</button>
            <button type="button" class="copilot-chip" data-copilot-prompt="Give me a daily store briefing">Daily brief</button>
        <?php else: ?>
            <button type="button" class="copilot-chip" data-copilot-prompt="Check my cash shift">My cash shift</button>
            <button type="button" class="copilot-chip" data-copilot-prompt="Flag expiring items">Expiring items</button>
            <button type="button" class="copilot-chip" data-copilot-prompt="How do I scan barcodes?">Barcode guide</button>
            <button type="button" class="copilot-chip" data-copilot-prompt="How do I process a return?">Return guide</button>
        <?php endif; ?>
    </div>

    <form id="copilotForm" class="copilot-composer">
        <div id="copilotVoiceStatus" class="copilot-voice-status" hidden aria-live="polite"></div>
        <div class="copilot-input-row">
            <button type="button" id="copilotMicBtn" class="copilot-mic-btn" aria-label="Speak your question" title="Voice input (tap to speak)">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"></path><path d="M19 10v2a7 7 0 0 1-14 0v-2"></path><line x1="12" y1="19" x2="12" y2="23"></line><line x1="8" y1="23" x2="16" y2="23"></line></svg>
            </button>
            <label class="sr-only" for="copilotInput">Ask Jeilo AI Copilot</label>
            <input type="text" id="copilotInput" placeholder="Ask by text or mic (e.g. restocks, profit, how to...)..." maxlength="1000" autocomplete="off">
            <button type="submit" id="copilotSendBtn" class="btn btn-primary btn-sm">Send</button>
        </div>
    </form>
</aside>
