<?php
declare(strict_types=1);
require __DIR__ . '/../inc/config.php';
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/smtp.php';
require __DIR__ . '/../inc/functions.php';

header('Content-Type: application/json; charset=utf-8');

$me = current_user();
if (!$me) {
    exit(json_encode(['ok' => false, 'error' => '未登录'], JSON_UNESCAPED_UNICODE));
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf'] ?? null)) {
    exit(json_encode(['ok' => false, 'error' => '非法请求'], JSON_UNESCAPED_UNICODE));
}

$postId = (int) ($_POST['post_id'] ?? 0);
if (!$postId || !get_post($postId)) {
    exit(json_encode(['ok' => false, 'error' => '文章不存在'], JSON_UNESCAPED_UNICODE));
}

$favorited = toggle_favorite((int) $me['id'], $postId);
$count = (int) db()->query('SELECT COUNT(*) AS c FROM `favorites` WHERE post_id = ' . $postId)->fetch_assoc()['c'];
exit(json_encode(['ok' => true, 'favorited' => $favorited ? 1 : 0, 'count' => $count], JSON_UNESCAPED_UNICODE));
