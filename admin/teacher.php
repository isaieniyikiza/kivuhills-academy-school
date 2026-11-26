<?php
session_start();

// Security check
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Fallback user display name if not set in session
$adminName = isset($_SESSION['admin_name']) ? htmlspecialchars($_SESSION['admin_name']) : 'Admin User';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Subjects - KIVUHILLS ACADEMY</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            dark: '#0f172a',    
                            medium: '#1e293b',  
                            primary: '#0284c7', 
                            light: '#f8fafc',   
                            border: '#e2e8f0',  
                            accent: '#10b981'   
                        }
                    }
                }
            }
        }
    </script>
    <style>
        ::-webkit-scrollbar {
            width: 6px;
        }
        ::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 3px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
        
        .delete-btn {
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        tr:hover .delete-btn {
            opacity: 1;
        }
        
        .subject-card {
            transition: all 0.3s ease;
        }
        .subject-card:hover {
            transform: translateY(-2px);
        }
        .subject-card:hover .delete-btn {
            opacity: 1;
        }

        .teacher-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            font-weight: 600;
            color: #475569;
        }

        .teacher-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }

        .teacher-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #f1f5f9;
            padding: 4px 10px 4px 4px;
            border-radius: 9999px;
            font-size: 12px;
            font-weight: 500;
            color: #1e293b;
            border: 1px solid #e2e8f0;
            transition: all 0.2s;
        }

        .teacher-pill:hover {
            background: #e2e8f0;
        }

        .teacher-pill .remove-btn {
            cursor: pointer;
            color: #ef4444;
            margin-left: 2px;
            font-size: 10px;
        }

        .teacher-pill .remove-btn:hover {
            color: #dc2626;
        }

        .assign-btn {
            opacity: 0.7;
            transition: all 0.2s;
        }

        .subject-card:hover .assign-btn {
            opacity: 1;
        }

        .teacher-list-item {
            transition: all 0.2s;
            cursor: pointer;
        }

        .teacher-list-item:hover {
            background: #f1f5f9;
        }

        .teacher-list-item.selected {
            background: #dbeafe;
            border-color: #3b82f6;
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 font-sans antialiased min-h-screen flex flex-col">

    <div id="toastNotification" class="hidden fixed top-5 right-5 z-50 px-4 py-3 rounded-lg shadow-lg text-white text-sm flex items-center gap-2 transition-all"></div>

    <header class="bg-white border-b border-slate-200 px-4 sm:px-6 py-3.5 flex justify-between items-center shadow-sm sticky top-0 z-40">
        <div class="flex items-center gap-3">
            <button onclick="toggleMobileMenu()" class="lg:hidden text-slate-700 hover:text-sky-600 text-xl p-1.5 focus:outline-none">
                <i class="fa-solid fa-bars"></i>
            </button>

            <div class="bg-sky-100 text-sky-600 p-2.5 rounded-xl hidden sm:flex items-center justify-center">
                <i class="fa-solid fa-graduation-cap text-xl"></i>
            </div>
            <div>
                <h1 class="text-base sm:text-lg font-bold text-slate-900 tracking-tight leading-tight">
                    KIVUHILLS ACADEMY
                </h1>
                <p class="text-[11px] text-slate-500 hidden sm:block">Subject Management Portal</p>
            </div>
        </div>

        <div class="flex items-center gap-3 sm:gap-5">
            <div class="flex items-center gap-2 border-r border-slate-200 pr-3 sm:pr-5 text-xs sm:text-sm font-medium text-slate-600">
                <i class="fa-solid fa-circle-user text-slate-400 text-lg sm:text-xl"></i>
                <span class="hidden sm:inline">Welcome, <strong class="text-slate-900"><?php echo $adminName; ?></strong></span>
            </div>
            <a href="logout.php" class="bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold px-3 py-2 sm:px-4 sm:py-2 rounded-lg transition-colors flex items-center gap-2 shadow-sm">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span class="hidden sm:inline">Logout</span>
            </a>
        </div>
    </header>

    <div id="mobileBackdrop" onclick="toggleMobileMenu()" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-40 lg:hidden"></div>

    <div class="flex flex-1 p-4 sm:p-6 gap-6 relative">

        <aside id="sidebarNav" class="fixed lg:static top-0 left-0 h-full lg:h-auto w-64 bg-slate-900 text-white rounded-r-xl lg:rounded-xl flex flex-col justify-between p-5 shadow-xl lg:shadow-sm shrink-0 z-50 transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out">
            <div class="space-y-6">
                <div class="flex items-center justify-between pb-5 border-b border-slate-800">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-sky-600 text-white rounded-lg flex items-center justify-center font-bold text-sm shadow-inner">
                            NGT
                        </div>
                        <div>
                            <h2 class="text-sm font-semibold text-white">NextGen Tech</h2>
                            <span class="text-[11px] text-slate-400 block -mt-0.5">Admin Portal</span>
                        </div>
                    </div>
                    <button onclick="toggleMobileMenu()" class="lg:hidden text-slate-400 hover:text-white text-lg">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <nav class="space-y-1">
                    <a href="dashboard.php" class="flex items-center gap-3 px-3.5 py-2.5 text-slate-400 hover:bg-slate-800 hover:text-white rounded-lg text-sm font-medium transition">
                        <i class="fa-solid fa-gauge-high w-4"></i> Overview
                    </a>
                    
                    <a href="dashboard.php#categories" class="flex items-center gap-3 px-3.5 py-2.5 text-slate-400 hover:bg-slate-800 hover:text-white rounded-lg text-sm font-medium transition">
                        <i class="fa-solid fa-folder-plus w-4"></i> Class Categories
                    </a>

                    <a href="add_class.php" class="flex items-center gap-3 px-3.5 py-2.5 text-slate-400 hover:bg-slate-800 hover:text-white rounded-lg text-sm font-medium transition">
                        <i class="fa-solid fa-school w-4"></i> Add class
                    </a>
                    <a href="add_student.php" class="flex items-center gap-3 px-3.5 py-2.5 text-slate-400 hover:bg-slate-800 hover:text-white rounded-lg text-sm font-medium transition">
                        <i class="fa-solid fa-book-open w-4"></i> Students Management
                    </a>
                    <a href="discipline.php" class="flex items-center gap-3 px-3.5 py-2.5 text-slate-400 hover:bg-slate-800 hover:text-white rounded-lg text-sm font-medium transition">
    <i class="fa-solid fa-scale-balanced w-4"></i> Discipline System
</a>
                    <a href="admin_teachers.php" class="flex items-center gap-3 px-3.5 py-2.5 text-slate-400 hover:bg-slate-800 hover:text-white rounded-lg text-sm font-medium transition">
                        <i class="fa-solid fa-file-pen w-4"></i> Teacher Management
                    </a>
                    <a href="add_subject.php" class="flex items-center gap-3 px-3.5 py-2.5 text-slate-400 hover:bg-slate-800 hover:text-white rounded-lg text-sm font-medium transition bg-slate-800 text-white">
                        <i class="fa-solid fa-calendar-days w-4"></i>Subject Management
                    </a>
                         
                        <!-- <a href="accountants.php" class="sidebar-link active">
                        <i class="fa-solid fa-users"></i> Accountants
                    </a> -->
                    <a href="add_accountant.php" class="sidebar-link group flex items-center gap-3 px-3.5 py-2.5 <?php echo (basename($_SERVER['PHP_SELF']) == 'add_accountant.php' || basename($_SERVER['PHP_SELF']) == 'accountants.php') ? 'bg-sky-600 text-white shadow-lg shadow-sky-600/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?> rounded-lg text-sm font-medium transition-all duration-200">
    <i class="fa-solid fa-calculator w-4 <?php echo (basename($_SERVER['PHP_SELF']) == 'add_accountant.php' || basename($_SERVER['PHP_SELF']) == 'accountants.php') ? 'text-white' : 'text-slate-400 group-hover:text-white'; ?>"></i>
    Accountants
    <?php if (basename($_SERVER['PHP_SELF']) == 'add_accountant.php' || basename($_SERVER['PHP_SELF']) == 'accountants.php'): ?>
    <span class="ml-auto w-1.5 h-1.5 bg-white rounded-full animate-pulse"></span>
    <?php endif; ?>
</a>
                    <a href="/nyacyina/admin/assing_teacher_class.php" class="flex items-center gap-3 px-3.5 py-2.5 text-slate-400 hover:bg-slate-800 hover:text-white rounded-lg text-sm font-medium transition">
    <i class="fa-solid fa-people-arrows w-4"></i> Assign Class to Teacher
</a>
   <a href="/nyacyina/admin/term_admin.php">
    <button id="navAcademicBtn" class="w-full text-left flex items-center gap-3 px-3.5 py-2.5 text-slate-400 hover:bg-slate-800 hover:text-white rounded-lg text-sm font-medium transition">
                        <i class="fa-solid fa-calendar-check w-4"></i> Academic Year
                    </button>
                    </a>
                    <a href="parent_control.php" class="flex items-center gap-3 px-3.5 py-2.5 bg-slate-800 text-white rounded-lg text-sm font-medium transition">
                        <i class="fa-solid fa-people-roof w-4"></i> Parent Management
                    </a>

                    
                    <a href="/nyacyina/teacher/admin.attendance.php">
    <button id="navAcademicBtn" class="w-full text-left flex items-center gap-3 px-3.5 py-2.5 text-slate-400 hover:bg-slate-800 hover:text-white rounded-lg text-sm font-medium transition">
                        <i class="fa-solid fa-calendar-check w-4"></i>Attendace
                    </button>
                    </a>
               <a href="teacher_permissions.php">
    <button class="w-full text-left flex items-center gap-3 px-3.5 py-2.5 text-slate-400 hover:bg-slate-800 hover:text-white rounded-lg text-sm font-medium transition">
        <i class="fa-solid fa-flask w-4"></i> Teacher Permissions
    </button>
</a>

<a href="/nyacyina/teacher/admin_full_report.php">
    <button class="w-full text-left flex items-center gap-3 px-3.5 py-2.5 text-slate-400 hover:bg-slate-800 hover:text-white rounded-lg text-sm font-medium transition">
        <i class="fa-solid fa-book-open w-4"></i> Report Cards
    </button>
</a>
                </nav>
            </div>

            <div class="pt-4 border-t border-slate-800 text-center">
                <span class="text-[11px] text-slate-500">v2.4 System Dashboard</span>
            </div>
        </aside>

        <main class="flex-1 flex flex-col gap-6 overflow-hidden w-full">

            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-4 sm:p-6 flex flex-col flex-1">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center pb-5 border-b border-slate-200 gap-4">
                    <div>
                        <h2 class="text-base sm:text-lg font-bold text-slate-900">Subject Directory</h2>
                        <p class="text-xs text-slate-500">Manage all subjects offered at KIVUHILLS ACADEMY</p>
                    </div>
                    <div class="flex items-center gap-2 w-full sm:w-auto justify-between sm:justify-end">
                        <div class="bg-slate-100 p-1 rounded-lg border border-slate-200 flex items-center gap-1">
                            <button id="btnGridView" onclick="switchView('grid')" class="px-3 py-1.5 rounded-md text-xs font-semibold flex items-center gap-1.5 transition-colors bg-white text-slate-800 shadow-sm">
                                <i class="fa-solid fa-border-all"></i>
                                <span class="hidden sm:inline">Grid</span>
                            </button>
                            <button id="btnListView" onclick="switchView('list')" class="px-3 py-1.5 rounded-md text-xs font-semibold flex items-center gap-1.5 transition-colors text-slate-500 hover:text-slate-800">
                                <i class="fa-solid fa-list"></i>
                                <span class="hidden sm:inline">List</span>
                            </button>
                        </div>

                        <button onclick="openSubjectModal()" class="bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold px-3 py-2.5 sm:px-4 sm:py-2.5 rounded-lg transition-colors flex items-center gap-1.5 sm:gap-2 shadow-sm shrink-0">
                            <i class="fa-solid fa-plus"></i>
                            <span>Add Subject</span>
                        </button>
                    </div>
                </div>

                <!-- Grid View -->
                <div id="gridViewContainer" class="mt-4 sm:mt-6 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-4">
                    <div class="col-span-full py-8 text-center text-slate-400">Loading subjects...</div>
                </div>

                <!-- List View -->
                <div id="listViewContainer" class="hidden mt-4 sm:mt-6 overflow-x-auto border border-slate-200 rounded-lg">
                    <table class="w-full text-left text-sm min-w-[800px]">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 text-xs font-semibold uppercase tracking-wider">
                            <tr>
                                <th class="px-4 py-3">#ID</th>
                                <th class="px-4 py-3">Subject Name</th>
                                <th class="px-4 py-3">Subject Code</th>
                                <th class="px-4 py-3">Description</th>
                                <th class="px-4 py-3">Assigned Teachers</th>
                                <th class="px-4 py-3">Created</th>
                                <th class="px-4 py-3 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="subjectsTableBody" class="divide-y divide-slate-200 text-slate-700">
                            <tr>
                                <td colspan="7" class="px-4 py-6 text-center text-slate-400">Loading subjects...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>

    <!-- Add Subject Modal -->
    <div id="subjectModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-md overflow-hidden border border-slate-200">
            <div class="flex justify-between items-center px-5 sm:px-6 py-4 border-b border-slate-100 bg-slate-50">
                <h3 class="text-base font-bold text-slate-800">Add New Subject</h3>
                <button onclick="closeSubjectModal()" class="text-slate-400 hover:text-slate-600 text-lg">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="addSubjectForm" class="p-5 sm:p-6 space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Subject Name *</label>
                    <input type="text" id="subject_name" name="subject_name" required placeholder="e.g. Mathematics, English" class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-lg px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:border-sky-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Subject Code</label>
                    <input type="text" id="subject_code" name="subject_code" placeholder="e.g. MATH101, ENG101" class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-lg px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:border-sky-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Description</label>
                    <textarea id="description" name="description" rows="3" placeholder="Brief description of the subject" class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-lg px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:border-sky-500"></textarea>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                    <button type="button" onclick="closeSubjectModal()" class="bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold px-4 py-2.5 rounded-lg transition-colors">
                        Cancel
                    </button>
                    <button type="submit" class="bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold px-5 py-2.5 rounded-lg transition-colors flex items-center gap-1.5 shadow-sm">
                        <i class="fa-solid fa-check"></i> Save Subject
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Teacher Assignment Modal -->
    <div id="teacherAssignmentModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-2xl overflow-hidden border border-slate-200 max-h-[90vh] flex flex-col">
            <div class="flex justify-between items-center px-5 sm:px-6 py-4 border-b border-slate-100 bg-slate-50 shrink-0">
                <div>
                    <h3 class="text-base font-bold text-slate-800">Assign Teachers to Subject</h3>
                    <p class="text-xs text-slate-500" id="assignmentSubjectName">Loading...</p>
                </div>
                <button onclick="closeTeacherAssignmentModal()" class="text-slate-400 hover:text-slate-600 text-lg">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto p-5 sm:p-6">
                <!-- Current Assigned Teachers -->
                <div class="mb-6">
                    <h4 class="text-sm font-semibold text-slate-700 mb-3">Currently Assigned Teachers</h4>
                    <div id="assignedTeachersList" class="flex flex-wrap gap-2 min-h-[40px]">
                        <span class="text-sm text-slate-400">No teachers assigned yet</span>
                    </div>
                </div>

                <!-- Available Teachers -->
                <div>
                    <h4 class="text-sm font-semibold text-slate-700 mb-3">Available Teachers</h4>
                    <div class="border border-slate-200 rounded-lg overflow-hidden">
                        <div class="bg-slate-50 px-4 py-2 border-b border-slate-200">
                            <input type="text" id="teacherSearchInput" placeholder="Search teachers..." class="w-full bg-white border border-slate-200 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:border-sky-500">
                        </div>
                        <div id="teachersListContainer" class="max-h-60 overflow-y-auto divide-y divide-slate-100">
                            <div class="px-4 py-6 text-center text-slate-400 text-sm">Loading teachers...</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 px-5 sm:px-6 py-4 border-t border-slate-100 bg-slate-50 shrink-0">
                <button onclick="closeTeacherAssignmentModal()" class="bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold px-4 py-2.5 rounded-lg transition-colors">
                    Close
                </button>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-md overflow-hidden border border-slate-200">
            <div class="flex justify-between items-center px-5 sm:px-6 py-4 border-b border-slate-100 bg-red-50">
                <h3 class="text-base font-bold text-red-600">Delete Subject</h3>
                <button onclick="closeDeleteModal()" class="text-slate-400 hover:text-slate-600 text-lg">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="p-5 sm:p-6">
                <div class="flex items-center gap-4 mb-4">
                    <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center">
                        <i class="fa-solid fa-triangle-exclamation text-red-600 text-2xl"></i>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-slate-800">Are you sure you want to delete this subject?</p>
                        <p class="text-xs text-slate-500 mt-1">This action cannot be undone. All subject data will be permanently removed.</p>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                    <button onclick="closeDeleteModal()" class="bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold px-4 py-2.5 rounded-lg transition-colors">
                        Cancel
                    </button>
                    <button id="confirmDeleteBtn" class="bg-red-600 hover:bg-red-500 text-white text-xs font-semibold px-5 py-2.5 rounded-lg transition-colors flex items-center gap-1.5 shadow-sm">
                        <i class="fa-solid fa-trash-can"></i> Delete Subject
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        let currentDeleteSubjectId = null;
        let currentAssignmentSubjectId = null;
        let currentAssignmentSubjectName = '';

        // Mobile Sidebar Toggle
        function toggleMobileMenu() {
            const sidebar = document.getElementById('sidebarNav');
            const backdrop = document.getElementById('mobileBackdrop');

            if (sidebar.classList.contains('-translate-x-full')) {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
            }
        }

        // Layout Switcher: Grid vs List
        function switchView(view) {
            const listContainer = document.getElementById('listViewContainer');
            const gridContainer = document.getElementById('gridViewContainer');
            const btnList = document.getElementById('btnListView');
            const btnGrid = document.getElementById('btnGridView');

            if (view === 'grid') {
                listContainer.classList.add('hidden');
                gridContainer.classList.remove('hidden');
                btnGrid.className = "px-3 py-1.5 rounded-md text-xs font-semibold flex items-center gap-1.5 transition-colors bg-white text-slate-800 shadow-sm";
                btnList.className = "px-3 py-1.5 rounded-md text-xs font-semibold flex items-center gap-1.5 transition-colors text-slate-500 hover:text-slate-800";
            } else {
                gridContainer.classList.add('hidden');
                listContainer.classList.remove('hidden');
                btnList.className = "px-3 py-1.5 rounded-md text-xs font-semibold flex items-center gap-1.5 transition-colors bg-white text-slate-800 shadow-sm";
                btnGrid.className = "px-3 py-1.5 rounded-md text-xs font-semibold flex items-center gap-1.5 transition-colors text-slate-500 hover:text-slate-800";
            }
        }

        // Subject Modal Controls
        function openSubjectModal() {
            document.getElementById('subjectModal').classList.remove('hidden');
        }

        function closeSubjectModal() {
            document.getElementById('subjectModal').classList.add('hidden');
            document.getElementById('addSubjectForm').reset();
        }

        // Delete Modal Controls
        function openDeleteModal(subjectId, subjectName) {
            currentDeleteSubjectId = subjectId;
            document.getElementById('deleteModal').classList.remove('hidden');
            document.getElementById('confirmDeleteBtn').innerHTML = `<i class="fa-solid fa-trash-can"></i> Delete ${subjectName}`;
        }

        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.add('hidden');
            currentDeleteSubjectId = null;
        }

        // Teacher Assignment Modal Controls
        function openTeacherAssignmentModal(subjectId, subjectName) {
            currentAssignmentSubjectId = subjectId;
            currentAssignmentSubjectName = subjectName;
            document.getElementById('assignmentSubjectName').textContent = `Subject: ${subjectName}`;
            document.getElementById('teacherAssignmentModal').classList.remove('hidden');
            
            // Load assigned teachers and available teachers
            loadAssignedTeachers(subjectId);
            loadAvailableTeachers(subjectId);
        }

        function closeTeacherAssignmentModal() {
            document.getElementById('teacherAssignmentModal').classList.add('hidden');
            currentAssignmentSubjectId = null;
            currentAssignmentSubjectName = '';
            document.getElementById('teacherSearchInput').value = '';
        }

        // Load Assigned Teachers
        async function loadAssignedTeachers(subjectId) {
            const container = document.getElementById('assignedTeachersList');
            container.innerHTML = '<span class="text-sm text-slate-400">Loading...</span>';

            try {
                const response = await fetch(`api/get_assigned_teachers_api.php?subject_id=${subjectId}`);
                const result = await response.json();

                if (result.success && result.data.length > 0) {
                    container.innerHTML = '';
                    result.data.forEach(teacher => {
                        const pill = document.createElement('span');
                        pill.className = 'teacher-pill';
                        const initial = teacher.full_name.charAt(0).toUpperCase();
                        const profileImg = teacher.profile_image ? 
                            `<img src="${teacher.profile_image}" alt="${teacher.full_name}">` : 
                            initial;
                        pill.innerHTML = `
                            <span class="teacher-avatar">${profileImg}</span>
                            ${teacher.full_name}
                            <span class="remove-btn" onclick="removeTeacherFromSubject(${teacher.teacher_id}, '${teacher.full_name}')">
                                <i class="fa-solid fa-xmark"></i>
                            </span>
                        `;
                        container.appendChild(pill);
                    });
                } else {
                    container.innerHTML = '<span class="text-sm text-slate-400">No teachers assigned yet</span>';
                }
            } catch (err) {
                container.innerHTML = '<span class="text-sm text-red-500">Failed to load assigned teachers</span>';
            }
        }

        // Load Available Teachers
        async function loadAvailableTeachers(subjectId) {
            const container = document.getElementById('teachersListContainer');
            container.innerHTML = '<div class="px-4 py-6 text-center text-slate-400 text-sm">Loading teachers...</div>';

            try {
                const response = await fetch(`api/get_teachers_for_assignment.php?subject_id=${subjectId}`);
                const result = await response.json();

                if (result.success && result.data.length > 0) {
                    container.innerHTML = '';
                    result.data.forEach(teacher => {
                        const item = document.createElement('div');
                        item.className = `teacher-list-item px-4 py-3 flex items-center justify-between ${teacher.is_assigned ? 'opacity-50' : ''}`;
                        const initial = teacher.full_name.charAt(0).toUpperCase();
                        const profileImg = teacher.profile_image ? 
                            `<img src="${teacher.profile_image}" alt="${teacher.full_name}" class="w-8 h-8 rounded-full object-cover">` : 
                            `<div class="w-8 h-8 rounded-full bg-slate-200 flex items-center justify-center text-slate-600 font-semibold text-sm">${initial}</div>`;
                        
                        let actionHtml = '';
                        if (teacher.is_assigned) {
                            actionHtml = `<span class="text-xs text-emerald-600 font-medium"><i class="fa-solid fa-check-circle"></i> Assigned</span>`;
                        } else {
                            actionHtml = `<button onclick="assignTeacherToSubject(${teacher.id}, '${teacher.full_name}')" class="bg-sky-600 hover:bg-sky-500 text-white text-xs px-3 py-1.5 rounded-lg transition-colors">
                                <i class="fa-solid fa-user-plus"></i> Assign
                            </button>`;
                        }

                        item.innerHTML = `
                            <div class="flex items-center gap-3">
                                ${profileImg}
                                <div>
                                    <p class="text-sm font-medium text-slate-800">${teacher.full_name}</p>
                                    <p class="text-xs text-slate-500">${teacher.username || 'No username'}</p>
                                </div>
                            </div>
                            ${actionHtml}
                        `;
                        container.appendChild(item);
                    });
                } else {
                    container.innerHTML = '<div class="px-4 py-6 text-center text-slate-400 text-sm">No teachers available</div>';
                }
            } catch (err) {
                container.innerHTML = '<div class="px-4 py-6 text-center text-red-500 text-sm">Failed to load teachers</div>';
            }
        }

        // Assign Teacher to Subject
        async function assignTeacherToSubject(teacherId, teacherName) {
            if (!currentAssignmentSubjectId) return;

            try {
                const response = await fetch('api/assign_teacher_api.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        subject_id: currentAssignmentSubjectId,
                        teacher_id: teacherId,
                        action: 'assign'
                    })
                });

                const result = await response.json();

                if (result.success) {
                    showToast(`${teacherName} assigned successfully!`, 'bg-emerald-600');
                    // Refresh both lists
                    await loadAssignedTeachers(currentAssignmentSubjectId);
                    await loadAvailableTeachers(currentAssignmentSubjectId);
                    await loadSubjects(); // Refresh main view
                } else {
                    showToast(result.message || 'Failed to assign teacher', 'bg-rose-600');
                }
            } catch (err) {
                showToast('Server error. Please try again.', 'bg-rose-600');
            }
        }

        // Remove Teacher from Subject
        async function removeTeacherFromSubject(teacherId, teacherName) {
            if (!currentAssignmentSubjectId) return;

            if (!confirm(`Remove ${teacherName} from this subject?`)) return;

            try {
                const response = await fetch('api/assign_teacher_api.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        subject_id: currentAssignmentSubjectId,
                        teacher_id: teacherId,
                        action: 'remove'
                    })
                });

                const result = await response.json();

                if (result.success) {
                    showToast(`${teacherName} removed successfully!`, 'bg-emerald-600');
                    // Refresh both lists
                    await loadAssignedTeachers(currentAssignmentSubjectId);
                    await loadAvailableTeachers(currentAssignmentSubjectId);
                    await loadSubjects(); // Refresh main view
                } else {
                    showToast(result.message || 'Failed to remove teacher', 'bg-rose-600');
                }
            } catch (err) {
                showToast('Server error. Please try again.', 'bg-rose-600');
            }
        }

        // Search Teachers
        document.getElementById('teacherSearchInput').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const items = document.querySelectorAll('#teachersListContainer .teacher-list-item');
            items.forEach(item => {
                const name = item.querySelector('.text-sm.font-medium')?.textContent?.toLowerCase() || '';
                const username = item.querySelector('.text-xs.text-slate-500')?.textContent?.toLowerCase() || '';
                if (name.includes(searchTerm) || username.includes(searchTerm)) {
                    item.style.display = 'flex';
                } else {
                    item.style.display = 'none';
                }
            });
        });

        // Load Subjects
        async function loadSubjects() {
            const tableBody = document.getElementById('subjectsTableBody');
            const gridContainer = document.getElementById('gridViewContainer');

            try {
                const response = await fetch('api/get_subjects_api.php');
                const result = await response.json();

                if (result.success && result.data.length > 0) {
                    tableBody.innerHTML = '';
                    gridContainer.innerHTML = '';

                    for (const subject of result.data) {
                        // Fetch assigned teachers for this subject
                        const teacherResponse = await fetch(`api/get_assigned_teachers_api.php?subject_id=${subject.id}`);
                        const teacherResult = await teacherResponse.json();
                        const assignedTeachers = teacherResult.success ? teacherResult.data : [];

                        // Create teacher pills HTML
                        let teacherPillsHtml = '';
                        if (assignedTeachers.length > 0) {
                            const displayTeachers = assignedTeachers.slice(0, 3);
                            teacherPillsHtml = displayTeachers.map(t => {
                                const initial = t.full_name.charAt(0).toUpperCase();
                                const profileImg = t.profile_image ? 
                                    `<img src="${t.profile_image}" alt="${t.full_name}" class="w-5 h-5 rounded-full object-cover">` : 
                                    initial;
                                return `<span class="teacher-pill text-xs">
                                    <span class="teacher-avatar w-5 h-5 text-[10px]">${profileImg}</span>
                                    ${t.full_name}
                                </span>`;
                            }).join(' ');
                            if (assignedTeachers.length > 3) {
                                teacherPillsHtml += `<span class="text-xs text-slate-500 ml-1">+${assignedTeachers.length - 3} more</span>`;
                            }
                        } else {
                            teacherPillsHtml = `<span class="text-xs text-slate-400">No teachers</span>`;
                        }

                        // Table Row
                        const tableRow = `
                            <tr class="hover:bg-slate-50 transition group">
                                <td class="px-4 py-3 font-medium text-slate-500">#${subject.id}</td>
                                <td class="px-4 py-3 font-semibold text-slate-800">${subject.subject_name}</td>
                                <td class="px-4 py-3">
                                    <span class="bg-purple-50 text-purple-700 border border-purple-200 text-[11px] font-mono px-2.5 py-1 rounded-md">
                                        ${subject.subject_code || 'N/A'}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-sm text-slate-600">${subject.description || '—'}</td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-1 items-center">
                                        ${teacherPillsHtml}
                                        <button onclick="openTeacherAssignmentModal(${subject.id}, '${subject.subject_name}')" 
                                                class="text-sky-600 hover:text-sky-700 text-xs ml-1 p-1 rounded hover:bg-sky-50 transition assign-btn">
                                            <i class="fa-solid fa-user-plus"></i>
                                        </button>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-500">${subject.created_at || '—'}</td>
                                <td class="px-4 py-3 text-center">
                                    <button onclick="openDeleteModal(${subject.id}, '${subject.subject_name}')" 
                                            class="delete-btn text-rose-500 hover:text-rose-700 transition text-sm px-2 py-1 rounded hover:bg-rose-50">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </td>
                            </tr>
                        `;
                        tableBody.innerHTML += tableRow;

                        // Grid Card
                        let gridTeacherPillsHtml = '';
                        if (assignedTeachers.length > 0) {
                            const displayTeachers = assignedTeachers.slice(0, 2);
                            gridTeacherPillsHtml = displayTeachers.map(t => {
                                const initial = t.full_name.charAt(0).toUpperCase();
                                const profileImg = t.profile_image ? 
                                    `<img src="${t.profile_image}" alt="${t.full_name}" class="w-5 h-5 rounded-full object-cover">` : 
                                    initial;
                                return `<span class="teacher-pill text-xs">
                                    <span class="teacher-avatar w-5 h-5 text-[10px]">${profileImg}</span>
                                    ${t.full_name}
                                </span>`;
                            }).join(' ');
                            if (assignedTeachers.length > 2) {
                                gridTeacherPillsHtml += `<span class="text-xs text-slate-500">+${assignedTeachers.length - 2}</span>`;
                            }
                        } else {
                            gridTeacherPillsHtml = `<span class="text-xs text-slate-400">No teachers</span>`;
                        }

                        const gridCard = `
                            <div class="subject-card bg-slate-50 border border-slate-200 hover:border-purple-300 rounded-xl p-4 shadow-sm hover:shadow-md transition relative">
                                <div class="flex items-start justify-between">
                                    <div class="flex-1">
                                        <div class="flex items-center gap-2 mb-1">
                                            <span class="text-xs font-bold text-slate-400">#${subject.id}</span>
                                            <span class="bg-purple-100 text-purple-700 text-[10px] font-mono px-2 py-0.5 rounded-full">
                                                ${subject.subject_code || 'N/A'}
                                            </span>
                                        </div>
                                        <h3 class="text-base font-bold text-slate-800">${subject.subject_name}</h3>
                                        ${subject.description ? `<p class="text-xs text-slate-500 mt-1 line-clamp-2">${subject.description}</p>` : ''}
                                    </div>
                                    <button onclick="openDeleteModal(${subject.id}, '${subject.subject_name}')" 
                                            class="delete-btn text-rose-500 hover:text-rose-700 transition text-sm p-1.5 rounded-lg hover:bg-rose-50">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </div>
                                <div class="pt-3 mt-3 border-t border-slate-200">
                                    <div class="flex items-center justify-between">
                                        <div class="flex flex-wrap gap-1 items-center">
                                            ${gridTeacherPillsHtml}
                                        </div>
                                        <button onclick="openTeacherAssignmentModal(${subject.id}, '${subject.subject_name}')" 
                                                class="text-sky-600 hover:text-sky-700 text-xs p-1.5 rounded-lg hover:bg-sky-50 transition assign-btn">
                                            <i class="fa-solid fa-user-plus"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="pt-2 mt-2 border-t border-slate-200 flex items-center justify-between text-xs text-slate-500">
                                    <span class="flex items-center gap-1"><i class="fa-regular fa-calendar"></i> ${subject.created_at || '—'}</span>
                                    <i class="fa-solid fa-book text-purple-400"></i>
                                </div>
                            </div>
                        `;
                        gridContainer.innerHTML += gridCard;
                    }
                } else {
                    const emptyState = `No subjects found. Click "Add Subject" to add one.`;
                    tableBody.innerHTML = `<tr><td colspan="7" class="px-4 py-6 text-center text-slate-400">${emptyState}</td></tr>`;
                    gridContainer.innerHTML = `<div class="col-span-full py-8 text-center text-slate-400">${emptyState}</div>`;
                }
            } catch (err) {
                tableBody.innerHTML = `<tr><td colspan="7" class="px-4 py-6 text-center text-rose-500">Failed to load subjects.</td></tr>`;
                gridContainer.innerHTML = `<div class="col-span-full py-8 text-center text-rose-500">Failed to load subjects.</div>`;
            }
        }

        // Delete Subject
        async function deleteSubject(subjectId) {
            try {
                const response = await fetch('api/delete_subject_api.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ subject_id: subjectId })
                });

                const result = await response.json();

                if (result.success) {
                    showToast(result.message, 'bg-emerald-600');
                    closeDeleteModal();
                    loadSubjects();
                } else {
                    showToast(result.message || 'Error deleting subject.', 'bg-rose-600');
                }
            } catch (err) {
                showToast('Server error. Please try again.', 'bg-rose-600');
            }
        }

        // Confirm Delete Button Handler
        document.getElementById('confirmDeleteBtn').addEventListener('click', function() {
            if (currentDeleteSubjectId) {
                deleteSubject(currentDeleteSubjectId);
            }
        });

        // Handle Add Subject AJAX Submission
        document.getElementById('addSubjectForm').addEventListener('submit', async function(e) {
            e.preventDefault();

            const formData = new FormData(this);

            try {
                const response = await fetch('api/add_subject_api.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    showToast(result.message, 'bg-emerald-600');
                    closeSubjectModal();
                    loadSubjects();
                } else {
                    showToast(result.message || 'Error adding subject.', 'bg-rose-600');
                }
            } catch (err) {
                showToast('Server connection error. Please try again.', 'bg-rose-600');
            }
        });

        // Toast Helper
        function showToast(message, bgColor) {
            const toast = document.getElementById('toastNotification');
            toast.className = `fixed top-5 right-5 z-50 px-4 py-3 rounded-lg shadow-lg text-white text-sm flex items-center gap-2 transition-all ${bgColor}`;
            toast.innerHTML = `<i class="fa-solid fa-circle-info"></i> ${message}`;
            toast.classList.remove('hidden');

            setTimeout(() => {
                toast.classList.add('hidden');
            }, 3500);
        }

        // Initialize Page
        document.addEventListener('DOMContentLoaded', () => {
            switchView('grid');
            loadSubjects();
        });
    </script>
