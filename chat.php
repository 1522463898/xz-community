<?php
declare(strict_types=1);
require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/smtp.php';
require __DIR__ . '/inc/functions.php';

$me = require_login();
if ((int) $me['allow_chat'] !== 1) {
    $pageTitle = '私聊';
    include __DIR__ . '/inc/head.php';
    echo '<div class="empty"><p>当前用户组（' . e((string) $me['group_name']) . '）没有聊天权限。</p></div>';
    include __DIR__ . '/inc/foot.php';
    exit;
}

$pageTitle = '私聊';
$with = (int) ($_GET['with'] ?? 0);
$other = $with > 0 ? user_by_id($with) : null;

// 打开会话时标记对方消息为已读
if ($other) {
    $stmt = db()->prepare('UPDATE `messages` SET is_read = 1 WHERE from_id = ? AND to_id = ? AND is_read = 0');
    $mid = (int) $me['id'];
    $oid = (int) $other['id'];
    $stmt->bind_param('ii', $oid, $mid);
    $stmt->execute();
    $stmt->close();
}

$conversations = dm_conversations((int) $me['id']);
$thread = $other ? dm_messages((int) $me['id'], (int) $other['id'], 0) : [];
$lastId = $thread ? (int) $thread[count($thread) - 1]['id'] : 0;

include __DIR__ . '/inc/head.php';
?>

<div class="chat-layout" data-chat-poll="api/chat.php?action=poll_dm&amp;with=<?= (int) ($other['id'] ?? 0) ?>" data-last-id="<?= $lastId ?>" data-csrf="<?= e(csrf_token()) ?>">
  <aside class="card chat-list">
    <h2 class="card-title">会话</h2>
    <?php if (!$conversations): ?>
      <p class="card-empty">还没有会话，去别人主页点「私聊」开始。</p>
    <?php else: ?>
      <ul class="chat-conv-list">
        <?php foreach ($conversations as $c): ?>
          <li class="<?= $other && (int) $c['id'] === (int) $other['id'] ? 'active' : '' ?>">
            <a href="chat.php?with=<?= (int) $c['id'] ?>">
              <?= avatar_html($c, 'avatar-sm') ?>
              <div class="chat-conv-info">
                <div class="chat-conv-name"><?= e((string) $c['username']) ?><?php if ((int) $c['unread'] > 0): ?><span class="unread-dot"><?= (int) $c['unread'] ?></span><?php endif; ?></div>
                <div class="chat-conv-last"><?= e(mb_substr((string) $c['last_content'], 0, 20)) ?></div>
              </div>
              <span class="mono chat-conv-time"><?= e(friend_time((string) $c['last_time'])) ?></span>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </aside>

  <section class="card chat-window">
    <?php if (!$other): ?>
      <div class="empty">选择左侧会话，或从用户主页发起私聊。</div>
    <?php else: ?>
      <div class="chat-header">
        <?= avatar_html($other, 'avatar-sm') ?>
        <div class="chat-header-info">
          <a class="chat-header-name" href="user.php?id=<?= (int) $other['id'] ?>"><?= e((string) $other['username']) ?></a>
          <div class="chat-header-badges"><?= level_badge((int) $other['credits']) ?><?= group_tag($other) ?><?= title_badge($other) ?></div>
        </div>
      </div>
      <div class="chat-messages">
        <?php foreach ($thread as $m): ?>
          <div class="msg<?= (int) $m['from_id'] === (int) $me['id'] ? ' mine' : '' ?>">
            <div class="msg-bubble"><?= nl2br(e((string) $m['content'])) ?></div>
            <div class="msg-meta"><?= e(friend_time((string) $m['created_at'])) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
      <form class="chat-send" data-chat-send="api/chat.php" method="post" action="api/chat.php">
        <input type="hidden" name="action" value="send_dm">
        <input type="hidden" name="to_id" value="<?= (int) $other['id'] ?>">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <textarea name="content" rows="2" maxlength="500" placeholder="说点什么…" required></textarea>
        <button class="btn btn-primary btn-sm" type="submit">发送</button>
      </form>
    <?php endif; ?>
  </section>
</div>

<script src="assets/chat.js" defer></script>
<?php include __DIR__ . '/inc/foot.php'; ?>
