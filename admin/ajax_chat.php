<?php
// full_chat.php - Full Page Chat System
// Only message owners can edit/delete their own messages.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Track HTTP Referer dynamically so the back button knows where the user came from
if (!isset($_GET['action'])) {
    if (!empty($_SERVER['HTTP_REFERER']) && strpos($_SERVER['HTTP_REFERER'], $_SERVER['PHP_SELF']) === false) {
        $_SESSION['previous_page'] = $_SERVER['HTTP_REFERER'];
    }
}
$back_url = $_SESSION['previous_page'] ?? 'dashboard.php';

// 1. SETUP CHAT UPLOAD DIRECTORY
$upload_dir = __DIR__ . '/chat/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// 2. ENSURE DATABASE CONNECTION ($pdo)
if (!isset($pdo)) {
    $db_file = __DIR__ . '/db.php';
    if (file_exists($db_file)) {
        require_once $db_file;
    } else {
        $db_file_alt = __DIR__ . '/../db.php';
        if (file_exists($db_file_alt)) {
            require_once $db_file_alt;
        }
    }
}

// 3. AUTO-CREATE TABLE
if (isset($pdo)) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS broadcast_chats (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sender_id INT NOT NULL,
        sender_name VARCHAR(100) NOT NULL,
        sender_role VARCHAR(20) NOT NULL,
        reply_to_id INT DEFAULT NULL,
        message TEXT NOT NULL,
        media_url VARCHAR(255) DEFAULT NULL,
        media_type ENUM('text', 'image', 'video', 'audio') DEFAULT 'text',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
}

// 4. IDENTIFY LOGGED-IN USER & ROLE
$current_user_id = 0;
$current_user_name = '';
$current_user_role = '';

if (isset($_SESSION['admin_id'])) {
    $current_user_id = (int)$_SESSION['admin_id'];
    $current_user_name = $_SESSION['admin_name'] ?? 'Admin';
    $current_user_role = 'admin';
} elseif (isset($_SESSION['teacher_id'])) {
    $current_user_id = (int)$_SESSION['teacher_id'];
    $current_user_name = $_SESSION['teacher_name'] ?? 'Teacher';
    $current_user_role = 'teacher';
} elseif (isset($_SESSION['parent_id'])) {
    $current_user_id = (int)$_SESSION['parent_id'];
    $current_user_name = $_SESSION['parent_name'] ?? 'Parent';
    $current_user_role = 'parent';
} elseif (isset($_SESSION['student_id'])) {
    $current_user_id = (int)$_SESSION['student_id'];
    $current_user_name = $_SESSION['student_name'] ?? 'Student';
    $current_user_role = 'student';
}

