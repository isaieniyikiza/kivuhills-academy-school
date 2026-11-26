<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../discipline_storage.php';

function disciplineApiRespond(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (empty($_SESSION['teacher_id'])) {
    disciplineApiRespond(['success' => false, 'message' => 'Please sign in as a teacher.'], 401);
}

$teacherId = (int) $_SESSION['teacher_id'];
$action = $_GET['action'] ?? '';

try {
    ensureStudentDisciplineTables($pdo);

    if ($action === 'bootstrap' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $classes = $pdo->query("
            SELECT c.id, c.class_name, cc.category_name
            FROM classes c
            LEFT JOIN class_categories cc ON cc.id = c.category_id
            ORDER BY cc.category_name ASC, c.class_name ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        $rules = $pdo->query("
            SELECT d.id, d.discipline_row, d.discipline_marks, c.row_category
            FROM discipline_row d
            INNER JOIN law_category c ON c.id = d.law_category_id
            ORDER BY c.row_category ASC, d.discipline_row ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        disciplineApiRespond([
            'success' => true,
            'starting_marks' => DISCIPLINE_STARTING_MARKS,
            'classes' => $classes,
            'rules' => $rules
        ]);
    }

    if ($action === 'students' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $classId = (int) ($_GET['class_id'] ?? 0);
        if ($classId < 1) {
            disciplineApiRespond(['success' => false, 'message' => 'Choose a valid class.'], 422);
        }

        $classStmt = $pdo->prepare('SELECT id FROM classes WHERE id = ? LIMIT 1');
        $classStmt->execute([$classId]);
        if (!$classStmt->fetchColumn()) {
            disciplineApiRespond(['success' => false, 'message' => 'The selected class does not exist.'], 404);
        }

        $stmt = $pdo->prepare("
            SELECT
                s.id,
                s.student_name,
                s.student_code,
                GREATEST(? - COALESCE(SUM(a.deducted_marks), 0), 0) AS discipline_balance,
                COUNT(a.id) AS incident_count
            FROM students s
            LEFT JOIN student_discipline_actions a ON a.student_id = s.id
            WHERE s.class_id = ?
            GROUP BY s.id, s.student_name, s.student_code
            ORDER BY s.student_name ASC
        ");
        $stmt->execute([DISCIPLINE_STARTING_MARKS, $classId]);

        disciplineApiRespond([
            'success' => true,
            'students' => $stmt->fetchAll(PDO::FETCH_ASSOC)
        ]);
    }

    if ($action === 'history' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $studentId = (int) ($_GET['student_id'] ?? 0);
        $classId = (int) ($_GET['class_id'] ?? 0);
        if ($studentId < 1 || $classId < 1) {
            disciplineApiRespond(['success' => false, 'message' => 'Invalid student or class selection.'], 422);
        }

        $studentStmt = $pdo->prepare('SELECT id FROM students WHERE id = ? AND class_id = ? LIMIT 1');
        $studentStmt->execute([$studentId, $classId]);
        if (!$studentStmt->fetchColumn()) {
            disciplineApiRespond(['success' => false, 'message' => 'That student is not in the selected class.'], 404);
        }

        $actionsStmt = $pdo->prepare("
            SELECT a.id, a.deducted_marks, a.balance_before, a.balance_after, a.notes, a.created_at,
                   t.full_name AS teacher_name
            FROM student_discipline_actions a
            LEFT JOIN teachers t ON t.id = a.teacher_id
            WHERE a.student_id = ?
            ORDER BY a.id DESC
            LIMIT 20
        ");
        $actionsStmt->execute([$studentId]);
        $actions = $actionsStmt->fetchAll(PDO::FETCH_ASSOC);

        if ($actions) {
            $actionIds = array_map('intval', array_column($actions, 'id'));
            $placeholders = implode(',', array_fill(0, count($actionIds), '?'));
            $rulesStmt = $pdo->prepare("
                SELECT action_id, category_name, rule_name, deduction_marks
                FROM student_discipline_action_rules
                WHERE action_id IN ($placeholders)
                ORDER BY id ASC
            ");
            $rulesStmt->execute($actionIds);
            $rulesByAction = [];
            foreach ($rulesStmt->fetchAll(PDO::FETCH_ASSOC) as $rule) {
                $rulesByAction[(int) $rule['action_id']][] = $rule;
            }
            foreach ($actions as &$incident) {
                $incident['rules'] = $rulesByAction[(int) $incident['id']] ?? [];
            }
            unset($incident);
        }

        $balanceStmt = $pdo->prepare("
            SELECT GREATEST(? - COALESCE(SUM(deducted_marks), 0), 0)
            FROM student_discipline_actions
            WHERE student_id = ?
        ");
        $balanceStmt->execute([DISCIPLINE_STARTING_MARKS, $studentId]);

        disciplineApiRespond([
            'success' => true,
            'balance' => (int) $balanceStmt->fetchColumn(),
            'incidents' => $actions
        ]);
    }

    if ($action === 'apply' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) {
            disciplineApiRespond(['success' => false, 'message' => 'Invalid request data.'], 400);
        }

        $sessionToken = $_SESSION['discipline_csrf_token'] ?? '';
        $requestToken = (string) ($input['csrf_token'] ?? '');
        if ($sessionToken === '' || !hash_equals($sessionToken, $requestToken)) {
            disciplineApiRespond(['success' => false, 'message' => 'Your session token expired. Refresh the page and try again.'], 403);
        }

        $classId = (int) ($input['class_id'] ?? 0);
        $studentId = (int) ($input['student_id'] ?? 0);
        $ruleIds = $input['rule_ids'] ?? null;
        $notes = $input['notes'] ?? '';

        if ($classId < 1 || $studentId < 1) {
            disciplineApiRespond(['success' => false, 'message' => 'Invalid class or student selection.'], 422);
        }
        if (!is_array($ruleIds) || !$ruleIds) {
            disciplineApiRespond(['success' => false, 'message' => 'Choose at least one discipline rule.'], 422);
        }
        if (!is_string($notes)) {
            disciplineApiRespond(['success' => false, 'message' => 'The incident note must be plain text.'], 422);
        }
        $notes = trim($notes);
        if (strlen($notes) > 500) {
            disciplineApiRespond(['success' => false, 'message' => 'The note must be 500 characters or fewer.'], 422);
        }

        $normalizedRuleIds = [];
        foreach ($ruleIds as $ruleId) {
            if (!is_int($ruleId) && !(is_string($ruleId) && ctype_digit($ruleId))) {
                disciplineApiRespond(['success' => false, 'message' => 'One or more selected rules are invalid.'], 422);
            }
            $normalizedRuleIds[] = (int) $ruleId;
        }
        $ruleIds = array_values(array_unique(array_filter(
            $normalizedRuleIds,
            static function (int $id): bool { return $id > 0; }
        )));
        if (!$ruleIds) {
            disciplineApiRespond(['success' => false, 'message' => 'Choose at least one valid discipline rule.'], 422);
        }

        $rulePlaceholders = implode(',', array_fill(0, count($ruleIds), '?'));
        $ruleStmt = $pdo->prepare("
            SELECT d.id, d.discipline_row, d.discipline_marks, c.row_category
            FROM discipline_row d
            INNER JOIN law_category c ON c.id = d.law_category_id
            WHERE d.id IN ($rulePlaceholders)
            ORDER BY d.id ASC
        ");
        $ruleStmt->execute($ruleIds);
        $selectedRules = $ruleStmt->fetchAll(PDO::FETCH_ASSOC);
        if (count($selectedRules) !== count($ruleIds)) {
            disciplineApiRespond(['success' => false, 'message' => 'One or more selected rules are no longer available. Refresh and try again.'], 409);
        }

        $totalDeduction = array_sum(array_map(
            static function (array $rule): int { return (int) $rule['discipline_marks']; },
            $selectedRules
        ));
        if ($totalDeduction < 1) {
            disciplineApiRespond(['success' => false, 'message' => 'The selected rules do not have a valid deduction.'], 422);
        }

        $pdo->beginTransaction();
        $studentStmt = $pdo->prepare('SELECT id, student_name FROM students WHERE id = ? AND class_id = ? FOR UPDATE');
        $studentStmt->execute([$studentId, $classId]);
        $student = $studentStmt->fetch(PDO::FETCH_ASSOC);
        if (!$student) {
            $pdo->rollBack();
            disciplineApiRespond(['success' => false, 'message' => 'That student is not in the selected class.'], 404);
        }

        $balanceStmt = $pdo->prepare("
            SELECT GREATEST(? - COALESCE(SUM(deducted_marks), 0), 0)
            FROM student_discipline_actions
            WHERE student_id = ?
        ");
        $balanceStmt->execute([DISCIPLINE_STARTING_MARKS, $studentId]);
        $balanceBefore = (int) $balanceStmt->fetchColumn();
        if ($totalDeduction > $balanceBefore) {
            $pdo->rollBack();
            disciplineApiRespond([
                'success' => false,
                'message' => "This incident deducts $totalDeduction points, but the student has only $balanceBefore conduct marks remaining. No changes were made.",
                'balance' => $balanceBefore
            ], 422);
        }

        $balanceAfter = $balanceBefore - $totalDeduction;
        $insertAction = $pdo->prepare("
            INSERT INTO student_discipline_actions
                (student_id, class_id, teacher_id, deducted_marks, balance_before, balance_after, notes)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $insertAction->execute([
            $studentId,
            $classId,
            $teacherId,
            $totalDeduction,
            $balanceBefore,
            $balanceAfter,
            $notes !== '' ? $notes : null
        ]);
        $actionId = (int) $pdo->lastInsertId();

        $insertRule = $pdo->prepare("
            INSERT INTO student_discipline_action_rules
                (action_id, rule_id, category_name, rule_name, deduction_marks)
            VALUES (?, ?, ?, ?, ?)
        ");
        foreach ($selectedRules as $rule) {
            $insertRule->execute([
                $actionId,
                (int) $rule['id'],
                $rule['row_category'],
                $rule['discipline_row'],
                (int) $rule['discipline_marks']
            ]);
        }

        $pdo->commit();
        disciplineApiRespond([
            'success' => true,
            'message' => 'Conduct deduction recorded. The parent can see this update in the parent portal.',
            'student_name' => $student['student_name'],
            'deducted_marks' => $totalDeduction,
            'balance_before' => $balanceBefore,
            'balance_after' => $balanceAfter
        ]);
    }

    disciplineApiRespond(['success' => false, 'message' => 'Unknown discipline action.'], 404);
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Teacher discipline API failed: ' . $error->getMessage());
    disciplineApiRespond(['success' => false, 'message' => 'The discipline request could not be completed. Please try again.'], 500);
}
