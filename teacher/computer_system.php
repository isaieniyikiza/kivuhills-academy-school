<?php
session_start();

if (empty($_SESSION['teacher_id'])) {
    header('Location: teacher_login.php');
    exit;
}

$teacherId = (string) $_SESSION['teacher_id'];
$teacherName = htmlspecialchars($_SESSION['teacher_name'] ?? 'Teacher', ENT_QUOTES, 'UTF-8');
$permissionsFile = __DIR__ . '/../admin/teacher_permissions.csv';
$teacherPermissions = [];

if (is_file($permissionsFile) && is_readable($permissionsFile)) {
    $permissionsHandle = fopen($permissionsFile, 'r');
    if ($permissionsHandle === false) {
        error_log('Unable to open teacher permissions for screen monitor access.');
    } else {
        fgetcsv($permissionsHandle);
        while (($permissionRow = fgetcsv($permissionsHandle)) !== false) {
            if (isset($permissionRow[0], $permissionRow[1]) && trim($permissionRow[0]) === $teacherId) {
                $teacherPermissions = array_filter(explode('|', trim($permissionRow[1])));
                break;
            }
        }
        fclose($permissionsHandle);
    }
} else {
    error_log('Teacher permissions file is unavailable for screen monitor access.');
}

if (!in_array('hod', $teacherPermissions, true)) {
    http_response_code(403);
    ?>
    <!doctype html>
    <html lang="en">
    <head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>HOD access required · KIVUHILLS ACADEMY</title>
        <script src="https://cdn.tailwindcss.com"></script>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    </head>
    <body class="min-h-screen bg-slate-950 p-6 text-slate-100">
        <main class="mx-auto mt-16 max-w-lg rounded-3xl border border-white/10 bg-white/5 p-8 text-center shadow-2xl">
            <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-sky-400/10 text-sky-300"><i class="fa-solid fa-user-shield text-2xl"></i></div>
            <h1 class="text-xl font-extrabold">HOD permission required</h1>
            <p class="mt-2 text-sm leading-6 text-slate-300">Ask an administrator to assign the HOD permission before opening the screen monitor.</p>
            <a href="computer_manager.php" class="mt-6 inline-flex rounded-xl bg-sky-500 px-4 py-2.5 text-sm font-bold text-white hover:bg-sky-400">Back to permissions</a>
        </main>
    </body>
    </html>
    <?php
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
  <title>Computer Screen Monitor · KIVUHILLS ACADEMY</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
  <script src="https://unpkg.com/lucide@latest"></script> 
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    /* 1. Improved Responsive Layout & Styling (Gemini Dark Theme) */
    body {
        font-family: 'Inter', sans-serif;
        /* Dark blue/slate gradient background */
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
    }

    /* 2. Card & Image Styling for Hover/Transitions */
    .screen-card img {
      width: 100%;
      aspect-ratio: 16 / 9; /* Standard screen ratio */
      object-fit: cover;
      transition: all 0.2s ease-in-out;
      border-radius: 0.5rem; 
    }

    .screen-card {
      position: relative;
      overflow: hidden;
      transition: transform 0.3s ease, box-shadow 0.3s ease;
      /* Default visibility for filtering */
      display: block; 
    }

    .screen-card:hover {
      /* Smooth scale up and teal glowing shadow on hover */
      transform: scale(1.03);
      box-shadow: 0 10px 30px rgba(6,182,212,0.5); /* Teal glow effect */
    }

    /* 6. Smooth, professional animations for adding/removing cards (Fade-in) */
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .animate-fadeIn {
        animation: fadeIn 0.5s ease-out;
    }

    /* 3. Full-Screen Modal Styling */
    .modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.95);
        display: flex;
        justify-content: center;
        align-items: center;
        z-index: 1000;
        backdrop-filter: blur(5px);
        opacity: 0;
        visibility: hidden;
        transition: opacity 0.3s, visibility 0.3s;
    }
    .modal-overlay.open {
        opacity: 1;
        visibility: visible;
    }
    .modal-content {
        max-width: 95vw;
        max-height: 95vh;
        width: 100%;
        position: relative;
    }
    #fullScreenImage {
        width: 100%;
        height: auto;
        border-radius: 1rem;
        box-shadow: 0 0 40px rgba(6,182,212,0.5); /* Stronger teal glow for focus */
    }

    /* Hover effects for buttons/icons */
    .interactive-btn {
        transition: transform 0.3s ease, background-color 0.3s ease;
    }
    .interactive-btn:hover {
        transform: scale(1.1);
    }

    /* Tooltip Styling (using Tailwind classes in JS for content) */
    .tooltip-container {
        position: relative;
    }
    .tooltip-text {
        visibility: hidden;
        background-color: #334155; /* Slate-700 */
        color: #fff;
        text-align: center;
        border-radius: 0.5rem;
        padding: 0.5rem 1rem;
        position: absolute;
        z-index: 1;
        bottom: 125%; /* Position above the button */
        left: 50%;
        transform: translateX(-50%);
        opacity: 0;
        transition: opacity 0.3s;
        white-space: nowrap;
    }
    .tooltip-container:hover .tooltip-text {
        visibility: visible;
        opacity: 1;
    }
  </style>
