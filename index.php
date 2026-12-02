<?php
declare(strict_types=1);
require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/smtp.php';
require __DIR__ . '/inc/functions.php';

$me = current_user();
$pageTitle = '文章';

// 可见板块
$boards = boards_list();
[$visibleIds, $visibleIn] = visible_board_ids($me);
$boards = array_values(array_filter($boards, fn($b) => in_array((int) $b['id'], $visibleIds, true)));

// 板块筛选：未指定时默认选中「随笔」板块
$boardId = (int) ($_GET['board'] ?? 0);
if ($boardId === 0) {
    foreach ($boards as $b) {
        if (str_contains((string) $b['name'], '随笔')) {
            $boardId = (int) $b['id'];
            break;
        }
    }
}
if ($boardId > 0 && !in_array($boardId, $visibleIds, true)) {
    $boardId = 0;
}
$where = 'status = 1 AND title <> \'\' AND board_id IN (' . $visibleIn . ')';
if ($boardId > 0) {
    $where .= ' AND board_id = ' . $boardId;
}

$page = max(1, (int) ($_GET['page'] ?? 1));
$per = POSTS_PER_PAGE;
$total = (int) db()->query('SELECT COUNT(*) AS c FROM `blog_posts` WHERE ' . $where)->fetch_assoc()['c'];
$pages = max(1, (int) ceil($total / $per));
$page = min($page, $pages);
$offset = ($page - 1) * $per;

$stmt = db()->prepare(
    'SELECT p.id, p.title, p.board_id, p.views, p.created_at, p.user_id, p.content,
            u.username, u.avatar, u.verified, u.verify_name
     FROM `blog_posts` p JOIN `users` u ON u.id = p.user_id
     WHERE ' . $where . ' ORDER BY p.created_at DESC, p.id DESC LIMIT ? OFFSET ?'
);
$stmt->bind_param('ii', $per, $offset);
$stmt->execute();
$posts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$boardMap = [];
foreach ($boards as $b) {
    $boardMap[(int) $b['id']] = $b;
}

$postableBoards = $me ? array_values(array_filter($boards, fn($b) => board_postable($b, $me))) : [];

include __DIR__ . '/inc/head.php';
?>

<div class="list-head">
  <h1 class="page-title" style="margin-bottom:0">文章</h1>
  <?php if ($postableBoards): ?>
    <a class="btn btn-primary btn-sm" href="write.php"><i class="fa-solid fa-pen mr-1"></i>写文章</a>
  <?php endif; ?>
</div>

<div class="cat-filter" style="margin-bottom:18px">
  <a href="index.php" class="<?= $boardId === 0 ? 'active' : '' ?>">全部</a>
  <?php foreach ($boards as $b): ?>
    <a href="?board=<?= (int) $b['id'] ?>" class="<?= $boardId === (int) $b['id'] ? 'active' : '' ?>"
       style="<?= $boardId === (int) $b['id'] && !empty($b['color']) ? 'color:' . e((string) $b['color']) . ';border-color:' . e((string) $b['color']) . '66' : '' ?>">
      <?= !empty($b['icon']) ? e((string) $b['icon']) . ' ' : '' ?><?= e((string) $b['name']) ?>
    </a>
  <?php endforeach; ?>
</div>

<?php if (!$posts): ?>
  <p class="empty">该板块下还没有文章。</p>
<?php else: ?>
  <div class="post-list">
    <?php foreach ($posts as $p): ?>
      <article class="card post-item" data-href="post.php?id=<?= (int) $p['id'] ?>">
        <span class="post-date"><?= e(date('Y-m-d', strtotime((string) $p['created_at']))) ?></span>
        <h2 class="post-title"><a href="post.php?id=<?= (int) $p['id'] ?>"><?= e((string) $p['title']) ?></a></h2>
        <p class="post-excerpt"><?= e(excerpt((string) $p['content'], 100)) ?></p>
        <div class="post-item-meta">
          <?php $pb = $boardMap[(int) $p['board_id']] ?? null; ?>
          <?= $pb ? board_tag($pb) : '' ?>
          <a class="post-author" href="user.php?id=<?= (int) $p['user_id'] ?>">
            <?= avatar_html($p, 'avatar-xs') ?>
            <span><?= e((string) $p['username']) ?></span>
            <?= verified_badge($p) ?>
          </a>
          <span class="mono">阅读 <?= (int) $p['views'] ?></span>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
  <?= pagination($page, $pages, $boardId > 0 ? '?board=' . $boardId : '?') ?>
<?php endif; ?>

<?php include __DIR__ . '/inc/foot.php'; ?>