</body>
</html>
















































<!-- Floating Notification Widget Container -->
<div style="position: fixed; bottom: 25px; right: 25px; z-index: 99999; font-family: system-ui, -apple-system, sans-serif;">
    
    <!-- Animated Notification Toast Popup -->
    <div id="chatToast" 
         onclick="openChatAndResetBadge()"
         style="
            display: none;
            align-items: center;
            gap: 12px;
            position: absolute;
            bottom: 75px;
            right: 0;
            width: 280px;
            background: #ffffff;
            padding: 12px 14px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
            border: 1px solid #e5e7eb;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            animation: toastSlideUp 0.3s ease-out;
            z-index: 100000;
         ">
        <div style="width: 38px; height: 38px; border-radius: 50%; overflow: hidden; flex-shrink: 0; border: 1px solid #e5e7eb;">
            <img src="/nyacyina/logo.jpg" alt="Logo" style="width: 100%; height: 100%; object-fit: cover;">
        </div>
        <div style="flex: 1; overflow: hidden;">
            <div id="toastSender" style="font-weight: 700; font-size: 13px; color: #1f2937; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                Sender
            </div>
            <div id="toastMessage" style="font-size: 12px; color: #4b5563; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 2px;">
                Message preview...
            </div>
        </div>
    </div>

    <!-- Main Floating Trigger Button Wrapper -->
    <div style="position: relative; display: inline-block;">
        
        <!-- Dynamic Unread Counter Badge -->
        <span 
            id="unreadBadge"
            style="
                display: none;
                position: absolute;
                top: -6px;
                right: -6px;
                background: #ef4444;
                color: #ffffff;
                font-size: 12px;
                font-weight: 800;
                border-radius: 999px;
                padding: 0 6px;
                min-width: 22px;
                height: 22px;
                align-items: center;
                justify-content: center;
                border: 2px solid #ffffff;
                box-shadow: 0 3px 8px rgba(0,0,0,0.3);
                z-index: 100001;
                pointer-events: none;
            "
        >0</span>

        <button 
            id="openChatBtn" 
            onclick="openChatAndResetBadge()"
            style="
                position: relative;
                background: linear-gradient(135deg, #0095f6, #0066cc);
                color: #ffffff;
                border: none;
                border-radius: 50%;
                width: 60px;
                height: 60px;
                box-shadow: 0 8px 20px rgba(0, 149, 246, 0.4);
                cursor: pointer;
                display: flex;
                align-items: center;
                justify-content: center;
                transition: transform 0.2s ease, box-shadow 0.2s ease;
                outline: none;
                z-index: 99999;
            "
            onmouseover="this.style.transform='scale(1.08)'"
            onmouseout="this.style.transform='scale(1)'"
        >
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2.2"
                stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z">
                </path>
            </svg>
        </button>
    </div>

</div>

<style>
@keyframes toastSlideUp {
    from {
        opacity: 0;
        transform: translateY(12px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
</style>

<script>
let notificationLastId = parseInt(localStorage.getItem('chat_notification_last_id') || '0');
let toastTimer = null;

// Request Desktop Notification Permission
if ("Notification" in window && Notification.permission !== "granted" && Notification.permission !== "denied") {
    Notification.requestPermission();
}

function openChatAndResetBadge() {
    // Hide and reset unread counter UI
    const badge = document.getElementById('unreadBadge');
    if (badge) {
        badge.innerText = '0';
        badge.style.display = 'none';
    }

    // Redirect to chat page
    window.location.href = '/nyacyina/admin/ajax_chat.php';
}

function checkChatNotifications() {
    fetch('/nyacyina/admin/ajax_chat.php?action=fetch_messages')
        .then(response => response.json())
        .then(data => {
            if (data.status !== 'success' || !Array.isArray(data.data)) return;

            let latestId = notificationLastId;
            let unreadCount = 0;
            let latestNewMsg = null;

            data.data.forEach(msg => {
                const msgId = parseInt(msg.id);
                const isMyMessage = Number(msg.sender_id) === Number(data.current_user_id) && msg.sender_role === data.current_role;

                if (msgId > notificationLastId && !isMyMessage) {
                    unreadCount++;
                    latestNewMsg = msg;
                }

                if (msgId > latestId) {
                    latestId = msgId;
                }
            });

            // Update Badge UI
            const badge = document.getElementById('unreadBadge');
            if (badge) {
                if (unreadCount > 0) {
                    badge.innerText = unreadCount > 99 ? '99+' : unreadCount;
                    badge.style.display = 'flex';
                }
            }

            // Trigger Notifications if new message arrives
            if (latestNewMsg) {
                showToastNotification(latestNewMsg);
                triggerBrowserNotification(latestNewMsg);
            }

            // Save state
            if (latestId > notificationLastId) {
                notificationLastId = latestId;
                localStorage.setItem('chat_notification_last_id', latestId);
            }
        })
        .catch(error => {
            console.log('Notification fetch error:', error);
        });
}

function showToastNotification(msg) {
    const toast = document.getElementById('chatToast');
    const toastSender = document.getElementById('toastSender');
    const toastMessage = document.getElementById('toastMessage');

    if (!toast || !toastSender || !toastMessage) return;

    toastSender.innerText = msg.sender_name ? `${msg.sender_name} (${msg.sender_role})` : 'New Message';
    
    let contentPreview = msg.message;
    if (!contentPreview && msg.media_type) {
        contentPreview = `Sent a ${msg.media_type}`;
    }
    toastMessage.innerText = contentPreview || 'New notification received';

    toast.style.display = 'flex';

    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toast.style.display = 'none';
    }, 4000);
}

// Native Desktop Browser Notification Trigger with custom logo icon
function triggerBrowserNotification(msg) {
    if ("Notification" in window && Notification.permission === "granted") {
        const sender = msg.sender_name ? `${msg.sender_name} (${msg.sender_role})` : 'New Message';
        let bodyText = msg.message;
        if (!bodyText && msg.media_type) {
            bodyText = `Sent a ${msg.media_type}`;
        }

        const notification = new Notification(sender, {
            body: bodyText || 'You received a new message',
            icon: '/nyacyina/logo.jpg'
        });

        notification.onclick = function() {
            window.focus();
            openChatAndResetBadge();
        };
    }
}

// Initial execution and interval check
checkChatNotifications();
setInterval(checkChatNotifications, 5000);
</script>