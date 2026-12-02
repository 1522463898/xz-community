<?php
declare(strict_types=1);
require __DIR__ . '/../inc/config.php';
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/smtp.php';
require __DIR__ . '/../inc/functions.php';

require_admin();
$adminTitle = '称号管理';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        $error = '表单已过期，请重新提交。';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        $id = (int) ($_POST['id'] ?? 0);

        if ($action === 'save') {
            $name = trim((string) ($_POST['name'] ?? ''));
            $color = trim((string) ($_POST['color'] ?? '#8f8f99'));
            $desc = trim((string) ($_POST['description'] ?? ''));
            $grantType = ((int) ($_POST['grant_type'] ?? 0)) === 1 ? 1 : 0;
            $autoPosts = max(0, (int) ($_POST['auto_posts'] ?? 0));

            if ($name === '' || mb_strlen($name) > 32) {
                $error = '称号名称不合法。';
            } elseif (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
                $error = '颜色需为 #RRGGBB 格式。';
            } elseif ($id > 0) {
                $stmt = db()->prepare(
                    'UPDATE `titles` SET name = ?, color = ?, description = ?, grant_type = ?, auto_posts = ? WHERE id = ?'
                );
                $stmt->bind_param('sssiii', $name, $color, $desc, $grantType, $autoPosts, $id);
                $stmt->execute();
                $stmt->close();
                $_SESSION['flash'] = '称号已更新。';
                header('Location: titles.php');
                exit;
            } else {
                $stmt = db()->prepare(
                    'INSERT INTO `titles` (name, color, description, grant_type, auto_posts) VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->bind_param('sssii', $name, $color, $desc, $grantType, $autoPosts);
                $stmt->execute();
                $stmt->close();
                $_SESSION['flash'] = '称号已创建。';
                header('Location: titles.php');
                exit;
            }
        }

        if ($action === 'delete' && $id > 0) {
            // 先清掉佩戴该称号用户的引用
            $clear = db()->prepare('UPDATE `users` SET title_id = 0, title_auto = 1 WHERE title_id = ?');
            $clear->bind_param('i', $id);
            $clear->execute();
            $clear->close();
            $stmt = db()->prepare('DELETE FROM `titles` WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            $_SESSION['flash'] = '称号已删除。';
            header('Location: titles.php');
            exit;
        }
    }
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$titles = db()->query(
    'SELECT t.*, (SELECT COUNT(*) FROM `users` u WHERE u.title_id = t.id) AS wearers
     FROM `titles` t ORDER BY t.grant_type, t.auto_posts, t.id'
)->fetch_all(MYSQLI_ASSOC);

$editId = (int) ($_GET['edit'] ?? 0);
$edit = null;
foreach ($titles as $t) {
    if ((int) $t['id'] === $editId) {
        $edit = $t;
    }
}

include __DIR__ . '/_head.php';
?>

<div class="admin-head">
  <h1>称号管理</h1>
  <span class="mono">手动授予的称号由管理员在用户页发放；自动称号按发帖数达成</span>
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
        <th>ID</th>
        <th>称号</th>
        <th>说明</th>
        <th>获取方式</th>
        <th>佩戴人数</th>
        <th>操作</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($titles as $t): ?>
        <tr>
          <td class="mono"><?= (int) $t['id'] ?></td>
          <td><span class="badge" style="color:<?= e((string) $t['color']) ?>;border-color:<?= e((string) $t['color']) ?>66;background:<?= e((string) $t['color']) ?>14"><?= e((string) $t['name']) ?></span></td>
          <td><?= e((string) $t['description']) ?></td>
          <td class="mono"><?= (int) $t['grant_type'] === 1 ? '自动 · ' . (int) $t['auto_posts'] . ' 帖' : '手动授予' ?></td>
          <td class="mono"><?= (int) $t['wearers'] ?></td>
          <td>
            <div class="cell-actions">
              <a class="btn btn-sm" href="titles.php?edit=<?= (int) $t['id'] ?>">编辑</a>
              <form method="post" action="titles.php" style="display:inline" data-confirm="确定删除该称号吗？佩戴者将变回无称号。">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                <button class="btn btn-sm btn-danger" type="submit">删除</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<section class="card form-card" style="margin-top:22px">
  <h2 class="card-title"><?= $edit ? '编辑称号：' . e((string) $edit['name']) : '新建称号' ?></h2>
  <form method="post" action="titles.php">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= $edit ? (int) $edit['id'] : 0 ?>">

    <label for="name">称号名称</label>
    <input type="text" id="name" name="name" required maxlength="32" value="<?= $edit ? e((string) $edit['name']) : '' ?>" placeholder="如：元老">

    <label for="color">颜色（#RRGGBB）</label>
    <input type="text" id="color" name="color" required maxlength="7" value="<?= $edit ? e((string) $edit['color']) : '#8f8f99' ?>">

    <label for="description">说明</label>
    <input type="text" id="description" name="description" maxlength="128" value="<?= $edit ? e((string) $edit['description']) : '' ?>" placeholder="如何获得这个称号">

    <label for="grant_type">获取方式</label>
    <select id="grant_type" name="grant_type">
      <option value="0"<?= !$edit || (int) $edit['grant_type'] === 0 ? ' selected' : '' ?>>手动授予（管理员发放）</option>
      <option value="1"<?= $edit && (int) $edit['grant_type'] === 1 ? ' selected' : '' ?>>自动（按发帖数）</option>
    </select>

    <label for="auto_posts">自动获取所需发帖数（仅自动称号有效）</label>
    <input type="text" id="auto_posts" name="auto_posts" inputmode="numeric" value="<?= $edit ? (int) $edit['auto_posts'] : 10 ?>">

    <div class="form-actions">
      <button class="btn btn-primary" type="submit"><?= $edit ? '保存修改' : '创建称号' ?></button>
      <?php if ($edit): ?><a class="btn" href="titles.php">取消编辑</a><?php endif; ?>
    </div>
  </form>
</section>

<?php include __DIR__ . '/_foot.php'; ?>
