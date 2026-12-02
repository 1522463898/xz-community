<?php
declare(strict_types=1);
require __DIR__ . '/../inc/config.php';
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/smtp.php';
require __DIR__ . '/../inc/functions.php';

$adminUser = require_admin();
$adminTitle = '友链管理';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        $error = '表单已过期，请重新提交。';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        $id = (int) ($_POST['id'] ?? 0);

        if ($action === 'save') {
            $name = trim((string) ($_POST['name'] ?? ''));
            $url = trim((string) ($_POST['url'] ?? ''));
            $desc = trim((string) ($_POST['description'] ?? ''));
            $logo = trim((string) ($_POST['logo'] ?? ''));
            $sort = (int) ($_POST['sort'] ?? 0);

            if ($name === '' || mb_strlen($name) > 64) {
                $error = '名称不合法。';
            } elseif (!preg_match('#^https?://[^\s]+$#i', $url) || mb_strlen($url) > 255) {
                $error = '链接需以 http:// 或 https:// 开头。';
            } elseif (mb_strlen($desc) > 255) {
                $error = '描述过长。';
            } elseif ($id > 0) {
                $stmt = db()->prepare('UPDATE `links` SET name = ?, url = ?, description = ?, logo = ?, sort = ? WHERE id = ?');
                $stmt->bind_param('ssssii', $name, $url, $desc, $logo, $sort, $id);
                $stmt->execute();
                $stmt->close();
                $_SESSION['flash'] = '友链已更新。';
                header('Location: links.php');
                exit;
            } else {
                $stmt = db()->prepare('INSERT INTO `links` (name, url, description, logo, sort) VALUES (?, ?, ?, ?, ?)');
                $stmt->bind_param('ssssi', $name, $url, $desc, $logo, $sort);
                $stmt->execute();
                $stmt->close();
                $_SESSION['flash'] = '友链已添加。';
                header('Location: links.php');
                exit;
            }
        }

        if ($action === 'delete' && $id > 0) {
            $stmt = db()->prepare('DELETE FROM `links` WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            $_SESSION['flash'] = '友链已删除。';
            header('Location: links.php');
            exit;
        }
    }
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$links = db()->query('SELECT * FROM `links` ORDER BY sort ASC, id ASC')->fetch_all(MYSQLI_ASSOC);

$editId = (int) ($_GET['edit'] ?? 0);
$edit = null;
foreach ($links as $l) {
    if ((int) $l['id'] === $editId) {
        $edit = $l;
    }
}

include __DIR__ . '/_head.php';
?>

<div class="admin-head">
  <h1>友链管理</h1>
  <a class="btn btn-primary" href="links.php?new=1">添加友链</a>
</div>

<?php if ($flash !== null): ?>
  <p class="flash"><?= e((string) $flash) ?></p>
<?php endif; ?>
<?php if ($error !== ''): ?>
  <p class="form-error"><?= e($error) ?></p>
<?php endif; ?>

<?php if (!$links && !$edit && empty($_GET['new'])): ?>
  <p class="empty">暂无友链，点击右上角「添加友链」。</p>
<?php else: ?>
  <div class="table-scroll" style="margin-bottom:22px">
    <table class="table">
      <thead>
        <tr>
          <th>ID</th>
          <th>名称</th>
          <th>链接</th>
          <th>描述</th>
          <th>排序</th>
          <th>操作</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($links as $l): ?>
          <tr>
            <td class="mono"><?= (int) $l['id'] ?></td>
            <td class="cell-title"><?= e((string) $l['name']) ?></td>
            <td class="mono"><a href="<?= e((string) $l['url']) ?>" target="_blank" rel="noopener"><?= e(mb_substr((string) $l['url'], 0, 40)) ?></a></td>
            <td><?= e((string) $l['description']) ?></td>
            <td class="mono"><?= (int) $l['sort'] ?></td>
            <td>
              <div class="cell-actions">
                <a class="btn btn-sm" href="links.php?edit=<?= (int) $l['id'] ?>">编辑</a>
                <form method="post" action="links.php" style="display:inline" data-confirm="确定删除该友链吗？">
                  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int) $l['id'] ?>">
                  <button class="btn btn-sm btn-danger" type="submit">删除</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php $showForm = $edit || !empty($_GET['new']); ?>
<?php if ($showForm): ?>
  <section class="card form-card" style="margin-top:10px">
    <h2 class="card-title"><?= $edit ? '编辑友链：' . e((string) $edit['name']) : '添加友链' ?></h2>
    <form method="post" action="links.php">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= $edit ? (int) $edit['id'] : 0 ?>">

      <label for="name">站点名称</label>
      <input type="text" id="name" name="name" required maxlength="64" value="<?= $edit ? e((string) $edit['name']) : '' ?>">

      <label for="url">站点链接</label>
      <input type="text" id="url" name="url" required maxlength="255" value="<?= $edit ? e((string) $edit['url']) : 'https://' ?>" placeholder="https://example.com">

      <label for="description">站点描述</label>
      <input type="text" id="description" name="description" maxlength="255" value="<?= $edit ? e((string) $edit['description']) : '' ?>">

      <label for="logo">站点图标 URL（可选）</label>
      <input type="text" id="logo" name="logo" maxlength="255" value="<?= $edit ? e((string) $edit['logo']) : '' ?>" placeholder="https://example.com/favicon.ico">

      <label for="sort">排序（越小越靠前）</label>
      <input type="text" id="sort" name="sort" inputmode="numeric" value="<?= $edit ? (int) $edit['sort'] : 0 ?>">

      <div class="form-actions">
        <button class="btn btn-primary" type="submit"><?= $edit ? '保存修改' : '添加' ?></button>
        <a class="btn" href="links.php">取消</a>
      </div>
    </form>
  </section>
<?php endif; ?>

<?php include __DIR__ . '/_foot.php'; ?>
