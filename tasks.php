<?php
declare(strict_types=1);
require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/smtp.php';
require __DIR__ . '/inc/functions.php';

$me = require_login();
$pageTitle = '任务';
$uid = (int) $me['id'];
$flash = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'claim') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        $flash = '表单已过期，请重试。';
    } else {
        $res = task_claim($uid, (int) ($_POST['task_id'] ?? 0));
        $flash = $res === 'ok' ? '奖励已领取，积分到账。' : $res;
    }
}

$tasks = tasks_with_progress($uid);
include __DIR__ . '/inc/head.php';
?>

<div class="list-head">
  <h1 class="page-title" style="margin-bottom:0">任务</h1>
  <span class="mono">当前积分 <?= (int) $me['credits'] ?> · Lv.<?= user_level((int) $me['credits']) ?></span>
</div>

<?php if ($flash !== ''): ?>
  <p class="flash"><?= e($flash) ?></p>
<?php endif; ?>

<section class="card">
  <h3 class="card-title"><i class="fa-solid fa-list-check mr-1.5"></i>每日任务</h3>
  <?php
    $daily = array_values(array_filter($tasks, fn($t) => $t['type'] === 'daily'));
    $once = array_values(array_filter($tasks, fn($t) => $t['type'] === 'once'));
  ?>
  <?php foreach ($daily as $t): ?>
    <?php
      $pct = (int) $t['target'] > 0 ? min(100, (int) ((int) $t['progress'] / (int) $t['target'] * 100)) : 0;
      $done = (int) $t['progress'] >= (int) $t['target'];
    ?>
    <div class="task-item">
      <div class="task-info">
        <div class="task-name"><?= e((string) $t['name']) ?><span class="task-type">每日</span></div>
        <div class="task-desc"><?= e((string) $t['description']) ?></div>
        <div class="task-bar"><div class="task-bar-fill" style="width:<?= $pct ?>%"></div></div>
        <div class="task-reward">进度 <?= (int) $t['progress'] ?>/<?= (int) $t['target'] ?> · 奖励 <?= (int) $t['credits'] ?> 积分</div>
      </div>
      <?php if ((int) $t['claimed'] === 1): ?>
        <span class="btn btn-sm" style="opacity:.6;pointer-events:none">已领取</span>
      <?php elseif ($done): ?>
        <form method="post" action="tasks.php" style="display:inline">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="claim">
          <input type="hidden" name="task_id" value="<?= (int) $t['id'] ?>">
          <button class="btn btn-sm btn-primary" type="submit">领奖励</button>
        </form>
      <?php else: ?>
        <span class="btn btn-sm" style="opacity:.6;pointer-events:none">未完成</span>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</section>

<?php if ($once): ?>
<section class="card">
  <h3 class="card-title"><i class="fa-solid fa-medal mr-1.5"></i>成长任务</h3>
  <?php foreach ($once as $t): ?>
    <?php
      $pct = (int) $t['target'] > 0 ? min(100, (int) ((int) $t['progress'] / (int) $t['target'] * 100)) : 0;
      $done = (int) $t['progress'] >= (int) $t['target'];
    ?>
    <div class="task-item">
      <div class="task-info">
        <div class="task-name"><?= e((string) $t['name']) ?><span class="task-type">一次性</span></div>
        <div class="task-desc"><?= e((string) $t['description']) ?></div>
        <div class="task-bar"><div class="task-bar-fill" style="width:<?= $pct ?>%"></div></div>
        <div class="task-reward">进度 <?= (int) $t['progress'] ?>/<?= (int) $t['target'] ?> · 奖励 <?= (int) $t['credits'] ?> 积分</div>
      </div>
      <?php if ((int) $t['claimed'] === 1): ?>
        <span class="btn btn-sm" style="opacity:.6;pointer-events:none">已领取</span>
      <?php elseif ($done): ?>
        <form method="post" action="tasks.php" style="display:inline">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="claim">
          <input type="hidden" name="task_id" value="<?= (int) $t['id'] ?>">
          <button class="btn btn-sm btn-primary" type="submit">领奖励</button>
        </form>
      <?php else: ?>
        <span class="btn btn-sm" style="opacity:.6;pointer-events:none">未完成</span>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</section>
<?php endif; ?>

<p style="margin-top:18px"><a class="back" href="notifications.php">查看我的通知 →</a></p>

<?php include __DIR__ . '/inc/foot.php'; ?>
