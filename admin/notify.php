<?php
declare(strict_types=1);
require __DIR__ . '/../inc/config.php';
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/smtp.php';
require __DIR__ . '/../inc/functions.php';

require_admin();
$adminTitle = '发送通知';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        $error = '表单已过期，请重新提交。';
    } else {
        $mode = (string) ($_POST['mode'] ?? 'user');
        $titleTxt = trim((string) ($_POST['title'] ?? ''));
        $content = trim((string) ($_POST['content'] ?? ''));
        if ($titleTxt === '' || mb_strlen($titleTxt) > 64) {
            $error = '标题不能为空且不超过 64 字。';
        } elseif (mb_strlen($content) > 255) {
            $error = '内容过长（最多 255 字）。';
        } else {
            if ($mode === 'all') {
                $users = db()->query('SELECT id FROM `users`')->fetch_all(MYSQLI_ASSOC);
                foreach ($users as $u) {
                    notify((int) $u['id'], $titleTxt, $content);
                }
                $_SESSION['flash'] = '已发送给全部 ' . count($users) . ' 位用户。';
            } else {
                $uid = (int) ($_POST['user_id'] ?? 0);
                if (!user_by_id($uid)) {
                    $error = '用户不存在。';
                } else {
                    notify($uid, $titleTxt, $content);
                    $_SESSION['flash'] = '通知已发送。';
                }
            }
        }
    }
    if ($error === '') {
        header('Location: notify.php');
        exit;
    }
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$users = db()->query('SELECT id, username FROM `users` ORDER BY id ASC')->fetch_all(MYSQLI_ASSOC);
$sent = db()->query('SELECT n.*, u.username FROM `notifications` n JOIN `users` u ON u.id = n.user_id ORDER BY n.id DESC LIMIT 20')->fetch_all(MYSQLI_ASSOC);

include __DIR__ . '/_head.php';
?>

<div class="admin-head">
  <h1>发送通知</h1>
</div>

<?php if ($flash !== null): ?><p class="flash"><?= e((string) $flash) ?></p><?php endif; ?>
<?php if ($error !== ''): ?><p class="form-error"><?= e($error) ?></p><?php endif; ?>

<section class="card form-card">
  <h2 class="card-title">新建通知</h2>
  <form method="post" action="notify.php">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

    <label for="mode">发送对象</label>
    <select id="mode" name="mode">
      <option value="user">指定用户</option>
      <option value="all">全体用户</option>
    </select>

    <label for="user_id">选择用户（指定用户时生效）</label>
    <select id="user_id" name="user_id">
      <?php foreach ($users as $u): ?>
        <option value="<?= (int) $u['id'] ?>"><?= e((string) $u['username']) ?>（#<?= (int) $u['id'] ?>）</option>
      <?php endforeach; ?>
    </select>

    <label for="title">标题</label>
    <input type="text" id="title" name="title" required maxlength="64" placeholder="如：站点维护通知">

    <label for="content">内容（可选）</label>
    <input type="text" id="content" name="content" maxlength="255" placeholder="补充说明">

    <div class="form-actions">
      <button class="btn btn-primary" type="submit">发送</button>
    </div>
  </form>
</section>

<section class="card" style="margin-top:22px">
  <h2 class="card-title">最近发送（<?= count($sent) ?>）</h2>
  <?php if (!$sent): ?>
    <p class="card-empty">还没有通知记录。</p>
  <?php else: ?>
    <?php foreach ($sent as $s): ?>
      <div class="log-item">
        <span class="log-reason"><b><?= e((string) $s['title']) ?></b> → <?= e((string) $s['username']) ?><?= !empty($s['content']) ? ' · ' . e((string) $s['content']) : '' ?></span>
        <span class="log-time"><?= e(date('m-d H:i', strtotime((string) $s['created_at']))) ?><?= (int) $s['is_read'] === 1 ? ' · 已读' : ' · 未读' ?></span>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</section>

<?php include __DIR__ . '/_foot.php'; ?>
