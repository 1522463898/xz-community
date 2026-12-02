<?php
declare(strict_types=1);
require __DIR__ . '/../inc/config.php';
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/smtp.php';
require __DIR__ . '/../inc/functions.php';

$adminUser = require_admin();
$adminTitle = '群聊管理';

// 删除群（连带消息与成员）
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        exit('非法请求');
    }
    $gid = (int) ($_POST['group_id'] ?? 0);
    if ($gid > 0) {
        $del1 = db()->prepare('DELETE FROM `chat_group_messages` WHERE group_id = ?');
        $del1->bind_param('i', $gid);
        $del1->execute();
        $del1->close();
        $del2 = db()->prepare('DELETE FROM `chat_group_members` WHERE group_id = ?');
        $del2->bind_param('i', $gid);
        $del2->execute();
        $del2->close();
        $del3 = db()->prepare('DELETE FROM `chat_groups` WHERE id = ?');
        $del3->bind_param('i', $gid);
        $del3->execute();
        $del3->close();
        $_SESSION['flash'] = '群聊已删除。';
    }
    header('Location: chat_groups.php');
    exit;
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$groups = db()->query(
    'SELECT g.*, u.username AS owner_name,
            (SELECT COUNT(*) FROM `chat_group_members` m WHERE m.group_id = g.id) AS members,
            (SELECT COUNT(*) FROM `chat_group_messages` msg WHERE msg.group_id = g.id) AS messages
     FROM `chat_groups` g
     JOIN `users` u ON u.id = g.owner_id
     ORDER BY g.id DESC'
)->fetch_all(MYSQLI_ASSOC);

include __DIR__ . '/_head.php';
?>

<div class="admin-head">
  <h1>群聊管理</h1>
  <span class="mono">共 <?= count($groups) ?> 个群</span>
</div>

<?php if ($flash !== null): ?>
  <p class="flash"><?= e((string) $flash) ?></p>
<?php endif; ?>

<?php if (!$groups): ?>
  <p class="empty">还没有群聊。</p>
<?php else: ?>
  <div class="table-scroll">
    <table class="table">
      <thead>
        <tr>
          <th>ID</th>
          <th>群名称</th>
          <th>群主</th>
          <th>成员</th>
          <th>消息</th>
          <th>创建时间</th>
          <th>操作</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($groups as $g): ?>
          <tr>
            <td class="mono"><?= (int) $g['id'] ?></td>
            <td class="cell-title"><a href="../group.php?id=<?= (int) $g['id'] ?>"><?= e((string) $g['name']) ?></a></td>
            <td><?= e((string) $g['owner_name']) ?></td>
            <td class="mono"><?= (int) $g['members'] ?></td>
            <td class="mono"><?= (int) $g['messages'] ?></td>
            <td class="mono"><?= e(date('Y-m-d H:i', strtotime((string) $g['created_at']))) ?></td>
            <td>
              <form method="post" action="chat_groups.php" data-confirm="确定删除该群聊吗？所有消息都会被删除。">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="group_id" value="<?= (int) $g['id'] ?>">
                <button class="btn btn-sm btn-danger" type="submit">删除</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/_foot.php'; ?>
