<style>

#notificationWidget{
position:fixed;
right:25px;
bottom:25px;
z-index:99999;
font-family:Arial,sans-serif;
}

#notificationBell{
width:60px;
height:60px;
border:0;
border-radius:50%;
background:linear-gradient(135deg,#2563eb,#4f46e5);
color:white;
cursor:pointer;
display:flex;
align-items:center;
justify-content:center;
font-size:22px;
box-shadow:0 12px 35px rgba(37,99,235,.35);
transition:.25s;
position:relative;
}

#notificationBell:hover{
transform:scale(1.08);
}

#notificationBadge{
position:absolute;
top:-4px;
right:-4px;
min-width:21px;
height:21px;
padding:0 5px;
border-radius:20px;
background:#ef4444;
color:white;
font-size:11px;
font-weight:bold;
display:flex;
align-items:center;
justify-content:center;
border:2px solid white;
}

#notificationPanel{
display:none;
position:absolute;
right:0;
bottom:75px;
width:410px;
max-width:calc(100vw - 30px);
background:white;
border:1px solid #e5e7eb;
border-radius:22px;
box-shadow:0 25px 70px rgba(15,23,42,.22);
overflow:hidden;
}

#notificationHeader{
padding:17px 18px;
background:linear-gradient(135deg,#2563eb,#4f46e5);
color:white;
display:flex;
align-items:center;
justify-content:space-between;
cursor:move;
}

#notificationHeaderTitle{
font-size:15px;
font-weight:700;
}

#notificationHeaderSub{
font-size:11px;
opacity:.8;
margin-top:3px;
}

#notificationClose{
background:rgba(255,255,255,.15);
border:0;
color:white;
width:30px;
height:30px;
border-radius:8px;
cursor:pointer;
font-size:18px;
}

#notificationActions{
padding:10px 15px;
border-bottom:1px solid #f1f5f9;
display:flex;
justify-content:space-between;
align-items:center;
}

#notificationStatus{
font-size:11px;
color:#94a3b8;
}

#markAllNotifications{
border:0;
background:none;
color:#2563eb;
font-size:11px;
font-weight:700;
cursor:pointer;
}

#notificationList{
max-height:470px;
overflow-y:auto;
}

.notificationItem{
padding:15px 17px;
border-bottom:1px solid #f1f5f9;
cursor:pointer;
transition:.2s;
position:relative;
}

.notificationItem:hover{
background:#f8fafc;
}

.notificationItem.unread{
background:#eff6ff;
}

.notificationItem.unread:before{
content:"";
position:absolute;
left:0;
top:0;
bottom:0;
width:4px;
background:#2563eb;
}

.notificationSender{
display:flex;
align-items:center;
gap:10px;
margin-bottom:10px;
}

.notificationSenderPhoto{
width:38px;
height:38px;
border-radius:50%;
object-fit:cover;
border:2px solid #e2e8f0;
background:#f1f5f9;
}

.notificationSenderInfo{
min-width:0;
flex:1;
}

.notificationSenderName{
font-size:12px;
font-weight:700;
color:#0f172a;
}

.notificationSenderType{
font-size:10px;
color:#64748b;
margin-top:2px;
}

.notificationOnline{
width:8px;
height:8px;
border-radius:50%;
background:#22c55e;
border:2px solid white;
position:absolute;
margin-left:-11px;
margin-top:27px;
}

.notificationTop{
display:flex;
align-items:flex-start;
justify-content:space-between;
gap:10px;
}

.notificationTitle{
font-size:13px;
font-weight:700;
color:#0f172a;
}

.notificationTime{
font-size:10px;
color:#94a3b8;
white-space:nowrap;
}

.notificationMessage{
font-size:12px;
line-height:1.6;
color:#64748b;
margin-top:6px;
padding-left:48px;
}

.notificationEmpty{
padding:45px 20px;
text-align:center;
color:#94a3b8;
}

.notificationEmptyIcon{
width:55px;
height:55px;
border-radius:50%;
background:#f1f5f9;
display:flex;
align-items:center;
justify-content:center;
margin:0 auto 12px;
font-size:20px;
}

#notificationToast{
position:fixed;
right:25px;
top:25px;
width:370px;
max-width:calc(100vw - 30px);
background:white;
border:1px solid #e5e7eb;
border-radius:17px;
padding:14px;
box-shadow:0 20px 50px rgba(15,23,42,.20);
z-index:100000;
display:none;
animation:notificationSlide .35s ease;
cursor:pointer;
}

.notificationToastContent{
display:flex;
gap:12px;
align-items:center;
}

#toastPhoto{
width:44px;
height:44px;
border-radius:50%;
object-fit:cover;
border:2px solid #e2e8f0;
}

