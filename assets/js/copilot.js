/* ============================================================
   Jeilo IMS - Agentic AI Store Copilot (Text + Voice)
   ============================================================ */
(function () {
    'use strict';

    var drawer = document.getElementById('copilotDrawer');
    if (!drawer) { return; }

    var BASE = (window.APP_BASE || '').replace(/\/+$/, '/');
    var CSRF = window.APP_CSRF || '';
    var HISTORY_KEY = 'jeilo_ims_copilot_history';
    var TTS_KEY = 'jeilo_ims_copilot_tts';

    var fab = document.getElementById('copilotFab');
    var topTrigger = document.getElementById('copilotTopBtn');
    var overlay = document.getElementById('copilotOverlay');
    var closeBtn = document.getElementById('copilotCloseBtn');
    var clearBtn = document.getElementById('copilotClearBtn');
    var voiceOutBtn = document.getElementById('copilotVoiceOutBtn');
    var messagesEl = document.getElementById('copilotMessages');
    var quickChipsEl = document.getElementById('copilotQuickChips');
    var form = document.getElementById('copilotForm');
    var inputEl = document.getElementById('copilotInput');
    var sendBtn = document.getElementById('copilotSendBtn');
    var micBtn = document.getElementById('copilotMicBtn');
    var voiceStatusEl = document.getElementById('copilotVoiceStatus');

    var isBusy = false;
    var isListening = false;
    var recognition = null;
    var speechFinalText = '';
    var ttsEnabled = loadTtsPref();
    var history = loadHistory();

    function escapeHtml(str) {
        return String(str).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function loadTtsPref() {
        try { return window.sessionStorage.getItem(TTS_KEY) === '1'; } catch (e) { return false; }
    }

    function saveTtsPref() {
        try { window.sessionStorage.setItem(TTS_KEY, ttsEnabled ? '1' : '0'); } catch (e) { /* ignore */ }
    }

    function loadHistory() {
        try {
            var raw = JSON.parse(window.sessionStorage.getItem(HISTORY_KEY) || '[]');
            return Array.isArray(raw) ? raw.slice(-20) : [];
        } catch (e) {
            return [];
        }
    }

    function saveHistory() {
        try { window.sessionStorage.setItem(HISTORY_KEY, JSON.stringify(history.slice(-20))); } catch (e) { /* ignore */ }
    }

    function updateTtsButton() {
        if (!voiceOutBtn) { return; }
        var supported = 'speechSynthesis' in window;
        if (!supported) {
            voiceOutBtn.style.display = 'none';
            return;
        }
        voiceOutBtn.setAttribute('aria-pressed', ttsEnabled ? 'true' : 'false');
        voiceOutBtn.classList.toggle('btn-primary', ttsEnabled);
        var lbl = voiceOutBtn.querySelector('.copilot-tts-label');
        if (lbl) { lbl.textContent = ttsEnabled ? 'Speak On' : 'Speak Off'; }
    }

    function speakText(text) {
        if (!('speechSynthesis' in window) || !text) { return; }
        try {
            window.speechSynthesis.cancel();
            var cleaned = String(text)
                .replace(/\n+/g, '. ')
                .replace(/[•·]/g, ', ');
            var utter = new SpeechSynthesisUtterance(cleaned);
            utter.rate = 1.02;
            window.speechSynthesis.speak(utter);
        } catch (e) { /* ignore */ }
    }

    function stopSpeaking() {
        if ('speechSynthesis' in window) {
            try { window.speechSynthesis.cancel(); } catch (e) { /* ignore */ }
        }
    }

    function openDrawer() {
        drawer.classList.add('active');
        drawer.setAttribute('aria-hidden', 'false');
        if (overlay) { overlay.classList.add('active'); }
        if (history.length === 0) {
            seedWelcome();
        } else {
            renderHistory();
        }
        setTimeout(function () {
            if (inputEl) { inputEl.focus(); }
        }, 120);
    }

    function closeDrawer() {
        stopListening(true);
        drawer.classList.remove('active');
        drawer.setAttribute('aria-hidden', 'true');
        if (overlay) { overlay.classList.remove('active'); }
    }

    function seedWelcome() {
        history = [{
            role: 'bot',
            reply: 'Hi! Ask me by text or microphone about daily profit, restock predictions, expiring items, your cash shift, product stock, or how to use any feature in Jeilo IMS.',
            tools_used: [],
            cards: [],
            actions: [],
            suggestions: []
        }];
        saveHistory();
        renderHistory();
    }

    function renderMessageMarkup(msg) {
        if (msg.role === 'user') {
            var modeBadge = msg.inputMode === 'voice'
                ? '<span class="copilot-mode-tag" title="Voice input">&#127908; Voice</span>'
                : '';
            return '<div class="copilot-msg copilot-msg-user">'
                + modeBadge
                + '<div class="copilot-bubble copilot-bubble-user">' + escapeHtml(msg.reply) + '</div>'
                + '</div>';
        }

        var toolsHtml = '';
        if (Array.isArray(msg.tools_used) && msg.tools_used.length > 0) {
            toolsHtml = '<div class="copilot-tools">'
                + '<span class="copilot-tools-label">Agent tools:</span>'
                + msg.tools_used.map(function (t) {
                    return '<span class="copilot-tool-pill">' + escapeHtml(String(t).replace(/_/g, ' ')) + '</span>';
                }).join('')
                + '</div>';
        }

        var cardsHtml = '';
        if (Array.isArray(msg.cards) && msg.cards.length > 0) {
            cardsHtml = '<div class="copilot-cards">' + msg.cards.map(function (c) {
                var tone = c.tone ? (' copilot-card-' + escapeHtml(c.tone)) : '';
                return '<div class="copilot-card' + tone + '">'
                    + '<div class="copilot-card-title">' + escapeHtml(c.title || '') + '</div>'
                    + '<div class="copilot-card-metric">' + escapeHtml(c.metric || '') + '</div>'
                    + '<div class="copilot-card-detail">' + escapeHtml(c.detail || '') + '</div>'
                    + '</div>';
            }).join('') + '</div>';
        }

        var actionsHtml = '';
        if (Array.isArray(msg.actions) && msg.actions.length > 0) {
            actionsHtml = '<div class="copilot-actions">' + msg.actions.map(function (a) {
                if (a.kind === 'ui' && a.uiAction) {
                    return '<button type="button" class="btn btn-sm btn-primary" data-copilot-ui="' + escapeHtml(a.uiAction) + '">' + escapeHtml(a.label || 'Run') + '</button>';
                }
                var href = BASE + String(a.url || '/').replace(/^\/+/, '');
                return '<a class="btn btn-sm" href="' + escapeHtml(href) + '">' + escapeHtml(a.label || 'Open') + '</a>';
            }).join('') + '</div>';
        }

        var sugHtml = '';
        if (Array.isArray(msg.suggestions) && msg.suggestions.length > 0) {
            sugHtml = '<div class="copilot-suggestions">' + msg.suggestions.map(function (s) {
                return '<button type="button" class="copilot-chip" data-copilot-prompt="' + escapeHtml(s) + '">' + escapeHtml(s) + '</button>';
            }).join('') + '</div>';
        }

        var formattedReply = escapeHtml(msg.reply || '').replace(/\n/g, '<br>');

        return '<div class="copilot-msg copilot-msg-bot">'
            + toolsHtml
            + '<div class="copilot-bubble copilot-bubble-bot">' + formattedReply + '</div>'
            + cardsHtml
            + actionsHtml
            + sugHtml
            + '</div>';
    }

    function renderHistory(showThinking) {
        if (!messagesEl) { return; }
        var html = history.map(renderMessageMarkup).join('');
        if (showThinking) {
            html += '<div class="copilot-msg copilot-msg-bot"><div class="copilot-bubble copilot-bubble-bot copilot-thinking">Analyzing live store data...</div></div>';
        }
        messagesEl.innerHTML = html;
        messagesEl.scrollTop = messagesEl.scrollHeight;
    }

    function sendPrompt(text, inputMode) {
        var clean = String(text || '').trim();
        if (!clean || isBusy) { return; }

        isBusy = true;
        if (sendBtn) { sendBtn.disabled = true; }
        if (inputEl) { inputEl.value = ''; }

        history.push({ role: 'user', reply: clean, inputMode: inputMode || 'text' });
        saveHistory();
        renderHistory(true);

        var currentPath = window.location.pathname || '/';
        if (BASE !== '/' && currentPath.indexOf(BASE.replace(/\/$/, '')) === 0) {
            currentPath = currentPath.slice(BASE.replace(/\/$/, '').length) || '/';
        }

        fetch(BASE + 'copilot/ask', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF
            },
            body: JSON.stringify({
                message: clean,
                path: currentPath,
                input_mode: inputMode || 'text'
            })
        })
            .then(function (res) {
                return res.json().catch(function () { return {}; }).then(function (data) {
                    return { status: res.status, data: data };
                });
            })
            .then(function (result) {
                var data = result.data || {};
                if (result.status >= 400 || !data.success) {
                    history.push({
                        role: 'bot',
                        reply: data.message || 'Sorry, I could not reach the store copilot right now. Please try again.',
                        tools_used: [],
                        cards: [],
                        actions: [],
                        suggestions: []
                    });
                } else {
                    history.push({
                        role: 'bot',
                        reply: data.reply || '',
                        tools_used: data.tools_used || [],
                        cards: data.cards || [],
                        actions: data.actions || [],
                        suggestions: data.suggestions || []
                    });
                    if (ttsEnabled || inputMode === 'voice') {
                        if (ttsEnabled) {
                            speakText(data.reply || '');
                        }
                    }
                }
                saveHistory();
                renderHistory(false);
            })
            .catch(function () {
                history.push({
                    role: 'bot',
                    reply: 'Network error while contacting Jeilo AI Copilot. Check your connection and try again.',
                    tools_used: [],
                    cards: [],
                    actions: [],
                    suggestions: []
                });
                saveHistory();
                renderHistory(false);
            })
            .then(function () {
                isBusy = false;
                if (sendBtn) { sendBtn.disabled = false; }
                if (inputEl) { inputEl.focus(); }
            });
    }

    /* ---------- Voice Recognition (Web Speech API) ---------- */
    function setVoiceStatus(text, isError) {
        if (!voiceStatusEl) { return; }
        if (!text) {
            voiceStatusEl.textContent = '';
            voiceStatusEl.hidden = true;
            voiceStatusEl.classList.remove('is-error');
            return;
        }
        voiceStatusEl.hidden = false;
        voiceStatusEl.textContent = text;
        voiceStatusEl.classList.toggle('is-error', !!isError);
    }

    function stopListening(abortOnly) {
        isListening = false;
        if (micBtn) { micBtn.classList.remove('recording'); }
        if (recognition) {
            try {
                if (abortOnly) {
                    recognition.abort();
                } else {
                    recognition.stop();
                }
            } catch (e) { /* ignore */ }
        }
    }

    function startListening() {
        var SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
        if (!SpeechRec) {
            setVoiceStatus(
                window.isSecureContext === false
                    ? 'Voice input requires HTTPS (or localhost). Type your question below.'
                    : 'Voice dictation is not supported in this browser. Please type your question.',
                true
            );
            return;
        }

        if (isListening) {
            stopListening(false);
            return;
        }

        stopSpeaking();
        speechFinalText = '';

        try {
            recognition = new SpeechRec();
            recognition.lang = navigator.language || 'en-US';
            recognition.interimResults = true;
            recognition.continuous = false;
            recognition.maxAlternatives = 1;

            recognition.onstart = function () {
                isListening = true;
                if (micBtn) { micBtn.classList.add('recording'); }
                setVoiceStatus('Listening... speak your question now.', false);
            };

            recognition.onresult = function (event) {
                var interim = '';
                var finalChunk = '';
                for (var i = event.resultIndex; i < event.results.length; i++) {
                    var transcript = event.results[i][0].transcript;
                    if (event.results[i].isFinal) {
                        finalChunk += transcript;
                    } else {
                        interim += transcript;
                    }
                }
                if (finalChunk) {
                    speechFinalText = (speechFinalText + ' ' + finalChunk).trim();
                }
                if (inputEl) {
                    inputEl.value = (speechFinalText + (interim ? ' ' + interim : '')).trim();
                }
            };

            recognition.onerror = function (event) {
                var err = event && event.error ? event.error : 'unknown';
                var msg = 'Voice input error (' + err + '). Type your question below.';
                if (err === 'not-allowed' || err === 'service-not-allowed') {
                    msg = 'Microphone permission denied. Allow mic access in browser settings or type below.';
                } else if (err === 'no-speech') {
                    msg = 'No speech detected. Tap the mic and speak clearly.';
                } else if (err === 'audio-capture') {
                    msg = 'No microphone detected on this device.';
                }
                setVoiceStatus(msg, true);
                isListening = false;
                if (micBtn) { micBtn.classList.remove('recording'); }
            };

            recognition.onend = function () {
                var spoken = (speechFinalText || (inputEl ? inputEl.value : '')).trim();
                isListening = false;
                if (micBtn) { micBtn.classList.remove('recording'); }
                if (spoken !== '') {
                    setVoiceStatus('', false);
                    sendPrompt(spoken, 'voice');
                }
            };

            recognition.start();
        } catch (e) {
            setVoiceStatus('Could not start voice recognition. Type your question below.', true);
            isListening = false;
            if (micBtn) { micBtn.classList.remove('recording'); }
        }
    }

    /* ---------- Event Bindings ---------- */
    if (fab) { fab.addEventListener('click', openDrawer); }
    if (topTrigger) { topTrigger.addEventListener('click', openDrawer); }
    if (overlay) { overlay.addEventListener('click', closeDrawer); }
    if (closeBtn) { closeBtn.addEventListener('click', closeDrawer); }

    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            stopSpeaking();
            setVoiceStatus('', false);
            seedWelcome();
        });
    }

    if (voiceOutBtn) {
        voiceOutBtn.addEventListener('click', function () {
            ttsEnabled = !ttsEnabled;
            saveTtsPref();
            updateTtsButton();
            if (!ttsEnabled) {
                stopSpeaking();
            } else {
                var lastBot = history.slice().reverse().find(function (m) { return m.role === 'bot'; });
                if (lastBot) { speakText(lastBot.reply); }
            }
        });
        updateTtsButton();
    }

    if (micBtn) {
        micBtn.addEventListener('click', startListening);
    }

    if (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            setVoiceStatus('', false);
            sendPrompt(inputEl ? inputEl.value : '', 'text');
        });
    }

    function handleChipOrUiAction(e) {
        var chip = e.target.closest('[data-copilot-prompt]');
        if (chip) {
            setVoiceStatus('', false);
            sendPrompt(chip.getAttribute('data-copilot-prompt'), 'text');
            return;
        }
        var uiBtn = e.target.closest('[data-copilot-ui]');
        if (uiBtn) {
            var act = uiBtn.getAttribute('data-copilot-ui');
            if (act === 'open-pos-scanner') {
                closeDrawer();
                var scanBtn = document.getElementById('posBarcodeBtn');
                if (scanBtn) { scanBtn.click(); }
            }
        }
    }

    if (quickChipsEl) { quickChipsEl.addEventListener('click', handleChipOrUiAction); }
    if (messagesEl) { messagesEl.addEventListener('click', handleChipOrUiAction); }

    document.addEventListener('keydown', function (e) {
        if (e.altKey && (e.key === 'k' || e.key === 'K')) {
            e.preventDefault();
            if (drawer.classList.contains('active')) {
                closeDrawer();
            } else {
                openDrawer();
            }
        } else if (e.key === 'Escape' && drawer.classList.contains('active')) {
            closeDrawer();
        }
    });
})();
