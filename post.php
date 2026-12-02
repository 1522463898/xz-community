<?php
declare(strict_types=1);
require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/smtp.php';
require __DIR__ . '/inc/functions.php';

$me = current_user();
$id = (int) ($_GET['id'] ?? 0);
$post = $id > 0 ? get_post($id, true) : null;

if (!$post || (int) $post['status'] !== 1) {
    http_response_code(404);
    $pageTitle = '文章不存在';
    include __DIR__ . '/inc/head.php';
    echo '<div class="empty"><p>文章不存在或未发布。</p><p style="margin-top:14px"><a class="back" href="index.php">← 返回文章列表</a></p></div>';
    include __DIR__ . '/inc/foot.php';
    exit;
}

// 板块浏览权限
$board = board_by_id((int) $post['board_id']);
if (!$board || !board_visible($board, $me)) {
    http_response_code(403);
    $pageTitle = '无权查看';
    include __DIR__ . '/inc/head.php';
    echo '<div class="empty"><p>该文章所在板块不对当前用户组开放。</p><p style="margin-top:14px"><a class="back" href="index.php">← 返回文章列表</a></p></div>';
    include __DIR__ . '/inc/foot.php';
    exit;
}

// 发表评论
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'comment') {
    $me || header('Location: login.php');
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        exit('非法请求');
    }
    if ((int) $me['allow_comment'] !== 1) {
        exit('当前用户组没有评论权限。');
    }
    $content = trim((string) ($_POST['content'] ?? ''));
    if ($content === '' || mb_strlen($content) > MAX_COMMENT_LEN) {
        exit('评论内容不合法。');
    }
    $stmt = db()->prepare('INSERT INTO `comments` (post_id, user_id, content) VALUES (?, ?, ?)');
    $uid = (int) $me['id'];
    $stmt->bind_param('iis', $id, $uid, $content);
    $stmt->execute();
    $stmt->close();
    $up = db()->prepare('UPDATE `users` SET comments = comments + 1 WHERE id = ?');
    $up->bind_param('i', $uid);
    $up->execute();
    $up->close();
    add_credits($uid, CREDITS_COMMENT, '发表评论');
    task_progress_inc($uid, 'comment');
    if ((int) $post['user_id'] !== $uid) {
        add_credits((int) $post['user_id'], CREDITS_COMMENT);
    }
    header('Location: post.php?id=' . $id . '#comments');
    exit;
}

$pageTitle = (string) $post['title'];
$author = user_by_id((int) $post['user_id']);
$comments = post_comments($id);
$likeCount = (int) db()->query('SELECT COUNT(*) c FROM `post_likes` WHERE post_id = ' . $id)->fetch_assoc()['c'];
$favCount = (int) db()->query('SELECT COUNT(*) c FROM `favorites` WHERE post_id = ' . $id)->fetch_assoc()['c'];
$liked = $me ? (bool) db()->query('SELECT 1 FROM `post_likes` WHERE post_id = ' . $id . ' AND user_id = ' . (int) $me['id'])->fetch_assoc() : false;
$favorited = $me ? is_favorited((int) $me['id'], $id) : false;

include __DIR__ . '/inc/head.php';
?>

<article class="card post">
  <h1><?= e((string) $post['title']) ?></h1>
  <div class="post-meta">
    <?php if ($author): ?>
      <a class="post-author" href="user.php?id=<?= (int) $author['id'] ?>">
        <?= avatar_html($author, 'avatar-sm') ?>
        <span><?= e((string) $author['username']) ?></span>
        <?= verified_badge($author) ?>
      </a>
    <?php endif; ?>
    <?= board_tag($board) ?>
    <span class="mono"><?= e(date('Y-m-d H:i', strtotime((string) $post['created_at']))) ?> · 阅读 <?= (int) $post['views'] ?></span>
  </div>
  <div class="post-content"><?= render_content((string) $post['content']) ?></div>

  <div class="post-actions">
    <button class="feed-act like-btn<?= $liked ? ' liked' : '' ?>" data-post="<?= $id ?>" data-csrf="<?= e(csrf_token()) ?>">
      <span class="like-ico"><i class="fa-solid fa-heart"></i></span><span class="like-count"><?= $likeCount ?></span>
    </button>
    <button class="feed-act fav-btn<?= $favorited ? ' favorited' : '' ?>" data-post="<?= $id ?>" data-csrf="<?= e(csrf_token()) ?>">
      <span><i class="fa-solid fa-bookmark"></i></span><span class="fav-count"><?= $favCount ?></span>
    </button>
    <a class="feed-act" href="#comments"><span><i class="fa-solid fa-comment"></i></span><span><?= count($comments) ?></span></a>
  </div>
</article>

<!-- 评论区 -->
<section class="card" id="comments">
  <h3 class="card-title"><i class="fa-solid fa-comments mr-1.5"></i>评论（<?= count($comments) ?>）</h3>
  <?php foreach ($comments as $c): ?>
    <div class="comment">
      <a href="user.php?id=<?= (int) $c['user_id'] ?>"><?= avatar_html($c, 'avatar-sm') ?></a>
      <div class="comment-body">
        <div class="comment-meta">
          <a class="comment-user" href="user.php?id=<?= (int) $c['user_id'] ?>"><?= e((string) $c['username']) ?></a>
          <?= verified_badge($c) ?><?= group_tag($c) ?><?= title_badge($c) ?>
          <span class="comment-time"><?= e(friend_time((string) $c['created_at'])) ?></span>
        </div>
        <div class="comment-text"><?= nl2br(e((string) $c['content'])) ?></div>
      </div>
    </div>
  <?php endforeach; ?>

  <?php if ($me && (int) $me['allow_comment'] === 1): ?>
    <form class="comment-form" method="post" action="post.php?id=<?= $id ?>">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="comment">
      <?= avatar_html($me, 'avatar-xs') ?>
      <input type="text" name="content" maxlength="<?= MAX_COMMENT_LEN ?>" placeholder="写下你的评论…" required>
      <button class="btn btn-sm" type="submit">评论</button>
    </form>
  <?php elseif (!$me): ?>
    <p class="card-empty"><a href="login.php" style="color:#4f6ef7">登录</a> 后参与评论。</p>
  <?php endif; ?>
</section>

<p><a class="back" href="index.php?board=<?= (int) $board['id'] ?>">← 返回<?= e((string) $board['name']) ?></a></p>

<?php include __DIR__ . '/inc/foot.php'; ?>
