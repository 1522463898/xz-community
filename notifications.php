<?php
declare(strict_types=1);
require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/smtp.php';
require __DIR__ . '/inc/functions.php';

$me = require_login();
$pageTitle = '通知';
$uid = (int) $me['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'read_all') {
    if (csrf_verify($_POST['csrf'] ?? null)) {
        db()->query('UPDATE `notifications` SET is_read = 1 WHERE user_id = ' . $uid);
    }
    header('Location: notifications.php');
    exit;
}

$list = db()->query(
    'SELECT * FROM `notifications` WHERE user_id = ' . $uid . ' ORDER BY id DESC LIMIT 60'
)->fetch_all(MYSQLI_ASSOC);

include __DIR__ . '/inc/head.php';
?>

<div class="list-head">
  <h1 class="page-title" style="margin-bottom:0">通知</h1>
  <?php if ($list): ?>
    <form method="post" action="notifications.php" style="display:inline">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="read_all">
      <button class="btn btn-sm" type="submit">全部已读</button>
    </form>
  <?php endif; ?>
</div>

<?php if (!$list): ?>
  <p class="empty">还没有通知。</p>
<?php else: ?>
  <div class="card" style="padding:6px 18px">
    <?php foreach ($list as $n): ?>
      <div class="log-item" style="align-items:flex-start;<?= (int) $n['is_read'] === 0 ? 'background:rgba(79,110,247,.04);margin:0 -10px;padding:11px 10px;border-radius:8px' : '' ?>">
        <i class="fa-solid <?= (int) $n['is_read'] === 0 ? 'fa-envelope text-[#4f6ef7]' : 'fa-envelope-open text-[#9ca3af]' ?>" style="margin-top:4px"></i>
        <div class="log-reason" style="display:block">
          <b style="font-size:14px"><?= e((string) $n['title']) ?></b>
          <?php if (!empty($n['content'])): ?><div style="font-size:13px;margin-top:2px"><?= e((string) $n['content']) ?></div><?php endif; ?>
          <div class="log-time"><?= e(date('Y-m-d H:i', strtotime((string) $n['created_at']))) ?></div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/inc/foot.php'; ?>
