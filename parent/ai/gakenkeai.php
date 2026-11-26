<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Nova AI</title>
<style>
  * {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
  }

  body {
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
    background-color: #ffffff;
    color: #0d0d0d;
    display: flex;
    flex-direction: column;
    height: 100vh;
    overflow: hidden;
  }

  /* Top Header */
  header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 20px;
    background-color: #ffffff;
    border-bottom: 1px solid #f0f0f0;
    z-index: 10;
  }

  .brand {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 600;
    font-size: 17px;
    color: #0d0d0d;
  }

  .brand-badge {
    font-size: 11px;
    background: #f4f4f4;
    color: #666;
    padding: 2px 7px;
    border-radius: 6px;
    font-weight: 500;
  }

  .new-chat-btn {
    background: transparent;
    border: 1px solid #e5e5e5;
    border-radius: 8px;
    padding: 6px 12px;
    font-size: 13px;
    font-weight: 500;
    color: #333;
    cursor: pointer;
    transition: background 0.15s;
  }

  .new-chat-btn:hover {
    background: #f7f7f8;
  }

  /* Main Chat Area */
  #chat-container {
    flex: 1;
    overflow-y: auto;
    padding: 24px 16px 40px;
    display: flex;
    flex-direction: column;
    align-items: center;
    scroll-behavior: smooth;
  }

  #chat {
    width: 100%;
    max-width: 768px;
    display: flex;
    flex-direction: column;
    gap: 24px;
  }

  /* Welcome Screen */
  .welcome {
    margin: auto;
    text-align: center;
    padding: 40px 20px;
    max-width: 500px;
  }

  .welcome-icon {
    width: 48px;
    height: 48px;
    background: #0d0d0d;
    color: #ffffff;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    font-weight: 700;
    margin-bottom: 16px;
  }

  .welcome h2 {
    font-size: 24px;
    font-weight: 600;
    margin-bottom: 8px;
  }

  .welcome p {
    color: #6e6e80;
    font-size: 15px;
    line-height: 1.5;
  }

  /* Messages */
  .msg-row {
    display: flex;
    width: 100%;
    gap: 14px;
  }

  .msg-row.user {
    justify-content: flex-end;
  }

  .msg-row.bot {
    justify-content: flex-start;
  }

  .avatar {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: #0d0d0d;
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    font-weight: 700;
    flex-shrink: 0;
    margin-top: 2px;
  }

  .msg-bubble {
    font-size: 15.5px;
    line-height: 1.6;
    word-wrap: break-word;
    white-space: pre-wrap;
  }

  .msg-row.user .msg-bubble {
    background-color: #f4f4f4;
    color: #0d0d0d;
    padding: 12px 18px;
    border-radius: 20px;
    max-width: 75%;
  }

  .msg-row.bot .msg-bubble {
    color: #0d0d0d;
    padding: 4px 0;
    max-width: 100%;
    flex: 1;
  }

  /* Typing Dots Animation */
  .typing {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 8px 0;
  }

  .dot {
    width: 6px;
    height: 6px;
    background-color: #8e8ea0;
    border-radius: 50%;
    animation: bounce 1.4s infinite ease-in-out both;
  }

  .dot:nth-child(1) { animation-delay: -0.32s; }
  .dot:nth-child(2) { animation-delay: -0.16s; }

  @keyframes bounce {
    0%, 80%, 100% { transform: scale(0); }
    40% { transform: scale(1); }
  }

  /* Bottom Input Area */
  .input-wrapper {
    width: 100%;
    background: linear-gradient(180deg, rgba(255,255,255,0) 0%, #ffffff 25%);
    padding: 12px 16px 20px;
    display: flex;
    flex-direction: column;
    align-items: center;
  }

  form {
    width: 100%;
    max-width: 768px;
    display: flex;
    align-items: flex-end;
    background-color: #f4f4f4;
    border-radius: 26px;
    padding: 8px 12px 8px 20px;
    border: 1px solid transparent;
    transition: border-color 0.2s, box-shadow 0.2s;
  }

  form:focus-within {
    border-color: #d9d9e3;
    background-color: #ffffff;
    box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
  }

  textarea {
    flex: 1;
    border: none;
    background: transparent;
    color: #0d0d0d;
    font-family: inherit;
    font-size: 15.5px;
    line-height: 1.5;
    max-height: 200px;
    resize: none;
    outline: none;
    padding: 6px 0;
  }

  textarea::placeholder {
    color: #8e8ea0;
  }

  .icon-btn {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    border: none;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    flex-shrink: 0;
    margin-left: 8px;
    margin-bottom: 2px;
    transition: opacity 0.2s, background-color 0.2s, transform 0.1s;
  }

  #mic-btn {
    background-color: transparent;
    color: #0d0d0d;
  }

  #mic-btn:hover {
    background-color: #e5e5e5;
  }

  #send {
    background-color: #0d0d0d;
    color: #ffffff;
  }

  #send:disabled {
    background-color: #d9d9e3;
    cursor: not-allowed;
  }

  .footer-note {
    font-size: 12px;
    color: #8e8ea0;
    margin-top: 8px;
    text-align: center;
  }

  /* Full-Screen Voice Mode Overlay */
  #voice-overlay {
    position: fixed;
    inset: 0;
    background-color: rgba(255, 255, 255, 0.98);
    z-index: 100;
    display: none;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 24px;
    text-align: center;
  }

  #voice-overlay.active {
    display: flex;
  }

  .voice-orb-wrapper {
    position: relative;
    width: 140px;
    height: 140px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 32px;
  }

  .voice-pulse {
    position: absolute;
    width: 100%;
    height: 100%;
    border-radius: 50%;
    background-color: rgba(13, 13, 13, 0.08);
    animation: pulse-ring 1.8s infinite ease-out;
  }

  .voice-orb {
    width: 96px;
    height: 96px;
    border-radius: 50%;
    background-color: #0d0d0d;
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 2;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
    transition: transform 0.2s, background-color 0.3s;
  }

  /* Different orb colors for Listening vs Thinking vs Speaking */
  #voice-overlay.speaking .voice-orb {
    background-color: #10a37f;
  }

  #voice-overlay.speaking .voice-pulse {
    background-color: rgba(16, 163, 127, 0.15);
  }

  #voice-overlay.thinking .voice-orb {
    background-color: #6e6e80;
  }

  @keyframes pulse-ring {
    0% { transform: scale(0.8); opacity: 0.9; }
    100% { transform: scale(1.6); opacity: 0; }
  }

  #voice-status {
    font-size: 18px;
    font-weight: 600;
    color: #0d0d0d;
    margin-bottom: 12px;
  }

  #voice-transcript {
    font-size: 20px;
    color: #4a4a55;
    max-width: 600px;
    min-height: 60px;
    line-height: 1.5;
    margin-bottom: 40px;
  }

  #close-voice {
    width: 52px;
    height: 52px;
    border-radius: 50%;
    border: 1px solid #e5e5e5;
    background-color: #f4f4f4;
    color: #0d0d0d;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: background 0.2s;
  }

  #close-voice:hover {
    background-color: #e5e5e5;
  }
