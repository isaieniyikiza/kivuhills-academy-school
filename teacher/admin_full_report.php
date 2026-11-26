<?php
session_start();

// ------------------------------------------------------------------
// Admin authentication guard
// ------------------------------------------------------------------

// Convenience logout: /admin_full_report.php?logout=1
if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: admin_login.php');
    exit;
}

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

require_once __DIR__ . '/../db.php';

// ------------------------------------------------------------------
// Helper functions
// ------------------------------------------------------------------

function marksBaseDir() {
    return __DIR__ . '/../admin/data/marks/';
}

function decisionsBaseDir() {
    return __DIR__ . '/../admin/data/decisions/';
}

function sanitizeForFile($str) {
    $str = preg_replace('/[^a-zA-Z0-9\-_]/', '_', trim((string)$str));
    $str = preg_replace('/_+/', '_', $str);
    return trim($str, '_');
}

function getStudentRegistrationColumn($pdo) {
    $stmt = $pdo->query('SHOW COLUMNS FROM students');
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $columnsByName = [];
    foreach ($columns as $column) {
        $columnsByName[strtolower($column)] = $column;
    }
    foreach (['student_code', 'registration_number', 'reg_number', 'reg_no', 'student_reg', 'regnumber'] as $candidate) {
        if (isset($columnsByName[$candidate])) {
            return $columnsByName[$candidate];
        }
    }
    return 'student_code';
}

function getClassName($pdo, $classId) {
    $stmt = $pdo->prepare('SELECT class_name FROM classes WHERE id = ? LIMIT 1');
    $stmt->execute([$classId]);
    $className = $stmt->fetchColumn();
    return $className ?: 'Class_' . (int) $classId;
}

function getSubjectName($pdo, $subjectId) {
    $stmt = $pdo->prepare('SELECT subject_name FROM subjects WHERE id = ? LIMIT 1');
    $stmt->execute([$subjectId]);
    $subjectName = $stmt->fetchColumn();
    return $subjectName ?: 'Subject_' . (int) $subjectId;
}

function getYearList($pdo) {
    $dataDir = __DIR__ . '/../admin/data';
    $activeTerm = '';
    $activeTermFile = $dataDir . '/active_term.txt';
    if (file_exists($activeTermFile)) {
        $activeTerm = trim((string) file_get_contents($activeTermFile));
    }

    $years = [];
    $yearsFile = $dataDir . '/academic_years.json';
    if (file_exists($yearsFile)) {
        $json = json_decode((string) file_get_contents($yearsFile), true);
        if (is_array($json)) {
            foreach ($json as $entry) {
                $year = trim((string) ($entry['year'] ?? ''));
                if ($year === '') {
                    continue;
                }
                $isActive = !empty($entry['active']) ? true : false;
                if (!$isActive && $activeTerm !== '') {
                    $activeYearFromTerm = '';
                    if (strpos($activeTerm, ' - ') !== false) {
                        $parts = explode(' - ', $activeTerm);
                        $activeYearFromTerm = trim((string) ($parts[0] ?? ''));
                    }
                    if ($activeYearFromTerm !== '' && $year === $activeYearFromTerm) {
                        $isActive = true;
                    }
                }
                $years[] = ['year' => $year, 'active' => $isActive];
            }
        }
    }

    if (!$years) {
        $stmt = $pdo->query('SELECT DISTINCT year FROM cat_marks WHERE year IS NOT NULL AND year != "" ORDER BY year DESC');
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $year) {
            $isActive = ($year === trim((string) basename($activeTerm)) || $year === trim((string) preg_replace('/\s+-\s+.*$/', '', $activeTerm)));
            $years[] = ['year' => $year, 'active' => $isActive];
        }
    }

    if (!$years) {
        $currentYear = (string) date('Y');
        $years[] = ['year' => $currentYear, 'active' => true];
    }

    $seen = [];
    $uniqueYears = [];
    foreach ($years as $entry) {
        $year = $entry['year'];
        if (!isset($seen[$year])) {
            $seen[$year] = true;
            $uniqueYears[] = $entry;
        }
    }

    usort($uniqueYears, function ($a, $b) {
        return (int) $b['year'] <=> (int) $a['year'];
    });

    return $uniqueYears;
}

function getClassesForYear($pdo, $year) {
    $stmt = $pdo->prepare('SELECT DISTINCT c.id, c.class_name FROM cat_marks cm JOIN classes c ON c.id = cm.class_id WHERE cm.year = ? ORDER BY c.class_name ASC');
    $stmt->execute([$year]);
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($classes) {
        return $classes;
    }

    $stmt = $pdo->query('SELECT id, class_name FROM classes ORDER BY class_name ASC');
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getStudentsForClass($pdo, $classId, $year) {
    $regColumn = getStudentRegistrationColumn($pdo);
    $stmt = $pdo->prepare("SELECT id, $regColumn AS reg_number, student_name AS full_name, username, photo FROM students WHERE class_id = ? ORDER BY student_name ASC");
    $stmt->execute([$classId]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($students) {
        return $students;
    }

    $className = getClassName($pdo, $classId);
    $studentsDir = __DIR__ . '/../admin/data/information/' . sanitizeForFile($year) . '/' . sanitizeForFile($className) . '/';
    if (!is_dir($studentsDir) || !file_exists($studentsDir . 'students.csv')) {
        return [];
    }

    $rows = [];
    $handle = fopen($studentsDir . 'students.csv', 'r');
    if ($handle !== false) {
        fgetcsv($handle);
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 3) {
                continue;
            }
            $rows[] = [
                'id' => $row[0] ?? '',
                'reg_number' => trim((string) ($row[1] ?? '')),
                'full_name' => trim((string) ($row[2] ?? '')),
                'username' => '',
                'photo' => ''
            ];
        }
        fclose($handle);
    }
    return $rows;
}

function readMarksFromCSV($csvPath) {
    $marks = [];
    if ($csvPath && file_exists($csvPath) && ($handle = fopen($csvPath, 'r')) !== false) {
        $header = fgetcsv($handle);
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 3) {
                continue;
            }
            $reg = trim((string) ($row[0] ?? ''));
            if ($reg === '') {
                continue;
            }
            $marks[$reg] = trim((string) ($row[2] ?? ''));
        }
        fclose($handle);
    }
    return $marks;
}

function findCatCsvPath($year, $term, $classId, $subjectId, $category, $pdo) {
    $folder = marksBaseDir() . sanitizeForFile($year) . '/' . sanitizeForFile($term) . '/' . sanitizeForFile(getClassName($pdo, $classId)) . '/' . sanitizeForFile(getSubjectName($pdo, $subjectId));
    if (!is_dir($folder)) {
        return null;
    }

    $safeCategory = sanitizeForFile($category);
    $candidates = glob($folder . '/' . $safeCategory . '_*.csv') ?: [];
    $legacyPath = $folder . '/' . $safeCategory . '.csv';
    if (file_exists($legacyPath)) {
        $candidates[] = $legacyPath;
    }

    if (empty($candidates)) {
        return null;
    }

    usort($candidates, function ($left, $right) {
        return filemtime($right) <=> filemtime($left);
    });

    return $candidates[0];
}

// ------------------------------------------------------------------
// NEW: Grading scale helper
// ------------------------------------------------------------------
// Centralised grade lookup so the printed card, dashboard badges and
// the ranking table all agree on the same scale.
function gradeInfo($percentage) {
    $percentage = (float) $percentage;
    if ($percentage >= 80) return ['grade' => 'A', 'remark' => 'Excellent',       'color' => '#166534', 'bg' => '#dcfce7'];
    if ($percentage >= 70) return ['grade' => 'B', 'remark' => 'Very Good',       'color' => '#1d4ed8', 'bg' => '#dbeafe'];
    if ($percentage >= 60) return ['grade' => 'C', 'remark' => 'Good',            'color' => '#0f766e', 'bg' => '#ccfbf1'];
    if ($percentage >= 50) return ['grade' => 'D', 'remark' => 'Fair',            'color' => '#854d0e', 'bg' => '#fef9c3'];
    if ($percentage >= 40) return ['grade' => 'E', 'remark' => 'Below Average',   'color' => '#9a3412', 'bg' => '#ffedd5'];
    return ['grade' => 'F', 'remark' => 'Needs Serious Improvement', 'color' => '#991b1b', 'bg' => '#fee2e2'];
}

// ------------------------------------------------------------------
// Promotion / repeat decision storage (JSON, per year + class)
// ------------------------------------------------------------------

function decisionsFilePath($year, $classId, $pdo) {
    $dir = decisionsBaseDir() . sanitizeForFile($year) . '/' . sanitizeForFile(getClassName($pdo, $classId));
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    return $dir . '/decisions.json';
}

function loadDecisions($year, $classId, $pdo) {
    $path = decisionsFilePath($year, $classId, $pdo);
    if (!file_exists($path)) {
        return [];
    }
    $json = json_decode((string) file_get_contents($path), true);
    return is_array($json) ? $json : [];
}

function saveDecision($year, $classId, $pdo, $regNumber, $decision, $observation) {
    $path = decisionsFilePath($year, $classId, $pdo);
    $all = loadDecisions($year, $classId, $pdo);
    $all[$regNumber] = [
        'decision'     => $decision, // 'promoted' or 'repeated'
        'observation'  => $observation,
        'updated_at'   => date('Y-m-d H:i:s'),
        'updated_by'   => $_SESSION['admin_name'] ?? ($_SESSION['username'] ?? 'Admin'),
    ];
    file_put_contents($path, json_encode($all, JSON_PRETTY_PRINT));
    return $all[$regNumber];
}

