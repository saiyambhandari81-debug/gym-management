<?php
declare(strict_types=1);

function h(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function bmi(float $weightKg, float $heightCm): float
{
    $m = $heightCm / 100;
    if ($m <= 0) {
        return 0.0;
    }
    return round($weightKg / ($m * $m), 1);
}

function bmiLabel(float $bmi): string
{
    if ($bmi < 18.5) {
        return 'Underweight';
    }
    if ($bmi < 25) {
        return 'Normal';
    }
    if ($bmi < 30) {
        return 'Overweight';
    }
    return 'Obese';
}

function getMemberByUserId(PDO $pdo, int $userId): ?array
{
    $st = $pdo->prepare('SELECT * FROM members WHERE user_id = ? LIMIT 1');
    $st->execute([$userId]);
    $m = $st->fetch();
    return $m ?: null;
}

function ensureMemberRow(PDO $pdo, int $userId): int
{
    $existing = getMemberByUserId($pdo, $userId);
    if ($existing) {
        return (int) $existing['id'];
    }
    $pdo->prepare(
        'INSERT INTO members (user_id, weight_kg, height_cm, target) VALUES (?, 70, 170, ?)'
    )->execute([$userId, 'fat_loss']);
    $mid = (int) $pdo->lastInsertId();
    $today = date('Y-m-d');
    $pdo->prepare(
        'INSERT INTO weight_logs (member_id, weight_kg, logged_at) VALUES (?, 70, ?)'
    )->execute([$mid, $today]);
    return $mid;
}

function logWeight(PDO $pdo, int $memberId, float $weightKg, ?string $date = null): void
{
    $d = $date ?? date('Y-m-d');
    $pdo->prepare(
        'INSERT INTO weight_logs (member_id, weight_kg, logged_at) VALUES (?, ?, ?)'
    )->execute([$memberId, $weightKg, $d]);
}

/**
 * Replace pending system-suggested tasks with a fresh set from BMI + target.
 */
function regenerateSystemTaskSuggestions(PDO $pdo, int $memberId, string $target, float $weightKg, float $heightCm): void
{
    $pdo->prepare(
        'DELETE FROM tasks WHERE member_id = ? AND assigned_by_trainer = 0 AND status = ?'
    )->execute([$memberId, 'pending']);

    $b = bmi($weightKg, $heightCm);
    $label = bmiLabel($b);
    $due = date('Y-m-d', strtotime('+7 days'));

    if ($target === 'fat_loss') {
        $tasks = [
            'Cardio: ' . ($b >= 25 ? '45–60 min moderate intensity 5x/week (BMI focus).' : '30–45 min cardio 4x/week for steady fat loss.'),
            'Diet tracking: log meals daily and aim for a sustainable calorie deficit.',
            'Calorie deficit: prioritize protein and whole foods; review portions weekly.',
        ];
    } else {
        $tasks = [
            'Strength training: compound lifts 3–4x/week with structured progression.',
            'Protein intake: target ~1.6–2.2 g/kg body weight spread across meals.',
            'Progressive overload: add reps or load weekly on key lifts.',
        ];
    }

    $ins = $pdo->prepare(
        'INSERT INTO tasks (member_id, task_description, assigned_by_trainer, due_date, status) VALUES (?, ?, 0, ?, ?)'
    );
    foreach ($tasks as $desc) {
        $ins->execute([$memberId, $desc, $due, 'pending']);
    }
}

function goalCompletionStats(PDO $pdo, int $memberId): array
{
    $st = $pdo->prepare(
        'SELECT 
            SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) AS done,
            COUNT(*) AS total
         FROM daily_goals WHERE member_id = ? AND goal_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)'
    );
    $st->execute([$memberId]);
    $r = $st->fetch();
    $total = (int) ($r['total'] ?? 0);
    $done = (int) ($r['done'] ?? 0);
    $rate = $total > 0 ? round(100 * $done / $total) : 0;
    return ['done' => $done, 'total' => $total, 'rate' => $rate];
}
