<?php
/**
 * JSON API for dashboard charts (member-only).
 * GET returns weight series and 30-day goal stats.
 */
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../includes/bootstrap.php';

if (!currentUser() || currentUser()['role'] !== 'user') {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$uid = currentUser()['id'];
$member = getMemberByUserId($pdo, $uid);
if (!$member) {
    ensureMemberRow($pdo, $uid);
    $member = getMemberByUserId($pdo, $uid);
}
$mid = (int) $member['id'];

$wl = $pdo->prepare(
    'SELECT logged_at AS d, weight_kg AS w FROM weight_logs WHERE member_id = ? ORDER BY logged_at ASC LIMIT 120'
);
$wl->execute([$mid]);
$series = $wl->fetchAll();

$stats = goalCompletionStats($pdo, $mid);

echo json_encode([
    'weight' => $series,
    'goals' => $stats,
    'bmi' => bmi((float) $member['weight_kg'], (float) $member['height_cm']),
    'target' => $member['target'],
], JSON_THROW_ON_ERROR);
