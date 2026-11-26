<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['deputy_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

require_once __DIR__ . '/../db.php';

function deputySafePathPart($value)
{
    $value = preg_replace('/[^a-zA-Z0-9\-_]/', '_', trim((string) $value));
    $value = preg_replace('/_+/', '_', $value);
    return trim($value, '_');
}

function deputyFindMarksCsv($year, $term, $className, $subjectName, $categoryName)
{
    $folder = __DIR__ . '/../admin/data/marks/'
        . deputySafePathPart($year) . DIRECTORY_SEPARATOR
        . deputySafePathPart($term) . DIRECTORY_SEPARATOR
        . deputySafePathPart($className) . DIRECTORY_SEPARATOR
        . deputySafePathPart($subjectName);

    if (!is_dir($folder)) {
        return null;
    }

    $category = deputySafePathPart($categoryName);
    $candidates = glob($folder . DIRECTORY_SEPARATOR . $category . '_*.csv') ?: [];
    $legacy = $folder . DIRECTORY_SEPARATOR . $category . '.csv';
    if (is_file($legacy)) {
        $candidates[] = $legacy;
    }
    if (!$candidates) {
        return null;
    }

    usort($candidates, function ($left, $right) {
        return filemtime($right) <=> filemtime($left);
    });
    return $candidates[0];
}

function deputyReadScores($path)
{
    $scores = [];
    $handle = fopen($path, 'r');
    if ($handle === false) {
        error_log('Unable to open deputy marks CSV: ' . $path);
        return $scores;
    }
    fgetcsv($handle);
    while (($row = fgetcsv($handle)) !== false) {
        $registration = trim((string) ($row[0] ?? ''));
        $studentName = trim((string) ($row[1] ?? ''));
        $rawScore = trim((string) ($row[2] ?? ''));
        if ($registration === '' || $rawScore === '' || !is_numeric($rawScore)) {
            continue;
        }
        $scores[$registration] = [
            'name' => $studentName,
            'score' => (float) $rawScore,
        ];
    }
    fclose($handle);
    return $scores;
}

function deputyOrderedTerms($terms)
{
    usort($terms, function ($left, $right) {
        $leftTerm = preg_match('/term\s*(\d+)/i', $left, $leftMatch) ? (int) $leftMatch[1] : 99;
        $rightTerm = preg_match('/term\s*(\d+)/i', $right, $rightMatch) ? (int) $rightMatch[1] : 99;
        if ($leftTerm !== $rightTerm) {
            return $leftTerm <=> $rightTerm;
        }
        return strcasecmp($left, $right);
    });
    return $terms;
}

function deputyReadRoster($year, $className)
{
    $path = __DIR__ . '/../admin/data/information/'
        . deputySafePathPart($year) . DIRECTORY_SEPARATOR
        . deputySafePathPart($className) . DIRECTORY_SEPARATOR
        . 'students.csv';
    if (!is_file($path) || ($handle = fopen($path, 'r')) === false) {
        return [];
    }

    fgetcsv($handle);
    $students = [];
    while (($row = fgetcsv($handle)) !== false) {
        $registration = trim((string) ($row[1] ?? ''));
        $name = trim((string) ($row[2] ?? ''));
        if ($registration !== '') {
            $students[$registration] = $name;
        }
    }
    fclose($handle);
    return $students;
}

function deputyCategorySubjectUsage(PDO $pdo, $categoryId)
{
    $usageStmt = $pdo->query(
        'SELECT DISTINCT usage_map.subject_id, c.category_id, c.id AS class_id, c.class_name, s.subject_name
         FROM (
             SELECT class_id, subject_id FROM class_subjects
             UNION
             SELECT class_id, subject_id FROM cat_marks WHERE subject_id IS NOT NULL
         ) usage_map
         INNER JOIN classes c ON c.id = usage_map.class_id
         INNER JOIN subjects s ON s.id = usage_map.subject_id
         ORDER BY s.subject_name, c.class_name'
    );
    $usageBySubject = [];
    foreach ($usageStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $subjectId = (int) $row['subject_id'];
        if (!isset($usageBySubject[$subjectId])) {
            $usageBySubject[$subjectId] = [
                'id' => $subjectId,
                'name' => $row['subject_name'],
                'category_ids' => [],
                'class_ids' => [],
                'classes' => [],
            ];
        }
        $categoryKey = $row['category_id'] === null ? 0 : (int) $row['category_id'];
        $usageBySubject[$subjectId]['category_ids'][$categoryKey] = true;
        $classId = (int) $row['class_id'];
        $usageBySubject[$subjectId]['class_ids'][$classId] = true;
        $usageBySubject[$subjectId]['classes'][$classId] = $row['class_name'];
    }

    $categorySubjects = [];
    foreach ($usageBySubject as $subjectId => $usage) {
        if (!isset($usage['category_ids'][(int) $categoryId])) {
            continue;
        }
        $categorySubjects[$subjectId] = [
            'id' => (int) $subjectId,
            'name' => $usage['name'],
            'classes' => array_values($usage['classes']),
            'can_manage' => count($usage['category_ids']) === 1,
        ];
    }
    return $categorySubjects;
}

function deputyReadTeacherAssignments(PDO $pdo, array $categorySubjects)
{
    if (!$categorySubjects) {
        return [];
    }
    $subjectIds = array_map('intval', array_keys($categorySubjects));
    $placeholders = implode(',', array_fill(0, count($subjectIds), '?'));
    $stmt = $pdo->prepare(
        "SELECT sta.id AS assignment_id, sta.subject_id, sta.teacher_id, sta.is_active,
                t.full_name AS teacher_name, t.username AS teacher_username, t.profile_image
         FROM subject_teacher_assignments sta
         INNER JOIN teachers t ON t.id = sta.teacher_id
         WHERE sta.subject_id IN ($placeholders) AND sta.is_active = 1
         ORDER BY t.full_name, sta.subject_id"
    );
    $stmt->execute($subjectIds);
    $assignments = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $assignment) {
        $subjectId = (int) $assignment['subject_id'];
        $assignments[] = [
            'assignment_id' => (int) $assignment['assignment_id'],
            'subject_id' => $subjectId,
            'subject_name' => $categorySubjects[$subjectId]['name'],
            'teacher_id' => (int) $assignment['teacher_id'],
            'teacher_name' => $assignment['teacher_name'],
            'teacher_username' => $assignment['teacher_username'],
            'profile_image' => $assignment['profile_image'] ?? '',
            'classes' => $categorySubjects[$subjectId]['classes'],
            'can_manage' => $categorySubjects[$subjectId]['can_manage'],
        ];
    }
    return $assignments;
}

