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
$post = get_post($postId);
if (!$post) {
    exit(json_encode(['ok' => false, 'error' => '文章不存在'], JSON_UNESCAPED_UNICODE));
}

$uid = (int) $me['id'];
$conn = db();
$stmt = $conn->prepare('SELECT 1 FROM `post_likes` WHERE post_id = ? AND user_id = ? LIMIT 1');
$stmt->bind_param('ii', $postId, $uid);
$stmt->execute();
$liked = (bool) $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($liked) {
    $del = $conn->prepare('DELETE FROM `post_likes` WHERE post_id = ? AND user_id = ?');
    $del->bind_param('ii', $postId, $uid);
    $del->execute();
    $del->close();
} else {
    $ins = $conn->prepare('INSERT IGNORE INTO `post_likes` (post_id, user_id) VALUES (?, ?)');
    $ins->bind_param('ii', $postId, $uid);
    $ins->execute();
    $ins->close();
    task_progress_inc($uid, 'like');
    // 被赞 +积分（不给自己加）
    if ((int) $post['user_id'] !== $uid) {
        add_credits((int) $post['user_id'], CREDITS_LIKED, '文章被赞');
    }
}

$count = (int) $conn->query('SELECT COUNT(*) AS c FROM `post_likes` WHERE post_id = ' . $postId)->fetch_assoc()['c'];
exit(json_encode(['ok' => true, 'liked' => $liked ? 0 : 1, 'count' => $count], JSON_UNESCAPED_UNICODE));