function computeStudentRankings($pdo, $year, $classId) {
    $students = getStudentsForClass($pdo, $classId, $year);
    if (empty($students)) {
        return ['terms' => [], 'overall' => []];
    }

    $stmt = $pdo->prepare('SELECT id, category_name, total_marks, class_id, subject_id, year, term FROM cat_marks WHERE year = ? AND class_id = ? ORDER BY term ASC');
    $stmt->execute([$year, $classId]);
    $cats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (empty($cats)) {
        return ['terms' => [], 'overall' => []];
    }

    $totals = [];
    foreach ($students as $s) {
        $reg = $s['reg_number'];
        $totals[$reg] = ['overall' => ['obtained' => 0.0, 'possible' => 0.0]];
    }

    foreach ($cats as $cat) {
        $csvPath = findCatCsvPath($cat['year'], $cat['term'], (int) $cat['class_id'], (int) $cat['subject_id'], $cat['category_name'], $pdo);
        if (!$csvPath) {
            continue;
        }
        $marks = readMarksFromCSV($csvPath);
        $term = $cat['term'];
        $max = (float) $cat['total_marks'];

        foreach ($students as $s) {
            $reg = $s['reg_number'];
            if (!isset($marks[$reg]) || $marks[$reg] === '') {
                continue;
            }
            $score = (float) $marks[$reg];

            if (!isset($totals[$reg][$term])) {
                $totals[$reg][$term] = ['obtained' => 0.0, 'possible' => 0.0];
            }
            $totals[$reg][$term]['obtained'] += $score;
            $totals[$reg][$term]['possible'] += $max;

            $totals[$reg]['overall']['obtained'] += $score;
            $totals[$reg]['overall']['possible'] += $max;
        }
    }

    $termNames = array_unique(array_column($cats, 'term'));
    $termRankings = [];
    foreach ($termNames as $term) {
        $termData = [];
        foreach ($students as $s) {
            $reg = $s['reg_number'];
            $obtained = $totals[$reg][$term]['obtained'] ?? 0;
            $possible = $totals[$reg][$term]['possible'] ?? 0;
            $percentage = $possible > 0 ? round(($obtained / $possible) * 100, 1) : 0.0;
            $termData[] = [
                'reg' => $reg,
                'name' => $s['full_name'],
                'obtained' => round($obtained, 1),
                'possible' => round($possible, 1),
                'percentage' => $percentage,
            ];
        }
        usort($termData, function ($a, $b) {
            if ($a['obtained'] != $b['obtained']) {
                return $b['obtained'] <=> $a['obtained'];
            }
            return $b['percentage'] <=> $a['percentage'];
        });
        $rank = 1;
        $prevScore = null;
        foreach ($termData as $idx => &$item) {
            if ($prevScore !== null && $item['obtained'] == $prevScore) {
                // Keep rank
            } else {
                $rank = $idx + 1;
            }
            $item['rank'] = $rank;
            $prevScore = $item['obtained'];
        }
        $termRankings[$term] = $termData;
    }

    $overallData = [];
    foreach ($students as $s) {
        $reg = $s['reg_number'];
        $obtained = $totals[$reg]['overall']['obtained'] ?? 0;
        $possible = $totals[$reg]['overall']['possible'] ?? 0;
        $percentage = $possible > 0 ? round(($obtained / $possible) * 100, 1) : 0.0;
        $overallData[] = [
            'reg' => $reg,
            'name' => $s['full_name'],
            'obtained' => round($obtained, 1),
            'possible' => round($possible, 1),
            'percentage' => $percentage,
        ];
    }
    usort($overallData, function ($a, $b) {
        if ($a['obtained'] != $b['obtained']) {
            return $b['obtained'] <=> $a['obtained'];
        }
        return $b['percentage'] <=> $a['percentage'];
    });
    $rank = 1;
    $prevScore = null;
    foreach ($overallData as $idx => &$item) {
        if ($prevScore !== null && $item['obtained'] == $prevScore) {
            // Keep rank
        } else {
            $rank = $idx + 1;
        }
        $item['rank'] = $rank;
        $prevScore = $item['obtained'];
    }

    return [
        'terms' => $termRankings,
        'overall' => $overallData,
    ];
}

// ------------------------------------------------------------------
// NEW: Subject-by-subject class averages (used by the class overview
// dashboard so admins can instantly see the class's strong/weak subjects)
// ------------------------------------------------------------------
function computeSubjectAverages($pdo, $year, $classId) {
    $students = getStudentsForClass($pdo, $classId, $year);
    if (empty($students)) {
        return [];
    }

    $stmt = $pdo->prepare('SELECT id, category_name, total_marks, class_id, subject_id, year, term FROM cat_marks WHERE year = ? AND class_id = ?');
    $stmt->execute([$year, $classId]);
    $cats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (empty($cats)) {
        return [];
    }

    $subjectTotals = [];
    foreach ($cats as $cat) {
        $csvPath = findCatCsvPath($cat['year'], $cat['term'], (int) $cat['class_id'], (int) $cat['subject_id'], $cat['category_name'], $pdo);
        if (!$csvPath) {
            continue;
        }
        $marks = readMarksFromCSV($csvPath);
        $max = (float) $cat['total_marks'];
        $sid = (int) $cat['subject_id'];

        if (!isset($subjectTotals[$sid])) {
            $subjectTotals[$sid] = ['name' => getSubjectName($pdo, $sid), 'obtained' => 0.0, 'possible' => 0.0];
        }

        foreach ($students as $s) {
            $reg = $s['reg_number'];
            if (!isset($marks[$reg]) || $marks[$reg] === '') {
                continue;
            }
            $subjectTotals[$sid]['obtained'] += (float) $marks[$reg];
            $subjectTotals[$sid]['possible'] += $max;
        }
    }

    $result = [];
    foreach ($subjectTotals as $data) {
        $pct = $data['possible'] > 0 ? round(($data['obtained'] / $data['possible']) * 100, 1) : 0.0;
        $result[] = ['subject' => $data['name'], 'average' => $pct];
    }
    usort($result, function ($a, $b) {
        return $b['average'] <=> $a['average'];
    });
    return $result;
}

function buildStudentReport($pdo, $year, $classId, $regNumber) {
    $rankings = computeStudentRankings($pdo, $year, $classId);

    $stmt = $pdo->prepare('SELECT id, category_name, total_marks, class_id, subject_id, year, term FROM cat_marks WHERE year = ? AND class_id = ? ORDER BY term ASC, category_name ASC');
    $stmt->execute([$year, $classId]);
    $cats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $subjectMap = [];

    foreach ($cats as $cat) {
        $subjectName = getSubjectName($pdo, (int) $cat['subject_id']);
        $csvPath = findCatCsvPath($cat['year'], $cat['term'], (int) $cat['class_id'], (int) $cat['subject_id'], $cat['category_name'], $pdo);
        if (!$csvPath) {
            continue;
        }

        $marks = readMarksFromCSV($csvPath);
        $rawScore = $marks[$regNumber] ?? '';
        $score = ($rawScore !== '') ? (float) $rawScore : null;
        $max = (float) $cat['total_marks'];
        $termKey = strtolower(trim($cat['term']));

        if (!isset($subjectMap[$subjectName])) {
            $subjectMap[$subjectName] = [
                'name' => $subjectName,
                'max_cat' => 0, 'max_ex' => 0, 'max_tot' => 0,
                't1_cat' => 0, 't1_ex' => 0, 't1_tot' => 0, 'has_t1' => false,
                't2_cat' => 0, 't2_ex' => 0, 't2_tot' => 0, 'has_t2' => false,
                't3_cat' => 0, 't3_ex' => 0, 't3_tot' => 0, 'has_t3' => false,
            ];
        }

        $catNameLower = strtolower($cat['category_name']);
        $isExam = (strpos($catNameLower, 'exam') !== false || strpos($catNameLower, 'ex') !== false);

        if (strpos($termKey, '1') !== false) {
            $subjectMap[$subjectName]['has_t1'] = true;
            if ($isExam) {
                $subjectMap[$subjectName]['max_ex'] += $max;
                if ($score !== null) $subjectMap[$subjectName]['t1_ex'] += $score;
            } else {
                $subjectMap[$subjectName]['max_cat'] += $max;
                if ($score !== null) $subjectMap[$subjectName]['t1_cat'] += $score;
            }
        } elseif (strpos($termKey, '2') !== false) {
            $subjectMap[$subjectName]['has_t2'] = true;
            if ($isExam) {
                $subjectMap[$subjectName]['max_ex'] += $max;
                if ($score !== null) $subjectMap[$subjectName]['t2_ex'] += $score;
            } else {
                $subjectMap[$subjectName]['max_cat'] += $max;
                if ($score !== null) $subjectMap[$subjectName]['t2_cat'] += $score;
            }
        } elseif (strpos($termKey, '3') !== false) {
            $subjectMap[$subjectName]['has_t3'] = true;
            if ($isExam) {
                $subjectMap[$subjectName]['max_ex'] += $max;
                if ($score !== null) $subjectMap[$subjectName]['t3_ex'] += $score;
            } else {
                $subjectMap[$subjectName]['max_cat'] += $max;
                if ($score !== null) $subjectMap[$subjectName]['t3_cat'] += $score;
            }
        }
    }

    $structuredSubjects = [];
    foreach ($subjectMap as $name => $sub) {
        $sub['max_tot'] = $sub['max_cat'] + $sub['max_ex'];
        $sub['t1_tot'] = $sub['t1_cat'] + $sub['t1_ex'];
        $sub['t2_tot'] = $sub['t2_cat'] + $sub['t2_ex'];
        $sub['t3_tot'] = $sub['t3_cat'] + $sub['t3_ex'];
        $sub['year_tot'] = $sub['t1_tot'] + $sub['t2_tot'] + $sub['t3_tot'];

        // NEW: per-subject percentage + grade, based on the terms that actually
        // have data for this subject (so a subject only taught in Term 1
        // isn't unfairly penalised against a 3-term denominator).
        $termsPresent = ($sub['has_t1'] ? 1 : 0) + ($sub['has_t2'] ? 1 : 0) + ($sub['has_t3'] ? 1 : 0);
        $subjectPossible = $sub['max_tot'] * max($termsPresent, 1);
        $sub['percentage'] = $subjectPossible > 0 ? round(($sub['year_tot'] / $subjectPossible) * 100, 1) : 0.0;
        $sub['grade'] = gradeInfo($sub['percentage']);

        $structuredSubjects[] = $sub;
    }

    $t1Rank = $rankings['terms']['Term 1'] ?? $rankings['terms']['1st Term'] ?? [];
    $t2Rank = $rankings['terms']['Term 2'] ?? $rankings['terms']['2nd Term'] ?? [];
    $t3Rank = $rankings['terms']['Term 3'] ?? $rankings['terms']['3rd Term'] ?? [];

    $getRank = function($list, $reg) {
        foreach ($list as $e) {
            if ($e['reg'] === $reg) return $e['rank'];
        }
        return '-';
    };

    $getOverallRank = function($list, $reg) {
        foreach ($list as $e) {
            if ($e['reg'] === $reg) return $e['rank'];
        }
        return '-';
    };

    // NEW: overall year percentage + grade for this student, reused by the
    // dashboard, the decision editor's "suggested remark" and the card header.
    $overallEntry = null;
    foreach ($rankings['overall'] as $e) {
        if ($e['reg'] === $regNumber) { $overallEntry = $e; break; }
    }
    $overallPercentage = $overallEntry['percentage'] ?? 0.0;

    return [
        'subjects' => $structuredSubjects,
        'overall_percentage' => $overallPercentage,
        'overall_grade' => gradeInfo($overallPercentage),
        'ranks' => [
            't1' => $getRank($t1Rank, $regNumber),
            't2' => $getRank($t2Rank, $regNumber),
            't3' => $getRank($t3Rank, $regNumber),
            'year' => $getOverallRank($rankings['overall'], $regNumber),
            'total_students' => count(getStudentsForClass($pdo, $classId, $year))
        ]
    ];
}