// 5. API ENDPOINTS HANDLER
if (isset($_GET['action']) && isset($pdo)) {
    header('Content-Type: application/json');
    $action = $_GET['action'];

    // Fetch messages
    if ($action === 'fetch_messages') {
        $stmt = $pdo->query("
            SELECT c.*, r.sender_name AS reply_name, r.message AS reply_msg 
            FROM broadcast_chats c
            LEFT JOIN broadcast_chats r ON c.reply_to_id = r.id
            ORDER BY c.id ASC
        ");
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode([
            'status' => 'success', 
            'data' => $messages, 
            'current_user_id' => $current_user_id, 
            'current_role' => $current_user_role
        ]);
        exit;
    }

    // Send message (Text, Voice Note, Image, Video)
    if ($action === 'send_message' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $msg = trim($_POST['message'] ?? '');
        $reply_to = !empty($_POST['reply_to_id']) ? (int)$_POST['reply_to_id'] : null;
        $media_url = null;
        $media_type = 'text';

        if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['file']['tmp_name'];
            $fileName = $_FILES['file']['name'];
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            $allowed_img = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $allowed_vid = ['mp4', 'webm', 'ogg', 'mov'];
            $allowed_aud = ['webm', 'wav', 'mp3', 'ogg', 'm4a', 'aac', 'mp4'];

            if (in_array($fileExtension, $allowed_img)) {
                $media_type = 'image';
            } elseif (in_array($fileExtension, $allowed_vid)) {
                $media_type = 'video';
            } elseif (in_array($fileExtension, $allowed_aud) || empty($fileExtension)) {
                $media_type = 'audio';
                if (empty($fileExtension)) {
                    $fileExtension = 'webm';
                }
            }

            $newFileName = uniqid('media_', true) . '.' . $fileExtension;
            $dest_path = $upload_dir . $newFileName;

            if (move_uploaded_file($fileTmpPath, $dest_path)) {
                $script_dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
                $base_url = rtrim($script_dir, '/') . '/chat/';
                $media_url = $base_url . $newFileName;
            }
        }

        if (($msg !== '' || $media_url !== null) && $current_user_id > 0) {
            $stmt = $pdo->prepare("INSERT INTO broadcast_chats (sender_id, sender_name, sender_role, reply_to_id, message, media_url, media_type) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$current_user_id, $current_user_name, $current_user_role, $reply_to, $msg, $media_url, $media_type]);
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Empty payload or expired session']);
        }
        exit;
    }

    // Edit message (only owner)
    if ($action === 'update_message' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $msg_id = (int)($_POST['message_id'] ?? 0);
        $new_msg = trim($_POST['message'] ?? '');

        $stmt = $pdo->prepare("SELECT sender_id, sender_role FROM broadcast_chats WHERE id = ?");
        $stmt->execute([$msg_id]);
        $targetMsg = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($targetMsg) {
            $isOwner = ($targetMsg['sender_id'] == $current_user_id && $targetMsg['sender_role'] === $current_user_role);
            if ($isOwner) {
                $upd = $pdo->prepare("UPDATE broadcast_chats SET message = ? WHERE id = ?");
                $upd->execute([$new_msg, $msg_id]);
                echo json_encode(['status' => 'success']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Unauthorized edit permission']);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Message not found']);
        }
        exit;
    }

    // Delete message (only owner)
    if ($action === 'delete_message' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $msg_id = (int)($_POST['message_id'] ?? 0);
        
        $stmt = $pdo->prepare("SELECT sender_id, sender_role, media_url FROM broadcast_chats WHERE id = ?");
        $stmt->execute([$msg_id]);
        $targetMsg = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($targetMsg) {
            $isOwner = ($targetMsg['sender_id'] == $current_user_id && $targetMsg['sender_role'] === $current_user_role);
            
            if ($isOwner) {
                if (!empty($targetMsg['media_url'])) {
                    $fileNameOnly = basename($targetMsg['media_url']);
                    $filePath = $upload_dir . $fileNameOnly;
                    if (file_exists($filePath)) {
                        @unlink($filePath);
                    }
                }
                $del = $pdo->prepare("DELETE FROM broadcast_chats WHERE id = ?");
                $del->execute([$msg_id]);
                echo json_encode(['status' => 'success']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Unauthorized deletion']);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Message not found']);
        }
        exit;
    }
}
?>

<?php if ($current_user_id > 0): ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Broadcast Chat</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html, body {
            height: 100%;
            font-family: system-ui, -apple-system, sans-serif;
            background: #fafafa;
        }

        #chatApp {
            display: flex;
            flex-direction: column;
            height: 100vh;
            max-height: 100vh;
            background: #ffffff;
        }

        #chatHeader {
            background: #ffffff;
            border-bottom: 1px solid #dbdbdb;
            padding: 16px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-shrink: 0;
        }
        #chatHeader h1 {
            font-size: 18px;
            font-weight: 600;
            color: #262626;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        #chatHeader .role-badge {
            font-size: 10px;
            background: #e0f2fe;
            color: #0369a1;
            padding: 2px 10px;
            border-radius: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        #chatHeader .back-link {
            color: #0095f6;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
        }
        #chatHeader .back-link:hover { text-decoration: underline; }

        #chatMessages {
            flex: 1;
            padding: 16px 24px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 10px;
            background: #fafafa;
        }

        #replyBanner {
            display: none;
            background: #f0f9ff;
            border-top: 1px solid #bae6fd;
            padding: 6px 16px;
            font-size: 13px;
            color: #0369a1;
            justify-content: space-between;
            align-items: center;
            flex-shrink: 0;
        }
        #replyBanner .reply-close {
            background: none;
            border: none;
            color: #e11d48;
            font-weight: bold;
            cursor: pointer;
            font-size: 18px;
        }

        #recordingStatus {
            display: none;
            background: #fef2f2;
            color: #ef4444;
            border-top: 1px solid #fca5a5;
            padding: 8px 16px;
            font-size: 13px;
            font-weight: bold;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0;
        }
        .recording-dot {
            width: 10px;
            height: 10px;
            background-color: #ef4444;
            border-radius: 50%;
            display: inline-block;
            animation: pulseRecord 1.2s infinite ease-in-out;
        }
        @keyframes pulseRecord {
            0% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.4; transform: scale(0.95); }
            100% { opacity: 1; transform: scale(1); }
        }

        #chatInputArea {
            padding: 12px 16px;
            background: #ffffff;
            border-top: 1px solid #dbdbdb;
            display: flex;
            gap: 8px;
            align-items: center;
            flex-shrink: 0;
        }
        #chatInputArea input[type="text"] {
            flex: 1;
            border: 1px solid #dbdbdb;
            border-radius: 20px;
            padding: 10px 16px;
            font-size: 14px;
            outline: none;
        }
        #chatInputArea input[type="text"]:focus {
            border-color: #0095f6;
        }
        #chatInputArea button {
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            color: #262626;
            padding: 6px 8px;
            border-radius: 50%;
            transition: background 0.2s;
        }
        #chatInputArea button:hover {
            background: #f0f0f0;
        }
        #chatInputArea .send-btn {
            background: #0095f6;
            color: #fff;
            font-weight: 600;
            font-size: 14px;
            padding: 8px 18px;
            border-radius: 20px;
        }
        #chatInputArea .send-btn:hover {
            background: #0077cc;
        }
        #mediaInput { display: none; }

        .msg-wrapper {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            font-size: 13px;
            max-width: 80%;
        }
        .msg-wrapper.self {
            align-items: flex-end;
            align-self: flex-end;
        }
        .msg-meta {
            font-size: 11px;
            color: #8e8e8e;
            margin-bottom: 2px;
        }
        .msg-bubble {
            background: #ffffff;
            border: 1px solid #efefef;
            border-radius: 14px;
            padding: 8px 14px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
            word-break: break-word;
        }
        .msg-wrapper.self .msg-bubble {
            background: #0095f6;
            border-color: #0095f6;
            color: #ffffff;
        }
        .msg-actions {
            display: flex;
            gap: 10px;
            margin-top: 4px;
            font-size: 11px;
            color: #a8a8a8;
        }
        .msg-actions span {
            cursor: pointer;
            text-decoration: underline;
        }
        .msg-actions .edit-link { color: #0095f6; }
        .msg-actions .delete-link { color: #ef4444; }
        .reply-preview {
            background: rgba(0,0,0,0.06);
            border-left: 3px solid #3b82f6;
            padding: 4px 8px;
            font-size: 11px;
            margin-bottom: 5px;
            border-radius: 4px;
        }
        .msg-wrapper.self .reply-preview {
            background: rgba(255,255,255,0.15);
            border-left-color: #ffffff;
        }
        img, video, audio {
            max-width: 100%;
            border-radius: 8px;
            margin-top: 4px;
            display: block;
        }
        audio {
            max-width: 220px;
            height: 40px;
        }
    </style>
</head>
<body>
<div id="chatApp">
    <!-- Header -->
    <div id="chatHeader">
        <h1>
            💬 Broadcast Chat
            <span class="role-badge"><?php echo htmlspecialchars($current_user_role); ?></span>
        </h1>
        <!-- Dynamic Back Button -->
        <a href="<?php echo htmlspecialchars($back_url); ?>" onclick="goBack(event)" class="back-link">← Back</a>
    </div>

    <!-- Messages Container -->
    <div id="chatMessages"></div>

    <!-- Reply Banner -->
    <div id="replyBanner">
        <span id="replyText">Replying to ...</span>
        <button class="reply-close" onclick="cancelReply()">&times;</button>
    </div>

    <!-- Recording Status -->
    <div id="recordingStatus">
        <div>
            <span class="recording-dot"></span>
            Recording Voice... <span id="recordTimer">00:00</span> / 03:00
        </div>
        <div style="display: flex; gap: 8px;">
            <button onclick="cancelVoiceRecord()" style="background:#8e8e8e; color:#fff; border:none; border-radius:4px; padding:4px 12px; cursor:pointer;">Cancel</button>
            <button onclick="stopVoiceRecord()" style="background:#ef4444; color:#fff; border:none; border-radius:4px; padding:4px 12px; cursor:pointer;">Send</button>
        </div>
    </div>

    <!-- Input Area -->
    <div id="chatInputArea">
        <input type="hidden" id="replyToId" value="">
        <input type="file" id="mediaInput" accept="image/*,video/*" onchange="uploadSelectedMedia()">
        <button onclick="document.getElementById('mediaInput').click()" title="Upload File">📁</button>
        <button id="micBtn" onclick="toggleVoiceRecord()" title="Record Voice">🎙️</button>
        <input type="text" id="chatInput" placeholder="Type a message..." onkeypress="if(event.key==='Enter') sendMessage()">
        <button class="send-btn" onclick="sendMessage()">Send</button>
    </div>
</div>

<script>
function goBack(e) {
    if (document.referrer && document.referrer.indexOf(window.location.host) !== -1) {
        e.preventDefault();
        window.history.back();
    }
}

let currentUserId = <?php echo $current_user_id; ?>;
let currentRole = "<?php echo $current_user_role; ?>";
let lastSeenMsgId = parseInt(localStorage.getItem('chat_last_seen_id') || '0');
let isChatOpen = true;

let mediaRecorder;
let audioChunks = [];
let audioStream = null;
let recordTimerInterval = null;
let recordSeconds = 0;
const MAX_RECORD_SECONDS = 180;
let isCancellingRecord = false;

setInterval(fetchMessages, 3000);
fetchMessages();

function fetchMessages() {
    fetch('<?php echo $_SERVER['PHP_SELF']; ?>?action=fetch_messages')
        .then(response => response.json())
        .then(res => {
            if (res.status === 'success') {
                const container = document.getElementById('chatMessages');
                const shouldScroll = container.scrollTop + container.clientHeight >= container.scrollHeight - 50;
                
                let html = '';
                let newMaxId = lastSeenMsgId;

                res.data.forEach(msg => {
                    const msgId = parseInt(msg.id);
                    const isMe = (msg.sender_id == currentUserId && msg.sender_role === currentRole);
                    if (msgId > newMaxId) newMaxId = msgId;

                    const wrapperClass = isMe ? 'msg-wrapper self' : 'msg-wrapper';
                    
                    html += `<div class="${wrapperClass}">`;
                    html += `<div class="msg-meta">${escapeHtml(msg.sender_name)} (${msg.sender_role})</div>`;
                    
                    html += `<div class="msg-bubble">`;
                    if (msg.reply_name) {
                        html += `<div class="reply-preview"><strong>Replying to ${escapeHtml(msg.reply_name)}:</strong> ${escapeHtml(msg.reply_msg)}</div>`;
                    }
                    if (msg.media_url) {
                        if (msg.media_type === 'image') {
                            html += `<img src="${msg.media_url}" alt="Image">`;
                        } else if (msg.media_type === 'video') {
                            html += `<video src="${msg.media_url}" controls></video>`;
                        } else if (msg.media_type === 'audio') {
                            const durId = `audio_dur_${msg.id}`;
                            html += `<div style="padding:4px 0;">
                                        <audio controls preload="metadata" onloadedmetadata="handleAudioMetadata(this, '${durId}')">
                                            <source src="${msg.media_url}">
                                        </audio>
                                        <span id="${durId}" style="font-size:11px; opacity:0.8; display:block;">Duration: Loading...</span>
                                     </div>`;
                        }
                    }
                    if (msg.message) {
                        html += `<div>${escapeHtml(msg.message)}</div>`;
                    }
                    html += `</div>`;
                    
                    html += `<div class="msg-actions">`;
                    html += `<span onclick="replyTo(${msg.id}, '${escapeHtml(msg.sender_name)}')">Reply</span>`;
                    if (isMe && msg.message) {
                        html += `<span class="edit-link" onclick="editMessage(${msg.id}, '${escapeHtml(msg.message)}')">Edit</span>`;
                    }
                    if (isMe) {
                        html += `<span class="delete-link" onclick="deleteMessage(${msg.id})">Delete</span>`;
                    }
                    html += `</div>`;
                    html += `</div>`;
                });

                lastSeenMsgId = newMaxId;
                localStorage.setItem('chat_last_seen_id', lastSeenMsgId);

                container.innerHTML = html;
                if (shouldScroll || isChatOpen) {
                    container.scrollTop = container.scrollHeight;
                }
            }
        });
}

function sendMessage() {
    const input = document.getElementById('chatInput');
    const msg = input.value.trim();
    const replyToId = document.getElementById('replyToId').value;
    if (!msg) return;
    const formData = new FormData();
    formData.append('message', msg);
    if (replyToId) formData.append('reply_to_id', replyToId);
    fetch('<?php echo $_SERVER['PHP_SELF']; ?>?action=send_message', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(res => {
        if (res.status === 'success') {
            input.value = '';
            cancelReply();
            fetchMessages();
        }
    });
}

function uploadSelectedMedia() {
    const fileInput = document.getElementById('mediaInput');
    if (fileInput.files.length === 0) return;
    const formData = new FormData();
    formData.append('file', fileInput.files[0]);
    const replyToId = document.getElementById('replyToId').value;
    if (replyToId) formData.append('reply_to_id', replyToId);
    fetch('<?php echo $_SERVER['PHP_SELF']; ?>?action=send_message', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(res => {
        if (res.status === 'success') {
            fileInput.value = '';
            cancelReply();
            fetchMessages();
        }
    });
}

function toggleVoiceRecord() {
    if (mediaRecorder && mediaRecorder.state === 'recording') {
        stopVoiceRecord();
        return;
    }
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        alert("Audio recording requires HTTPS or a local server context.");
        return;
    }
    navigator.mediaDevices.getUserMedia({ audio: true })
        .then(stream => {
            audioStream = stream;
            isCancellingRecord = false;
            let options = {};
            if (MediaRecorder.isTypeSupported('audio/webm;codecs=opus')) {
                options = { mimeType: 'audio/webm;codecs=opus' };
            } else if (MediaRecorder.isTypeSupported('audio/mp4')) {
                options = { mimeType: 'audio/mp4' };
            } else if (MediaRecorder.isTypeSupported('audio/ogg')) {
                options = { mimeType: 'audio/ogg' };
            }
            mediaRecorder = new MediaRecorder(stream, options);
            audioChunks = [];
            mediaRecorder.ondataavailable = e => {
                if (e.data && e.data.size > 0) audioChunks.push(e.data);
            };
            mediaRecorder.onstop = () => {
                clearInterval(recordTimerInterval);
                document.getElementById('recordingStatus').style.display = 'none';
                if (!isCancellingRecord && audioChunks.length > 0) {
                    const mime = mediaRecorder.mimeType || 'audio/webm';
                    const ext = mime.includes('mp4') ? 'mp4' : (mime.includes('ogg') ? 'ogg' : 'webm');
                    const audioBlob = new Blob(audioChunks, { type: mime });
                    sendVoiceBlob(audioBlob, ext);
                }
                if (audioStream) {
                    audioStream.getTracks().forEach(track => track.stop());
                }
            };
            mediaRecorder.start(250);
            recordSeconds = 0;
            document.getElementById('recordTimer').innerText = '00:00';
            document.getElementById('recordingStatus').style.display = 'flex';
            recordTimerInterval = setInterval(() => {
                recordSeconds++;
                const mins = String(Math.floor(recordSeconds / 60)).padStart(2, '0');
                const secs = String(recordSeconds % 60).padStart(2, '0');
                document.getElementById('recordTimer').innerText = `${mins}:${secs}`;
                if (recordSeconds >= MAX_RECORD_SECONDS) {
                    stopVoiceRecord();
                }
            }, 1000);
        })
        .catch(() => {
            alert("Microphone permission was denied or is unsupported.");
        });
}

function stopVoiceRecord() {
    if (mediaRecorder && mediaRecorder.state !== 'inactive') {
        isCancellingRecord = false;
        mediaRecorder.requestData();
        setTimeout(() => { mediaRecorder.stop(); }, 100);
    }
}

function cancelVoiceRecord() {
    if (mediaRecorder && mediaRecorder.state !== 'inactive') {
        isCancellingRecord = true;
        mediaRecorder.stop();
    }
}

function sendVoiceBlob(blob, extension) {
    const formData = new FormData();
    formData.append('file', blob, `voice_note.${extension}`);
    const replyToId = document.getElementById('replyToId').value;
    if (replyToId) formData.append('reply_to_id', replyToId);
    fetch('<?php echo $_SERVER['PHP_SELF']; ?>?action=send_message', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(res => {
        if (res.status === 'success') {
            cancelReply();
            fetchMessages();
        }
    });
}

function editMessage(id, oldMessage) {
    const newMsg = prompt("Edit your message:", oldMessage);
    if (newMsg === null || newMsg.trim() === "" || newMsg === oldMessage) return;
    const formData = new FormData();
    formData.append('message_id', id);
    formData.append('message', newMsg.trim());
    fetch('<?php echo $_SERVER['PHP_SELF']; ?>?action=update_message', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(res => {
        if (res.status === 'success') fetchMessages();
    });
}

function deleteMessage(id) {
    if (!confirm('Are you sure you want to delete this message?')) return;
    const formData = new FormData();
    formData.append('message_id', id);
    fetch('<?php echo $_SERVER['PHP_SELF']; ?>?action=delete_message', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(res => {
        if (res.status === 'success') fetchMessages();
    });
}

function replyTo(id, name) {
    document.getElementById('replyToId').value = id;
    document.getElementById('replyText').innerText = `Replying to ${name}`;
    document.getElementById('replyBanner').style.display = 'flex';
}

function cancelReply() {
    document.getElementById('replyToId').value = '';
    document.getElementById('replyBanner').style.display = 'none';
}

function handleAudioMetadata(audioEl, durationDisplayId) {
    let dur = audioEl.duration;
    if (dur === Infinity || isNaN(dur)) {
        audioEl.currentTime = 1e101;
        audioEl.ontimeupdate = function() {
            this.ontimeupdate = null;
            this.currentTime = 0;
            updateDurationLabel(this.duration, durationDisplayId);
        };
    } else {
        updateDurationLabel(dur, durationDisplayId);
    }
}

function updateDurationLabel(durationSeconds, elementId) {
    const label = document.getElementById(elementId);
    if (!label || isNaN(durationSeconds) || durationSeconds === Infinity) return;
    const mins = Math.floor(durationSeconds / 60);
    const secs = Math.floor(durationSeconds % 60);
    label.innerText = `Duration: ${mins}:${secs < 10 ? '0' : ''}${secs}`;
}

function escapeHtml(text) {
    if (!text) return '';
    return text.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
}
</script>
</body>
</html>
<?php else: ?>
    <p>Please log in to access the chat.</p>
<?php endif; ?>