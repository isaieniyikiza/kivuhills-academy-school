<?php
header('Location: /nyacyina/login.php');
exit;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Login - KIVUHILLS ACADEMY</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        @keyframes scaleUp {
            0% { transform: scale(0.85); opacity: 0; }
            100% { transform: scale(1); opacity: 1; }
        }
        .animate-scale-up {
            animation: scaleUp 0.35s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(16px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fade-up {
            animation: fadeUp 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
    </style>
    <link rel="stylesheet" href="teacher_page_height.css">
</head>
<body class="bg-slate-900 min-h-screen flex items-center justify-center p-4 font-sans antialiased">

    <div id="successModal" class="hidden fixed inset-0 bg-slate-950/80 backdrop-blur-md z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl shadow-2xl w-full max-w-sm p-8 text-center border border-slate-100 animate-scale-up">
            <div class="w-20 h-20 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center mx-auto mb-4 shadow-inner">
                <i class="fa-solid fa-circle-check text-4xl"></i>
            </div>
            <h2 class="text-2xl font-black text-slate-900">Login Successful!</h2>
            <p class="text-sm text-slate-600 mt-1" id="welcomeMessage">Welcome back to KIVUHILLS ACADEMY Portal</p>
            
            <div class="mt-8 flex items-center justify-center gap-3 text-xs font-bold text-sky-600 bg-sky-50 py-3 px-4 rounded-xl border border-sky-100">
                <i class="fa-solid fa-circle-notch fa-spin text-sm"></i>
                <span>Opening Teacher Dashboard...</span>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-md p-6 sm:p-10 border border-slate-100 animate-fade-up">
        
        <div class="text-center mb-8">
            <div class="w-16 h-16 bg-sky-100 text-sky-600 rounded-2xl flex items-center justify-center mx-auto mb-3 shadow-sm">
                <i class="fa-solid fa-chalkboard-user text-3xl"></i>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">KIVUHILLS ACADEMY</h1>
            <p class="text-xs font-semibold uppercase tracking-wider text-sky-600 mt-1">Teacher Portal Login</p>
        </div>

        <div id="errorAlert" class="hidden mb-5 p-3.5 bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium rounded-xl flex items-center gap-2.5 shadow-sm">
            <i class="fa-solid fa-triangle-exclamation text-sm shrink-0"></i>
            <span id="errorMessage"></span>
        </div>

        <form id="teacherLogin" class="space-y-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Username</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                        <i class="fa-solid fa-user text-sm"></i>
                    </span>
                    <input 
                        type="text" 
                        name="username" 
                        required 
                        placeholder="Enter your username" 
                        class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl pl-10 pr-3.5 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/40 focus:border-sky-500 focus:bg-white transition-all"
                    >
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Password</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                        <i class="fa-solid fa-lock text-sm"></i>
                    </span>
                    <input 
                        type="password" 
                        name="password" 
                        id="passwordInput"
                        required 
                        placeholder="Enter your password" 
                        class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl pl-10 pr-10 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/40 focus:border-sky-500 focus:bg-white transition-all"
                    >
                    <button 
                        type="button" 
                        onclick="togglePasswordVisibility()" 
                        class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-sky-600 transition-colors focus:outline-none"
                    >
                        <i class="fa-regular fa-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>

            <button 
                type="submit" 
                id="submitBtn" 
                class="w-full bg-sky-600 hover:bg-sky-500 text-white font-semibold py-3 rounded-xl text-sm transition-all shadow-lg shadow-sky-600/25 flex items-center justify-center gap-2 mt-2 cursor-pointer"
            >
                <i class="fa-solid fa-right-to-bracket" id="btnIcon"></i>
                <span id="btnText">Sign In</span>
            </button>
        </form>

        <div class="mt-8 text-center border-t border-slate-100 pt-5">
            <a href="login.php" class="text-xs text-slate-500 hover:text-sky-600 font-semibold transition-colors inline-flex items-center gap-1.5">
                <i class="fa-solid fa-user-shield"></i> Switch to Admin Login
            </a>
        </div>
    </div>

    <script>
        function togglePasswordVisibility() {
            const passwordInput = document.getElementById('passwordInput');
            const eyeIcon = document.getElementById('eyeIcon');
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                eyeIcon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        document.getElementById("teacherLogin").addEventListener("submit", function(e) {
            e.preventDefault();

            const errorAlert = document.getElementById("errorAlert");
            const errorMessage = document.getElementById("errorMessage");
            const successModal = document.getElementById("successModal");
            const welcomeMessage = document.getElementById("welcomeMessage");
            const submitBtn = document.getElementById("submitBtn");
            const btnIcon = document.getElementById("btnIcon");
            const btnText = document.getElementById("btnText");

            // Hide previous errors
            errorAlert.classList.add("hidden");

            // Show button loader state
            submitBtn.disabled = true;
            btnIcon.className = "fa-solid fa-circle-notch fa-spin";
            btnText.textContent = "Verifying...";

            let formData = new FormData(this);

            fetch("api/login_teacher.php", {
                method: "POST",
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                // Reset submit button state
                submitBtn.disabled = false;
                btnIcon.className = "fa-solid fa-right-to-bracket";
                btnText.textContent = "Sign In";

                if (data.success) {
                    // Update welcome text if teacher's name is provided
                    if (data.teacher_name) {
                        welcomeMessage.innerHTML = `Welcome back, <strong class="text-slate-900">${data.teacher_name}</strong>`;
                    }
                    
                    // Show success loading modal
                    successModal.classList.remove("hidden");

                    // Redirect to the target dashboard after 1.8 seconds
                    setTimeout(() => {
                        window.location.href = data.redirect || "yacyina/teacher/teacher_dashboard.php";
                    }, 1800);
                } else {
                    errorMessage.textContent = data.message || "Invalid username or password.";
                    errorAlert.classList.remove("hidden");
                }
            })
            .catch(err => {
                submitBtn.disabled = false;
                btnIcon.className = "fa-solid fa-right-to-bracket";
                btnText.textContent = "Sign In";

                errorMessage.textContent = "Server error. Please try again.";
                errorAlert.classList.remove("hidden");
            });
        });
    </script>
</body>
</html>