</style>
</head>
<body>

  <header>
    <div class="brand">
      <span>Nova AI</span>
      <span class="brand-badge">1.0</span>
    </div>
    <button class="new-chat-btn" id="new-chat">+ New chat</button>
  </header>

  <div id="chat-container">
    <div id="chat">
      <div class="welcome" id="welcome-screen">
        <div class="welcome-icon">N</div>
        <h2>How can I help you today?</h2>
        <p>Type a message below or tap the microphone icon to talk with Nova AI hands-free.</p>
      </div>
    </div>
  </div>

  <div class="input-wrapper">
    <form id="form">
      <textarea id="input" rows="1" placeholder="Message Nova AI..." autocomplete="off"></textarea>
      
      <!-- Speak / Microphone Icon -->
      <button type="button" id="mic-btn" class="icon-btn" title="Voice Mode" aria-label="Start voice conversation">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"></path>
          <path d="M19 10v2a7 7 0 0 1-14 0v-2"></path>
          <line x1="12" y1="19" x2="12" y2="22"></line>
        </svg>
      </button>

      <!-- Send Button -->
      <button type="submit" id="send" class="icon-btn" disabled aria-label="Send message">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <line x1="12" y1="19" x2="12" y2="5"></line>
          <polyline points="5 12 12 5 19 12"></polyline>
        </svg>
      </button>
    </form>
    <div class="footer-note">Nova AI can make mistakes. Verify important information.</div>
  </div>

  <!-- Full-Screen Centered Voice Overlay -->
  <div id="voice-overlay">
    <div class="voice-orb-wrapper">
      <div class="voice-pulse"></div>
      <div class="voice-orb">
        <svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"></path>
          <path d="M19 10v2a7 7 0 0 1-14 0v-2"></path>
          <line x1="12" y1="19" x2="12" y2="22"></line>
        </svg>
      </div>
    </div>
    <div id="voice-status">Listening...</div>
    <div id="voice-transcript">Say something...</div>
    <button id="close-voice" title="Close Voice Mode" aria-label="Close voice mode">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <line x1="18" y1="6" x2="6" y2="18"></line>
        <line x1="6" y1="6" x2="18" y2="18"></line>
      </svg>
    </button>
  </div>

