<style>
    #dashboard-assistant-button {
        position: fixed; right: 24px; bottom: 24px; z-index: 9998;
        width: 58px; height: 58px; border: 0; border-radius: 50%;
        background: linear-gradient(135deg, #2563eb, #7c3aed); color: #fff;
        box-shadow: 0 8px 26px rgba(37, 99, 235, .38); cursor: pointer;
        font: 700 24px/1 Arial, sans-serif;
    }
    #dashboard-assistant-panel {
        position: fixed; z-index: 9999; inset: 50% auto auto 50%;
        transform: translate(-50%, -50%); width: min(440px, calc(100vw - 28px));
        height: min(580px, calc(100vh - 32px)); display: none; flex-direction: column;
        overflow: hidden; border: 1px solid #dbe3ef; border-radius: 20px;
        background: #fff; box-shadow: 0 24px 80px rgba(15, 23, 42, .28);
        color: #172033; font: 14px/1.5 Arial, sans-serif;
    }
    #dashboard-assistant-panel.open { display: flex; }
    .dashboard-assistant-header {
        display: flex; align-items: center; justify-content: space-between;
        padding: 16px 18px; background: #f8faff; border-bottom: 1px solid #e8edf5;
    }
    .dashboard-assistant-header strong { display: block; font-size: 15px; }
    .dashboard-assistant-header small { color: #64748b; }
    #dashboard-assistant-close {
        width: 34px; height: 34px; border: 0; border-radius: 10px;
        background: transparent; color: #475569; font-size: 23px; cursor: pointer;
    }
    #dashboard-assistant-messages {
        flex: 1; overflow-y: auto; padding: 18px; display: flex;
        flex-direction: column; gap: 12px;
    }
    .dashboard-assistant-message {
        max-width: 88%; padding: 10px 13px; border-radius: 14px;
        white-space: pre-wrap; overflow-wrap: anywhere;
    }
    .dashboard-assistant-message.assistant { align-self: flex-start; background: #f1f5f9; }
    .dashboard-assistant-message.user { align-self: flex-end; color: #fff; background: #2563eb; }
    #dashboard-assistant-form {
        display: flex; gap: 8px; padding: 12px; border-top: 1px solid #e8edf5;
    }
    #dashboard-assistant-question {
        flex: 1; min-width: 0; resize: none; max-height: 100px; padding: 10px 12px;
        border: 1px solid #cbd5e1; border-radius: 12px; font: inherit; outline: none;
    }
    #dashboard-assistant-question:focus { border-color: #2563eb; }
    #dashboard-assistant-form button {
        border: 0; border-radius: 12px; padding: 0 16px; background: #2563eb;
        color: #fff; font-weight: 700; cursor: pointer;
    }
    #dashboard-assistant-form button:disabled { opacity: .55; cursor: wait; }
    @media (max-width: 480px) {
        #dashboard-assistant-button { right: 16px; bottom: 16px; }
    }
</style>

<button id="dashboard-assistant-button" type="button" aria-label="Open dashboard AI assistant" aria-expanded="false">✦</button>
<section id="dashboard-assistant-panel" role="dialog" aria-modal="true" aria-labelledby="dashboard-assistant-title">
    <header class="dashboard-assistant-header">
        <div>
            <strong id="dashboard-assistant-title">Dashboard AI Assistant</strong>
            <small>Ask about your account and dashboard</small>
        </div>
        <button id="dashboard-assistant-close" type="button" aria-label="Close assistant">&times;</button>
    </header>
    <div id="dashboard-assistant-messages" aria-live="polite">
        <div class="dashboard-assistant-message assistant">Hi! I can look up your account summary and available dashboard information. What would you like to know?</div>
    </div>
    <form id="dashboard-assistant-form">
        <textarea id="dashboard-assistant-question" rows="1" maxlength="500" placeholder="Ask about your account..." required></textarea>
        <button type="submit">Send</button>
    </form>
</section>
<script>
(() => {
    const button = document.getElementById('dashboard-assistant-button');
    const panel = document.getElementById('dashboard-assistant-panel');
    const closeButton = document.getElementById('dashboard-assistant-close');
    const form = document.getElementById('dashboard-assistant-form');
    const questionInput = document.getElementById('dashboard-assistant-question');
    const messages = document.getElementById('dashboard-assistant-messages');
    const sendButton = form.querySelector('button[type="submit"]');

    function setOpen(open) {
        panel.classList.toggle('open', open);
        button.setAttribute('aria-expanded', String(open));
        if (open) questionInput.focus();
    }

    function addMessage(text, sender) {
        const message = document.createElement('div');
        message.className = 'dashboard-assistant-message ' + sender;
        message.textContent = text;
        messages.appendChild(message);
        messages.scrollTop = messages.scrollHeight;
    }

    button.addEventListener('click', () => setOpen(!panel.classList.contains('open')));
    closeButton.addEventListener('click', () => setOpen(false));
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && panel.classList.contains('open')) setOpen(false);
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        const question = questionInput.value.trim();
        if (!question || sendButton.disabled) return;
        addMessage(question, 'user');
        questionInput.value = '';
        sendButton.disabled = true;
        try {
            const response = await fetch('/nyacyina/account_assistant_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'same-origin',
                body: JSON.stringify({ question })
            });
            const data = await response.json();
            if (!response.ok || !data.success) {
                throw new Error(data.message || 'The assistant could not retrieve your account information.');
            }
            addMessage(data.answer, 'assistant');
        } catch (error) {
            addMessage(error.message || 'The assistant could not retrieve your account information.', 'assistant');
        } finally {
            sendButton.disabled = false;
            questionInput.focus();
        }
    });
})();
</script>
