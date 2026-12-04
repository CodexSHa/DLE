<div id="dle-ai-widget"
     data-ask-url="{{ route('ai-assistant.ask') }}"
     style="position: fixed; bottom: 20px; right: 20px; z-index: 9999;"
     class="font-sans">

    <!-- Floating Toggle Button -->
    <div style="display: flex; justify-content: flex-end;">
        <button type="button" onclick="toggleAiWidget()"
            style="background-color: #4f46e5; color: #ffffff; padding: 10px 18px; border-radius: 9999px; border: 1px solid rgba(129, 140, 248, 0.5); box-shadow: 0 10px 25px rgba(0, 0, 0, 0.45); cursor: pointer;"
            class="flex items-center gap-2 text-sm font-semibold hover:bg-indigo-700 transition">
            <span>🤖</span>
            <span>DLE AI Assistant</span>
        </button>
    </div>

    <!-- Chat Drawer -->
    <div id="dle-ai-panel"
         style="display: none; width: 360px; max-width: calc(100vw - 40px); margin-top: 12px; background-color: #111827; border: 1px solid #374151; border-radius: 12px; box-shadow: 0 20px 35px rgba(0, 0, 0, 0.6); overflow: hidden; color: #f3f4f6;">

        <!-- Header -->
        <div style="padding: 12px 14px; background-color: #1f2937; border-bottom: 1px solid #374151; display: flex; align-items: center; justify-content: space-between;">
            <div>
                <h4 style="margin: 0; font-size: 14px; font-weight: 700; color: #ffffff;">
                    ✨ DLE Gemini Assistant
                </h4>
                <p id="ai-mode-badge" style="margin: 2px 0 0 0; font-size: 11px; color: #fbbf24; font-weight: 600;">
                    {{ config('services.gemini.api_key') ? 'Mode: Configured Gemini (' . config('services.gemini.model') . ')' : 'Mode: Fallback Local Engine' }}
                </p>
            </div>
            <button type="button" onclick="toggleAiWidget()" style="background: none; border: none; color: #9ca3af; font-size: 20px; line-height: 1; cursor: pointer; padding: 0 4px;">
                ×
            </button>
        </div>

        <!-- Fallback Test Toggle -->
        <div style="padding: 8px 14px; background-color: #030712; border-bottom: 1px solid #1f2937; font-size: 11px;">
            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; color: #d1d5db;">
                <input type="checkbox" id="ai-force-fallback" checked style="accent-color: #6366f1;">
                <span>Force Fallback Mode (Test Offline / Unconfigured)</span>
            </label>
        </div>

        <!-- Messages Feed -->
        <div id="ai-chat-feed" style="padding: 14px; height: 240px; overflow-y: auto; background-color: #111827; font-size: 12px; display: flex; flex-direction: column; gap: 10px;">
            <div style="padding: 10px; border-radius: 8px; background-color: #1f2937; border: 1px solid #374151; color: #e5e7eb; line-height: 1.5;">
                Hi! Ask me about <strong>available books</strong>, <strong>200m geofence PINs</strong>, <strong>Trust Scores</strong>, or <strong>Telegram notifications</strong>.
            </div>
        </div>

        <!-- Quick Test Prompts -->
        <div style="padding: 8px 12px; background-color: #030712; border-top: 1px solid #1f2937; display: flex; flex-wrap: wrap; gap: 6px;">
            <button type="button" onclick="sendQuickPrompt('What books are available right now?')" style="padding: 4px 8px; background-color: #1f2937; color: #d1d5db; border: 1px solid #374151; border-radius: 6px; font-size: 11px; cursor: pointer;">
                📚 Available books?
            </button>
            <button type="button" onclick="sendQuickPrompt('How does the 200m geofence PIN work?')" style="padding: 4px 8px; background-color: #1f2937; color: #d1d5db; border: 1px solid #374151; border-radius: 6px; font-size: 11px; cursor: pointer;">
                📍 Geofence PIN?
            </button>
            <button type="button" onclick="sendQuickPrompt('How is my Trust Score calculated?')" style="padding: 4px 8px; background-color: #1f2937; color: #d1d5db; border: 1px solid #374151; border-radius: 6px; font-size: 11px; cursor: pointer;">
                ⭐ Trust Score?
            </button>
        </div>

        <!-- Prompt Input Form -->
        <form id="ai-chat-form" onsubmit="submitAiPrompt(event)" style="padding: 10px 12px; background-color: #1f2937; border-top: 1px solid #374151; display: flex; align-items: center; gap: 8px;">
            <input type="text" id="ai-prompt-input" required maxlength="500" placeholder="Ask DLE Assistant..."
                style="flex: 1; padding: 6px 10px; font-size: 12px; background-color: #030712; border: 1px solid #374151; border-radius: 6px; color: #f3f4f6;">
            <button type="submit" id="ai-send-btn"
                style="padding: 6px 12px; background-color: #4f46e5; color: #ffffff; border: none; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer;">
                Send
            </button>
        </form>
    </div>