function deputyReadAttendance(array $classes, $selectedClassId)
{
    $classIdsByName = [];
    $byClass = [];
    foreach ($classes as $class) {
        $classId = (int) $class['id'];
        $classIdsByName[strtolower(trim($class['class_name']))] = $classId;
        $byClass[$classId] = [
            'class_id' => $classId,
            'class_name' => $class['class_name'],
            'records' => 0,
            'present' => 0,
            'absent' => 0,
            'late' => 0,
            'sessions' => [],
        ];
    }

    $overall = ['records' => 0, 'present' => 0, 'absent' => 0, 'late' => 0, 'sessions' => []];
    foreach (glob(__DIR__ . '/../teacher/attendance/*.csv') ?: [] as $path) {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            error_log('Unable to read deputy attendance CSV: ' . $path);
            continue;
        }
        $headers = fgetcsv($handle);
        if (!is_array($headers)) {
            fclose($handle);
            continue;
        }
        $headerIndex = [];
        foreach ($headers as $index => $header) {
            $headerIndex[strtolower(trim((string) $header))] = $index;
        }
        if (!isset($headerIndex['class'], $headerIndex['status'])) {
            fclose($handle);
            continue;
        }

        while (($row = fgetcsv($handle)) !== false) {
            $className = trim((string) ($row[$headerIndex['class']] ?? ''));
            $classKey = strtolower($className);
            if (!isset($classIdsByName[$classKey])) {
                continue;
            }
            $classId = $classIdsByName[$classKey];
            $status = strtolower(trim((string) ($row[$headerIndex['status']] ?? '')));
            if (!isset($byClass[$classId][$status])) {
                continue;
            }
            $byClass[$classId]['records']++;
            $byClass[$classId][$status]++;
            $byClass[$classId]['sessions'][basename($path)] = true;
            $overall['records']++;
            $overall[$status]++;
            $overall['sessions'][basename($path)] = true;
        }
        fclose($handle);
    }

    $classSummaries = [];
    foreach ($byClass as $classId => $summary) {
        $summary['session_count'] = count($summary['sessions']);
        unset($summary['sessions']);
        $summary['present_rate'] = $summary['records'] > 0
            ? round(($summary['present'] / $summary['records']) * 100, 1)
            : null;
        $classSummaries[] = $summary;
        if ((int) $selectedClassId === 0 || (int) $selectedClassId === (int) $classId) {
            foreach (['records', 'present', 'absent', 'late'] as $key) {
                $overall['selected_' . $key] = ($overall['selected_' . $key] ?? 0) + $summary[$key];
            }
            $overall['selected_sessions'] = ($overall['selected_sessions'] ?? 0) + $summary['session_count'];
        }
    }
    $records = (int) ($overall['selected_records'] ?? 0);
    return [
        'records' => $records,
        'present' => (int) ($overall['selected_present'] ?? 0),
        'absent' => (int) ($overall['selected_absent'] ?? 0),
        'late' => (int) ($overall['selected_late'] ?? 0),
        'sessions' => (int) ($overall['selected_sessions'] ?? 0),
        'present_rate' => $records > 0
            ? round(((int) $overall['selected_present'] / $records) * 100, 1)
            : null,
        'by_class' => $classSummaries,
    ];
}

