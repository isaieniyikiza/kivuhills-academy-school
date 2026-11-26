<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

function assistantRespond($status, array $payload)
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

$roles = [
    'student' => 'student_id',
    'teacher' => 'teacher_id',
    'parent' => 'parent_id',
    'admin' => 'admin_id',
    'deputy' => 'deputy_id',
];

$role = null;
foreach ($roles as $candidate => $sessionKey) {
    if (!empty($_SESSION[$sessionKey])) {
        $role = $candidate;
        break;
    }
}

if ($role === null) {
    assistantRespond(401, ['success' => false, 'message' => 'Please sign in to use the dashboard assistant.']);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    assistantRespond(405, ['success' => false, 'message' => 'Use POST to ask the dashboard assistant.']);
}

$input = json_decode(file_get_contents('php://input'), true);
$question = trim((string) ($input['question'] ?? ''));
if ($question === '' || strlen($question) > 500) {
    assistantRespond(400, ['success' => false, 'message' => 'Enter a question of 1 to 500 characters.']);
}

require_once __DIR__ . '/db.php';

try {
    $context = ['role' => $role];
    if ($role === 'student') {
        $id = (int) $_SESSION['student_id'];
        $stmt = $pdo->prepare(
            'SELECT s.student_name AS name, s.username, s.student_code, c.class_name
             FROM students s LEFT JOIN classes c ON c.id = s.class_id
             WHERE s.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $student = $stmt->fetch();
        if (!$student) {
            assistantRespond(404, ['success' => false, 'message' => 'Your student account could not be found.']);
        }
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) AS result_count, ROUND(AVG(score_percentage), 1) AS average_score
             FROM student_results WHERE student_id = ?'
        );
        $stmt->execute([$id]);
        $results = $stmt->fetch();
        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(ta.amount_settled), 0)
             FROM transaction_assignees ta
             WHERE ta.user_id = ? AND ta.user_type = 'student'"
        );
        $stmt->execute([$id]);
        $context += $student;
        $context['completed_assessments'] = (int) $results['result_count'];
        $context['average_score'] = $results['average_score'] === null ? null : (float) $results['average_score'];
        $context['amount_paid'] = (float) $stmt->fetchColumn();
    } elseif ($role === 'parent') {
        $id = (int) $_SESSION['parent_id'];
        $stmt = $pdo->prepare(
            'SELECT COALESCE(NULLIF(p.full_name, \'\'), p.username) AS name, p.username, s.student_name AS student_name,
                    s.student_code, c.class_name
             FROM parents p
             LEFT JOIN students s ON s.id = p.student_id
             LEFT JOIN classes c ON c.id = s.class_id
             WHERE p.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $parent = $stmt->fetch();
        if (!$parent || empty($parent['student_name'])) {
            assistantRespond(404, ['success' => false, 'message' => 'Your linked student account could not be found.']);
        }
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) AS result_count, ROUND(AVG(score_percentage), 1) AS average_score
             FROM student_results WHERE student_id = (
                 SELECT student_id FROM parents WHERE id = ? LIMIT 1
             )'
        );
        $stmt->execute([$id]);
        $results = $stmt->fetch();
        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(ta.amount_settled), 0)
             FROM transaction_assignees ta
             JOIN parents p ON p.student_id = ta.user_id
             WHERE p.id = ? AND ta.user_type = 'student'"
        );
        $stmt->execute([$id]);
        $context += $parent;
        $context['completed_assessments'] = (int) $results['result_count'];
        $context['average_score'] = $results['average_score'] === null ? null : (float) $results['average_score'];
        $context['amount_paid'] = (float) $stmt->fetchColumn();
    } elseif ($role === 'teacher') {
        $stmt = $pdo->prepare('SELECT full_name AS name, username FROM teachers WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $_SESSION['teacher_id']]);
        $teacher = $stmt->fetch();
        if (!$teacher) {
            assistantRespond(404, ['success' => false, 'message' => 'Your teacher account could not be found.']);
        }
        $stmt = $pdo->prepare(
            'SELECT COUNT(DISTINCT subject_id) FROM subject_teacher_assignments
             WHERE teacher_id = ? AND is_active = 1'
        );
        $stmt->execute([(int) $_SESSION['teacher_id']]);
        $context += $teacher;
        $context['assigned_subjects'] = (int) $stmt->fetchColumn();
    } elseif ($role === 'deputy') {
        $stmt = $pdo->prepare(
            'SELECT d.full_name AS name, d.username, cc.category_name
             FROM deputies d LEFT JOIN class_categories cc ON cc.id = d.category_id
             WHERE d.id = ? LIMIT 1'
        );
        $stmt->execute([(int) $_SESSION['deputy_id']]);
        $deputy = $stmt->fetch();
        if (!$deputy) {
            assistantRespond(404, ['success' => false, 'message' => 'Your deputy account could not be found.']);
        }
        $context += $deputy;
    } else {
        $stmt = $pdo->prepare('SELECT full_name AS name, username FROM admins WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $_SESSION['admin_id']]);
        $admin = $stmt->fetch();
        if (!$admin) {
            assistantRespond(404, ['success' => false, 'message' => 'Your administrator account could not be found.']);
        }
        $context += $admin;
        foreach (['students', 'teachers', 'parents', 'classes'] as $table) {
            $context[$table] = (int) $pdo->query('SELECT COUNT(*) FROM ' . $table)->fetchColumn();
        }
    }
} catch (PDOException $e) {
    error_log('Dashboard assistant database error: ' . $e->getMessage());
    assistantRespond(500, ['success' => false, 'message' => 'Account information is temporarily unavailable.']);
}

$name = (string) ($context['name'] ?? 'there');
$normalizedQuestion = strtolower($question);
$isGreeting = preg_match('/\b(hello|hi|hey|good morning|good afternoon)\b/', $normalizedQuestion);
$isAccountQuestion = preg_match('/\b(account|profile|about me|my name|username|who am i|dashboard|summary|information|info)\b/', $normalizedQuestion);

if ($isGreeting) {
    $answer = 'Hello ' . $name . '! I can help with information shown on your account dashboard. Ask me about your account, results, payments, or assignments.';
} elseif ($role === 'student' || $role === 'parent') {
    $subject = $role === 'parent' ? (string) $context['student_name'] . "'s" : 'your';
    if ($isAccountQuestion || preg_match('/\b(class|student|child|grade|score|result|assessment|paid|payment)\b/', $normalizedQuestion)) {
        $answer = $role === 'parent'
            ? 'Your parent account is ' . $name . ' (username ' . $context['username'] . '). Your linked student is ' . $context['student_name'] . ' (code ' . $context['student_code'] . ') in ' . ($context['class_name'] ?: 'a class not listed') . '.'
            : 'Your account name is ' . $name . ', username ' . $context['username'] . ', student code ' . $context['student_code'] . ', and class ' . ($context['class_name'] ?: 'not listed') . '.';
        $answer .= ' ' . ucfirst($subject) . ' dashboard shows ' . $context['completed_assessments'] . ' completed assessment(s)';
        $answer .= $context['average_score'] === null ? ', with no recorded assessment average yet.' : ' and an average score of ' . $context['average_score'] . '%.';
        $answer .= ' Recorded payments total ' . number_format($context['amount_paid'], 2) . '.';
    } else {
        $answer = 'I can answer questions about ' . $subject . ' account, class, assessment results, and recorded payments. Ask for a dashboard summary to see the current figures.';
    }
} elseif ($role === 'teacher') {
    if ($isAccountQuestion || preg_match('/\b(subject|assignment)\b/', $normalizedQuestion)) {
        $answer = 'Your teacher account is ' . $name . ' (username ' . $context['username'] . '). You currently have ' . $context['assigned_subjects'] . ' active assigned subject(s).';
    } else {
        $answer = 'I can answer questions about your account and active subject assignments. Ask for an account summary to see the current figures.';
    }
} elseif ($role === 'deputy') {
    $answer = $isAccountQuestion || preg_match('/\b(category|assignment)\b/', $normalizedQuestion)
        ? 'Your deputy account is ' . $name . ' (username ' . $context['username'] . '), assigned to the ' . ($context['category_name'] ?: 'unassigned') . ' category.'
        : 'I can answer questions about your deputy account and assigned category. Ask for an account summary to see your current details.';
} else {
    if ($isAccountQuestion || preg_match('/\b(student|teacher|parent|class|count|number)\b/', $normalizedQuestion)) {
        $answer = 'Your administrator account is ' . $name . ' (username ' . $context['username'] . '). Current dashboard totals: '
            . $context['students'] . ' students, ' . $context['teachers'] . ' teachers, '
            . $context['parents'] . ' parents, and ' . $context['classes'] . ' classes.';
    } else {
        $answer = 'I can answer questions about your administrator account and the current student, teacher, parent, and class totals. Ask for an account summary to see them.';
    }
}

assistantRespond(200, ['success' => true, 'role' => $role, 'answer' => $answer]);