.notificationToastInfo{
flex:1;
min-width:0;
}

.notificationToastSender{
font-size:10px;
color:#64748b;
margin-bottom:2px;
}

.notificationToastTitle{
font-size:13px;
font-weight:700;
color:#0f172a;
}

.notificationToastMessage{
font-size:11px;
color:#64748b;
line-height:1.5;
margin-top:3px;
}

@keyframes notificationSlide{

from{
transform:translateX(120%);
opacity:0;
}

to{
transform:translateX(0);
opacity:1;
}

}

@media(max-width:600px){

#notificationWidget{
right:15px;
bottom:15px;
}

#notificationPanel{
right:-5px;
width:calc(100vw - 30px);
}

#notificationToast{
right:15px;
top:15px;
}

}

</style>


<!-- =========================================
     NOTIFICATION WIDGET
========================================= -->

<div id="notificationWidget">

    <div id="notificationPanel">

        <div id="notificationHeader">

            <div>

                <div id="notificationHeaderTitle">

                    <i class="fa-regular fa-bell"></i>
                    Notifications

                </div>

                <div id="notificationHeaderSub">
                    Live student updates
                </div>

            </div>

            <button id="notificationClose">
                ×
            </button>

        </div>


        <div id="notificationActions">

            <span id="notificationStatus">
                Checking for updates...
            </span>

            <button id="markAllNotifications">
                Mark all as read
            </button>

        </div>


        <div id="notificationList">

            <div class="notificationEmpty">

                <div class="notificationEmptyIcon">

                    <i class="fa-regular fa-bell"></i>

                </div>

                Loading notifications...

            </div>

        </div>

    </div>


    <button id="notificationBell">

        <i class="fa-regular fa-bell"></i>

        <span id="notificationBadge"
              style="display:none;">
            0
        </span>

    </button>

</div>


<!-- =========================================
     NEW NOTIFICATION TOAST
========================================= -->

<div id="notificationToast">

    <div class="notificationToastContent">

        <img
            id="toastPhoto"
            src="../../admin/uploads/students/default.png"
            onerror="this.src='../../admin/uploads/students/default.png'"
        >

        <div class="notificationToastInfo">

            <div
                id="toastSender"
                class="notificationToastSender">
                New notification
            </div>

            <div
                id="toastTitle"
                class="notificationToastTitle">
                New Notification
            </div>

            <div
                id="toastMessage"
                class="notificationToastMessage">
                You have received a new notification.
            </div>

        </div>

    </div>

</div>


<script>

const NOTIFICATION_API =
    "api/notifications_api.php";

let notificationOpen = false;

let notificationIds =
    new Set();

let firstNotificationLoad =
    true;

let notificationTimer = null;


/* =========================================
   OPEN PANEL
========================================= */

document
.getElementById("notificationBell")
.addEventListener("click",function(){

    const panel =
        document.getElementById(
            "notificationPanel"
        );

    notificationOpen =
        !notificationOpen;

    panel.style.display =
        notificationOpen
        ? "block"
        : "none";

});


/* =========================================
   CLOSE PANEL
========================================= */

document
.getElementById("notificationClose")
.addEventListener("click",function(){

    notificationOpen = false;

    document.getElementById(
        "notificationPanel"
    ).style.display = "none";

});


/* =========================================
   ESCAPE HTML
========================================= */

