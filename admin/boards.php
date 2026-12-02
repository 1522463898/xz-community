<?php
declare(strict_types=1);
require __DIR__ . '/../inc/config.php';
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/smtp.php';
require __DIR__ . '/../inc/functions.php';

require_admin();
$adminTitle = '板块管理';

$error = '';
$groups = db()->query('SELECT gid, name FROM `user_groups` ORDER BY gid')->fetch_all(MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        $error = '表单已过期，请重新提交。';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        $id = (int) ($_POST['id'] ?? 0);

        if ($action === 'save') {
            $name = trim((string) ($_POST['name'] ?? ''));
            $desc = trim((string) ($_POST['description'] ?? ''));
            $icon = trim((string) ($_POST['icon'] ?? ''));
            $color = trim((string) ($_POST['color'] ?? '#8f8f99'));
            $sort = (int) ($_POST['sort'] ?? 0);
            // 勾选的组；一个都没勾 = 不限制
            $viewGroups = isset($_POST['view_groups']) && is_array($_POST['view_groups'])
                ? implode(',', array_map('intval', $_POST['view_groups']))
                : '';
            $postGroups = isset($_POST['post_groups']) && is_array($_POST['post_groups'])
                ? implode(',', array_map('intval', $_POST['post_groups']))
                : '';

            if ($name === '' || mb_strlen($name) > 64) {
                $error = '板块名称不合法。';
            } elseif (mb_strlen($icon) > 16) {
                $error = '图标最多 16 个字符。';
            } elseif (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
                $error = '颜色需为 #RRGGBB 格式。';
            } elseif ($id > 0) {
                $stmt = db()->prepare(
                    'UPDATE `boards` SET name = ?, description = ?, icon = ?, color = ?, view_groups = ?, post_groups = ?, sort = ? WHERE id = ?'
                );
                $stmt->bind_param('ssssssii', $name, $desc, $icon, $color, $viewGroups, $postGroups, $sort, $id);
                $stmt->execute();
                $stmt->close();
                $_SESSION['flash'] = '板块已更新。';
                header('Location: boards.php');
                exit;
            } else {
                $stmt = db()->prepare(
                    'INSERT INTO `boards` (name, description, icon, color, view_groups, post_groups, sort) VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->bind_param('ssssssi', $name, $desc, $icon, $color, $viewGroups, $postGroups, $sort);
                $stmt->execute();
                $stmt->close();
                $_SESSION['flash'] = '板块已创建。';
                header('Location: boards.php');
                exit;
            }
        }

        if ($action === 'delete' && $id > 0) {
            $inUse = (int) db()->query('SELECT COUNT(*) c FROM `blog_posts` WHERE board_id = ' . $id)->fetch_assoc()['c'];
            if ($inUse > 0) {
                $error = '该板块下还有 ' . $inUse . ' 篇文章，请先转移文章再删除。';
            } else {
                $stmt = db()->prepare('DELETE FROM `boards` WHERE id = ?');
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $stmt->close();
                $_SESSION['flash'] = '板块已删除。';
                header('Location: boards.php');
                exit;
            }
        }
    }
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$boards = boards_list();

$editId = (int) ($_GET['edit'] ?? 0);
$edit = null;
foreach ($boards as $b) {
    if ((int) $b['id'] === $editId) {
        $edit = $b;
    }
}

include __DIR__ . '/_head.php';
?>

<div class="admin-head">
  <h1>板块管理</h1>
  <span class="mono">不勾选任何用户组 = 不限制（所有人可见/可发）</span>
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
        <th>板块</th>
        <th>可见权限</th>
        <th>发布权限</th>
        <th>文章</th>
        <th>操作</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($boards as $b): ?>
        <tr>
          <td class="mono"><?= (int) $b['id'] ?></td>
          <td class="cell-title"><?= board_tag($b) ?></td>
          <td class="mono">
            <?php
              $vl = trim((string) $b['view_groups']);
              if ($vl === '') {
                  echo '所有人';
              } else {
                  $names = [];
                  foreach (explode(',', $vl) as $vgid) {
                      foreach ($groups as $g) {
                          if ((int) $g['gid'] === (int) $vgid) { $names[] = $g['name']; }
                      }
                  }
                  echo $names ? e(implode(', ', $names)) : e($vl);
              }
            ?>
          </td>
          <td class="mono">
            <?php
              $pl = trim((string) $b['post_groups']);
              echo $pl === '' ? '所有可发用户' : '';
              if ($pl !== '') {
                  $names = [];
                  foreach (explode(',', $pl) as $pgid) {
                      foreach ($groups as $g) {
                          if ((int) $g['gid'] === (int) $pgid) { $names[] = $g['name']; }
                      }
                  }
                  echo $names ? e(implode(', ', $names)) : e($pl);
              }
            ?>
          </td>
          <td class="mono"><?= (int) $b['articles'] ?></td>
          <td>
            <div class="cell-actions">
              <a class="btn btn-sm" href="boards.php?edit=<?= (int) $b['id'] ?>">编辑</a>
              <?php if ((int) $b['articles'] === 0): ?>
                <form method="post" action="boards.php" style="display:inline" data-confirm="确定删除该板块吗？">
                  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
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
  <h2 class="card-title"><?= $edit ? '编辑板块：' . e((string) $edit['name']) : '新建板块' ?></h2>
  <form method="post" action="boards.php">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= $edit ? (int) $edit['id'] : 0 ?>">

    <div class="form-row">
      <div>
        <label for="name">板块名称</label>
        <input type="text" id="name" name="name" required maxlength="64" value="<?= $edit ? e((string) $edit['name']) : '' ?>">
      </div>
      <div>
        <label for="icon">图标（emoji，可选）</label>
        <input type="text" id="icon" name="icon" maxlength="16" value="<?= $edit ? e((string) $edit['icon']) : '' ?>" placeholder="如 📢">
      </div>
    </div>

    <label for="description">板块描述</label>
    <input type="text" id="description" name="description" maxlength="255" value="<?= $edit ? e((string) $edit['description']) : '' ?>">

    <div class="form-row">
      <div>
        <label for="color">颜色（#RRGGBB）</label>
        <input type="text" id="color" name="color" required maxlength="7" value="<?= $edit ? e((string) $edit['color']) : '#8f8f99' ?>">
      </div>
      <div>
        <label for="sort">排序（越小越靠前）</label>
        <input type="text" id="sort" name="sort" inputmode="numeric" value="<?= $edit ? (int) $edit['sort'] : 0 ?>">
      </div>
    </div>

    <label>浏览权限（勾选允许查看的用户组，不勾 = 所有人可见）</label>
    <div class="perm-grid">
      <?php foreach ($groups as $g): ?>
        <label><input type="checkbox" name="view_groups[]" value="<?= (int) $g['gid'] ?>"
          <?= $edit && gid_in_list((int) $g['gid'], (string) $edit['view_groups']) ? ' checked' : '' ?>>
          <?= e((string) $g['name']) ?></label>
      <?php endforeach; ?>
    </div>

    <label style="margin-top:18px">发布权限（勾选允许在该板块发文章的用户组，不勾 = 所有有发帖权限的用户）</label>
    <div class="perm-grid">
      <?php foreach ($groups as $g): ?>
        <label><input type="checkbox" name="post_groups[]" value="<?= (int) $g['gid'] ?>"
          <?= $edit && gid_in_list((int) $g['gid'], (string) $edit['post_groups']) ? ' checked' : '' ?>>
          <?= e((string) $g['name']) ?></label>
      <?php endforeach; ?>
    </div>

    <div class="form-actions">
      <button class="btn btn-primary" type="submit"><?= $edit ? '保存修改' : '创建板块' ?></button>
      <?php if ($edit): ?><a class="btn" href="boards.php">取消编辑</a><?php endif; ?>
    </div>
  </form>
</section>

<?php include __DIR__ . '/_foot.php'; ?>
