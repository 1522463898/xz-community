<?php
declare(strict_types=1);
require __DIR__ . '/../inc/config.php';
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/smtp.php';
require __DIR__ . '/../inc/functions.php';

header('Content-Type: application/json; charset=utf-8');

function out(array $data): void
{
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

$me = current_user();
if (!$me) {
    out(['ok' => false, 'error' => '未登录']);
}
if ((int) $me['allow_chat'] !== 1) {
    out(['ok' => false, 'error' => '当前用户组没有聊天权限']);
}

$action = (string) ($_REQUEST['action'] ?? '');

// ---- 发送私聊 ----
if ($action === 'send_dm') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        out(['ok' => false, 'error' => '非法请求']);
    }
    $toId = (int) ($_POST['to_id'] ?? 0);
    $content = trim((string) ($_POST['content'] ?? ''));
    if ($toId <= 0 || $content === '' || mb_strlen($content) > 500) {
        out(['ok' => false, 'error' => '内容不合法']);
    }
    $other = user_by_id($toId);
    if (!$other || (int) $other['gid'] === GID_BANNED || $toId === (int) $me['id']) {
        out(['ok' => false, 'error' => '对方不存在或不可私聊']);
    }
    $stmt = db()->prepare('INSERT INTO `messages` (from_id, to_id, content) VALUES (?, ?, ?)');
    $from = (int) $me['id'];
    $stmt->bind_param('iis', $from, $toId, $content);
    $stmt->execute();
    $id = (int) $stmt->insert_id;
    $stmt->close();
    out([
        'ok' => true,
        'message' => [
            'id' => $id,
            'content' => $content,
            'author' => (string) $me['username'],
            'time' => friend_time(date('Y-m-d H:i:s')),
            'mine' => 1,
        ],
    ]);
}

// ---- 发送群消息 ----
if ($action === 'send_group') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        out(['ok' => false, 'error' => '非法请求']);
    }
    $gid = (int) ($_POST['group_id'] ?? 0);
    $content = trim((string) ($_POST['content'] ?? ''));
    if ($gid <= 0 || $content === '' || mb_strlen($content) > 500) {
        out(['ok' => false, 'error' => '内容不合法']);
    }
    if (!is_group_member($gid, (int) $me['id'])) {
        out(['ok' => false, 'error' => '你不是该群成员']);
    }
    $stmt = db()->prepare('INSERT INTO `chat_group_messages` (group_id, user_id, content) VALUES (?, ?, ?)');
    $uid = (int) $me['id'];
    $stmt->bind_param('iis', $gid, $uid, $content);
    $stmt->execute();
    $id = (int) $stmt->insert_id;
    $stmt->close();
    out([
        'ok' => true,
        'message' => [
            'id' => $id,
            'content' => $content,
            'author' => (string) $me['username'],
            'time' => friend_time(date('Y-m-d H:i:s')),
            'mine' => 1,
        ],
    ]);
}

// ---- 轮询私聊新消息 ----
if ($action === 'poll_dm') {
    $with = (int) ($_GET['with'] ?? 0);
    $after = max(0, (int) ($_GET['after'] ?? 0));
    if ($with <= 0 || $with === (int) $me['id']) {
        out(['ok' => true, 'messages' => []]);
    }
    $other = user_by_id($with);
    if (!$other) {
        out(['ok' => false, 'error' => '对方不存在']);
    }
    $rows = dm_messages((int) $me['id'], $with, $after);
    $messages = [];
    foreach ($rows as $m) {
        $messages[] = [
            'id' => (int) $m['id'],
            'content' => (string) $m['content'],
            'author' => (string) $m['username'],
            'time' => friend_time((string) $m['created_at']),
            'mine' => (int) $m['from_id'] === (int) $me['id'] ? 1 : 0,
        ];
    }
    out(['ok' => true, 'messages' => $messages]);
}

// ---- 轮询群消息 ----
if ($action === 'poll_group') {
    $gid = (int) ($_GET['group_id'] ?? 0);
    $after = max(0, (int) ($_GET['after'] ?? 0));
    if ($gid <= 0 || !is_group_member($gid, (int) $me['id'])) {
        out(['ok' => false, 'error' => '无权查看']);
    }
    $rows = group_messages($gid, $after);
    $messages = [];
    foreach ($rows as $m) {
        $messages[] = [
            'id' => (int) $m['id'],
            'content' => (string) $m['content'],
            'author' => (string) $m['username'],
            'time' => friend_time((string) $m['created_at']),
            'mine' => (int) $m['user_id'] === (int) $me['id'] ? 1 : 0,
        ];
    }
    out(['ok' => true, 'messages' => $messages]);
}

out(['ok' => false, 'error' => '未知操作']);
