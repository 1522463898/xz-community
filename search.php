<?php
declare(strict_types=1);
require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/smtp.php';
require __DIR__ . '/inc/functions.php';

$pageTitle = '搜索';
$me = current_user();
$q = trim((string) ($_GET['q'] ?? ''));
$articles = [];
$users = [];

if ($q !== '' && mb_strlen($q) <= 50) {
    $like = '%' . db()->real_escape_string($q) . '%';
    [, $visibleIn] = visible_board_ids($me);
    $articles = db()->query(
        "SELECT id, title, created_at FROM `blog_posts`
         WHERE status = 1 AND board_id IN ({$visibleIn}) AND (title LIKE '{$like}' OR content LIKE '{$like}')
         ORDER BY created_at DESC LIMIT 20"
    )->fetch_all(MYSQLI_ASSOC);
    $users = db()->query(
        "SELECT id, username, bio FROM `users` WHERE username LIKE '{$like}' ORDER BY id LIMIT 10"
    )->fetch_all(MYSQLI_ASSOC);
}

include __DIR__ . '/inc/head.php';
?>

<h1 class="page-title">搜索</h1>
<form class="card search-box" method="get" action="search.php">
  <input type="text" name="q" value="<?= e($q) ?>" placeholder="搜索文章、用户…" autofocus>
  <button class="btn btn-primary" type="submit">搜索</button>
</form>

<?php if ($q === ''): ?>
  <p class="empty">输入关键词开始搜索。</p>
<?php elseif (!$articles && !$users): ?>
  <p class="empty">没有找到与「<?= e($q) ?>」相关的内容。</p>
<?php else: ?>
  <?php if ($articles): ?>
    <section class="card search-section">
      <h2 class="card-title">文章（<?= count($articles) ?>）</h2>
      <ul class="search-list">
        <?php foreach ($articles as $a): ?>
          <li><a href="post.php?id=<?= (int) $a['id'] ?>"><?= e((string) $a['title']) ?></a><span class="mono"><?= e(date('Y-m-d', strtotime((string) $a['created_at']))) ?></span></li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php endif; ?>
  <?php if ($users): ?>
    <section class="card search-section">
      <h2 class="card-title">用户（<?= count($users) ?>）</h2>
      <ul class="search-list">
        <?php foreach ($users as $u): ?>
          <li><a href="user.php?id=<?= (int) $u['id'] ?>"><?= e((string) $u['username']) ?></a><span class="mono"><?= e((string) $u['bio']) ?></span></li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php endif; ?>
<?php endif; ?>

<?php include __DIR__ . '/inc/foot.php'; ?>
