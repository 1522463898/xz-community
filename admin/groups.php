<?php
declare(strict_types=1);
require __DIR__ . '/../inc/config.php';
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/smtp.php';
require __DIR__ . '/../inc/functions.php';

require_admin();
$adminTitle = '用户组管理';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        $error = '表单已过期，请重新提交。';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        $gid = (int) ($_POST['gid'] ?? 0);

        if ($action === 'save') {
            $name = trim((string) ($_POST['name'] ?? ''));
            $color = trim((string) ($_POST['color'] ?? '#8f8f99'));
            $from = (int) ($_POST['creditsfrom'] ?? 0);
            $to = (int) ($_POST['creditsto'] ?? 0);
            $isAdmin = ((int) ($_POST['is_admin'] ?? 0)) === 1 ? 1 : 0;
            $allowPost = isset($_POST['allow_post']) ? 1 : 0;
            $allowComment = isset($_POST['allow_comment']) ? 1 : 0;
            $allowUpload = isset($_POST['allow_upload']) ? 1 : 0;
            $allowChat = isset($_POST['allow_chat']) ? 1 : 0;
            $allowGroup = isset($_POST['allow_group']) ? 1 : 0;

            if ($name === '' || mb_strlen($name) > 32) {
                $error = '用户组名称不合法。';
            } elseif (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
                $error = '颜色需为 #RRGGBB 格式。';
            } elseif ($from > $to) {
                $error = '积分区间起点不能大于终点。';
            } elseif ($gid > 0) {
                $stmt = db()->prepare(
                    'UPDATE `user_groups` SET name = ?, color = ?, creditsfrom = ?, creditsto = ?, is_admin = ?,
                     allow_post = ?, allow_comment = ?, allow_upload = ?, allow_chat = ?, allow_group = ? WHERE gid = ?'
                );
                $stmt->bind_param('ssiiiiiiiii', $name, $color, $from, $to, $isAdmin,
                    $allowPost, $allowComment, $allowUpload, $allowChat, $allowGroup, $gid);
                $stmt->execute();
                $stmt->close();
                $_SESSION['flash'] = '用户组已更新。';
                header('Location: groups.php');
                exit;
            } else {
                $stmt = db()->prepare(
                    'INSERT INTO `user_groups` (name, color, creditsfrom, creditsto, is_admin,
                     allow_post, allow_comment, allow_upload, allow_chat, allow_group)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->bind_param('ssiiiiiiii', $name, $color, $from, $to, $isAdmin,
                    $allowPost, $allowComment, $allowUpload, $allowChat, $allowGroup);
                $stmt->execute();
                $stmt->close();
                $_SESSION['flash'] = '用户组已创建。';
                header('Location: groups.php');
                exit;
            }
        }

        if ($action === 'delete' && $gid > 0) {
            // 禁止删除有用户的组 / 固定组
            $inUse = (int) db()->query('SELECT COUNT(*) c FROM `users` WHERE gid = ' . $gid)->fetch_assoc()['c'];
            if ($gid === GID_ADMIN || $gid === GID_BANNED || $gid === 101) {
                $error = '固定用户组不能删除。';
            } elseif ($inUse > 0) {
                $error = '该组下还有 ' . $inUse . ' 名用户，不能删除。';
            } else {
                $stmt = db()->prepare('DELETE FROM `user_groups` WHERE gid = ?');
                $stmt->bind_param('i', $gid);
                $stmt->execute();
                $stmt->close();
                $_SESSION['flash'] = '用户组已删除。';
                header('Location: groups.php');
                exit;
            }
        }
    }
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$groups = db()->query(
    'SELECT g.*, (SELECT COUNT(*) FROM `users` u WHERE u.gid = g.gid) AS members
     FROM `user_groups` g ORDER BY g.gid'
)->fetch_all(MYSQLI_ASSOC);

// 编辑中的组
$editGid = (int) ($_GET['edit'] ?? 0);
$edit = null;
foreach ($groups as $g) {
    if ((int) $g['gid'] === $editGid) {
        $edit = $g;
    }
}

include __DIR__ . '/_head.php';
?>

<div class="admin-head">
  <h1>用户组管理</h1>
  <span class="mono">积分区间决定自动升降组；管理员组 / 禁止组为固定组</span>
</div>

<?php if ($flash !== null): ?>
  <p class="flash"><?= e((string) $flash) ?></p>
<?php endif; ?>
<?php if ($error !== ''): ?>
  <p class="form-error"><?= e($error) ?></p>
<?php endif; ?>

