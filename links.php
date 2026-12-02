<?php
declare(strict_types=1);
require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/smtp.php';
require __DIR__ . '/inc/functions.php';

$pageTitle = '友链';

$links = db()->query(
    'SELECT id, name, url, description, logo FROM `links` ORDER BY sort ASC, id ASC'
)->fetch_all(MYSQLI_ASSOC);

include __DIR__ . '/inc/head.php';
?>

<h1 class="page-title">友链</h1>

<?php if (!$links): ?>
  <p class="empty">暂无友链，欢迎联系站长交换（<a href="<?= e(QQ_LINK) ?>" target="_blank" rel="noopener" style="text-decoration:underline">QQ <?= e(ADMIN_QQ) ?></a>）。</p>
<?php else: ?>
  <div class="link-grid">
    <?php foreach ($links as $l): ?>
      <a class="card link-card" href="<?= e((string) $l['url']) ?>" target="_blank" rel="noopener nofollow">
        <?php if (!empty($l['logo'])): ?>
          <img class="link-logo" src="<?= e((string) $l['logo']) ?>" alt="<?= e((string) $l['name']) ?>" loading="lazy" onerror="this.style.display='none'">
        <?php else: ?>
          <span class="link-logo link-logo-text" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) $l['name'], 0, 1))) ?></span>
        <?php endif; ?>
        <div class="link-info">
          <div class="link-name"><?= e((string) $l['name']) ?></div>
          <?php if (!empty($l['description'])): ?><div class="link-desc"><?= e((string) $l['description']) ?></div><?php endif; ?>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/inc/foot.php'; ?>
