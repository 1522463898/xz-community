<?php
declare(strict_types=1);
require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/smtp.php';
require __DIR__ . '/inc/functions.php';

$me = current_user();
$pageTitle = '群聊';

// 建群 / 加入 / 退出
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $me || header('Location: login.php');
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        exit('非法请求');
    }
    $action = (string) ($_POST['action'] ?? '');
    $uid = (int) $me['id'];

    if ($action === 'create') {
        if ((int) $me['allow_group'] !== 1) {
            exit('当前用户组没有建群权限。');
        }
        $name = trim((string) ($_POST['name'] ?? ''));
        $desc = trim((string) ($_POST['desc'] ?? ''));
        if ($name === '' || mb_strlen($name) > 64) {
            exit('群名称不合法。');
        }
        $stmt = db()->prepare('INSERT INTO `chat_groups` (name, description, owner_id) VALUES (?, ?, ?)');
        $stmt->bind_param('ssi', $name, $desc, $uid);
        $stmt->execute();
        $gid = (int) $stmt->insert_id;
        $stmt->close();
        $join = db()->prepare('INSERT INTO `chat_group_members` (group_id, user_id, role) VALUES (?, ?, 1)');
        $join->bind_param('ii', $gid, $uid);
        $join->execute();
        $join->close();
        header('Location: group.php?id=' . $gid);
        exit;
    }

    if ($action === 'join' || $action === 'leave') {
        $gid = (int) ($_POST['group_id'] ?? 0);
        if ($gid <= 0 || (int) $me['allow_chat'] !== 1) {
            exit('参数不合法。');
        }
        if ($action === 'join') {
            $stmt = db()->prepare('INSERT IGNORE INTO `chat_group_members` (group_id, user_id) VALUES (?, ?)');
            $stmt->bind_param('ii', $gid, $uid);
            $stmt->execute();
            $stmt->close();
            header('Location: group.php?id=' . $gid);
            exit;
        }
        // 退出：群主不能退出（先解散或转让）
        $owner = db()->query('SELECT owner_id FROM `chat_groups` WHERE id = ' . $gid . ' LIMIT 1')->fetch_assoc();
        if ($owner && (int) $owner['owner_id'] === $uid) {
            exit('群主不能退出群聊，请先解散群聊。');
        }
        $stmt = db()->prepare('DELETE FROM `chat_group_members` WHERE group_id = ? AND user_id = ?');
        $stmt->bind_param('ii', $gid, $uid);
        $stmt->execute();
        $stmt->close();
        header('Location: groups.php');
        exit;
    }

    exit('未知操作');
}

$groups = db()->query(
    'SELECT g.*, u.username AS owner_name,
            (SELECT COUNT(*) FROM `chat_group_members` m WHERE m.group_id = g.id) AS members
     FROM `chat_groups` g
     JOIN `users` u ON u.id = g.owner_id
     ORDER BY g.id DESC'
)->fetch_all(MYSQLI_ASSOC);

include __DIR__ . '/inc/head.php';
?>

<h1 class="page-title">群聊</h1>

<?php if ($me && (int) $me['allow_group'] === 1): ?>
  <section class="card form-card">
    <h2 class="card-title">创建群聊</h2>
    <form method="post" action="groups.php">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="create">
      <label for="name">群名称</label>
      <input type="text" id="name" name="name" required maxlength="64" placeholder="给群聊起个名字">
      <label for="desc">群简介（可选）</label>
      <input type="text" id="desc" name="desc" maxlength="255" placeholder="简单介绍这个群">
      <div class="form-actions">
        <button class="btn btn-primary btn-sm" type="submit">创建</button>
      </div>
    </form>
  </section>
<?php endif; ?>

<?php if (!$groups): ?>
  <p class="empty">还没有群聊。</p>
<?php else: ?>
  <div class="group-grid">
    <?php foreach ($groups as $g): ?>
      <section class="card group-card">
        <div class="group-card-head">
          <h2><a href="group.php?id=<?= (int) $g['id'] ?>"><?= e((string) $g['name']) ?></a></h2>
          <span class="mono"><?= (int) $g['members'] ?> 人</span>
        </div>
        <?php if (!empty($g['description'])): ?><p class="group-desc"><?= e((string) $g['description']) ?></p><?php endif; ?>
        <div class="group-card-foot">
          <span class="mono">群主 <?= e((string) $g['owner_name']) ?></span>
          <?php if ($me): ?>
            <?php if (is_group_member((int) $g['id'], (int) $me['id'])): ?>
              <a class="btn btn-sm" href="group.php?id=<?= (int) $g['id'] ?>">进入</a>
            <?php elseif ((int) $me['allow_chat'] === 1): ?>
              <form method="post" action="groups.php">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="join">
                <input type="hidden" name="group_id" value="<?= (int) $g['id'] ?>">
                <button class="btn btn-sm btn-primary" type="submit">加入</button>
              </form>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      </section>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/inc/foot.php'; ?>