<script>
  const NOVA_URL = "https://project--bc12d427-a44a-40c0-be55-526ec44ac06c-dev.lovable.app/api/public/nova";
  const NOVA_KEY = "nova_68fa310153180e532be5eacb97a2ea7892480210110791af";
  
  let messages = [];
  const chatContainer = document.getElementById("chat-container");
  const chat = document.getElementById("chat");
  const welcomeScreen = document.getElementById("welcome-screen");
  const form = document.getElementById("form");
  const input = document.getElementById("input");
  const send = document.getElementById("send");
  const newChatBtn = document.getElementById("new-chat");

  // Voice UI Elements
  const micBtn = document.getElementById("mic-btn");
  const voiceOverlay = document.getElementById("voice-overlay");
  const voiceStatus = document.getElementById("voice-status");
  const voiceTranscript = document.getElementById("voice-transcript");
  const closeVoiceBtn = document.getElementById("close-voice");

  // Speech Recognition & Synthesis Setup
  const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
  let recognition = null;
  let silenceTimer = null;
  let finalTranscript = "";
  let isVoiceModeActive = false;

  if (SpeechRecognition) {
    recognition = new SpeechRecognition();
    recognition.continuous = true;
    recognition.interimResults = true;
    recognition.lang = "en-US";

    recognition.onstart = () => {
      voiceOverlay.className = "active";
      voiceStatus.textContent = "Listening...";
    };

    recognition.onresult = (event) => {
      clearTimeout(silenceTimer);
      let interimTranscript = "";
      finalTranscript = "";

      for (let i = 0; i < event.results.length; i++) {
        const transcript = event.results[i][0].transcript;
        if (event.results[i].isFinal) {
          finalTranscript += transcript;
        } else {
          interimTranscript += transcript;
        }
      }

      const currentText = (finalTranscript + interimTranscript).trim();
      if (currentText) {
        voiceTranscript.textContent = currentText;

        // Wait 3 seconds after user stops speaking before sending
        silenceTimer = setTimeout(() => {
          recognition.stop();
          handleVoiceSend(currentText);
        }, 3000);
      }
    };

    recognition.onerror = (event) => {
      if (event.error === "no-speech" && isVoiceModeActive) {
        voiceStatus.textContent = "Didn't catch that. Listening...";
      } else if (event.error !== "aborted") {
        voiceStatus.textContent = "Microphone error: " + event.error;
      }
    };

    recognition.onend = () => {
      // Restart listening automatically if voice mode is still active and nothing was sent yet
      if (isVoiceModeActive && !voiceOverlay.classList.contains("thinking") && !voiceOverlay.classList.contains("speaking")) {
        try {
          recognition.start();
        } catch (e) {}
      }
    };
  }

  // Open Voice Overlay on Mic Click
  micBtn.addEventListener("click", () => {
    if (!SpeechRecognition) {
      alert("Sorry, your browser does not support Speech Recognition. Try Google Chrome or Microsoft Edge.");
      return;
    }
    window.speechSynthesis.cancel();
    isVoiceModeActive = true;
    finalTranscript = "";
    voiceTranscript.textContent = "Say something...";
    voiceOverlay.className = "active";
    try {
      recognition.start();
    } catch (e) {}
  });

  // Close Voice Overlay
  closeVoiceBtn.addEventListener("click", () => {
    isVoiceModeActive = false;
    clearTimeout(silenceTimer);
    if (recognition) recognition.abort();
    window.speechSynthesis.cancel();
    voiceOverlay.className = "";
  });

  // Handle sending voice-converted text to AI and reading response aloud
  async function handleVoiceSend(text) {
    if (!text) return;
    voiceOverlay.className = "active thinking";
    voiceStatus.textContent = "Nova is thinking...";

    const reply = await sendMessageToNova(text);

    if (!isVoiceModeActive) return;

    // Speak the AI's text reply out loud
    voiceOverlay.className = "active speaking";
    voiceStatus.textContent = "Nova is speaking...";
    voiceTranscript.textContent = reply;

    speakText(reply, () => {
      // Once finished speaking, listen again automatically if overlay is still open
      if (isVoiceModeActive) {
        finalTranscript = "";
        voiceTranscript.textContent = "Listening for your next question...";
        voiceOverlay.className = "active";
        try {
          recognition.start();
        } catch (e) {}
      }
    });
  }

  // Text-to-Speech Function
  function speakText(text, onEndCallback) {
    window.speechSynthesis.cancel();
    const utterance = new SpeechSynthesisUtterance(text);
    utterance.rate = 1.0;
    utterance.pitch = 1.0;
    utterance.onend = () => {
      if (onEndCallback) onEndCallback();
    };
    utterance.onerror = () => {
      if (onEndCallback) onEndCallback();
    };
    window.speechSynthesis.speak(utterance);
  }

  // Auto-resize textarea and toggle send button state
  input.addEventListener("input", () => {
    input.style.height = "auto";
    input.style.height = Math.min(input.scrollHeight, 200) + "px";
    send.disabled = input.value.trim().length === 0;
  });

  // Submit on Enter (Shift+Enter for new line)
  input.addEventListener("keydown", (e) => {
    if (e.key === "Enter" && !e.shiftKey) {
      e.preventDefault();
      if (!send.disabled) {
        form.dispatchEvent(new Event("submit"));
      }
    }
  });

  // Reset conversation
  newChatBtn.addEventListener("click", () => {
    messages = [];
    chat.innerHTML = "";
    chat.appendChild(welcomeScreen);
    welcomeScreen.style.display = "block";
    input.value = "";
    input.style.height = "auto";
    send.disabled = true;
    window.speechSynthesis.cancel();
  });

  function addMessage(role, content, isThinking = false) {
    if (welcomeScreen) {
      welcomeScreen.style.display = "none";
    }

    const row = document.createElement("div");
    row.className = "msg-row " + (role === "user" ? "user" : "bot");

    if (role !== "user") {
      const avatar = document.createElement("div");
      avatar.className = "avatar";
      avatar.textContent = "N";
      row.appendChild(avatar);
    }

    const bubble = document.createElement("div");
    bubble.className = "msg-bubble";

    if (isThinking) {
      bubble.innerHTML = `<div class="typing"><div class="dot"></div><div class="dot"></div><div class="dot"></div></div>`;
    } else {
      bubble.textContent = content;
    }

    row.appendChild(bubble);
    chat.appendChild(row);
    chatContainer.scrollTop = chatContainer.scrollHeight;
    return bubble;
  }

  // Shared API Function for both Text and Voice
  async function sendMessageToNova(text) {
    addMessage("user", text);
    messages.push({ role: "user", content: text });

    const botBubble = addMessage("assistant", "", true);
    let reply = "Something went wrong.";

    try {
      const res = await fetch(NOVA_URL, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          "x-api-key": NOVA_KEY
        },
        body: JSON.stringify({ messages })
      });

      const data = await res.json();
      reply = data.reply || data.error || "Something went wrong.";
      
      botBubble.textContent = reply;
      if (data.reply) {
        messages.push({ role: "assistant", content: data.reply });
      }
    } catch (err) {
      reply = "Could not reach Nova AI. Please check your connection and try again.";
      botBubble.textContent = reply;
    }

    chatContainer.scrollTop = chatContainer.scrollHeight;
    return reply;
  }

  // Standard Text Form Submit
  form.addEventListener("submit", async (e) => {
    e.preventDefault();
    const text = input.value.trim();
    if (!text) return;

    input.value = "";
    input.style.height = "auto";
    send.disabled = true;

    await sendMessageToNova(text);
    send.disabled = input.value.trim().length === 0;
  });
</script>
</body>
</html>