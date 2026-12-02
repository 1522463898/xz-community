<?php
declare(strict_types=1);
require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/smtp.php';
require __DIR__ . '/inc/functions.php';

$me = require_login();
$pageTitle = '群聊';
$gid = (int) ($_GET['id'] ?? 0);

$group = null;
$stmt = db()->prepare('SELECT * FROM `chat_groups` WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $gid);
$stmt->execute();
$group = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$group) {
    http_response_code(404);
    include __DIR__ . '/inc/head.php';
    echo '<div class="empty"><p>群聊不存在。<a class="back" href="groups.php">← 返回群聊列表</a></p></div>';
    include __DIR__ . '/inc/foot.php';
    exit;
}

$isMember = is_group_member($gid, (int) $me['id']);
$isOwner = (int) $group['owner_id'] === (int) $me['id'];

// 群主操作：踢人 / 解散
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'kick') {
    if (!$isOwner && !is_admin($me)) {
        exit('无权操作');
    }
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        exit('非法请求');
    }
    $target = (int) ($_POST['user_id'] ?? 0);
    if ($target !== (int) $group['owner_id']) {
        $stmt = db()->prepare('DELETE FROM `chat_group_members` WHERE group_id = ? AND user_id = ?');
        $stmt->bind_param('ii', $gid, $target);
        $stmt->execute();
        $stmt->close();
    }
    header('Location: group.php?id=' . $gid);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'dissolve') {
    if (!$isOwner && !is_admin($me)) {
        exit('无权操作');
    }
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        exit('非法请求');
    }
    $del1 = db()->prepare('DELETE FROM `chat_group_messages` WHERE group_id = ?');
    $del1->bind_param('i', $gid);
    $del1->execute();
    $del1->close();
    $del2 = db()->prepare('DELETE FROM `chat_group_members` WHERE group_id = ?');
    $del2->bind_param('i', $gid);
    $del2->execute();
    $del2->close();
    $del3 = db()->prepare('DELETE FROM `chat_groups` WHERE id = ?');
    $del3->bind_param('i', $gid);
    $del3->execute();
    $del3->close();
    header('Location: groups.php');
    exit;
}

// 加入
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'join') {
    $me || header('Location: login.php');
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        exit('非法请求');
    }
    if ((int) $me['allow_chat'] === 1) {
        $stmt = db()->prepare('INSERT IGNORE INTO `chat_group_members` (group_id, user_id) VALUES (?, ?)');
        $uid = (int) $me['id'];
        $stmt->bind_param('ii', $gid, $uid);
        $stmt->execute();
        $stmt->close();
    }
    header('Location: group.php?id=' . $gid);
    exit;
}

// 退出
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'leave') {
    if (!$isOwner) {
        $stmt = db()->prepare('DELETE FROM `chat_group_members` WHERE group_id = ? AND user_id = ?');
        $uid = (int) $me['id'];
        $stmt->bind_param('ii', $gid, $uid);
        $stmt->execute();
        $stmt->close();
    }
    header('Location: groups.php');
    exit;
}

$thread = $isMember ? group_messages($gid, 0) : [];
$lastId = $thread ? (int) $thread[count($thread) - 1]['id'] : 0;
$members = db()->query(
    'SELECT u.id, u.username, u.avatar, u.credits, m.role,
            g.name AS group_name, g.color AS group_color,
            t.name AS title_name, t.color AS title_color
     FROM `chat_group_members` m
     JOIN `users` u ON u.id = m.user_id
     LEFT JOIN `user_groups` g ON g.gid = u.gid
     LEFT JOIN `titles` t ON t.id = u.title_id
     WHERE m.group_id = ' . $gid . ' ORDER BY m.role DESC, m.joined_at'
)->fetch_all(MYSQLI_ASSOC);

$pageTitle = (string) $group['name'];
include __DIR__ . '/inc/head.php';
?>

