<?php
declare(strict_types=1);
require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/smtp.php';
require __DIR__ . '/inc/functions.php';

$me = current_user();
$id = (int) ($_GET['id'] ?? 0);
$user = $id > 0 ? user_by_id($id) : null;

if (!$user) {
    http_response_code(404);
    $pageTitle = '用户不存在';
    include __DIR__ . '/inc/head.php';
    echo '<div class="empty"><p>用户不存在。</p></div>';
    include __DIR__ . '/inc/foot.php';
    exit;
}

$tab = ($_GET['tab'] ?? 'posts');
if (!in_array($tab, ['posts', 'following', 'followers', 'credits'], true)) {
    $tab = 'posts';
}

// 关注 / 取消关注
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'follow') {
    $me || header('Location: login.php');
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        exit('非法请求');
    }
    toggle_follow((int) $me['id'], (int) $user['id']);
    header('Location: user.php?id=' . (int) $user['id']);
    exit;
}

$following = is_following($me ? (int) $me['id'] : 0, (int) $user['id']);
$followers = (int) db()->query('SELECT COUNT(*) c FROM `follows` WHERE follow_id = ' . (int) $user['id'])->fetch_assoc()['c'];
$followingCount = (int) db()->query('SELECT COUNT(*) c FROM `follows` WHERE follower_id = ' . (int) $user['id'])->fetch_assoc()['c'];

$pageTitle = (string) $user['username'] . ' 的主页';
include __DIR__ . '/inc/head.php';
?>

<section class="card profile-card">
  <div class="profile-top">
    <?= avatar_html($user, 'avatar-xl') ?>
    <div class="profile-info">
      <div class="profile-name">
        <h1><?= e((string) $user['username']) ?></h1>
        <?= verified_badge($user) ?>
        <?= level_badge((int) $user['credits']) ?><?= group_tag($user) ?><?= title_badge($user) ?>
      </div>
      <?php if (!empty($user['bio'])): ?><p class="profile-bio"><?= e((string) $user['bio']) ?></p><?php endif; ?>
      <div class="profile-stats">
        <span><b><?= (int) db()->query('SELECT COUNT(*) c FROM `blog_posts` WHERE user_id = ' . (int) $user['id'] . ' AND status = 1')->fetch_assoc()['c'] ?></b> 文章</span>
        <a href="?id=<?= (int) $user['id'] ?>&tab=following"><b><?= $followingCount ?></b> 关注</a>
        <a href="?id=<?= (int) $user['id'] ?>&tab=followers"><b><?= $followers ?></b> 粉丝</a>
        <span><b><?= (int) $user['credits'] ?></b> 积分</span>
        <span class="mono"><?= e(date('Y-m-d', strtotime((string) $user['created_at']))) ?> 加入</span>
      </div>
      <?php
        $lvCredits = (int) $user['credits'];
        $lv = user_level($lvCredits);
        $lvCur = $lvCredits - ($lv - 1) * LEVEL_STEP;
        $lvNeed = max(0, LEVEL_STEP - $lvCur);
      ?>
      <div style="margin-top:12px;max-width:420px">
        <div class="level-bar" title="Lv.<?= $lv ?>">
          <div class="level-bar-fill" style="width:<?= min(100, (int) ($lvCur / LEVEL_STEP * 100)) ?>%"></div>
          <span class="level-bar-text">Lv.<?= $lv ?> · <?= $lvCur ?>/<?= LEVEL_STEP ?> 经验</span>
        </div>
        <div class="task-reward" style="margin-top:5px">距离 Lv.<?= $lv + 1 ?> 还需 <?= $lvNeed ?> 积分</div>
      </div>
    </div>
    <div class="profile-actions">
      <?php if ($me && (int) $me['id'] === (int) $user['id']): ?>
        <a class="btn btn-sm" href="settings.php" data-modal-open="settings-modal">编辑资料</a>
      <?php elseif ($me): ?>
        <form method="post" action="user.php?id=<?= (int) $user['id'] ?>">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="follow">
          <button class="btn btn-sm<?= $following ? '' : ' btn-primary' ?>" type="submit"><?= $following ? '取消关注' : '关注' ?></button>
        </form>
        <a class="btn btn-sm" href="chat.php?with=<?= (int) $user['id'] ?>">私聊</a>
      <?php endif; ?>
    </div>
  </div>
</section>