// ------------------------------------------------------------------
// AJAX handlers
// ------------------------------------------------------------------

if (isset($_GET['ajax']) || isset($_POST['ajax'])) {
    header('Content-Type: application/json; charset=utf-8');

    if (!isset($_SESSION['admin_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Your admin session has expired. Please log in again.']);
        exit;
    }

    $action = $_GET['ajax'] ?? $_POST['ajax'] ?? '';

    if ($action === 'get_years') {
        echo json_encode(['success' => true, 'years' => getYearList($pdo)]);
        exit;
    }

    if ($action === 'get_classes_by_year') {
        $year = trim((string) ($_GET['year'] ?? ''));
        echo json_encode(['success' => true, 'classes' => getClassesForYear($pdo, $year)]);
        exit;
    }

    if ($action === 'get_students_by_class') {
        $classId = (int) ($_GET['class_id'] ?? 0);
        $year = trim((string) ($_GET['year'] ?? ''));
        $students = getStudentsForClass($pdo, $classId, $year);
        $decisions = $classId > 0 && $year !== '' ? loadDecisions($year, $classId, $pdo) : [];

        // NEW: attach overall percentage + rank so the sidebar and the
        // ranking table can show them without extra round trips.
        $rankings = ($classId > 0 && $year !== '') ? computeStudentRankings($pdo, $year, $classId) : ['overall' => []];
        $rankByReg = [];
        foreach ($rankings['overall'] as $r) {
            $rankByReg[$r['reg']] = $r;
        }

        foreach ($students as &$s) {
            $reg = $s['reg_number'];
            $s['decision'] = $decisions[$reg]['decision'] ?? null;
            $s['observation'] = $decisions[$reg]['observation'] ?? '';
            $s['percentage'] = $rankByReg[$reg]['percentage'] ?? null;
            $s['rank'] = $rankByReg[$reg]['rank'] ?? null;
        }
        unset($s);

        echo json_encode(['success' => true, 'students' => $students, 'total_students' => count($students)]);
        exit;
    }

    // NEW: dashboard-style class overview (averages, promotion counts, top
    // performers, subject strengths) shown as soon as a class is selected.
    if ($action === 'get_class_overview') {
        $year = trim((string) ($_GET['year'] ?? ''));
        $classId = (int) ($_GET['class_id'] ?? 0);

        if ($year === '' || $classId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Missing required parameters.']);
            exit;
        }

        $students = getStudentsForClass($pdo, $classId, $year);
        $decisions = loadDecisions($year, $classId, $pdo);
        $rankings = computeStudentRankings($pdo, $year, $classId);

        $total = count($students);
        $promoted = 0;
        $repeated = 0;
        foreach ($students as $s) {
            $d = $decisions[$s['reg_number']]['decision'] ?? null;
            if ($d === 'promoted') $promoted++;
            elseif ($d === 'repeated') $repeated++;
        }
        $pending = max($total - $promoted - $repeated, 0);

        $sumPct = 0.0;
        $validCount = 0;
        foreach ($rankings['overall'] as $o) {
            if ($o['possible'] > 0) {
                $sumPct += $o['percentage'];
                $validCount++;
            }
        }
        $classAverage = $validCount > 0 ? round($sumPct / $validCount, 1) : 0.0;

        $top = array_slice($rankings['overall'], 0, 3);
        foreach ($top as &$t) {
            $t['grade'] = gradeInfo($t['percentage']);
        }
        unset($t);

        $subjectAverages = computeSubjectAverages($pdo, $year, $classId);
        foreach ($subjectAverages as &$sa) {
            $sa['grade'] = gradeInfo($sa['average']);
        }
        unset($sa);

        echo json_encode([
            'success' => true,
            'total' => $total,
            'promoted' => $promoted,
            'repeated' => $repeated,
            'pending' => $pending,
            'class_average' => $classAverage,
            'class_average_grade' => gradeInfo($classAverage),
            'top' => $top,
            'subject_averages' => $subjectAverages,
        ]);
        exit;
    }

    if ($action === 'get_student_report') {
        $year = trim((string) ($_GET['year'] ?? ''));
        $classId = (int) ($_GET['class_id'] ?? 0);
        $regNumber = trim((string) ($_GET['reg_number'] ?? ''));

        if ($year === '' || $classId <= 0 || $regNumber === '') {
            echo json_encode(['success' => false, 'message' => 'Missing required filter values.']);
            exit;
        }

        $studentInfo = [
            'full_name' => '',
            'reg_number' => $regNumber,
            'username' => '',
            'photo' => '',
            'class_name' => getClassName($pdo, $classId),
        ];

        $regColumn = getStudentRegistrationColumn($pdo);
        $stmt = $pdo->prepare("SELECT student_name AS full_name, username, photo FROM students WHERE class_id = ? AND $regColumn = ? LIMIT 1");
        $stmt->execute([$classId, $regNumber]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $studentInfo['full_name'] = $row['full_name'];
            $studentInfo['username'] = $row['username'];
            $studentInfo['photo'] = $row['photo'];
        }

        $report = buildStudentReport($pdo, $year, $classId, $regNumber);
        $decisions = loadDecisions($year, $classId, $pdo);
        $report['decision'] = $decisions[$regNumber] ?? null;

        echo json_encode([
            'success' => true,
            'student' => $studentInfo,
            'report' => $report,
        ]);
        exit;
    }

    if ($action === 'get_class_full_report') {
        $year = trim((string) ($_GET['year'] ?? ''));
        $classId = (int) ($_GET['class_id'] ?? 0);

        if ($year === '' || $classId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Missing required parameters.']);
            exit;
        }

        $students = getStudentsForClass($pdo, $classId, $year);
        $className = getClassName($pdo, $classId);
        $decisions = loadDecisions($year, $classId, $pdo);
        $fullReports = [];

        foreach ($students as $st) {
            $report = buildStudentReport($pdo, $year, $classId, $st['reg_number']);
            $report['decision'] = $decisions[$st['reg_number']] ?? null;
            $fullReports[] = [
                'student' => array_merge($st, ['class_name' => $className]),
                'report' => $report
            ];
        }

        echo json_encode([
            'success' => true,
            'class_name' => $className,
            'reports' => $fullReports
        ]);
        exit;
    }

    if ($action === 'save_decision') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
            exit;
        }

        $year = trim((string) ($_POST['year'] ?? ''));
        $classId = (int) ($_POST['class_id'] ?? 0);
        $regNumber = trim((string) ($_POST['reg_number'] ?? ''));
        $decision = trim((string) ($_POST['decision'] ?? ''));
        $observation = trim((string) ($_POST['observation'] ?? ''));

        if ($year === '' || $classId <= 0 || $regNumber === '') {
            echo json_encode(['success' => false, 'message' => 'Missing required values.']);
            exit;
        }

        if (!in_array($decision, ['promoted', 'repeated'], true)) {
            echo json_encode(['success' => false, 'message' => 'Decision must be either "promoted" or "repeated".']);
            exit;
        }

        $saved = saveDecision($year, $classId, $pdo, $regNumber, $decision, $observation);

        echo json_encode(['success' => true, 'decision' => $saved]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Unknown ajax action']);
    exit;
}

// ------------------------------------------------------------------
// Main page
// ------------------------------------------------------------------

$years = getYearList($pdo);
$defaultActiveYear = '';
foreach ($years as $entry) {
    if (!empty($entry['active'])) {
        $defaultActiveYear = $entry['year'];
        break;
    }
}

$adminDisplayName = $_SESSION['admin_name'] ?? ($_SESSION['username'] ?? 'Admin');

