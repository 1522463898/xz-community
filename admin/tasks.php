<?php
declare(strict_types=1);
require __DIR__ . '/../inc/config.php';
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/smtp.php';
require __DIR__ . '/../inc/functions.php';

require_admin();
$adminTitle = '任务管理';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        $error = '表单已过期，请重新提交。';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        $id = (int) ($_POST['id'] ?? 0);

        if ($action === 'save') {
            $name = trim((string) ($_POST['name'] ?? ''));
            $desc = trim((string) ($_POST['description'] ?? ''));
            $type = ($_POST['type'] ?? 'daily') === 'once' ? 'once' : 'daily';
            $act = trim((string) ($_POST['action_key'] ?? 'login'));
            $target = max(1, (int) ($_POST['target'] ?? 1));
            $credits = max(0, (int) ($_POST['credits'] ?? 0));
            $sort = (int) ($_POST['sort'] ?? 0);
            if (!in_array($act, ['login', 'post', 'comment', 'like'], true)) {
                $act = 'login';
            }
            if ($name === '') {
                $error = '任务名称不能为空。';
            } elseif ($id > 0) {
                $stmt = db()->prepare('UPDATE `tasks` SET name=?, description=?, type=?, action=?, target=?, credits=?, sort=? WHERE id=?');
                $stmt->bind_param('ssssiiii', $name, $desc, $type, $act, $target, $credits, $sort, $id);
                $stmt->execute();
                $stmt->close();
                $_SESSION['flash'] = '任务已更新。';
                header('Location: tasks.php');
                exit;
            } else {
                $stmt = db()->prepare('INSERT INTO `tasks` (name, description, type, action, target, credits, sort) VALUES (?,?,?,?,?,?,?)');
                $stmt->bind_param('ssssiii', $name, $desc, $type, $act, $target, $credits, $sort);
                $stmt->execute();
                $stmt->close();
                $_SESSION['flash'] = '任务已创建。';
                header('Location: tasks.php');
                exit;
            }
        }

        if ($action === 'delete' && $id > 0) {
            db()->query('DELETE FROM `task_progress` WHERE task_id = ' . $id);
            db()->query('DELETE FROM `tasks` WHERE id = ' . $id);
            $_SESSION['flash'] = '任务已删除。';
            header('Location: tasks.php');
            exit;
        }
    }
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$tasks = db()->query('SELECT * FROM `tasks` ORDER BY sort ASC, id ASC')->fetch_all(MYSQLI_ASSOC);
$editId = (int) ($_GET['edit'] ?? 0);
$edit = null;
foreach ($tasks as $t) {
    if ((int) $t['id'] === $editId) {
        $edit = $t;
    }
}

include __DIR__ . '/_head.php';
?>

<div class="admin-head">
  <h1>任务管理</h1>
  <span class="mono">动作：login 登录 / post 发文 / comment 评论 / like 点赞</span>
</div>

<?php if ($flash !== null): ?><p class="flash"><?= e((string) $flash) ?></p><?php endif; ?>
<?php if ($error !== ''): ?><p class="form-error"><?= e($error) ?></p><?php endif; ?>

<div class="table-scroll">
  <table class="table">
    <thead>
      <tr><th>ID</th><th>任务</th><th>类型</th><th>动作</th><th>目标</th><th>奖励</th><th>操作</th></tr>
    </thead>
    <tbody>
      <?php foreach ($tasks as $t): ?>
        <tr>
          <td class="mono"><?= (int) $t['id'] ?></td>
          <td class="cell-title"><?= e((string) $t['name']) ?><div class="mono"><?= e((string) $t['description']) ?></div></td>
          <td class="mono"><?= $t['type'] === 'daily' ? '每日' : '一次性' ?></td>
          <td class="mono"><?= e((string) $t['action']) ?></td>
          <td class="mono"><?= (int) $t['target'] ?></td>
          <td class="mono"><?= (int) $t['credits'] ?> 分</td>
          <td>
            <div class="cell-actions">
              <a class="btn btn-sm" href="tasks.php?edit=<?= (int) $t['id'] ?>">编辑</a>
              <form method="post" action="tasks.php" style="display:inline" data-confirm="确定删除该任务？会同时清除用户的任务进度。">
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
  <h2 class="card-title"><?= $edit ? '编辑任务：' . e((string) $edit['name']) : '新建任务' ?></h2>
  <form method="post" action="tasks.php">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= $edit ? (int) $edit['id'] : 0 ?>">

    <label for="name">任务名称</label>
    <input type="text" id="name" name="name" required maxlength="64" value="<?= $edit ? e((string) $edit['name']) : '' ?>">

    <label for="description">任务描述</label>
    <input type="text" id="description" name="description" maxlength="255" value="<?= $edit ? e((string) $edit['description']) : '' ?>">

    <div class="form-row">
      <div>
        <label for="type">类型</label>
        <select id="type" name="type">
          <option value="daily"<?= $edit && $edit['type'] === 'daily' ? ' selected' : '' ?>>每日</option>
          <option value="once"<?= $edit && $edit['type'] === 'once' ? ' selected' : '' ?>>一次性</option>
        </select>
      </div>
      <div>
        <label for="action_key">触发动作</label>
        <select id="action_key" name="action_key">
          <?php foreach (['login' => '登录', 'post' => '发文', 'comment' => '评论', 'like' => '点赞'] as $k => $v): ?>
            <option value="<?= $k ?>"<?= $edit && $edit['action'] === $k ? ' selected' : '' ?>><?= $v ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="form-row">
      <div>
        <label for="target">目标次数</label>
        <input type="text" id="target" name="target" inputmode="numeric" value="<?= $edit ? (int) $edit['target'] : 1 ?>">
      </div>
      <div>
        <label for="credits">奖励积分</label>
        <input type="text" id="credits" name="credits" inputmode="numeric" value="<?= $edit ? (int) $edit['credits'] : 5 ?>">
      </div>
      <div>
        <label for="sort">排序</label>
        <input type="text" id="sort" name="sort" inputmode="numeric" value="<?= $edit ? (int) $edit['sort'] : 0 ?>">
      </div>
    </div>

    <div class="form-actions">
      <button class="btn btn-primary" type="submit"><?= $edit ? '保存修改' : '创建任务' ?></button>
      <?php if ($edit): ?><a class="btn" href="tasks.php">取消</a><?php endif; ?>
    </div>
  </form>
</section>

<?php include __DIR__ . '/_foot.php'; ?>