</div>

<script>
    function toggleAiWidget() {
        const panel = document.getElementById('dle-ai-panel');
        panel.style.display = (panel.style.display === 'none' || panel.style.display === '') ? 'block' : 'none';
    }

    function sendQuickPrompt(text) {
        document.getElementById('ai-prompt-input').value = text;
        document.getElementById('ai-chat-form').dispatchEvent(new Event('submit', { cancelable: true }));
    }

    async function submitAiPrompt(e) {
        e.preventDefault();
        const input = document.getElementById('ai-prompt-input');
        const feed = document.getElementById('ai-chat-feed');
        const badge = document.getElementById('ai-mode-badge');
        const sendBtn = document.getElementById('ai-send-btn');
        const forceFallback = document.getElementById('ai-force-fallback').checked;

        const prompt = input.value.trim();
        if (!prompt) return;

        const userBubble = document.createElement('div');
        userBubble.style.cssText = 'padding: 8px 10px; border-radius: 8px; background-color: #4f46e5; color: #ffffff; margin-left: 32px; line-height: 1.45;';
        userBubble.textContent = prompt;
        feed.appendChild(userBubble);

        input.value = '';
        sendBtn.disabled = true;
        sendBtn.textContent = '...';
        feed.scrollTop = feed.scrollHeight;

        try {
            const askUrl = document.getElementById('dle-ai-widget').dataset.askUrl;
            const response = await fetch(askUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                },
                body: JSON.stringify({
                    prompt: prompt,
                    force_fallback: forceFallback
                })
            });

            const data = await response.json();

            badge.textContent = 'Mode: ' + (data.label || 'Fallback');
            badge.style.color = data.mode === 'configured' ? '#34d399' : '#fbbf24';

            const botBubble = document.createElement('div');
            botBubble.style.cssText = 'padding: 8px 10px; border-radius: 8px; background-color: #1f2937; border: 1px solid #374151; color: #e5e7eb; margin-right: 24px; line-height: 1.45;';

            const modeTag = document.createElement('div');
            modeTag.style.cssText = 'font-size: 10px; font-family: monospace; text-transform: uppercase; margin-bottom: 4px; color: ' + (data.mode === 'configured' ? '#34d399' : '#fbbf24') + ';';
            modeTag.textContent = data.label || data.mode;

            const replyText = document.createElement('div');
            replyText.textContent = data.reply || 'No response received.';

            botBubble.appendChild(modeTag);
            botBubble.appendChild(replyText);
            feed.appendChild(botBubble);
        } catch (err) {
            const errBubble = document.createElement('div');
            errBubble.style.cssText = 'padding: 8px 10px; border-radius: 8px; background-color: rgba(127, 29, 29, 0.6); border: 1px solid #ef4444; color: #fecaca; margin-right: 24px;';
            errBubble.textContent = 'Error reaching AI Assistant endpoint.';
            feed.appendChild(errBubble);
        } finally {
            sendBtn.disabled = false;
            sendBtn.textContent = 'Send';
            feed.scrollTop = feed.scrollHeight;
        }
    }
</script>