<?php if (!$isMember): ?>
  <section class="card form-card">
    <h1 class="form-title"><?= e((string) $group['name']) ?></h1>
    <?php if (!empty($group['description'])): ?><p class="form-tip"><?= e((string) $group['description']) ?></p><?php endif; ?>
    <p>加入群聊后即可查看和发言。</p>
    <form method="post" action="group.php?id=<?= $gid ?>">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="join">
      <div class="form-actions">
        <button class="btn btn-primary" type="submit">加入群聊</button>
        <a class="btn" href="groups.php">返回列表</a>
      </div>
    </form>
  </section>
<?php else: ?>
  <div class="chat-layout" data-chat-poll="api/chat.php?action=poll_group&amp;group_id=<?= $gid ?>" data-last-id="<?= $lastId ?>" data-csrf="<?= e(csrf_token()) ?>">
    <section class="card chat-window">
      <div class="chat-header">
        <div class="chat-header-info">
          <h1 class="chat-header-name"><?= e((string) $group['name']) ?></h1>
          <div class="chat-header-badges">
            <span class="mono"><?= count($members) ?> 人</span>
            <?php if (!empty($group['description'])): ?><span class="chat-header-desc"><?= e((string) $group['description']) ?></span><?php endif; ?>
          </div>
        </div>
        <div class="chat-header-actions">
          <?php if ($isOwner || is_admin($me)): ?>
            <form method="post" action="group.php?id=<?= $gid ?>" data-confirm="确定解散群聊吗？所有消息都会被删除。">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="dissolve">
              <button class="btn btn-sm btn-danger" type="submit">解散群聊</button>
            </form>
          <?php endif; ?>
          <?php if (!$isOwner): ?>
            <form method="post" action="group.php?id=<?= $gid ?>">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="leave">
              <button class="btn btn-sm" type="submit">退出群聊</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
      <div class="chat-messages">
        <?php foreach ($thread as $m): ?>
          <div class="msg<?= (int) $m['user_id'] === (int) $me['id'] ? ' mine' : '' ?>">
            <div class="msg-bubble"><?= nl2br(e((string) $m['content'])) ?></div>
            <div class="msg-meta"><?= e((string) $m['username']) ?> · <?= e(friend_time((string) $m['created_at'])) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
      <form class="chat-send" data-chat-send="api/chat.php" method="post" action="api/chat.php">
        <input type="hidden" name="action" value="send_group">
        <input type="hidden" name="group_id" value="<?= $gid ?>">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <textarea name="content" rows="2" maxlength="500" placeholder="说点什么…" required></textarea>
        <button class="btn btn-primary btn-sm" type="submit">发送</button>
      </form>
    </section>

    <aside class="card chat-list">
      <h2 class="card-title">群成员（<?= count($members) ?>）</h2>
      <ul class="chat-conv-list">
        <?php foreach ($members as $m): ?>
          <li>
            <a href="user.php?id=<?= (int) $m['id'] ?>">
              <?= avatar_html($m, 'avatar-sm') ?>
              <div class="chat-conv-info">
                <div class="chat-conv-name">
                  <?= e((string) $m['username']) ?>
                  <?php if ((int) $m['role'] === 1): ?><span class="badge badge-owner">群主</span><?php endif; ?>
                </div>
                <div class="chat-conv-last"><?= group_tag($m) ?><?= title_badge($m) ?></div>
              </div>
            </a>
            <?php if (($isOwner || is_admin($me)) && (int) $m['id'] !== (int) $me['id'] && (int) $m['role'] !== 1): ?>
              <form method="post" action="group.php?id=<?= $gid ?>" data-confirm="确定将该成员移出群聊吗？">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="kick">
                <input type="hidden" name="user_id" value="<?= (int) $m['id'] ?>">
                <button class="btn btn-sm btn-danger" type="submit">移出</button>
              </form>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    </aside>
  </div>
<?php endif; ?>

<script src="assets/chat.js" defer></script>
<?php include __DIR__ . '/inc/foot.php'; ?>