<div class="table-scroll">
  <table class="table">
    <thead>
      <tr>
        <th>GID</th>
        <th>名称</th>
        <th>积分区间</th>
        <th>人数</th>
        <th>权限</th>
        <th>操作</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($groups as $g): ?>
        <tr>
          <td class="mono"><?= (int) $g['gid'] ?></td>
          <td><span class="badge" style="color:<?= e((string) $g['color']) ?>;border-color:<?= e((string) $g['color']) ?>66"><?= e((string) $g['name']) ?></span></td>
          <td class="mono"><?= (int) $g['creditsfrom'] ?> ~ <?= (int) $g['creditsto'] ?></td>
          <td class="mono"><?= (int) $g['members'] ?></td>
          <td class="mono">
            <?= (int) $g['allow_post'] ? '发帖 ' : '' ?><?= (int) $g['allow_comment'] ? '评论 ' : '' ?><?= (int) $g['allow_upload'] ? '上传 ' : '' ?><?= (int) $g['allow_chat'] ? '聊天 ' : '' ?><?= (int) $g['allow_group'] ? '建群' : '' ?>
            <?= (int) $g['is_admin'] ? '· 管理' : '' ?>
          </td>
          <td>
            <div class="cell-actions">
              <a class="btn btn-sm" href="groups.php?edit=<?= (int) $g['gid'] ?>">编辑</a>
              <?php if ((int) $g['members'] === 0 && !in_array((int) $g['gid'], [GID_ADMIN, GID_BANNED, 101], true)): ?>
                <form method="post" action="groups.php" style="display:inline" data-confirm="确定删除该用户组吗？">
                  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="gid" value="<?= (int) $g['gid'] ?>">
                  <button class="btn btn-sm btn-danger" type="submit">删除</button>
                </form>
              <?php endif; ?>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<section class="card form-card" style="margin-top:22px">
  <h2 class="card-title"><?= $edit ? '编辑用户组：' . e((string) $edit['name']) : '新建用户组' ?></h2>
  <form method="post" action="groups.php">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="gid" value="<?= $edit ? (int) $edit['gid'] : 0 ?>">

    <label for="name">名称</label>
    <input type="text" id="name" name="name" required maxlength="32" value="<?= $edit ? e((string) $edit['name']) : '' ?>">

    <div class="form-row">
      <div>
        <label for="creditsfrom">积分从</label>
        <input type="text" id="creditsfrom" name="creditsfrom" required inputmode="numeric" value="<?= $edit ? (int) $edit['creditsfrom'] : 0 ?>">
      </div>
      <div>
        <label for="creditsto">积分到</label>
        <input type="text" id="creditsto" name="creditsto" required inputmode="numeric" value="<?= $edit ? (int) $edit['creditsto'] : 0 ?>">
      </div>
    </div>

    <label for="color">名称颜色（#RRGGBB）</label>
    <input type="text" id="color" name="color" required maxlength="7" value="<?= $edit ? e((string) $edit['color']) : '#8f8f99' ?>">

    <div class="perm-grid">
      <label><input type="checkbox" name="is_admin" value="1"<?= $edit && (int) $edit['is_admin'] === 1 ? ' checked' : '' ?>> 管理员组</label>
      <label><input type="checkbox" name="allow_post" value="1"<?= !$edit || (int) $edit['allow_post'] === 1 ? ' checked' : '' ?>> 允许发动态</label>
      <label><input type="checkbox" name="allow_comment" value="1"<?= !$edit || (int) $edit['allow_comment'] === 1 ? ' checked' : '' ?>> 允许评论</label>
      <label><input type="checkbox" name="allow_upload" value="1"<?= !$edit || (int) $edit['allow_upload'] === 1 ? ' checked' : '' ?>> 允许上传图片</label>
      <label><input type="checkbox" name="allow_chat" value="1"<?= !$edit || (int) $edit['allow_chat'] === 1 ? ' checked' : '' ?>> 允许私聊/群聊</label>
      <label><input type="checkbox" name="allow_group" value="1"<?= !$edit || (int) $edit['allow_group'] === 1 ? ' checked' : '' ?>> 允许建群</label>
    </div>

    <div class="form-actions">
      <button class="btn btn-primary" type="submit"><?= $edit ? '保存修改' : '创建用户组' ?></button>
      <?php if ($edit): ?><a class="btn" href="groups.php">取消编辑</a><?php endif; ?>
    </div>
  </form>
</section>

<?php include __DIR__ . '/_foot.php'; ?>