try {
    $deputyStmt = $pdo->prepare(
        'SELECT d.category_id, cc.category_name
         FROM deputies d
         LEFT JOIN class_categories cc ON cc.id = d.category_id
         WHERE d.id = ?
         LIMIT 1'
    );
    $deputyStmt->execute([(int) $_SESSION['deputy_id']]);
    $deputy = $deputyStmt->fetch(PDO::FETCH_ASSOC);
    if (!$deputy || empty($deputy['category_id'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'No class category is assigned to this deputy account.']);
        exit();
    }

    $categoryId = (int) $deputy['category_id'];
    $classesStmt = $pdo->prepare(
        'SELECT id, class_name FROM classes WHERE category_id = ? ORDER BY class_name'
    );
    $classesStmt->execute([$categoryId]);
    $classes = $classesStmt->fetchAll(PDO::FETCH_ASSOC);
    $categorySubjects = deputyCategorySubjectUsage($pdo, $categoryId);

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $csrfToken = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (!isset($_SESSION['deputy_csrf']) || !hash_equals($_SESSION['deputy_csrf'], $csrfToken)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Your session expired. Reload the page and try again.']);
            exit();
        }
        if (!is_array($input)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid request data.']);
            exit();
        }

        $action = (string) ($input['action'] ?? '');
        if ($action === 'assign_teacher') {
            $subjectId = filter_var($input['subject_id'] ?? null, FILTER_VALIDATE_INT);
            $teacherId = filter_var($input['teacher_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$subjectId || !$teacherId || !isset($categorySubjects[$subjectId])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Choose a valid subject and teacher.']);
                exit();
            }
            if (!$categorySubjects[$subjectId]['can_manage']) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'This subject is shared across categories and must be managed by an administrator.']);
                exit();
            }
            $teacherCheck = $pdo->prepare('SELECT id FROM teachers WHERE id = ? LIMIT 1');
            $teacherCheck->execute([$teacherId]);
            if (!$teacherCheck->fetchColumn()) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'The selected teacher no longer exists.']);
                exit();
            }

            $pdo->beginTransaction();
            $existingStmt = $pdo->prepare(
                'SELECT id, is_active FROM subject_teacher_assignments
                 WHERE subject_id = ? AND teacher_id = ? ORDER BY id DESC LIMIT 1 FOR UPDATE'
            );
            $existingStmt->execute([$subjectId, $teacherId]);
            $existing = $existingStmt->fetch(PDO::FETCH_ASSOC);
            if ($existing && (int) $existing['is_active'] === 1) {
                $pdo->rollBack();
                http_response_code(409);
                echo json_encode(['success' => false, 'message' => 'This teacher is already assigned to that subject.']);
                exit();
            }
            if ($existing) {
                $saveStmt = $pdo->prepare(
                    'UPDATE subject_teacher_assignments
                     SET is_active = 1, assigned_at = NOW(), assigned_by = NULL
                     WHERE id = ?'
                );
                $saveStmt->execute([(int) $existing['id']]);
            } else {
                $saveStmt = $pdo->prepare(
                    'INSERT INTO subject_teacher_assignments (subject_id, teacher_id, assigned_by, assigned_at, is_active)
                     VALUES (?, ?, NULL, NOW(), 1)'
                );
                $saveStmt->execute([$subjectId, $teacherId]);
            }
            $pdo->commit();
            echo json_encode(['success' => true, 'message' => 'Teacher assigned to the category subject.']);
            exit();
        }

        if ($action === 'remove_teacher') {
            $assignmentId = filter_var($input['assignment_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$assignmentId || $assignmentId < 1) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Choose a valid assignment to remove.']);
                exit();
            }
            $assignmentStmt = $pdo->prepare(
                'SELECT subject_id FROM subject_teacher_assignments WHERE id = ? AND is_active = 1 LIMIT 1'
            );
            $assignmentStmt->execute([$assignmentId]);
            $subjectId = (int) $assignmentStmt->fetchColumn();
            if (!$subjectId || !isset($categorySubjects[$subjectId])) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'That assignment is not available in your category.']);
                exit();
            }
            if (!$categorySubjects[$subjectId]['can_manage']) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'This subject is shared across categories and must be managed by an administrator.']);
                exit();
            }
            $removeStmt = $pdo->prepare(
                'UPDATE subject_teacher_assignments SET is_active = 0 WHERE id = ? AND is_active = 1'
            );
            $removeStmt->execute([$assignmentId]);
            echo json_encode(['success' => true, 'message' => 'Teacher assignment removed from this category subject.']);
            exit();
        }

        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Unknown assignment action.']);
        exit();
    }

    $teacherAssignments = deputyReadTeacherAssignments($pdo, $categorySubjects);
    $teachers = $pdo->query('SELECT id, full_name, username FROM teachers ORDER BY full_name')->fetchAll(PDO::FETCH_ASSOC);
    $attendance = deputyReadAttendance($classes, (int) ($_GET['class_id'] ?? 0));

    $yearStmt = $pdo->prepare(
        "SELECT DISTINCT cm.year
         FROM cat_marks cm
         INNER JOIN classes c ON c.id = cm.class_id
         WHERE c.category_id = ? AND cm.year IS NOT NULL AND cm.year <> ''
         ORDER BY cm.year DESC"
    );
    $yearStmt->execute([$categoryId]);
    $yearRows = $yearStmt->fetchAll(PDO::FETCH_COLUMN);
    $activeTermFile = __DIR__ . '/../admin/data/active_term.txt';
    $activeTerm = is_file($activeTermFile) ? trim((string) file_get_contents($activeTermFile)) : '';
    $activeYear = strpos($activeTerm, ' - ') !== false ? trim(explode(' - ', $activeTerm, 2)[0]) : '';
    if (!$yearRows) {
        foreach (glob(__DIR__ . '/../admin/data/information/*', GLOB_ONLYDIR) ?: [] as $yearDirectory) {
            $yearRows[] = basename($yearDirectory);
        }
        rsort($yearRows, SORT_NATURAL);
    }
    if ($activeYear !== '' && !in_array($activeYear, $yearRows, true)) {
        array_unshift($yearRows, $activeYear);
    }
    $year = trim((string) ($_GET['year'] ?? ''));
    if ($year === '' || !in_array($year, $yearRows, true)) {
        $year = in_array($activeYear, $yearRows, true) ? $activeYear : (string) ($yearRows[0] ?? date('Y'));
    }

    $classId = (int) ($_GET['class_id'] ?? 0);
    $validClassIds = array_map('intval', array_column($classes, 'id'));
    if ($classId !== 0 && !in_array($classId, $validClassIds, true)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid class filter']);
        exit();
    }

    $termStmt = $pdo->prepare(
        "SELECT DISTINCT cm.term
         FROM cat_marks cm
         INNER JOIN classes c ON c.id = cm.class_id
         WHERE c.category_id = ? AND cm.year = ? AND cm.term IS NOT NULL AND cm.term <> ''"
    );
    $termStmt->execute([$categoryId, $year]);
    $terms = deputyOrderedTerms($termStmt->fetchAll(PDO::FETCH_COLUMN));
    $term = trim((string) ($_GET['term'] ?? 'All'));
    if ($term !== 'All' && !in_array($term, $terms, true)) {
        $term = 'All';
    }

    $sql = "
        SELECT cm.category_name, cm.total_marks, cm.class_id, cm.subject_id, cm.year, cm.term,
               c.class_name, s.subject_name
        FROM cat_marks cm
        INNER JOIN classes c ON c.id = cm.class_id
        INNER JOIN subjects s ON s.id = cm.subject_id
        WHERE cm.year = ? AND c.category_id = ?
    ";
    $params = [$year, $categoryId];
    $sql .= ' ORDER BY cm.term, c.class_name, s.subject_name, cm.category_name';
    $categoryStmt = $pdo->prepare($sql);
    $categoryStmt->execute($params);
    $categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);

    $allAssessmentScores = [];
    foreach ($categories as $category) {
        $maximum = (float) $category['total_marks'];
        if ($maximum <= 0) {
            continue;
        }
        $path = deputyFindMarksCsv(
            $category['year'],
            $category['term'],
            $category['class_name'],
            $category['subject_name'],
            $category['category_name']
        );
        if ($path === null) {
            continue;
        }
        $scores = deputyReadScores($path);
        foreach ($scores as $registration => $scoreRecord) {
            $score = $scoreRecord['score'];
            if ($score < 0 || $score > $maximum) {
                continue;
            }
            $allAssessmentScores[] = [
                'class_id' => (int) $category['class_id'],
                'class_name' => $category['class_name'],
                'subject_id' => (int) $category['subject_id'],
                'subject_name' => $category['subject_name'],
                'category_name' => $category['category_name'],
                'year' => $category['year'],
                'term' => $category['term'],
                'maximum' => $maximum,
                'registration' => $registration,
                'student_name' => $scoreRecord['name'],
                'score' => $score,
            ];
        }
    }

    $filteredScores = array_values(array_filter($allAssessmentScores, function ($entry) use ($term, $classId) {
        return ($term === 'All' || $entry['term'] === $term)
            && ($classId === 0 || (int) $entry['class_id'] === $classId);
    }));
    $allScopeScores = array_values(array_filter($allAssessmentScores, function ($entry) use ($term) {
        return $term === 'All' || $entry['term'] === $term;
    }));

    $classTotals = [];
    $subjectTotals = [];
    $termTotals = [];
    $distribution = ['Below 50%' => 0, '50–69%' => 0, '70–84%' => 0, '85–100%' => 0];
    $studentTotals = [];
    $obtainedTotal = 0.0;
    $possibleTotal = 0.0;
    $passCount = 0;
    foreach ($allAssessmentScores as $entry) {
        if ($classId > 0 && (int) $entry['class_id'] !== $classId) {
            continue;
        }
        $percent = ($entry['score'] / $entry['maximum']) * 100;
        $termTotals[$entry['term']]['obtained'] = ($termTotals[$entry['term']]['obtained'] ?? 0) + $entry['score'];
        $termTotals[$entry['term']]['possible'] = ($termTotals[$entry['term']]['possible'] ?? 0) + $entry['maximum'];
    }
    foreach ($filteredScores as $entry) {
        $percent = ($entry['score'] / $entry['maximum']) * 100;
        $obtainedTotal += $entry['score'];
        $possibleTotal += $entry['maximum'];
        $passCount += $percent >= 50 ? 1 : 0;

        if ($percent < 50) {
            $distribution['Below 50%']++;
        } elseif ($percent < 70) {
            $distribution['50–69%']++;
        } elseif ($percent < 85) {
            $distribution['70–84%']++;
        } else {
            $distribution['85–100%']++;
        }

        $classKey = (string) $entry['class_id'];
        if (!isset($classTotals[$classKey])) {
            $classTotals[$classKey] = ['name' => $entry['class_name'], 'obtained' => 0.0, 'possible' => 0.0];
        }
        $classTotals[$classKey]['obtained'] += $entry['score'];
        $classTotals[$classKey]['possible'] += $entry['maximum'];

        $subjectKey = (string) $entry['subject_id'];
        if (!isset($subjectTotals[$subjectKey])) {
            $subjectTotals[$subjectKey] = [
                'name' => $entry['subject_name'],
                'obtained' => 0.0,
                'possible' => 0.0,
            ];
        }
        $subjectTotals[$subjectKey]['obtained'] += $entry['score'];
        $subjectTotals[$subjectKey]['possible'] += $entry['maximum'];

        $studentKey = $entry['class_id'] . '|' . $entry['registration'];
        if (!isset($studentTotals[$studentKey])) {
            $studentTotals[$studentKey] = [
                'class_id' => $entry['class_id'],
                'class_name' => $entry['class_name'],
                'registration' => $entry['registration'],
                'student_name' => $entry['student_name'],
                'obtained' => 0.0,
                'possible' => 0.0,
                'entries' => 0,
            ];
        }
        if ($studentTotals[$studentKey]['student_name'] === '' && $entry['student_name'] !== '') {
            $studentTotals[$studentKey]['student_name'] = $entry['student_name'];
        }
        $studentTotals[$studentKey]['obtained'] += $entry['score'];
        $studentTotals[$studentKey]['possible'] += $entry['maximum'];
        $studentTotals[$studentKey]['entries']++;
    }

    $rosterStudents = [];
    foreach ($classes as $class) {
        $currentClassId = (int) $class['id'];
        if ($classId > 0 && $currentClassId !== $classId) {
            continue;
        }

        foreach (deputyReadRoster($year, $class['class_name']) as $registration => $name) {
            $key = $currentClassId . '|' . $registration;
            $rosterStudents[$key] = [
                'class_id' => $currentClassId,
                'class_name' => $class['class_name'],
                'registration' => $registration,
                'name' => $name !== '' ? $name : $registration,
            ];
        }

        $rosterPath = __DIR__ . '/../admin/data/information/'
            . deputySafePathPart($year) . DIRECTORY_SEPARATOR
            . deputySafePathPart($class['class_name']) . DIRECTORY_SEPARATOR . 'students.csv';
        if (!is_file($rosterPath) || $year === $activeYear) {
            $dbStudentsStmt = $pdo->prepare(
                'SELECT student_code, student_name FROM students WHERE class_id = ? ORDER BY student_name'
            );
            $dbStudentsStmt->execute([$currentClassId]);
            foreach ($dbStudentsStmt->fetchAll(PDO::FETCH_ASSOC) as $student) {
                $registration = trim((string) $student['student_code']);
                if ($registration === '') {
                    continue;
                }
                $key = $currentClassId . '|' . $registration;
                if (!isset($rosterStudents[$key])) {
                    $rosterStudents[$key] = [
                        'class_id' => $currentClassId,
                        'class_name' => $class['class_name'],
                        'registration' => $registration,
                        'name' => $student['student_name'],
                    ];
                }
            }
        }
    }

    foreach ($studentTotals as $key => $student) {
        if ($classId > 0 && (int) $student['class_id'] !== $classId) {
            continue;
        }
        if (!isset($rosterStudents[$key])) {
            $rosterStudents[$key] = [
                'class_id' => (int) $student['class_id'],
                'class_name' => $student['class_name'],
                'registration' => $student['registration'],
                'name' => $student['student_name'] !== '' ? $student['student_name'] : $student['registration'],
            ];
        }
    }

    $studentPerformance = [];
    foreach ($rosterStudents as $key => $student) {
        $totals = $studentTotals[$key] ?? null;
        $studentPerformance[] = [
            'class_id' => $student['class_id'],
            'class_name' => $student['class_name'],
            'registration' => $student['registration'],
            'name' => $student['name'],
            'obtained' => $totals ? round($totals['obtained'], 2) : null,
            'possible' => $totals ? round($totals['possible'], 2) : null,
            'percentage' => $totals && $totals['possible'] > 0
                ? round(($totals['obtained'] / $totals['possible']) * 100, 1)
                : null,
            'entries' => $totals ? (int) $totals['entries'] : 0,
            'position' => null,
            'ranked_count' => 0,
            'term_positions' => [],
        ];
    }

    $studentsByClass = [];
    foreach ($studentPerformance as $index => $student) {
        if ($student['percentage'] !== null) {
            $studentsByClass[$student['class_id']][] = $index;
        }
    }
    foreach ($studentsByClass as $indices) {
        usort($indices, function ($left, $right) use (&$studentPerformance) {
            return $studentPerformance[$right]['percentage'] <=> $studentPerformance[$left]['percentage'];
        });
        $rank = 0;
        $previousPercentage = null;
        $rankedCount = count($indices);
        foreach ($indices as $position => $index) {
            $percentage = $studentPerformance[$index]['percentage'];
            if ($previousPercentage === null || $percentage < $previousPercentage) {
                $rank = $position + 1;
            }
            $studentPerformance[$index]['position'] = $rank;
            $studentPerformance[$index]['ranked_count'] = $rankedCount;
            $previousPercentage = $percentage;
        }
    }
    $termStudentTotals = [];
    foreach ($allAssessmentScores as $entry) {
        if ($classId > 0 && (int) $entry['class_id'] !== $classId) {
            continue;
        }
        $studentKey = $entry['class_id'] . '|' . $entry['registration'];
        if (!isset($termStudentTotals[$entry['term']][$studentKey])) {
            $termStudentTotals[$entry['term']][$studentKey] = [
                'class_id' => (int) $entry['class_id'],
                'registration' => $entry['registration'],
                'obtained' => 0.0,
                'possible' => 0.0,
            ];
        }
        $termStudentTotals[$entry['term']][$studentKey]['obtained'] += $entry['score'];
        $termStudentTotals[$entry['term']][$studentKey]['possible'] += $entry['maximum'];
    }
    $termPositions = [];
    foreach ($termStudentTotals as $termName => $termScores) {
        $scoresByClass = [];
        foreach ($termScores as $studentKey => $total) {
            if ($total['possible'] > 0) {
                $scoresByClass[$total['class_id']][] = [
                    'student_key' => $studentKey,
                    'percentage' => ($total['obtained'] / $total['possible']) * 100,
                ];
            }
        }
        foreach ($scoresByClass as $rankedStudents) {
            usort($rankedStudents, function ($left, $right) {
                return $right['percentage'] <=> $left['percentage'];
            });
            $rank = 0;
            $previousPercentage = null;
            $rankedCount = count($rankedStudents);
            foreach ($rankedStudents as $position => $rankedStudent) {
                if ($previousPercentage === null || $rankedStudent['percentage'] < $previousPercentage) {
                    $rank = $position + 1;
                }
                $termPositions[$rankedStudent['student_key']][$termName] = [
                    'position' => $rank,
                    'ranked_count' => $rankedCount,
                    'average' => round($rankedStudent['percentage'], 1),
                ];
                $previousPercentage = $rankedStudent['percentage'];
            }
        }
    }
    foreach ($studentPerformance as &$student) {
        $studentKey = $student['class_id'] . '|' . $student['registration'];
        $student['term_positions'] = $termPositions[$studentKey] ?? [];
    }
    unset($student);
    usort($studentPerformance, function ($left, $right) {
        $classCompare = strcasecmp($left['class_name'], $right['class_name']);
        return $classCompare !== 0 ? $classCompare : strcasecmp($left['name'], $right['name']);
    });

    $studentsNeedingAttention = array_values(array_filter($studentPerformance, function ($student) {
        return $student['percentage'] !== null;
    }));
    usort($studentsNeedingAttention, function ($left, $right) {
        return $left['percentage'] <=> $right['percentage'];
    });

    $classPerformance = [];
    foreach ($classTotals as $total) {
        $classPerformance[] = [
            'label' => $total['name'],
            'average' => round(($total['obtained'] / $total['possible']) * 100, 1),
        ];
    }
    $categoryClassTotals = [];
    foreach ($allScopeScores as $entry) {
        $classKey = (string) $entry['class_id'];
        if (!isset($categoryClassTotals[$classKey])) {
            $categoryClassTotals[$classKey] = [
                'class_id' => (int) $entry['class_id'],
                'class_name' => $entry['class_name'],
                'obtained' => 0.0,
                'possible' => 0.0,
            ];
        }
        $categoryClassTotals[$classKey]['obtained'] += $entry['score'];
        $categoryClassTotals[$classKey]['possible'] += $entry['maximum'];
    }
    $categoryClassPerformance = [];
    foreach ($classes as $class) {
        $classTotal = $categoryClassTotals[(string) $class['id']] ?? null;
        $categoryClassPerformance[] = [
            'class_id' => (int) $class['id'],
            'class_name' => $class['class_name'],
            'average' => $classTotal && $classTotal['possible'] > 0
                ? round(($classTotal['obtained'] / $classTotal['possible']) * 100, 1)
                : null,
        ];
    }

    $subjectClassTotals = [];
    $subjectClassStudents = [];
    foreach ($allScopeScores as $entry) {
        $groupKey = $entry['subject_id'] . '|' . $entry['class_id'];
        if (!isset($subjectClassTotals[$groupKey])) {
            $subjectClassTotals[$groupKey] = [
                'subject_id' => (int) $entry['subject_id'],
                'subject_name' => $entry['subject_name'],
                'class_id' => (int) $entry['class_id'],
                'class_name' => $entry['class_name'],
                'obtained' => 0.0,
                'possible' => 0.0,
            ];
        }
        $subjectClassTotals[$groupKey]['obtained'] += $entry['score'];
        $subjectClassTotals[$groupKey]['possible'] += $entry['maximum'];
        $studentKey = $entry['registration'];
        if (!isset($subjectClassStudents[$groupKey][$studentKey])) {
            $subjectClassStudents[$groupKey][$studentKey] = ['obtained' => 0.0, 'possible' => 0.0];
        }
        $subjectClassStudents[$groupKey][$studentKey]['obtained'] += $entry['score'];
        $subjectClassStudents[$groupKey][$studentKey]['possible'] += $entry['maximum'];
    }
    $subjectClassPerformance = [];
    foreach ($subjectClassTotals as $groupKey => $total) {
        $gradeBands = ['Below 50%' => 0, '50–69%' => 0, '70%+' => 0];
        foreach ($subjectClassStudents[$groupKey] as $studentTotal) {
            if ($studentTotal['possible'] <= 0) {
                continue;
            }
            $percentage = ($studentTotal['obtained'] / $studentTotal['possible']) * 100;
            if ($percentage < 50) {
                $gradeBands['Below 50%']++;
            } elseif ($percentage < 70) {
                $gradeBands['50–69%']++;
            } else {
                $gradeBands['70%+']++;
            }
        }
        $subjectClassPerformance[] = [
            'subject_id' => $total['subject_id'],
            'subject_name' => $total['subject_name'],
            'class_id' => $total['class_id'],
            'class_name' => $total['class_name'],
            'average' => $total['possible'] > 0
                ? round(($total['obtained'] / $total['possible']) * 100, 1)
                : null,
            'student_count' => count($subjectClassStudents[$groupKey]),
            'grade_bands' => $gradeBands,
        ];
    }
    $subjectPerformance = [];
    foreach ($subjectTotals as $name => $total) {
        $subjectPerformance[] = [
            'id' => (int) $name,
            'label' => $total['name'],
            'average' => $total['possible'] > 0
                ? round(($total['obtained'] / $total['possible']) * 100, 1)
                : null,
        ];
    }
    usort($subjectPerformance, function ($left, $right) {
        return $right['average'] <=> $left['average'];
    });

    $termPerformance = [];
    foreach (deputyOrderedTerms(array_keys($termTotals)) as $termName) {
        $total = $termTotals[$termName];
        $termPerformance[] = [
            'label' => $termName,
            'average' => round(($total['obtained'] / $total['possible']) * 100, 1),
        ];
    }

    $rosterCounts = [];
    foreach ($pdo->query('SELECT class_id, COUNT(*) AS student_count FROM students GROUP BY class_id')->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $rosterCounts[(int) $row['class_id']] = (int) $row['student_count'];
    }
    $enrolledCount = 0;
    foreach ($classes as $class) {
        $currentClassId = (int) $class['id'];
        if ($classId > 0 && $currentClassId !== $classId) {
            continue;
        }
        $yearRoster = deputyReadRoster($year, $class['class_name']);
        $enrolledCount += is_file(
            __DIR__ . '/../admin/data/information/' . deputySafePathPart($year) . DIRECTORY_SEPARATOR
            . deputySafePathPart($class['class_name']) . DIRECTORY_SEPARATOR . 'students.csv'
        ) ? count($yearRoster) : ($rosterCounts[$currentClassId] ?? 0);
    }
    $attendanceByClass = [];
    foreach ($attendance['by_class'] as $attendanceClass) {
        $attendanceByClass[(int) $attendanceClass['class_id']] = $attendanceClass;
    }
    $categoryClassAverageById = [];
    foreach ($categoryClassPerformance as $classPerformanceRow) {
        $categoryClassAverageById[(int) $classPerformanceRow['class_id']] = $classPerformanceRow['average'];
    }
    $categoryClassSummary = [];
    foreach ($classes as $class) {
        $currentClassId = (int) $class['id'];
        $yearRosterPath = __DIR__ . '/../admin/data/information/'
        . deputySafePathPart($year) . DIRECTORY_SEPARATOR
        . deputySafePathPart($class['class_name']) . DIRECTORY_SEPARATOR . 'students.csv';
        $studentCount = is_file($yearRosterPath)
        ? count(deputyReadRoster($year, $class['class_name']))
        : ($rosterCounts[$currentClassId] ?? 0);
        $attendanceClass = $attendanceByClass[$currentClassId] ?? null;
        $categoryClassSummary[] = [
        'class_id' => $currentClassId,
        'class_name' => $class['class_name'],
        'students' => $studentCount,
        'average' => $categoryClassAverageById[$currentClassId] ?? null,
        'attendance_records' => $attendanceClass ? $attendanceClass['records'] : 0,
        'present_rate' => $attendanceClass ? $attendanceClass['present_rate'] : null,
        ];
    }
    $teacherSql = 'SELECT DISTINCT cm.teacher_id
        FROM cat_marks cm
        INNER JOIN classes c ON c.id = cm.class_id
        WHERE c.category_id = ? AND cm.year = ? AND cm.teacher_id IS NOT NULL';
    $teacherParams = [$categoryId, $year];
    if ($classId > 0) {
        $teacherSql .= ' AND cm.class_id = ?';
        $teacherParams[] = $classId;
    }
    if ($term !== 'All') {
        $teacherSql .= ' AND cm.term = ?';
        $teacherParams[] = $term;
    }
    $teacherCountStmt = $pdo->prepare($teacherSql);
    $teacherCountStmt->execute($teacherParams);
    $teacherIds = [];
    foreach ($teacherCountStmt->fetchAll(PDO::FETCH_COLUMN) as $teacherId) {
        $teacherIds[(int) $teacherId] = true;
    }
    foreach ($teacherAssignments as $assignment) {
        $teacherIds[(int) $assignment['teacher_id']] = true;
    }
    $teacherCount = count($teacherIds);
    foreach ($teachers as &$teacher) {
        $teacher['in_category'] = isset($teacherIds[(int) $teacher['id']]);
    }
    unset($teacher);
    $classCount = $classId > 0 ? 1 : count($classes);
    $average = $possibleTotal > 0 ? round(($obtainedTotal / $possibleTotal) * 100, 1) : null;
    $passRate = count($filteredScores) > 0 ? round(($passCount / count($filteredScores)) * 100, 1) : null;
    $bestSubject = $subjectPerformance ? $subjectPerformance[0] : null;

    echo json_encode([
        'success' => true,
        'filters' => ['year' => $year, 'term' => $term, 'class_id' => $classId],
        'category' => $deputy['category_name'],
        'options' => ['years' => $yearRows, 'terms' => $terms, 'classes' => $classes],
        'summary' => [
            'students' => $enrolledCount,
            'classes' => $classCount,
            'teachers' => $teacherCount,
            'average' => $average,
            'pass_rate' => $passRate,
            'mark_entries' => count($filteredScores),
            'best_subject' => $bestSubject ? $bestSubject['label'] : null,
        ],
        'class_performance' => $classPerformance,
        'category_class_performance' => $categoryClassPerformance,
        'category_classes' => $categoryClassSummary,
        'subject_performance' => $subjectPerformance,
        'subject_class_performance' => $subjectClassPerformance,
        'term_performance' => $termPerformance,
        'distribution' => $distribution,
        'students' => array_slice($studentsNeedingAttention, 0, 12),
        'class_students' => $studentPerformance,
        'student_marks' => array_map(function ($entry) {
            return [
                'class_id' => $entry['class_id'],
                'class_name' => $entry['class_name'],
                'registration' => $entry['registration'],
                'student_name' => $entry['student_name'],
                'subject_name' => $entry['subject_name'],
                'category_name' => $entry['category_name'],
                'term' => $entry['term'],
                'score' => round($entry['score'], 2),
                'maximum' => round($entry['maximum'], 2),
                'percentage' => round(($entry['score'] / $entry['maximum']) * 100, 1),
            ];
        }, array_values(array_filter($allAssessmentScores, function ($entry) use ($classId) {
            return $classId === 0 || (int) $entry['class_id'] === $classId;
        }))),
        'attendance' => $attendance,
        'category_subjects' => array_values($categorySubjects),
        'teacher_assignments' => $teacherAssignments,
        'teachers' => $teachers,
    ], JSON_INVALID_UTF8_SUBSTITUTE);
} catch (PDOException $e) {
    error_log('Deputy analytics query failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Analytics could not be loaded from the school database.']);
} catch (Throwable $e) {
    error_log('Deputy analytics processing failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Analytics could not be processed. Please contact the school administrator.']);
}