// Get the referring page URL for the back button
$referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'teacher_marks_class.php';
if (!isset($_SESSION['back_to_page']) || strpos($referer, 'admin_full_report.php') === false) {
    $_SESSION['back_to_page'] = $referer;
}
$backUrl = isset($_SESSION['back_to_page']) ? $_SESSION['back_to_page'] : 'teacher_marks_class.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Card Management | KIVUHILLS ACADEMY TSS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        * { box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; }
        body {
            background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
            color: #0f172a;
        }
        .report-shell {
            display: grid;
            grid-template-columns: 330px minmax(0, 1fr);
            gap: 20px;
        }
        .panel {
            background: rgba(255,255,255,0.98);
            border: 1px solid #cbd5e1;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(15,23,42,0.05);
        }
        .nav-card {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            background: #ffffff;
            transition: all 0.2s ease;
            cursor: pointer;
        }
        .nav-card:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(59,130,246,0.1); }
        .nav-card.active {
            border-color: #2563eb;
            background: #eff6ff;
        }
        .nav-card.disabled {
            cursor: not-allowed;
            opacity: 0.45;
        }
        .mini-tag {
            font-size: 10px;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            font-weight: 800;
        }
        .status-pill {
            font-size: 9px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            padding: 2px 7px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            white-space: nowrap;
        }
        .status-pill.promoted { background: #dcfce7; color: #166534; }
        .status-pill.repeated { background: #fee2e2; color: #991b1b; }
        .status-pill.pending  { background: #fef9c3; color: #854d0e; }

        .grade-pill {
            font-size: 10px;
            font-weight: 900;
            padding: 1px 7px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            white-space: nowrap;
        }

        .summary-card {
            border-radius: 14px;
            padding: 12px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
        }

        .stat-card {
            border-radius: 16px;
            padding: 14px 16px;
            border: 1px solid #e2e8f0;
            background: linear-gradient(180deg,#ffffff 0%,#f8fafc 100%);
            position: relative;
            overflow: hidden;
        }
        .stat-card .stat-icon {
            position: absolute;
            right: 10px;
            top: 10px;
            font-size: 26px;
            opacity: 0.12;
        }

        .subject-bar-track {
            background: #f1f5f9;
            border-radius: 999px;
            height: 8px;
            width: 100%;
            overflow: hidden;
        }
        .subject-bar-fill {
            height: 100%;
            border-radius: 999px;
            transition: width 0.4s ease;
        }

        .decision-editor {
            border-radius: 14px;
        }
        .decision-editor .decision-radio-label {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 8px 12px;
            transition: all 0.15s ease;
        }
        .decision-editor .decision-radio-label:hover { border-color: #93c5fd; }
        .decision-editor input[type="radio"]:checked + span { color: inherit; }

        .suggest-chip {
            font-size: 10px;
            font-weight: 700;
            padding: 3px 9px;
            border-radius: 999px;
            border: 1px dashed #94a3b8;
            color: #475569;
            background: #f8fafc;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .suggest-chip:hover { background: #eff6ff; border-color: #60a5fa; color: #1d4ed8; }

        .rank-table th, .rank-table td {
            padding: 8px 10px;
            font-size: 12px;
        }
        .rank-table thead th {
            background: #0f172a;
            color: #fff;
            text-transform: uppercase;
            font-size: 10px;
            letter-spacing: 0.06em;
        }
        .rank-table tbody tr:nth-child(even) { background: #f8fafc; }
        .rank-table tbody tr:hover { background: #eff6ff; }

        /* Printable Official Report Styling */
        .official-card {
            background: #ffffff !important;
            color: #000000 !important;
            padding: 24px;
            border: 2px solid #000000;
            margin: 0 auto 30px auto;
            max-width: 800px;
            box-shadow: none;
            page-break-after: always;
        }
        .official-school-logo {
            width: 76px;
            height: 76px;
            object-fit: contain;
            flex: 0 0 auto;
        }
        .official-card:last-child {
            page-break-after: auto;
        }
        .report-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
            color: #000;
        }
        .report-table th, .report-table td {
            border: 1px solid #000000;
            padding: 4px 6px;
            text-align: center;
        }
        .report-table th {
            font-weight: 800;
            text-transform: uppercase;
            background: #f8fafc;
        }
        .text-left-imp { text-align: left !important; }

        @media print {
            @page {
                size: A4 portrait;
                margin: 8mm;
            }
            body {
                background: #ffffff !important;
                color: #000000 !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            header, aside, .no-print, #chatToast, #openChatBtn, #unreadBadge {
                display: none !important;
            }
            .report-shell {
                display: block !important;
                width: 100% !important;
            }
            .panel {
                border: none !important;
                box-shadow: none !important;
                background: transparent !important;
                padding: 0 !important;
            }
            .official-card {
                border: 2px solid #000 !important;
                padding: 12px !important;
                width: 100% !important;
                max-width: 100% !important;
            }
            .report-table th, .report-table td {
                padding: 3px 4px !important;
                font-size: 10px !important;
            }
            .rank-table-print {
                width: 100% !important;
            }
        }
        @media (max-width: 900px) {
            .report-shell { grid-template-columns: 1fr; }
        }
    </style>
    <link rel="stylesheet" href="teacher_page_height.css">
</head>
<body class="min-h-screen p-3 sm:p-5">
    <div class="max-w-[1600px] mx-auto">
        <header class="mb-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 no-print">
            <div>
                <div class="flex items-center gap-3">
                    <img src="/nyacyina/icon/image.png" alt="Kivuhills Academy logo" class="h-12 w-12 rounded-xl border border-slate-200 bg-white object-contain p-1">
                    <div>
                        <div class="inline-flex items-center gap-2 bg-white px-3 py-1.5 rounded-full border border-slate-300 text-[10px] font-extrabold uppercase tracking-[0.14em] text-slate-700">
                            <i class="fa-solid fa-shield-halved text-blue-600"></i>
                            KIVUHILLS ACADEMY TSS &middot; Admin Report Center
                        </div>
                        <h1 class="mt-2 text-2xl sm:text-3xl font-black text-slate-900">Report Card &amp; Promotion Management</h1>
                        <p class="text-xs text-slate-500 mt-1">Review marks across every term, decide who is promoted or repeats, and print official report cards.</p>
                    </div>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <div class="hidden sm:flex items-center gap-2 bg-white px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold text-slate-700">
                    <i class="fa-solid fa-user-shield text-blue-600"></i>
                    <?php echo htmlspecialchars($adminDisplayName); ?>
                </div>
                <a href="<?php echo htmlspecialchars($backUrl); ?>" class="inline-flex items-center justify-center gap-2 bg-slate-900 text-white px-4 py-2.5 rounded-xl text-xs font-bold shadow-sm hover:bg-slate-700 transition">
                    <i class="fa-solid fa-arrow-left"></i>
                    Back
                </a>
                <a href="?logout=1" class="inline-flex items-center justify-center gap-2 bg-red-50 text-red-700 border border-red-200 px-4 py-2.5 rounded-xl text-xs font-bold shadow-sm hover:bg-red-100 transition">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    Logout
                </a>
            </div>
        </header>

        <div class="report-shell">
            <aside class="panel p-3 sm:p-4 no-print">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-[11px] font-extrabold uppercase tracking-[0.16em] text-slate-500">Navigation</h2>
                    <button id="resetBtn" class="text-[10px] uppercase font-bold text-blue-600 hover:text-blue-700">Reset</button>
                </div>

                <div class="mb-4">
                    <div class="mini-tag text-slate-500 mb-2">Academic year</div>
                    <div id="yearList" class="space-y-2"></div>
                </div>

                <div class="mb-4">
                    <div class="mini-tag text-slate-500 mb-2">Classes</div>
                    <div id="classList" class="space-y-2"></div>
                </div>

                <div id="classSummary" class="mb-4"></div>

                <div class="mb-3 grid grid-cols-1 gap-2">
                    <button id="classOverviewBtn" disabled class="w-full bg-indigo-600 hover:bg-indigo-700 disabled:bg-slate-300 disabled:cursor-not-allowed text-white text-xs font-extrabold py-2.5 rounded-xl shadow transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-chart-pie"></i> Class Overview Dashboard
                    </button>
                    <button id="rankingTableBtn" disabled class="w-full bg-slate-700 hover:bg-slate-800 disabled:bg-slate-300 disabled:cursor-not-allowed text-white text-xs font-extrabold py-2.5 rounded-xl shadow transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-ranking-star"></i> Class Ranking Table
                    </button>
                    <button id="fullClassReportBtn" disabled class="w-full bg-emerald-600 hover:bg-emerald-700 disabled:bg-slate-300 disabled:cursor-not-allowed text-white text-xs font-extrabold py-2.5 rounded-xl shadow transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-users-line"></i> Generate Full Class Report
                    </button>
                </div>

                <div class="mb-3">
                    <div class="mini-tag text-slate-500 mb-2">Search Student</div>
                    <div class="relative">
                        <input type="text" id="studentSearchInput" placeholder="Search name, username or reg no..."
                               class="w-full pl-9 pr-3 py-2 text-xs border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white" />
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                    </div>
                </div>

                <div class="mb-4">
                    <div class="mini-tag text-slate-500 mb-2">Filter by decision</div>
                    <select id="decisionFilter" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white font-bold text-slate-700">
                        <option value="all">All students</option>
                        <option value="pending">Pending decision</option>
                        <option value="promoted">Promoted</option>
                        <option value="repeated">Repeated</option>
                    </select>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-2">
                        <div class="mini-tag text-slate-500">Students</div>
                        <button id="exportCsvBtn" disabled class="text-[10px] uppercase font-bold text-emerald-600 hover:text-emerald-700 disabled:text-slate-300 disabled:cursor-not-allowed inline-flex items-center gap-1">
                            <i class="fa-solid fa-file-csv"></i> Export CSV
                        </button>
                    </div>
                    <div id="studentList" class="space-y-2 max-h-[300px] overflow-y-auto pr-1"></div>
                </div>
            </aside>

            <main class="panel p-4 sm:p-6">
                <div id="reportContent" class="min-h-[420px] flex items-center justify-center text-center text-slate-400">
                    <div>
                        <i class="fa-solid fa-book-open text-4xl mb-3 block text-slate-300"></i>
                        <div class="text-xs sm:text-sm font-bold uppercase tracking-[0.18em]">Select an active year</div>
                        <p class="mt-2 text-sm text-slate-500">Choose a year, then a class, then a student to view the full marks card.</p>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script>
        const state = {
            years: [],
            classes: [],
            students: [],
            selectedYear: '',
            selectedClassId: '',
            selectedClassName: '',
            selectedStudentReg: '',
        };

        const yearListEl = document.getElementById('yearList');
        const classListEl = document.getElementById('classList');
        const studentListEl = document.getElementById('studentList');
        const reportContentEl = document.getElementById('reportContent');
        const searchInputEl = document.getElementById('studentSearchInput');
        const decisionFilterEl = document.getElementById('decisionFilter');
        const fullClassReportBtn = document.getElementById('fullClassReportBtn');
        const classOverviewBtn = document.getElementById('classOverviewBtn');
        const rankingTableBtn = document.getElementById('rankingTableBtn');
        const exportCsvBtn = document.getElementById('exportCsvBtn');
        const classSummaryEl = document.getElementById('classSummary');

        function formatPhotoUrl(photoPath) {
            if (!photoPath) return '';
            const cleanPath = photoPath.startsWith('/') ? photoPath.substring(1) : photoPath;
            return `/nyacyina/admin/${cleanPath}`;
        }

        function decisionLabel(value) {
            if (value === 'promoted') return { text: 'Promoted', cls: 'promoted', icon: 'fa-arrow-up' };
            if (value === 'repeated') return { text: 'Repeated', cls: 'repeated', icon: 'fa-rotate-left' };
            return { text: 'Pending', cls: 'pending', icon: 'fa-hourglass-half' };
        }

        // Mirrors the PHP gradeInfo() scale so screen views match the printed card.
        function gradeInfo(pct) {
            pct = Number(pct) || 0;
            if (pct >= 80) return { grade: 'A', remark: 'Excellent',    color: '#166534', bg: '#dcfce7' };
            if (pct >= 70) return { grade: 'B', remark: 'Very Good',    color: '#1d4ed8', bg: '#dbeafe' };
            if (pct >= 60) return { grade: 'C', remark: 'Good',         color: '#0f766e', bg: '#ccfbf1' };
            if (pct >= 50) return { grade: 'D', remark: 'Fair',         color: '#854d0e', bg: '#fef9c3' };
            if (pct >= 40) return { grade: 'E', remark: 'Below Average',color: '#9a3412', bg: '#ffedd5' };
            return { grade: 'F', remark: 'Needs Serious Improvement',   color: '#991b1b', bg: '#fee2e2' };
        }

        function gradePillHtml(pct) {
            const g = gradeInfo(pct);
            return `<span class="grade-pill" style="background:${g.bg};color:${g.color};">${g.grade} &middot; ${pct}%</span>`;
        }

        function setLoading(target, text = 'Loading...') {
            target.innerHTML = `
                <div class="text-center py-12 text-slate-500 font-bold text-xs">
                    <i class="fa-solid fa-spinner fa-spin text-2xl mb-2 block text-blue-600"></i>
                    ${text}
                </div>
            `;
        }

        function resetView() {
            state.selectedYear = '';
            state.selectedClassId = '';
            state.selectedClassName = '';
            state.selectedStudentReg = '';
            state.students = [];
            state.classes = [];
            searchInputEl.value = '';
            decisionFilterEl.value = 'all';
            fullClassReportBtn.disabled = true;
            classOverviewBtn.disabled = true;
            rankingTableBtn.disabled = true;
            exportCsvBtn.disabled = true;
            classSummaryEl.innerHTML = '';
            renderYearList();
            renderClassList();
            renderStudentList();
            reportContentEl.innerHTML = `
                <div>
                    <i class="fa-solid fa-book-open text-4xl mb-3 block text-slate-300"></i>
                    <div class="text-xs sm:text-sm font-bold uppercase tracking-[0.18em]">Select an active year</div>
                    <p class="mt-2 text-sm text-slate-500">Choose a year, then a class, then a student to view the full marks card.</p>
                </div>
            `;
        }

        async function fetchJson(url, options) {
            const res = await fetch(url, options);
            const text = await res.text();
            try {
                return JSON.parse(text);
            } catch (err) {
                console.error('Invalid server response:', text);
                throw new Error('Invalid response format received from the server.');
            }
        }

        function renderYearList() {
            yearListEl.innerHTML = '';
            state.years.forEach(year => {
                const isSelected = year.year === state.selectedYear;
                const card = document.createElement('button');
                card.type = 'button';
                card.className = `nav-card flex items-center justify-between w-full text-left p-3 ${year.active ? 'active' : 'disabled'} ${isSelected ? 'border-blue-500 ring-2 ring-blue-100' : ''}`;
                if (!year.active) {
                    card.disabled = true;
                }
                card.innerHTML = `
                    <div>
                        <div class="text-sm font-extrabold text-slate-800">${year.year}</div>
                        <div class="text-[10px] font-bold ${year.active ? 'text-emerald-600' : 'text-slate-400'}">
                            ${year.active ? 'Active year' : 'Inactive year'}
                        </div>
                    </div>
                    <div class="flex items-center justify-center w-8 h-8 rounded-lg ${year.active ? 'bg-blue-600 text-white' : 'bg-slate-200 text-slate-500'}">
                        <i class="fa-solid ${year.active ? 'fa-check' : 'fa-lock'}"></i>
                    </div>
                `;
                if (year.active) {
                    card.addEventListener('click', () => selectYear(year.year));
                }
                yearListEl.appendChild(card);
            });
        }

        function renderClassList() {
            classListEl.innerHTML = '';
            if (!state.selectedYear) {
                classListEl.innerHTML = '<div class="text-xs text-slate-400">Select an active year to view classes.</div>';
                return;
            }

            if (!state.classes.length) {
                classListEl.innerHTML = '<div class="text-xs text-slate-400">No classes found for this year.</div>';
                return;
            }

            state.classes.forEach(item => {
                const isSelected = String(item.id) === String(state.selectedClassId);
                const row = document.createElement('button');
                row.type = 'button';
                row.className = `nav-card w-full flex items-center justify-between text-left p-3 ${isSelected ? 'active' : ''}`;
                row.innerHTML = `
                    <div>
                        <div class="text-sm font-extrabold text-slate-800">${item.class_name}</div>
                        <div class="text-[10px] font-bold text-slate-500">Class</div>
                    </div>
                    <div class="flex items-center justify-center w-8 h-8 rounded-lg bg-slate-100 text-slate-600">
                        <i class="fa-solid fa-chalkboard-user"></i>
                    </div>
                `;
                row.addEventListener('click', () => selectClass(item.id, item.class_name));
                classListEl.appendChild(row);
            });
        }

        function renderClassSummary() {
            if (!state.selectedClassId || !state.students.length) {
                classSummaryEl.innerHTML = '';
                return;
            }
            const total = state.students.length;
            const promoted = state.students.filter(s => s.decision === 'promoted').length;
            const repeated = state.students.filter(s => s.decision === 'repeated').length;
            const pending = total - promoted - repeated;

            classSummaryEl.innerHTML = `
                <div class="mini-tag text-slate-500 mb-2">Class decision summary</div>
                <div class="grid grid-cols-3 gap-2">
                    <div class="summary-card text-center">
                        <div class="text-lg font-black text-emerald-600">${promoted}</div>
                        <div class="text-[9px] font-bold uppercase text-slate-500">Promoted</div>
                    </div>
                    <div class="summary-card text-center">
                        <div class="text-lg font-black text-red-600">${repeated}</div>
                        <div class="text-[9px] font-bold uppercase text-slate-500">Repeated</div>
                    </div>
                    <div class="summary-card text-center">
                        <div class="text-lg font-black text-amber-600">${pending}</div>
                        <div class="text-[9px] font-bold uppercase text-slate-500">Pending</div>
                    </div>
                </div>
            `;
        }

        function getFilteredStudents() {
            const filterQuery = searchInputEl.value.toLowerCase().trim();
            const decisionFilter = decisionFilterEl.value;

            return state.students.filter(student => {
                const nameMatch = (student.full_name || '').toLowerCase().includes(filterQuery);
                const userMatch = (student.username || '').toLowerCase().includes(filterQuery);
                const regMatch = (student.reg_number || '').toLowerCase().includes(filterQuery);
                const matchesSearch = nameMatch || userMatch || regMatch;

                let matchesDecision = true;
                if (decisionFilter === 'pending') matchesDecision = !student.decision;
                else if (decisionFilter === 'promoted') matchesDecision = student.decision === 'promoted';
                else if (decisionFilter === 'repeated') matchesDecision = student.decision === 'repeated';

                return matchesSearch && matchesDecision;
            });
        }

        searchInputEl.addEventListener('input', renderStudentList);
        decisionFilterEl.addEventListener('change', renderStudentList);

        function renderStudentList() {
            studentListEl.innerHTML = '';
            if (!state.selectedClassId) {
                studentListEl.innerHTML = '<div class="text-xs text-slate-400">Select a class to view students.</div>';
                return;
            }

            const filteredStudents = getFilteredStudents();

            if (!filteredStudents.length) {
                studentListEl.innerHTML = '<div class="text-xs text-slate-400">No matching students found.</div>';
                return;
            }

            filteredStudents.forEach((student) => {
                const isSelected = String(student.reg_number) === String(state.selectedStudentReg);
                const photoUrl = formatPhotoUrl(student.photo);
                const badge = decisionLabel(student.decision);
                const hasScore = student.percentage !== null && student.percentage !== undefined;
                const g = hasScore ? gradeInfo(student.percentage) : null;

                const avatarHtml = photoUrl
                    ? `<img src="${photoUrl}" alt="${student.full_name}" class="w-8 h-8 rounded-lg object-cover border border-slate-200" onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'flex items-center justify-center w-8 h-8 rounded-lg bg-emerald-100 text-emerald-700\'><i class=\'fa-solid fa-user-graduate\'></i></div>';"/>`
                    : `<div class="flex items-center justify-center w-8 h-8 rounded-lg bg-emerald-100 text-emerald-700"><i class="fa-solid fa-user-graduate"></i></div>`;

                const row = document.createElement('button');
                row.type = 'button';
                row.className = `nav-card w-full flex items-center justify-between text-left p-2.5 ${isSelected ? 'active' : ''}`;
                row.innerHTML = `
                    <div class="flex items-center gap-2.5 min-w-0">
                        ${avatarHtml}
                        <div class="min-w-0">
                            <div class="text-xs font-extrabold text-slate-800 truncate">${student.full_name}</div>
                            <div class="text-[10px] font-bold text-slate-500">@${student.username || student.reg_number} ${hasScore ? '&middot; Rank #' + student.rank : ''}</div>
                        </div>
                    </div>
                    <div class="flex flex-col items-end gap-1">
                        <span class="status-pill ${badge.cls}"><i class="fa-solid ${badge.icon}"></i> ${badge.text}</span>
                        ${hasScore ? `<span class="grade-pill" style="background:${g.bg};color:${g.color};">${g.grade} ${student.percentage}%</span>` : ''}
                    </div>
                `;
                row.addEventListener('click', () => selectStudent(student));
                studentListEl.appendChild(row);
            });
        }

        async function loadYears() {
            setLoading(reportContentEl, 'Loading academic years...');
            const data = await fetchJson('admin_full_report.php?ajax=get_years');
            if (!data.success) {
                throw new Error(data.message || 'Unable to load academic years.');
            }
            state.years = data.years || [];
            renderYearList();
            const activeYear = state.years.find(y => y.active)?.year || state.years[0]?.year || '';
            if (activeYear) {
                await selectYear(activeYear, false);
            }
        }

        async function selectYear(year, shouldResetClass = true) {
            state.selectedYear = year;
            if (shouldResetClass) {
                state.selectedClassId = '';
                state.selectedClassName = '';
                state.selectedStudentReg = '';
                state.students = [];
                searchInputEl.value = '';
                decisionFilterEl.value = 'all';
                fullClassReportBtn.disabled = true;
                classOverviewBtn.disabled = true;
                rankingTableBtn.disabled = true;
                exportCsvBtn.disabled = true;
                classSummaryEl.innerHTML = '';
            }
            renderYearList();
            setLoading(reportContentEl, 'Loading classes for ' + year + '...');
            const data = await fetchJson(`admin_full_report.php?ajax=get_classes_by_year&year=${encodeURIComponent(year)}`);
            if (!data.success) {
                throw new Error(data.message || 'Unable to load classes.');
            }
            state.classes = data.classes || [];
            renderClassList();
            renderStudentList();
            if (state.classes.length && state.selectedClassId) {
                await selectClass(state.selectedClassId, state.selectedClassName, false);
            } else if (state.classes.length) {
                reportContentEl.innerHTML = `
                    <div class="text-center py-12 text-slate-500">
                        <i class="fa-solid fa-layer-group text-4xl mb-3 block text-blue-500"></i>
                        <div class="text-xs sm:text-sm font-bold uppercase tracking-[0.18em]">Classes loaded</div>
                        <p class="mt-2 text-sm text-slate-500">Select a class from the left panel to view the students and all their recorded marks.</p>
                    </div>
                `;
            } else {
                reportContentEl.innerHTML = `
                    <div class="text-center py-12 text-slate-400">
                        <i class="fa-solid fa-circle-exclamation text-4xl mb-3 block"></i>
                        <div class="text-xs sm:text-sm font-bold uppercase tracking-[0.18em]">No classes found</div>
                        <p class="mt-2 text-sm text-slate-500">There are no class entries for this year yet.</p>
                    </div>
                `;
            }
        }

        async function selectClass(classId, className, shouldResetStudent = true) {
            state.selectedClassId = classId;
            state.selectedClassName = className;
            if (shouldResetStudent) {
                state.selectedStudentReg = '';
                searchInputEl.value = '';
                decisionFilterEl.value = 'all';
            }
            renderClassList();
            fullClassReportBtn.disabled = false;
            classOverviewBtn.disabled = false;
            rankingTableBtn.disabled = false;
            exportCsvBtn.disabled = false;
            setLoading(reportContentEl, 'Loading students in ' + className + '...');
            const data = await fetchJson(`admin_full_report.php?ajax=get_students_by_class&year=${encodeURIComponent(state.selectedYear)}&class_id=${classId}`);
            if (!data.success) {
                throw new Error(data.message || 'Unable to load students.');
            }
            state.students = data.students || [];
            renderStudentList();
            renderClassSummary();
            if (state.students.length && state.selectedStudentReg) {
                const student = state.students.find(s => String(s.reg_number) === String(state.selectedStudentReg));
                if (student) {
                    await selectStudent(student, false);
                    return;
                }
            }
            if (state.students.length) {
                await renderClassOverview();
            } else {
                fullClassReportBtn.disabled = true;
                classOverviewBtn.disabled = true;
                rankingTableBtn.disabled = true;
                exportCsvBtn.disabled = true;
                reportContentEl.innerHTML = `
                    <div class="text-center py-12 text-slate-400">
                        <i class="fa-solid fa-users-slash text-4xl mb-3 block"></i>
                        <div class="text-xs sm:text-sm font-bold uppercase tracking-[0.18em]">No students found</div>
                        <p class="mt-2 text-sm text-slate-500">This class does not contain any student registrations yet.</p>
                    </div>
                `;
            }
        }

        async function selectStudent(student, shouldSetSelected = true) {
            if (shouldSetSelected) {
                state.selectedStudentReg = student.reg_number;
            }
            renderStudentList();
            setLoading(reportContentEl, 'Loading report card for ' + student.full_name + '...');
            const data = await fetchJson(`admin_full_report.php?ajax=get_student_report&year=${encodeURIComponent(state.selectedYear)}&class_id=${encodeURIComponent(state.selectedClassId)}&reg_number=${encodeURIComponent(student.reg_number)}`);
            if (!data.success) {
                throw new Error(data.message || 'Unable to load marks report.');
            }
            renderSingleReport(data.student, data.report);
        }

        fullClassReportBtn.addEventListener('click', async () => {
            if (!state.selectedYear || !state.selectedClassId) return;
            setLoading(reportContentEl, 'Generating full class report for ' + state.selectedClassName + '...');
            const data = await fetchJson(`admin_full_report.php?ajax=get_class_full_report&year=${encodeURIComponent(state.selectedYear)}&class_id=${encodeURIComponent(state.selectedClassId)}`);
            if (!data.success) {
                reportContentEl.innerHTML = `<div class="text-red-500 font-bold py-8 text-center">${data.message}</div>`;
                return;
            }
            renderClassReport(data.class_name, data.reports);
        });

        // ----------------------------------------------------------
        // NEW: Class overview dashboard
        // ----------------------------------------------------------
        classOverviewBtn.addEventListener('click', renderClassOverview);

        async function renderClassOverview() {
            if (!state.selectedYear || !state.selectedClassId) return;
            setLoading(reportContentEl, 'Building class overview for ' + state.selectedClassName + '...');
            const data = await fetchJson(`admin_full_report.php?ajax=get_class_overview&year=${encodeURIComponent(state.selectedYear)}&class_id=${encodeURIComponent(state.selectedClassId)}`);
            if (!data.success) {
                reportContentEl.innerHTML = `<div class="text-red-500 font-bold py-8 text-center">${data.message}</div>`;
                return;
            }

            const statCards = `
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-5">
                    <div class="stat-card">
                        <i class="fa-solid fa-users stat-icon text-blue-500"></i>
                        <div class="text-[10px] font-extrabold uppercase tracking-[0.14em] text-slate-500">Total students</div>
                        <div class="text-2xl font-black text-slate-900 mt-1">${data.total}</div>
                    </div>
                    <div class="stat-card">
                        <i class="fa-solid fa-chart-line stat-icon text-indigo-500"></i>
                        <div class="text-[10px] font-extrabold uppercase tracking-[0.14em] text-slate-500">Class average</div>
                        <div class="text-2xl font-black text-slate-900 mt-1">${data.class_average}%</div>
                        <div class="mt-1">${gradePillHtml(data.class_average)}</div>
                    </div>
                    <div class="stat-card">
                        <i class="fa-solid fa-arrow-up stat-icon text-emerald-500"></i>
                        <div class="text-[10px] font-extrabold uppercase tracking-[0.14em] text-slate-500">Promoted</div>
                        <div class="text-2xl font-black text-emerald-600 mt-1">${data.promoted}</div>
                    </div>
                    <div class="stat-card">
                        <i class="fa-solid fa-rotate-left stat-icon text-red-500"></i>
                        <div class="text-[10px] font-extrabold uppercase tracking-[0.14em] text-slate-500">Repeated</div>
                        <div class="text-2xl font-black text-red-600 mt-1">${data.repeated}</div>
                    </div>
                </div>
            `;

            const topHtml = (data.top || []).map((t, idx) => {
                const medals = ['🥇', '🥈', '🥉'];
                return `
                    <div class="flex items-center justify-between border-b border-slate-100 last:border-b-0 py-2.5">
                        <div class="flex items-center gap-2">
                            <span class="text-lg">${medals[idx] || ''}</span>
                            <div>
                                <div class="text-xs font-extrabold text-slate-800">${t.name}</div>
                                <div class="text-[10px] text-slate-500">Reg: ${t.reg}</div>
                            </div>
                        </div>
                        ${gradePillHtml(t.percentage)}
                    </div>
                `;
            }).join('') || '<div class="text-xs text-slate-400 py-4 text-center">No marks recorded yet.</div>';

            const subjectHtml = (data.subject_averages || []).map(sa => `
                <div class="mb-3">
                    <div class="flex items-center justify-between mb-1">
                        <span class="text-xs font-bold text-slate-700">${sa.subject}</span>
                        <span class="text-[10px] font-extrabold" style="color:${sa.grade.color}">${sa.average}% &middot; ${sa.grade.grade}</span>
                    </div>
                    <div class="subject-bar-track">
                        <div class="subject-bar-fill" style="width:${Math.min(sa.average, 100)}%; background:${sa.grade.color};"></div>
                    </div>
                </div>
            `).join('') || '<div class="text-xs text-slate-400 py-4 text-center">No subject marks recorded yet.</div>';

            const container = document.createElement('div');
            container.innerHTML = `
                ${statCards}
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <div class="term-box-like border border-slate-200 rounded-2xl p-4">
                        <div class="text-xs font-extrabold uppercase tracking-[0.14em] text-slate-500 mb-2"><i class="fa-solid fa-trophy text-amber-500 mr-1"></i> Top performers</div>
                        ${topHtml}
                    </div>
                    <div class="term-box-like border border-slate-200 rounded-2xl p-4">
                        <div class="text-xs font-extrabold uppercase tracking-[0.14em] text-slate-500 mb-2"><i class="fa-solid fa-scale-balanced text-indigo-500 mr-1"></i> Subject averages</div>
                        ${subjectHtml}
                    </div>
                </div>
            `;
            reportContentEl.innerHTML = '';
            reportContentEl.appendChild(container);
        }

        // ----------------------------------------------------------
        // NEW: Sortable / printable class ranking table
        // ----------------------------------------------------------
        rankingTableBtn.addEventListener('click', renderRankingTable);

        function renderRankingTable() {
            if (!state.students.length) {
                reportContentEl.innerHTML = '<div class="text-center py-12 text-slate-400 text-xs font-bold">No students to rank yet.</div>';
                return;
            }

            const ranked = [...state.students].sort((a, b) => {
                const pa = a.percentage === null || a.percentage === undefined ? -1 : a.percentage;
                const pb = b.percentage === null || b.percentage === undefined ? -1 : b.percentage;
                return pb - pa;
            });

            const rowsHtml = ranked.map((s, idx) => {
                const badge = decisionLabel(s.decision);
                const hasScore = s.percentage !== null && s.percentage !== undefined;
                const g = hasScore ? gradeInfo(s.percentage) : null;
                return `
                    <tr>
                        <td class="font-black">${hasScore ? s.rank : '-'}</td>
                        <td class="text-left-imp font-bold">${s.full_name}</td>
                        <td>${s.reg_number}</td>
                        <td>${hasScore ? s.percentage + '%' : '-'}</td>
                        <td>${hasScore ? `<span class="grade-pill" style="background:${g.bg};color:${g.color};">${g.grade}</span>` : '-'}</td>
                        <td><span class="status-pill ${badge.cls}"><i class="fa-solid ${badge.icon}"></i> ${badge.text}</span></td>
                    </tr>
                `;
            }).join('');

            const container = document.createElement('div');
            container.innerHTML = `
                <div class="no-print mb-4 flex justify-between items-center bg-slate-50 p-3 rounded-xl border border-slate-200">
                    <div class="text-xs font-bold text-slate-700">Class ranking for <strong>${state.selectedClassName}</strong> &middot; ${state.selectedYear}</div>
                    <button onclick="window.print()" class="bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold px-4 py-2 rounded-xl shadow inline-flex items-center gap-2">
                        <i class="fa-solid fa-print"></i> Print Ranking Sheet
                    </button>
                </div>
                <table class="rank-table rank-table-print w-full border border-slate-200 rounded-xl overflow-hidden">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th class="text-left-imp">Student name</th>
                            <th>Reg / No</th>
                            <th>Overall %</th>
                            <th>Grade</th>
                            <th>Decision</th>
                        </tr>
                    </thead>
                    <tbody>${rowsHtml}</tbody>
                </table>
            `;
            reportContentEl.innerHTML = '';
            reportContentEl.appendChild(container);
        }

        // ----------------------------------------------------------
        // NEW: Export current class list (with decisions) to CSV
        // ----------------------------------------------------------
        exportCsvBtn.addEventListener('click', () => {
            if (!state.students.length) return;
            const header = ['Rank', 'Full Name', 'Reg Number', 'Username', 'Overall %', 'Grade', 'Decision', 'Observation'];
            const rows = [...state.students]
                .sort((a, b) => (b.percentage ?? -1) - (a.percentage ?? -1))
                .map(s => {
                    const hasScore = s.percentage !== null && s.percentage !== undefined;
                    const g = hasScore ? gradeInfo(s.percentage) : null;
                    return [
                        hasScore ? s.rank : '',
                        s.full_name,
                        s.reg_number,
                        s.username || '',
                        hasScore ? s.percentage : '',
                        g ? g.grade : '',
                        s.decision || 'pending',
                        (s.observation || '').replace(/(\r\n|\n|\r)/g, ' ')
                    ];
                });

            const csvLines = [header, ...rows].map(r =>
                r.map(field => `"${String(field).replace(/"/g, '""')}"`).join(',')
            );
            const csvContent = csvLines.join('\n');
            const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = `${(state.selectedClassName || 'class')}_${(state.selectedYear || '')}_report_summary.csv`.replace(/\s+/g, '_');
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            URL.revokeObjectURL(url);
        });

        // ----------------------------------------------------------
        // Decision editor (Promote / Repeat) + save via AJAX
        // ----------------------------------------------------------

        function buildDecisionEditorHtml(regNumber, decision, overallPercentage, overallGrade) {
            const regId = 'd_' + String(regNumber).replace(/[^a-zA-Z0-9]/g, '_');
            const isPromoted = decision && decision.decision === 'promoted';
            const isRepeated = decision && decision.decision === 'repeated';
            const observationText = (decision && decision.observation) ? decision.observation : '';
            const badge = decisionLabel(decision ? decision.decision : null);

            const suggestedRemark = `${overallGrade.remark} performance this year (${overallPercentage}% overall, grade ${overallGrade.grade}).`;

            return `
                <div class="no-print decision-editor bg-white border border-slate-300 p-3 mb-3 w-full max-w-[800px] shadow-sm" data-reg="${regNumber}" data-suggested-remark="${suggestedRemark.replace(/"/g, '&quot;')}">
                    <div class="flex items-center justify-between mb-2">
                        <div class="text-xs font-extrabold uppercase tracking-wider text-slate-600">
                            <i class="fa-solid fa-gavel mr-1 text-blue-600"></i> Promotion decision
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="grade-pill" style="background:${overallGrade.bg};color:${overallGrade.color};">Overall: ${overallGrade.grade} &middot; ${overallPercentage}%</span>
                            <span class="decision-status status-pill ${badge.cls}"><i class="fa-solid ${badge.icon}"></i> ${badge.text}</span>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-3 mb-2">
                        <label class="decision-radio-label inline-flex items-center gap-2 text-xs font-bold text-emerald-700 cursor-pointer">
                            <input type="radio" name="decision_${regId}" value="promoted" class="decision-radio" ${isPromoted ? 'checked' : ''}>
                            <span><i class="fa-solid fa-arrow-up mr-1"></i>Promote to next class</span>
                        </label>
                        <label class="decision-radio-label inline-flex items-center gap-2 text-xs font-bold text-red-700 cursor-pointer">
                            <input type="radio" name="decision_${regId}" value="repeated" class="decision-radio" ${isRepeated ? 'checked' : ''}>
                            <span><i class="fa-solid fa-rotate-left mr-1"></i>Repeat this class</span>
                        </label>
                        <button type="button" class="suggest-chip suggest-remark-btn"><i class="fa-solid fa-wand-magic-sparkles mr-1"></i>Suggest remark</button>
                    </div>
                    <textarea class="decision-observation w-full text-xs border border-slate-300 rounded-lg p-2 focus:outline-none focus:ring-2 focus:ring-blue-500" rows="2" placeholder="Observation for the report card (optional)...">${observationText}</textarea>
                    <div class="flex items-center justify-between mt-2">
                        <span class="decision-meta text-[10px] text-slate-400">${decision ? ('Last saved ' + (decision.updated_at || '') + (decision.updated_by ? ' by ' + decision.updated_by : '')) : 'Not decided yet'}</span>
                        <button type="button" class="save-decision-btn bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold px-3 py-1.5 rounded-lg inline-flex items-center gap-2">
                            <i class="fa-solid fa-floppy-disk"></i> Save decision
                        </button>
                    </div>
                </div>
            `;
        }

        function wireDecisionEditors(container) {
            if (container.dataset.decisionWired === '1') return;
            container.dataset.decisionWired = '1';

            container.addEventListener('click', async (e) => {
                const suggestBtn = e.target.closest('.suggest-remark-btn');
                if (suggestBtn) {
                    const editor = suggestBtn.closest('.decision-editor');
                    const textarea = editor.querySelector('.decision-observation');
                    if (textarea && !textarea.value.trim()) {
                        textarea.value = editor.dataset.suggestedRemark || '';
                    } else if (textarea) {
                        textarea.value = editor.dataset.suggestedRemark || '';
                    }
                    return;
                }

                const btn = e.target.closest('.save-decision-btn');
                if (!btn) return;

                const editor = btn.closest('.decision-editor');
                if (!editor) return;

                const reg = editor.dataset.reg;
                const radio = editor.querySelector('.decision-radio:checked');
                const observation = editor.querySelector('.decision-observation').value.trim();

                if (!radio) {
                    alert('Please choose "Promote" or "Repeat" before saving.');
                    return;
                }

                const originalHtml = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';

                try {
                    const params = new URLSearchParams({
                        ajax: 'save_decision',
                        year: state.selectedYear,
                        class_id: state.selectedClassId,
                        reg_number: reg,
                        decision: radio.value,
                        observation: observation
                    });
                    const data = await fetchJson('admin_full_report.php', { method: 'POST', body: params });
                    if (!data.success) {
                        throw new Error(data.message || 'Could not save the decision.');
                    }

                    const card = editor.nextElementSibling;
                    if (card && card.classList.contains('official-card')) {
                        card.querySelectorAll('.decision-box').forEach(box => {
                            box.textContent = (box.dataset.value === radio.value) ? '✓' : '';
                        });
                        const obsEl = card.querySelector('.decision-observation-text');
                        if (obsEl) obsEl.textContent = observation || '—';
                    }

                    const badge = decisionLabel(radio.value);
                    const statusEl = editor.querySelector('.decision-status');
                    if (statusEl) {
                        statusEl.className = `decision-status status-pill ${badge.cls}`;
                        statusEl.innerHTML = `<i class="fa-solid ${badge.icon}"></i> ${badge.text}`;
                    }
                    const metaEl = editor.querySelector('.decision-meta');
                    if (metaEl) {
                        metaEl.textContent = `Last saved ${data.decision.updated_at} by ${data.decision.updated_by}`;
                    }

                    const studentInState = state.students.find(s => String(s.reg_number) === String(reg));
                    if (studentInState) {
                        studentInState.decision = radio.value;
                        studentInState.observation = observation;
                    }
                    renderStudentList();
                    renderClassSummary();
                } catch (err) {
                    alert(err.message);
                } finally {
                    btn.disabled = false;
                    btn.innerHTML = originalHtml;
                }
            });
        }

        function buildReportHtml(student, report) {
            const subjects = report.subjects || [];
            const ranks = report.ranks || {};
            const overallPercentage = report.overall_percentage || 0;
            const overallGrade = report.overall_grade || gradeInfo(overallPercentage);

            let totMaxCat = 0, totMaxEx = 0, totMaxTot = 0;
            let totT1Cat = 0, totT1Ex = 0, totT1Tot = 0;
            let totT2Cat = 0, totT2Ex = 0, totT2Tot = 0;
            let totT3Cat = 0, totT3Ex = 0, totT3Tot = 0;
            let grandYearTot = 0;

            const rowsHtml = subjects.map(s => {
                totMaxCat += s.max_cat;
                totMaxEx += s.max_ex;
                totMaxTot += s.max_tot;

                totT1Cat += s.t1_cat; totT1Ex += s.t1_ex; totT1Tot += s.t1_tot;
                totT2Cat += s.t2_cat; totT2Ex += s.t2_ex; totT2Tot += s.t2_tot;
                totT3Cat += s.t3_cat; totT3Ex += s.t3_ex; totT3Tot += s.t3_tot;
                grandYearTot += s.year_tot;

                return `
                    <tr>
                        <td class="text-left-imp font-bold">${s.name}</td>
                        <td>${s.max_cat || '-'}</td>
                        <td>${s.max_ex || '-'}</td>
                        <td class="font-bold">${s.max_tot || '-'}</td>
                        <td>${s.has_t1 ? s.t1_cat : '-'}</td>
                        <td>${s.has_t1 ? s.t1_ex : '-'}</td>
                        <td class="font-bold">${s.has_t1 ? s.t1_tot : '-'}</td>
                        <td>${s.has_t2 ? s.t2_cat : '-'}</td>
                        <td>${s.has_t2 ? s.t2_ex : '-'}</td>
                        <td class="font-bold">${s.has_t2 ? s.t2_tot : '-'}</td>
                        <td>${s.has_t3 ? s.t3_cat : '-'}</td>
                        <td>${s.has_t3 ? s.t3_ex : '-'}</td>
                        <td class="font-bold">${s.has_t3 ? s.t3_tot : '-'}</td>
                        <td class="font-bold">${s.year_tot || '-'}</td>
                        <td class="font-black">${s.grade ? s.grade.grade : '-'}</td>
                    </tr>
                `;
            }).join('');

            const t1Pct = totMaxTot > 0 ? ((totT1Tot / totMaxTot) * 100).toFixed(1) + '%' : '-';
            const t2Pct = totMaxTot > 0 ? ((totT2Tot / totMaxTot) * 100).toFixed(1) + '%' : '-';
            const t3Pct = totMaxTot > 0 ? ((totT3Tot / totMaxTot) * 100).toFixed(1) + '%' : '-';
            const overallPossibleYear = totMaxTot * 3;
            const yearPct = overallPossibleYear > 0 ? ((grandYearTot / overallPossibleYear) * 100).toFixed(1) + '%' : '-';

            const decision = report.decision || null;
            const isPromoted = decision && decision.decision === 'promoted';
            const isRepeated = decision && decision.decision === 'repeated';
            const observationText = (decision && decision.observation) ? decision.observation : '';

            const editorHtml = buildDecisionEditorHtml(student.reg_number, decision, overallPercentage, overallGrade);

            const officialCardHtml = `
                <div class="official-card w-full">
                    <!-- School Header Info -->
                    <div class="flex justify-between items-start mb-3 border-b-2 border-black pb-2">
                        <div class="flex items-center gap-3 text-left text-xs font-bold uppercase leading-tight">
                            <img src="/nyacyina/icon/image.png" alt="Kivuhills Academy logo" class="official-school-logo">
                            <div>
                                <div>GAKENKE DISTRICT</div>
                                <div>NYACYINA SECTOR</div>
                                <div class="text-sm font-extrabold mt-1">KIVUHILLS ACADEMY TSS</div>
                            </div>
                        </div>
                        <div class="text-right text-xs leading-tight">
                            <div><strong>Student:</strong> ${student.full_name || 'N/A'}</div>
                            <div><strong>Class:</strong> ${student.class_name || 'N/A'}</div>
                            <div><strong>Academic Year:</strong> ${state.selectedYear}</div>
                            <div><strong>Student Reg/No:</strong> ${student.reg_number || 'N/A'}</div>
                        </div>
                    </div>

                    <div class="text-center font-black text-lg tracking-wider underline mb-3">SCHOOL REPORT FORM</div>

                    <!-- Marks Grid Table -->
                    <table class="report-table mb-2">
                        <thead>
                            <tr>
                                <th rowspan="2" class="text-left-imp" style="width: 20%;">SUBJECTS</th>
                                <th colspan="3">MAXIMUM</th>
                                <th colspan="3">1<sup>ST</sup> TERM</th>
                                <th colspan="3">2<sup>ND</sup> TERM</th>
                                <th colspan="3">3<sup>RD</sup> TERM</th>
                                <th rowspan="2" style="width: 7%;">YEAR</th>
                                <th rowspan="2" style="width: 6%;">GRD</th>
                            </tr>
                            <tr>
                                <th>CAT</th><th>EX</th><th>TOT</th>
                                <th>CAT</th><th>EX</th><th>TOT</th>
                                <th>CAT</th><th>EX</th><th>TOT</th>
                                <th>CAT</th><th>EX</th><th>TOT</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${rowsHtml}
                            <tr class="font-bold bg-slate-50">
                                <td class="text-left-imp">TOTAL MARKS</td>
                                <td>${totMaxCat}</td>
                                <td>${totMaxEx}</td>
                                <td>${totMaxTot}</td>
                                <td>${totT1Cat}</td>
                                <td>${totT1Ex}</td>
                                <td>${totT1Tot}</td>
                                <td>${totT2Cat}</td>
                                <td>${totT2Ex}</td>
                                <td>${totT2Tot}</td>
                                <td>${totT3Cat}</td>
                                <td>${totT3Ex}</td>
                                <td>${totT3Tot}</td>
                                <td>${grandYearTot}</td>
                                <td>${overallGrade.grade}</td>
                            </tr>
                            <tr>
                                <td class="text-left-imp font-bold">PERCENTAGE</td>
                                <td colspan="3">-</td>
                                <td colspan="3" class="font-bold">${t1Pct}</td>
                                <td colspan="3" class="font-bold">${t2Pct}</td>
                                <td colspan="3" class="font-bold">${t3Pct}</td>
                                <td class="font-bold">${yearPct}</td>
                                <td>-</td>
                            </tr>
                            <tr>
                                <td class="text-left-imp font-bold">POSITION</td>
                                <td colspan="3">-</td>
                                <td colspan="3">${ranks.t1 !== '-' ? ranks.t1 + ' / ' + ranks.total_students : '-'}</td>
                                <td colspan="3">${ranks.t2 !== '-' ? ranks.t2 + ' / ' + ranks.total_students : '-'}</td>
                                <td colspan="3">${ranks.t3 !== '-' ? ranks.t3 + ' / ' + ranks.total_students : '-'}</td>
                                <td>${ranks.year !== '-' ? ranks.year + ' / ' + ranks.total_students : '-'}</td>
                                <td>-</td>
                            </tr>
                            <tr>
                                <td class="text-left-imp font-bold">Teacher's Signature</td>
                                <td colspan="3"></td>
                                <td colspan="3"></td>
                                <td colspan="3"></td>
                                <td colspan="3"></td>
                                <td></td>
                                <td></td>
                            </tr>
                            <tr>
                                <td class="text-left-imp font-bold">Parent's Signature</td>
                                <td colspan="3"></td>
                                <td colspan="3"></td>
                                <td colspan="3"></td>
                                <td colspan="3"></td>
                                <td></td>
                                <td></td>
                            </tr>
                        </tbody>
                    </table>

                    <!-- End of Year Decision Section -->
                    <div class="border border-black p-2 mt-2 text-xs">
                        <div class="font-bold underline mb-1">END OF YEAR EVALUATION AND DECISION</div>
                        <div class="flex items-center gap-6 mt-1">
                            <label class="inline-flex items-center gap-1 font-bold">
                                <span class="w-4 h-4 border border-black inline-block text-center leading-3 decision-box" data-value="promoted">${isPromoted ? '✓' : ''}</span> Promoted
                            </label>
                            <label class="inline-flex items-center gap-1 font-bold">
                                <span class="w-4 h-4 border border-black inline-block text-center leading-3 decision-box" data-value="repeated">${isRepeated ? '✓' : ''}</span> Repeat
                            </label>
                            <span class="font-bold">Overall grade: ${overallGrade.grade} (${overallGrade.remark})</span>
                        </div>
                        <div class="mt-3 flex justify-between items-end">
                            <div><strong>Observation:</strong> <span class="decision-observation-text">${observationText || '—'}</span></div>
                            <div class="text-right">
                                <div>Done at Nyacyina, ....../...... / 20.....</div>
                                <div class="font-bold mt-4">Headmaster's Stamp &amp; Signature</div>
                            </div>
                        </div>
                    </div>
                </div>
            `;

            return editorHtml + officialCardHtml;
        }

        function renderSingleReport(student, report) {
            const cardContainer = document.createElement('div');
            cardContainer.className = 'w-full flex flex-col items-center';

            cardContainer.innerHTML = `
                <div class="no-print mb-4 w-full max-w-[800px] flex justify-end">
                    <button onclick="window.print()" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold px-4 py-2 rounded-xl shadow inline-flex items-center gap-2">
                        <i class="fa-solid fa-print"></i> Print Report Card
                    </button>
                </div>
                ${buildReportHtml(student, report)}
            `;

            reportContentEl.innerHTML = '';
            reportContentEl.appendChild(cardContainer);
            wireDecisionEditors(reportContentEl);
        }

        function renderClassReport(className, reports) {
            const container = document.createElement('div');
            container.className = 'w-full flex flex-col items-center';

            const printHeader = `
                <div class="no-print mb-4 w-full max-w-[800px] flex justify-between items-center bg-blue-50 p-3 rounded-xl border border-blue-200">
                    <div class="text-xs font-bold text-blue-900">
                        Showing all ${reports.length} student reports for class <strong>${className}</strong>. Save each student's decision, then print.
                    </div>
                    <button onclick="window.print()" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold px-4 py-2 rounded-xl shadow inline-flex items-center gap-2">
                        <i class="fa-solid fa-print"></i> Print Entire Class Reports
                    </button>
                </div>
            `;

            const cardsHtml = reports.map(r => buildReportHtml(r.student, r.report)).join('');
            container.innerHTML = printHeader + cardsHtml;

            reportContentEl.innerHTML = '';
            reportContentEl.appendChild(container);
            wireDecisionEditors(reportContentEl);
        }

        document.getElementById('resetBtn').addEventListener('click', resetView);

        loadYears().catch(err => {
            reportContentEl.innerHTML = `
                <div class="text-center py-12 text-red-500">
                    <i class="fa-solid fa-triangle-exclamation text-4xl mb-3 block"></i>
                    <div class="text-xs sm:text-sm font-bold uppercase tracking-[0.18em]">Could not load report</div>
                    <p class="mt-2 text-sm">${err.message}</p>
                </div>
            `;
        });
    </script>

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

            <!-- Floating Chat Button -->
            <button
                id="openChatBtn"
                onclick="openChatAndResetBadge()"
                style="
                    position: relative;
                    background: #ffffff;
                    border: 2px solid #e5e7eb;
                    border-radius: 50%;
                    width: 60px;
                    height: 60px;
                    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
                    cursor: pointer;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    transition: transform 0.2s ease, box-shadow 0.2s ease;
                    outline: none;
                    z-index: 99999;
                    overflow: hidden;
                    padding: 0;
                "
                onmouseover="this.style.transform='scale(1.08)'"
                onmouseout="this.style.transform='scale(1)'"
            >
                <img src="/nyacyina/logo.jpg" alt="Chat" style="width: 100%; height: 100%; object-fit: cover;">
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

    if ("Notification" in window && Notification.permission !== "granted" && Notification.permission !== "denied") {
        Notification.requestPermission();
    }

    function openChatAndResetBadge() {
        sessionStorage.setItem('chat_return_url', window.location.href);

        const badge = document.getElementById('unreadBadge');
        if (badge) {
            badge.innerText = '0';
            badge.style.display = 'none';
        }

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

                const badge = document.getElementById('unreadBadge');
                if (badge) {
                    if (unreadCount > 0) {
                        badge.innerText = unreadCount > 99 ? '99+' : unreadCount;
                        badge.style.display = 'flex';
                    }
                }

                if (latestNewMsg) {
                    showToastNotification(latestNewMsg);
                    triggerBrowserNotification(latestNewMsg);
                }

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

    function triggerBrowserNotification(msg) {
        if ("Notification" in window && Notification.permission === "granted") {
            const sender = msg.sender_name ? `${msg.sender_name} (${msg.sender_role})` : 'New Message';
            let bodyText = msg.message;
            if (!bodyText && msg.media_type) {
                bodyText = `Sent a ${msg.media_type}`;
            }

            const notification = new Notification(sender, {
                body: bodyText || 'You received a new message',
                icon: '../nyacyina/logo.jpg'
            });

            notification.onclick = function() {
                window.focus();
                openChatAndResetBadge();
            };
        }
    }

    checkChatNotifications();
    setInterval(checkChatNotifications, 5000);
    </script>
</body>
</html>