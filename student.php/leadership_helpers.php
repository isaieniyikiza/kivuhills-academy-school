<?php

function leadershipActiveAcademicYear(PDO $pdo): string
{
    $dataDirectory = __DIR__ . '/../admin/data';
    $activeTermPath = $dataDirectory . '/active_term.txt';
    if (is_file($activeTermPath)) {
        $activeTerm = trim((string) file_get_contents($activeTermPath));
        if ($activeTerm !== '' && strpos($activeTerm, ' - ') !== false) {
            return trim(explode(' - ', $activeTerm, 2)[0]);
        }
    }

    $yearsPath = $dataDirectory . '/academic_years.json';
    if (is_file($yearsPath)) {
        $yearData = json_decode((string) file_get_contents($yearsPath), true);
        if (is_array($yearData)) {
            foreach ($yearData as $entry) {
                if (!empty($entry['active']) && !empty($entry['year'])) {
                    return trim((string) $entry['year']);
                }
            }
        }
    }

    $year = $pdo->query(
        'SELECT year FROM cat_marks WHERE year IS NOT NULL AND year != "" ORDER BY year DESC LIMIT 1'
    )->fetchColumn();

    return $year ? trim((string) $year) : date('Y');
}

function leadershipAcademicYears(PDO $pdo): array
{
    $years = [];
    $yearsPath = __DIR__ . '/../admin/data/academic_years.json';
    if (is_file($yearsPath)) {
        $yearData = json_decode((string) file_get_contents($yearsPath), true);
        if (is_array($yearData)) {
            foreach ($yearData as $entry) {
                $year = trim((string) ($entry['year'] ?? ''));
                if ($year !== '') {
                    $years[$year] = $year;
                }
            }
        }
    }

    $stmt = $pdo->query(
        'SELECT DISTINCT year FROM cat_marks WHERE year IS NOT NULL AND year != "" ORDER BY year DESC'
    );
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $year) {
        $year = trim((string) $year);
        if ($year !== '') {
            $years[$year] = $year;
        }
    }

    $activeYear = leadershipActiveAcademicYear($pdo);
    if ($activeYear !== '') {
        $years[$activeYear] = $activeYear;
    }

    $years = array_values($years);
    usort($years, function ($left, $right) {
        return strcmp($right, $left);
    });

    return $years;
}

function studentLeadershipRoles(PDO $pdo, int $studentId, string $academicYear): array
{
    $stmt = $pdo->prepare(
        'SELECT slr.id, slr.role_code, slr.academic_year, slr.class_id, c.class_name
         FROM student_leadership_roles slr
         LEFT JOIN classes c ON c.id = slr.class_id
         WHERE slr.student_id = ? AND slr.academic_year = ?
         ORDER BY slr.role_code'
    );
    $stmt->execute([$studentId, $academicYear]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function hasSchoolwideStudentLeadership(array $roles): bool
{
    foreach ($roles as $role) {
        if (in_array($role['role_code'] ?? '', ['head_boy', 'head_girl'], true)) {
            return true;
        }
    }

    return false;
}