function notificationEscape(value){

    return String(value ?? "")
        .replace(/&/g,"&amp;")
        .replace(/</g,"&lt;")
        .replace(/>/g,"&gt;")
        .replace(/"/g,"&quot;")
        .replace(/'/g,"&#039;");

}


/* =========================================
   DATE
========================================= */

function notificationDate(date){

    const d =
        new Date(date);

    if(isNaN(d.getTime())){

        return "";

    }

    return d.toLocaleString(
        "en-US",
        {
            month:"short",
            day:"numeric",
            hour:"2-digit",
            minute:"2-digit"
        }
    );

}


/* =========================================
   LOAD NOTIFICATIONS
========================================= */

async function loadNotifications(){

    try{

        const response =
            await fetch(
                NOTIFICATION_API +
                "?t=" +
                Date.now(),
                {
                    method:"GET",
                    credentials:"same-origin",
                    cache:"no-store"
                }
            );


        const data =
            await response.json();


        if(!data.success){

            console.error(
                "Notification error:",
                data.message
            );

            return;

        }


        updateNotificationBadge(
            data.unread_count
        );


        renderNotifications(
            data.notifications
        );


        /*
        ======================================
        DETECT NEW NOTIFICATION
        ======================================
        */

        if(!firstNotificationLoad){

            const newNotifications =
                data.notifications.filter(
                    function(n){

                        return !notificationIds
                            .has(String(n.id));

                    }
                );


            if(newNotifications.length > 0){

                const newest =
                    newNotifications[0];


                showNotificationToast(
                    newest
                );


                playNotificationSound();

            }

        }


        notificationIds =
            new Set(
                data.notifications.map(
                    function(n){

                        return String(n.id);

                    }
                )
            );


        firstNotificationLoad =
            false;


        document.getElementById(
            "notificationStatus"
        ).textContent =
            "Updated " +
            new Date()
            .toLocaleTimeString();

    }catch(error){

        console.error(
            "Failed to load notifications:",
            error
        );

    }

}


/* =========================================
   BADGE
========================================= */

function updateNotificationBadge(count){

    const badge =
        document.getElementById(
            "notificationBadge"
        );


    if(count > 0){

        badge.textContent =
            count > 99
            ? "99+"
            : count;

        badge.style.display =
            "flex";

    }else{

        badge.style.display =
            "none";

    }

}


/* =========================================
   RENDER
========================================= */

function renderNotifications(
    notifications
){

    const list =
        document.getElementById(
            "notificationList"
        );


    if(
        !notifications ||
        notifications.length === 0
    ){

        list.innerHTML = `

            <div class="notificationEmpty">

                <div class="notificationEmptyIcon">

                    <i class="fa-regular fa-bell-slash"></i>

                </div>

                <div
                    style="
                    font-weight:700;
                    color:#475569;
                    "
                >
                    You're all caught up!
                </div>

                <div
                    style="
                    font-size:11px;
                    margin-top:4px;
                    "
                >
                    No notifications at the moment.
                </div>

            </div>

        `;

        return;

    }


    list.innerHTML =
        notifications.map(
            function(n){

                const unread =
                    Number(n.is_read) === 0;


                const sender =
                    n.sender || {};


                const senderName =
                    sender.name ||
                    "System";


                const senderType =
                    sender.type ||
                    "System";


                const senderPhoto =
                    sender.photo ||
                    "../../admin/uploads/students/default.png";


                return `

                    <div
                        class="
                            notificationItem
                            ${unread ? "unread" : ""}
                        "
                        data-id="${Number(n.id)}"
                        onclick="
                            markNotificationRead(
                                ${Number(n.id)}
                            )
                        "
                    >

                        <div
                            class="notificationSender"
                        >

                            <div
                                style="
                                position:relative;
                                "
                            >

                                <img
                                    class="
                                    notificationSenderPhoto
                                    "
                                    src="${notificationEscape(senderPhoto)}"
                                    alt="${notificationEscape(senderName)}"
                                    onerror="
                                        this.src='../../admin/uploads/students/default.png'
                                    "
                                >

                                <span
                                    class="notificationOnline"
                                ></span>

                            </div>


                            <div
                                class="notificationSenderInfo"
                            >

                                <div
                                    class="
                                    notificationSenderName
                                    "
                                >
                                    ${notificationEscape(senderName)}
                                </div>

                                <div
                                    class="
                                    notificationSenderType
                                    "
                                >
                                    ${notificationEscape(senderType)}
                                </div>

                            </div>

                        </div>


                        <div
                            class="notificationTop"
                        >

                            <div
                                class="notificationTitle"
                            >

                                ${notificationEscape(
                                    n.title
                                )}

                            </div>


                            <div
                                class="notificationTime"
                            >

                                ${notificationDate(
                                    n.created_at
                                )}

                            </div>

                        </div>


                        <div
                            class="notificationMessage"
                        >

                            ${notificationEscape(
                                n.message
                            )}

                        </div>

                    </div>

                `;

            }
        ).join("");

}


/* =========================================
   MARK ONE READ
========================================= */

async function markNotificationRead(id){

    const formData =
        new FormData();


    formData.append(
        "action",
        "mark_read"
    );


    formData.append(
        "notification_id",
        id
    );


    try{

        await fetch(
            NOTIFICATION_API,
            {
                method:"POST",
                body:formData,
                credentials:"same-origin"
            }
        );


        loadNotifications();


    }catch(error){

        console.error(
            "Unable to mark notification:",
            error
        );

    }

}


/* =========================================
   MARK ALL READ
========================================= */

document
.getElementById(
    "markAllNotifications"
)
.addEventListener(
    "click",
    async function(){

        const formData =
            new FormData();


        formData.append(
            "action",
            "mark_all_read"
        );


        try{

            await fetch(
                NOTIFICATION_API,
                {
                    method:"POST",
                    body:formData,
                    credentials:"same-origin"
                }
            );


            loadNotifications();


        }catch(error){

            console.error(
                "Unable to mark all:",
                error
            );

        }

    }
);


/* =========================================
   NEW NOTIFICATION POPUP
========================================= */

function showNotificationToast(
    notification
){

    const toast =
        document.getElementById(
            "notificationToast"
        );


    const sender =
        notification.sender || {};


    document.getElementById(
        "toastPhoto"
    ).src =
        sender.photo ||
        "../../admin/uploads/students/default.png";


    document.getElementById(
        "toastSender"
    ).textContent =
        (sender.name || "System") +
        " • " +
        (sender.type || "System");


    document.getElementById(
        "toastTitle"
    ).textContent =
        notification.title ||
        "New Notification";


    document.getElementById(
        "toastMessage"
    ).textContent =
        notification.message || "";


    toast.style.display =
        "block";


    clearTimeout(
        notificationTimer
    );


    notificationTimer =
        setTimeout(
            function(){

                toast.style.display =
                    "none";

            },
            6000
        );

}


/* =========================================
   SOUND
========================================= */

function playNotificationSound(){

    try{

        const audioContext =
            new (
                window.AudioContext ||
                window.webkitAudioContext
            )();


        const oscillator =
            audioContext.createOscillator();


        const gain =
            audioContext.createGain();


        oscillator.type =
            "sine";


        oscillator.frequency.setValueAtTime(
            880,
            audioContext.currentTime
        );


        gain.gain.setValueAtTime(
            0.001,
            audioContext.currentTime
        );


        gain.gain.exponentialRampToValueAtTime(
            0.15,
            audioContext.currentTime + 0.02
        );


        gain.gain.exponentialRampToValueAtTime(
            0.001,
            audioContext.currentTime + 0.35
        );


        oscillator.connect(gain);

        gain.connect(
            audioContext.destination
        );


        oscillator.start();


        oscillator.stop(
            audioContext.currentTime + 0.35
        );

    }catch(error){

        console.log(
            "Notification sound unavailable"
        );

    }

}


/* =========================================
   DRAGGING
========================================= */

(function(){

    const widget =
        document.getElementById(
            "notificationWidget"
        );


    const header =
        document.getElementById(
            "notificationHeader"
        );


    let dragging = false;

    let offsetX = 0;

    let offsetY = 0;


    header.addEventListener(
        "mousedown",
        startDrag
    );


    header.addEventListener(
        "touchstart",
        startDrag,
        {passive:false}
    );


    function startDrag(e){

        dragging = true;


        const rect =
            widget.getBoundingClientRect();


        if(
            e.type ===
            "touchstart"
        ){

            const touch =
                e.touches[0];


            offsetX =
                touch.clientX -
                rect.left;


            offsetY =
                touch.clientY -
                rect.top;

        }else{

            offsetX =
                e.clientX -
                rect.left;


            offsetY =
                e.clientY -
                rect.top;

        }


        document.addEventListener(
            "mousemove",
            drag
        );


        document.addEventListener(
            "mouseup",
            stopDrag
        );


        document.addEventListener(
            "touchmove",
            drag,
            {passive:false}
        );


        document.addEventListener(
            "touchend",
            stopDrag
        );

    }


    function drag(e){

        if(!dragging){

            return;

        }


        e.preventDefault();


        let clientX;

        let clientY;


        if(
            e.type ===
            "touchmove"
        ){

            const touch =
                e.touches[0];


            clientX =
                touch.clientX;


            clientY =
                touch.clientY;

        }else{

            clientX =
                e.clientX;


            clientY =
                e.clientY;

        }


        let left =
            clientX - offsetX;


        let top =
            clientY - offsetY;


        const maxLeft =
            window.innerWidth -
            widget.offsetWidth -
            5;


        const maxTop =
            window.innerHeight -
            widget.offsetHeight -
            5;


        left =
            Math.max(
                5,
                Math.min(
                    left,
                    maxLeft
                )
            );


        top =
            Math.max(
                5,
                Math.min(
                    top,
                    maxTop
                )
            );


        widget.style.left =
            left + "px";


        widget.style.top =
            top + "px";


        widget.style.right =
            "auto";


        widget.style.bottom =
            "auto";

    }


    function stopDrag(){

        dragging = false;


        document.removeEventListener(
            "mousemove",
            drag
        );


        document.removeEventListener(
            "mouseup",
            stopDrag
        );


        document.removeEventListener(
            "touchmove",
            drag
        );


        document.removeEventListener(
            "touchend",
            stopDrag
        );

    }

})();


/* =========================================
   CLOSE TOAST
========================================= */

document
.getElementById(
    "notificationToast"
)
.addEventListener(
    "click",
    function(){

        this.style.display =
            "none";

    }
);


/* =========================================
   INITIAL LOAD
========================================= */

loadNotifications();


/* =========================================
   REAL-TIME
========================================= */

setInterval(
    loadNotifications,
    3000
);

</script>