</head>
<body class="min-h-screen p-4 text-slate-100 sm:p-6">

  <!-- 1. Responsive Dashboard Layout - Header -->
  <main class="mx-auto max-w-7xl">
  <header class="mb-8 flex flex-wrap items-center justify-between gap-4 rounded-3xl border border-white/10 bg-white/[.04] p-5 shadow-2xl backdrop-blur-xl sm:p-7">
    <div>
      <p class="text-xs font-bold uppercase tracking-[.18em] text-sky-300">KIVUHILLS ACADEMY · HOD</p>
      <h1 class="mt-1 flex items-center gap-3 text-2xl font-extrabold text-white sm:text-3xl">
        <i data-lucide="monitor-dot" class="h-8 w-8 text-sky-400"></i> Computer screen monitor
      </h1>
      <p class="mt-2 text-sm text-slate-300">Welcome, <?= $teacherName ?>. Only actively shared screens appear here.</p>
    </div>
    <div class="flex flex-wrap items-center gap-3">
      <div class="rounded-2xl border border-white/10 bg-slate-950/50 px-4 py-2 text-center">
        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Active shares</span>
        <span id="studentCount" class="text-2xl font-extrabold text-sky-300">0</span>
      </div>
      <a href="computer_manager.php" class="rounded-xl border border-white/15 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/15">
        <i data-lucide="arrow-left" class="mr-1 inline h-4 w-4"></i> My roles
      </a>
    </div>
    <div class="w-full border-t border-white/10 pt-3 text-xs text-slate-300">
      <span id="connectionStatus" role="status" aria-live="polite" class="font-bold text-amber-300"><i data-lucide="loader-circle" class="mr-1 inline h-3.5 w-3.5 animate-spin"></i> Connecting to the school screen-share service…</span>
      <span class="ml-2">Recordings stay on this device and are downloaded when stopped.</span>
    </div>
  </header>
  <div id="recordingNotice" role="status" aria-live="polite" class="mb-5 hidden rounded-2xl border px-4 py-3 text-sm font-semibold"></div>

  <!-- 6. Optional filter/search bar -->
  <div class="mb-6">
      <div class="flex flex-col md:flex-row gap-4">
          <div class="relative flex-grow">
              <input type="text" id="studentSearch" placeholder="Search by name, class, or ID..." 
                     class="w-full rounded-xl border border-white/10 bg-white/[.06] p-3 pl-10 text-slate-100 shadow-lg outline-none transition focus:border-sky-400 focus:ring-2 focus:ring-sky-400/30 placeholder:text-slate-500">
              <i data-lucide="search" class="w-5 h-5 text-teal-400 absolute left-3 top-1/2 transform -translate-y-1/2"></i>
          </div>
      </div>
  </div>

  <!-- 1. Responsive Dashboard Layout - Grid Container -->
  <div id="screens" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-8 mx-auto max-w-7xl">
    <!-- 4. Stylish Placeholder for no students -->
    <div id="placeholder" class="col-span-full text-center p-16 bg-gray-900 rounded-3xl shadow-2xl border-4 border-dashed border-teal-600/50 animate-fadeIn">
        <div class="flex flex-col items-center justify-center space-y-4">
            <i data-lucide="scan-eye" class="w-16 h-16 text-teal-400 opacity-75"></i>
            <p class="text-2xl font-extrabold text-sky-200">
             Waiting for a shared screen
            </p>
            <p class="max-w-xl text-sm leading-6 text-slate-400">
              A computer appears here only while its user is actively sharing. Start a recording from that screen’s card to save a local video.
            </p>
        </div>
    </div>
  </div>

  <!-- 3. Fullscreen Modal Improvements -->
  <div id="fullScreenModal" class="modal-overlay" onclick="closeModal()">
    <div class="modal-content" onclick="event.stopPropagation()">
        <!-- Modal Close Button (3. Close button with hover effect) -->
        <button onclick="closeModal()" class="interactive-btn absolute top-4 right-4 z-10 p-3 rounded-full bg-red-600 hover:bg-red-700 text-white shadow-xl transform hover:scale-110 tooltip-container">
            <i data-lucide="x" class="w-6 h-6"></i>
            <span class="tooltip-text">Close </span>
        </button>
        <!-- Modal Student Info Display (3. Display student info clearly) -->
        <div class="absolute left-4 top-4 flex flex-wrap items-center gap-3 rounded-xl bg-slate-950/85 p-3 text-sm font-bold text-white shadow-xl">
            <span>Screen <span id="modalStudentInfo">N/A</span></span>
            <button id="modalRecordButton" type="button" class="rounded-lg bg-sky-500 px-3 py-2 text-xs font-extrabold text-white hover:bg-sky-400">
                <i data-lucide="circle-dot" class="mr-1 inline h-3.5 w-3.5"></i> Start recording
            </button>
        </div>
        <!-- Full Screen Image -->
        <img id="fullScreenImage" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="Full-Screen Live Student Screen">
    </div>
  </div>
  </main>

  <!-- 5 & 7. WebSocket Integration and JavaScript Functionality -->
  <script>
    const screensContainer = document.getElementById("screens");
    const studentCountDisplay = document.getElementById("studentCount");
    const fullScreenModal = document.getElementById("fullScreenModal");
    const fullScreenImage = document.getElementById("fullScreenImage");
    const modalStudentInfoDisplay = document.getElementById("modalStudentInfo");
    const modalRecordButton = document.getElementById("modalRecordButton");
    const studentSearchInput = document.getElementById("studentSearch");
    const connectionStatus = document.getElementById("connectionStatus");

    // Storage for student metadata and screen elements
    const studentDetails = {}; // { studentId: { id, username, class } }
    const screenElements = {}; // { studentId: { card, img, infoP, recordButton } }
    const recordings = {};
    let focusedStudentId = null;
    let ws = null;
    let reconnectTimer = null;

    function setConnectionStatus(message, connected = false) {
        connectionStatus.className = `font-bold ${connected ? 'text-emerald-300' : 'text-amber-300'}`;
        connectionStatus.textContent = message;
    }

    function connectToScreenShare() {
        if (ws && (ws.readyState === WebSocket.OPEN || ws.readyState === WebSocket.CONNECTING)) return;
        const protocol = window.location.protocol === 'https:' ? 'wss:' : 'ws:';
        const endpoint = `${protocol}//${window.location.hostname}:8080/?role=teacher`;
        setConnectionStatus('Connecting to the school screen-share service…');
        try {
            ws = new WebSocket(endpoint);
            ws.binaryType = 'arraybuffer';
        } catch (error) {
            setConnectionStatus('Could not start the local screen-share connection. Retrying…');
            reconnectTimer = window.setTimeout(connectToScreenShare, 5000);
            return;
        }

        ws.onopen = () => setConnectionStatus('Connected to the school screen-share service.', true);
        ws.onclose = () => {
            setConnectionStatus('Screen-share service disconnected. Retrying…');
            reconnectTimer = window.setTimeout(connectToScreenShare, 5000);
        };
        ws.onerror = () => setConnectionStatus('Local screen-share service is unavailable. Check that it is running on port 8080.');
        ws.onmessage = handleScreenShareMessage;
    }

    function handleScreenShareMessage(event) {
        // Handle text messages (Control Commands: NEW_STUDENT, ACTIVE_LIST, DISCONNECT)
        if (typeof event.data === 'string') {
            if (event.data.startsWith('NEW_STUDENT:')) {
                try {
                    addStudentDetails(JSON.parse(event.data.substring(12)));
                } catch (error) {
                    console.error('Invalid screen-share participant metadata.', error);
                }
            } else if (event.data.startsWith('ACTIVE_LIST:')) {
                try {
                    const activeStudentsList = JSON.parse(event.data.substring(12));
                    if (Array.isArray(activeStudentsList)) activeStudentsList.forEach(addStudentDetails);
                } catch (error) {
                    console.error('Invalid active screen-share list.', error);
                }
            } else if (event.data.startsWith('DISCONNECT:')) {
                removeScreen(event.data.substring(11));
            }
            return;
        }

        // Handle binary data (Live Screen Frame)
        const blob = event.data instanceof Blob ? event.data : new Blob([event.data]);
        const reader = new FileReader();
        reader.onload = () => {
            const arrayBuffer = reader.result;
            if (!(arrayBuffer instanceof ArrayBuffer)) return;
            const dataView = new DataView(arrayBuffer);
            let idEndIndex = -1;
            // Find delimiter '|' (ASCII 124)
            for (let i=0;i<dataView.byteLength;i++){
                if(dataView.getUint8(i)===124){ idEndIndex=i; break;}
            }

            if(idEndIndex > 0){
                // Extract Student ID (up to the delimiter)
                const studentId = new TextDecoder().decode(arrayBuffer.slice(0,idEndIndex));
                if (!/^[a-zA-Z0-9._-]{1,64}$/.test(studentId)) return;
                // Extract image data (after the delimiter)
                const imageBlob = new Blob([arrayBuffer.slice(idEndIndex+1)], {type:"image/jpeg"});
                
                // 7. updateScreen(studentId, imageBlob)
                updateScreen(studentId, imageBlob);
            }
        };
        reader.readAsArrayBuffer(blob);
    };

    /**
     * 7. addStudentDetails(userInfo) - Adds/updates student metadata (username, class, id)
     * @param {object} userInfo - { id, username, class }
     */
    function addStudentDetails(userInfo){
        if (!userInfo || !/^[a-zA-Z0-9._-]{1,64}$/.test(String(userInfo.id || ''))) return;
        userInfo.username = String(userInfo.username || 'Unknown');
        userInfo.class = String(userInfo.class || 'Unknown');
        studentDetails[userInfo.id] = userInfo;
        // If the card exists, ensure the text info is updated
        if(screenElements[userInfo.id]){
             screenElements[userInfo.id].infoP.textContent = `${userInfo.username} - ${userInfo.class}`;
        }
    }

    /**
     * 7. openModal(studentId) - Opens the full-screen view for the selected student
     * @param {string} studentId
     */
    function openModal(studentId){
        const card = screenElements[studentId];
        if(!card) return;

        focusedStudentId = studentId;
        const student = studentDetails[studentId] || {username: 'Unknown', class: 'Unknown'};
        
        // 3. Show student info in modal
        modalStudentInfoDisplay.textContent = `${student.username} - ${student.class}`;
        fullScreenImage.src = card.img.src;
        syncRecordingButtons(studentId);
        
        // 3. Proper focus highlight for the selected card
        Object.values(screenElements).forEach(el=>el.card.classList.remove("ring-4","ring-teal-400"));
        card.card.classList.add("ring-4","ring-teal-400");
        
        // 3. Smooth opening transition
        fullScreenModal.classList.add("open");
    }

    /**
     * 7. closeModal() - Closes the full-screen view
     */
    function closeModal(){
        if(focusedStudentId){
            const prev = screenElements[focusedStudentId];
            if(prev) prev.card.classList.remove("ring-4","ring-teal-400");
        }
        focusedStudentId=null;
         // 3. Smooth closing transition
        fullScreenModal.classList.remove("open");
    }

    function showRecordingNotice(message, isError = false) {
        const notice = document.getElementById('recordingNotice');
        notice.textContent = message;
        notice.className = `mb-5 rounded-2xl border px-4 py-3 text-sm font-semibold ${
            isError ? 'border-rose-400/30 bg-rose-400/10 text-rose-200' : 'border-sky-400/30 bg-sky-400/10 text-sky-100'
        }`;
    }

    function syncRecordingButtons(studentId) {
        const screen = screenElements[studentId];
        const isRecording = Boolean(recordings[studentId]);
        if (screen && screen.recordButton) {
            screen.recordButton.innerHTML = isRecording
                ? '<i data-lucide="square" class="mr-1 inline h-3.5 w-3.5"></i> Stop &amp; save'
                : '<i data-lucide="circle-dot" class="mr-1 inline h-3.5 w-3.5"></i> Record screen';
        }
        if (focusedStudentId === studentId) {
            modalRecordButton.innerHTML = isRecording
                ? '<i data-lucide="square" class="mr-1 inline h-3.5 w-3.5"></i> Stop &amp; save'
                : '<i data-lucide="circle-dot" class="mr-1 inline h-3.5 w-3.5"></i> Start recording';
        }
        if (typeof lucide !== 'undefined') lucide.createIcons();
    }

    function toggleRecording(studentId) {
        const current = recordings[studentId];
        if (current) {
            if (current.recorder.state !== 'inactive') current.recorder.stop();
            return;
        }

        const screen = screenElements[studentId];
        if (!screen || !screen.img.complete || !screen.img.naturalWidth) {
            showRecordingNotice('Wait for a live screen frame before starting a recording.', true);
            return;
        }
        if (Object.keys(recordings).length) {
            showRecordingNotice('Stop the current recording before starting another one.', true);
            return;
        }
        if (typeof MediaRecorder === 'undefined' || typeof HTMLCanvasElement.prototype.captureStream !== 'function') {
            showRecordingNotice('This browser does not support local screen recording. Try a current version of Chrome or Edge.', true);
            return;
        }

        try {
            const canvas = document.createElement('canvas');
            canvas.width = screen.img.naturalWidth;
            canvas.height = screen.img.naturalHeight;
            const context = canvas.getContext('2d');
            if (!context) throw new Error('The browser could not prepare a recording canvas.');
            context.drawImage(screen.img, 0, 0, canvas.width, canvas.height);

            const mimeType = ['video/webm;codecs=vp9', 'video/webm;codecs=vp8', 'video/webm']
                .find(type => MediaRecorder.isTypeSupported(type));
            if (!mimeType) throw new Error('This browser does not support WebM video recording.');

            const stream = canvas.captureStream(6);
            const recorder = new MediaRecorder(stream, { mimeType });
            const recording = {
                recorder,
                stream,
                canvas,
                context,
                chunks: [],
                studentName: String((studentDetails[studentId] || {}).username || studentId)
            };
            recordings[studentId] = recording;
            recorder.ondataavailable = event => {
                if (event.data && event.data.size > 0) recording.chunks.push(event.data);
            };
            recorder.onerror = () => {
                showRecordingNotice('The browser could not continue this recording.', true);
                if (recorder.state !== 'inactive') recorder.stop();
            };
            recorder.onstop = () => {
                stream.getTracks().forEach(track => track.stop());
                delete recordings[studentId];
                syncRecordingButtons(studentId);
                if (!recording.chunks.length) {
                    showRecordingNotice('No video data was captured. Start a new recording while the screen is active.', true);
                    return;
                }

                const blob = new Blob(recording.chunks, { type: recorder.mimeType || 'video/webm' });
                const safeName = recording.studentName.replace(/[^a-z0-9_-]+/gi, '-').replace(/^-|-$/g, '') || 'shared-screen';
                const timestamp = new Date().toISOString().replace(/[:.]/g, '-');
                const fileName = `${safeName}-screen-${timestamp}.webm`;
                const downloadUrl = URL.createObjectURL(blob);
                const downloadLink = document.createElement('a');
                downloadLink.href = downloadUrl;
                downloadLink.download = fileName;
                document.body.appendChild(downloadLink);
                downloadLink.click();
                downloadLink.remove();
                window.setTimeout(() => URL.revokeObjectURL(downloadUrl), 60000);
                showRecordingNotice(`Recording saved to this device: ${fileName}`);
            };
            recorder.start(1000);
            syncRecordingButtons(studentId);
            showRecordingNotice(`Recording ${recording.studentName}'s actively shared screen on this device. Stop the recording to download it.`);
        } catch (error) {
            delete recordings[studentId];
            showRecordingNotice(error instanceof Error ? error.message : 'Recording could not be started.', true);
        }
    }

    /**
     * 6. Optional filter/search bar - Filters screens based on search input
     */
    function filterScreens(){
        const query = studentSearchInput.value.toLowerCase().trim();
        
        const studentIds = Object.keys(screenElements);
        if (studentIds.length === 0) return;

        studentIds.forEach(studentId => {
            const student = studentDetails[studentId];
            const cardElement = screenElements[studentId]?.card;

            if (!student || !cardElement) return;

            const username = String(student.username || '');
            const studentClass = String(student.class || '');
            const id = String(student.id || studentId);
            const isMatch = username.toLowerCase().includes(query) ||
                            studentClass.toLowerCase().includes(query) ||
                            id.toLowerCase().includes(query);

            // Toggle visibility based on match
            cardElement.style.display = isMatch ? 'block' : 'none';
        });
    }

    /**
     * 7. updateScreen(studentId, imageBlob) - Creates or updates a student screen card.
     * @param {string} studentId
     * @param {Blob} imageBlob
     */
    function updateScreen(studentId, imageBlob){
        if (!/^[a-zA-Z0-9._-]{1,64}$/.test(String(studentId)) || !(imageBlob instanceof Blob) || !imageBlob.size) return;
        // 4. Remove placeholder once data starts flowing
        const placeholder=document.getElementById("placeholder");
        if(placeholder) placeholder.remove();

        let card = screenElements[studentId];
        let img;
        let recordButton;
        const student = studentDetails[studentId] || {username: 'Unknown', class: 'Unknown', id: studentId};
        const studentInfoText = `${student.username} - ${student.class}`;

        if(!card){
            // 2. Create new card elements
            card=document.createElement("div");
            card.id=`screen-${studentId}`;
            // 1. Apply styling, hover, and fade-in
            card.className="screen-card bg-gray-800 rounded-2xl shadow-2xl hover:shadow-teal-500/50 hover:scale-[1.03] transition-all duration-500 p-4 animate-fadeIn cursor-pointer relative";

            // 2. Full-screen modal when clicking card
            card.onclick=()=>openModal(studentId);

            const labelDiv=document.createElement("div");
            labelDiv.className="flex justify-between items-start mb-3";

            // Paragraph to display Username and Class (2. Student username, class)
            const infoP=document.createElement("p");
            infoP.className="text-base font-extrabold text-teal-300 truncate";
            infoP.textContent=studentInfoText;
            
            // Small ID display (2. Student ID)
            const idSpan=document.createElement("span");
            idSpan.className="text-xs font-mono text-gray-500 block";
            idSpan.textContent=`ID: ${studentId}`;

            recordButton=document.createElement("button");
            recordButton.type="button";
            recordButton.className="rounded-lg bg-sky-500 px-3 py-2 text-xs font-extrabold text-white shadow-lg transition hover:bg-sky-400";
            recordButton.onclick=(event)=>{
                event.stopPropagation();
                toggleRecording(studentId);
            };


            const textContainer = document.createElement("div");
            textContainer.appendChild(infoP);
            textContainer.appendChild(idSpan);
            
            labelDiv.appendChild(textContainer);
            
            card.appendChild(labelDiv);
            card.appendChild(recordButton);

            // 2. Live screen image element
            img=document.createElement("img");
            img.alt=`Live screen share from ${student.username}`;
            img.className="rounded-xl border-4 border-gray-700 block mt-2";
            card.appendChild(img);

            screensContainer.appendChild(card);
            
            // Store references for fast updates
            screenElements[studentId]={card,img,infoP: infoP,recordButton}; 
            updateCount();
            // Re-render Lucide icons for new elements
            lucide.createIcons();
            // Apply current filter settings to the new card
            filterScreens();
        }else{
            // Update existing card (performance optimization)
            img=card.img;
            recordButton=card.recordButton;
            
            // 7. Update text in case student details arrived later
            card.infoP.textContent = studentInfoText; 
        }

        // Update image source and modal if focused
        const previousUrl = img.src.startsWith('blob:') ? img.src : '';
        const nextUrl = URL.createObjectURL(imageBlob);
        img.onload = () => {
            const recording = recordings[studentId];
            if (recording) {
                recording.context.drawImage(img, 0, 0, recording.canvas.width, recording.canvas.height);
            }
        };
        img.onerror = () => URL.revokeObjectURL(nextUrl);
        img.src=nextUrl;
        if(studentId===focusedStudentId) fullScreenImage.src=nextUrl;
        if (previousUrl) window.setTimeout(() => URL.revokeObjectURL(previousUrl), 1000);
        syncRecordingButtons(studentId);
    }

    /**
     * 7. removeScreen(studentId) - Removes a student card and cleans up references
     * @param {string} studentId
     */
    function removeScreen(studentId){
        if (recordings[studentId]) toggleRecording(studentId);
        if(studentId===focusedStudentId) closeModal();
        const element=screenElements[studentId];
        
        if(element){
            element.card.remove();
            // Release the last locally-rendered frame.
            if(element.img.src.startsWith('blob:')) URL.revokeObjectURL(element.img.src);
            
            delete screenElements[studentId];
            delete studentDetails[studentId];
            updateCount();
        }
        
        // 4. Show stylish placeholder if no students are left
        if(Object.keys(screenElements).length===0){
            screensContainer.innerHTML=`<div id="placeholder" class="col-span-full text-center p-16 bg-gray-900 rounded-3xl shadow-2xl border-4 border-dashed border-teal-600/50 animate-fadeIn">
                <div class="flex flex-col items-center justify-center space-y-4">
                    <i data-lucide="scan-eye" class="w-16 h-16 text-teal-400 opacity-75"></i>
                    <p class="text-3xl text-teal-300 font-extrabold">
                        Turategereje Abanyeshuri...
                    </p>
                    <p class="text-xl text-gray-400 font-light">
                        Nta munyeshuri urahuza screen ye. Kwigisha Live bizatangira bahuza.
                    </p>
                </div>
            </div>`;
            lucide.createIcons();
        }
    }

    /**
     * 7. updateCount() - Updates the header count display
     */
    function updateCount(){ studentCountDisplay.textContent=Object.keys(screenElements).length; }
    
    // Initial setup and listeners
    document.addEventListener('DOMContentLoaded', () => {
        if(typeof lucide !== 'undefined') lucide.createIcons();
        // 6. Attach filter listener to the search input
        studentSearchInput.addEventListener('input', filterScreens);
        modalRecordButton.addEventListener('click', () => {
            if (focusedStudentId) toggleRecording(focusedStudentId);
        });
        connectToScreenShare();
    });

    window.addEventListener('beforeunload', event => {
        if (Object.keys(recordings).length) {
            event.preventDefault();
            event.returnValue = '';
        }
    });
  </script>
</body>
</html>