<div class="feed-tabs">
  <a href="?id=<?= (int) $user['id'] ?>&tab=posts" class="<?= $tab === 'posts' ? 'active' : '' ?>">文章</a>
  <a href="?id=<?= (int) $user['id'] ?>&tab=following" class="<?= $tab === 'following' ? 'active' : '' ?>">关注</a>
  <a href="?id=<?= (int) $user['id'] ?>&tab=followers" class="<?= $tab === 'followers' ? 'active' : '' ?>">粉丝</a>
  <a href="?id=<?= (int) $user['id'] ?>&tab=credits" class="<?= $tab === 'credits' ? 'active' : '' ?>">积分记录</a>
</div>

<?php if ($tab === 'posts'): ?>
  <?php
    $posts = db()->query(
        'SELECT * FROM `blog_posts` WHERE user_id = ' . (int) $user['id'] . ' AND status = 1 AND title <> \'\' ORDER BY id DESC LIMIT 30'
    )->fetch_all(MYSQLI_ASSOC);
  ?>
  <?php if (!$posts): ?>
    <p class="empty">还没有发布文章。</p>
  <?php else: ?>
    <div class="post-list">
      <?php foreach ($posts as $p): ?>
        <a class="card post-item" href="post.php?id=<?= (int) $p['id'] ?>">
          <span class="post-date"><?= e(date('Y-m-d', strtotime((string) $p['created_at']))) ?></span>
          <h2 class="post-title"><?= e((string) $p['title']) ?></h2>
          <div class="post-item-meta">
            <?php $ub = board_by_id((int) $p['board_id']); ?>
            <?= $ub ? board_tag($ub) : '' ?>
            <span class="mono">阅读 <?= (int) $p['views'] ?></span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
<?php elseif ($tab === 'credits'): ?>
  <?php
    $logs = db()->query(
        'SELECT amount, balance, reason, created_at FROM `credits_log`
         WHERE user_id = ' . (int) $user['id'] . ' ORDER BY id DESC LIMIT 50'
    )->fetch_all(MYSQLI_ASSOC);
  ?>
  <section class="card">
    <h3 class="card-title"><i class="fa-solid fa-coins mr-1.5"></i>积分记录（最近 <?= count($logs) ?> 条）</h3>
    <?php if (!$logs): ?>
      <p class="card-empty">还没有积分变动记录。</p>
    <?php else: ?>
      <?php foreach ($logs as $lg): ?>
        <div class="log-item">
          <span class="log-amount <?= (int) $lg['amount'] >= 0 ? 'log-plus' : 'log-minus' ?>"><?= (int) $lg['amount'] >= 0 ? '+' : '' ?><?= (int) $lg['amount'] ?></span>
          <span class="log-reason"><?= e((string) $lg['reason']) ?></span>
          <span class="log-time">余额 <?= (int) $lg['balance'] ?> · <?= e(date('m-d H:i', strtotime((string) $lg['created_at']))) ?></span>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>
<?php else: ?>
  <?php
    $col = $tab === 'following' ? 'follow_id' : 'follower_id';
    $other = $tab === 'following' ? 'follower_id' : 'follow_id';
    $list = db()->query(
        'SELECT u.id, u.username, u.credits, u.bio, u.avatar,
                g.name AS group_name, g.color AS group_color,
                t.name AS title_name, t.color AS title_color
         FROM `follows` f
         JOIN `users` u ON u.id = f.' . $other . '
         LEFT JOIN `user_groups` g ON g.gid = u.gid
         LEFT JOIN `titles` t ON t.id = u.title_id
         WHERE f.' . $col . ' = ' . (int) $user['id'] . ' ORDER BY f.created_at DESC LIMIT 100'
    )->fetch_all(MYSQLI_ASSOC);
  ?>
  <?php if (!$list): ?>
    <p class="empty"><?= $tab === 'following' ? '还没有关注任何人。' : '还没有粉丝。' ?></p>
  <?php else: ?>
    <div class="user-grid">
      <?php foreach ($list as $u): ?>
        <a class="card user-chip" href="user.php?id=<?= (int) $u['id'] ?>">
          <?= avatar_html($u, 'avatar-sm') ?>
          <div class="user-chip-info">
            <div class="user-chip-name"><?= e((string) $u['username']) ?><?= level_badge((int) $u['credits']) ?></div>
            <div class="user-chip-badges"><?= group_tag($u) ?><?= title_badge($u) ?></div>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
<?php endif; ?>

<?php include __DIR__ . '/inc/foot.php'; ?>
