<?php
declare(strict_types=1);
require __DIR__ . '/../inc/config.php';
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/functions.php';

$adminUser = require_admin();
$adminTitle = '文章管理';

// 处理操作：删除 / 切换发布状态
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        http_response_code(400);
        exit('非法请求');
    }
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    if ($id > 0 && $action === 'delete') {
        $stmt = db()->prepare('DELETE FROM `blog_posts` WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        $_SESSION['flash'] = '文章已删除。';
    } elseif ($id > 0 && $action === 'toggle') {
        $stmt = db()->prepare('UPDATE `blog_posts` SET status = 1 - status WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        $_SESSION['flash'] = '发布状态已更新。';
    } elseif ($action === 'clear_feeds') {
        // 清理废弃的旧动态数据（动态功能已合并到文章）
        $conn = db();
        $conn->query('DELETE FROM `community_posts`');
        $_SESSION['flash'] = '旧动态数据已清理。';
    }
    header('Location: index.php');
    exit;
}

$oldFeeds = (int) db()->query('SELECT COUNT(*) AS c FROM `community_posts`')->fetch_assoc()['c'];

$posts = db()->query(
    'SELECT id, title, status, views, created_at FROM `blog_posts` ORDER BY created_at DESC, id DESC'
)->fetch_all(MYSQLI_ASSOC);

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

include __DIR__ . '/_head.php';
?>

<div class="admin-head">
  <h1>文章管理</h1>
  <div class="actions">
    <?php if ($oldFeeds > 0): ?>
      <form method="post" action="index.php" style="display:inline" data-confirm="确定清理 <?= $oldFeeds ?> 条旧动态数据吗？动态功能已合并到文章，这些数据前台不再显示，清理后不可恢复。">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="clear_feeds">
        <button class="btn btn-danger" type="submit">清理旧动态（<?= $oldFeeds ?>）</button>
      </form>
    <?php endif; ?>
    <a class="btn btn-primary" href="edit.php">写文章</a>
  </div>
</div>

<?php if ($flash !== null): ?>
  <p class="flash"><?= e((string) $flash) ?></p>
<?php endif; ?>

<?php if (using_default_password((int) $adminUser['id'])): ?>
  <p class="notice">当前仍在使用初始密码，请尽快 <a href="password.php">修改密码</a>。</p>
<?php endif; ?>

<?php if (!$posts): ?>
  <p class="empty">还没有文章，点击右上角「写文章」开始吧。</p>
<?php else: ?>
  <div class="table-scroll">
    <table class="table">
      <thead>
        <tr>
          <th>标题</th>
          <th>状态</th>
          <th>阅读</th>
          <th>发布时间</th>
          <th>操作</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($posts as $post): ?>
          <tr>
            <td class="cell-title"><a href="edit.php?id=<?= (int) $post['id'] ?>"><?= e((string) $post['title']) ?></a></td>
            <td>
              <?php if ((int) $post['status'] === 1): ?>
                <span class="tag tag-on">已发布</span>
              <?php else: ?>
                <span class="tag tag-off">草稿</span>
              <?php endif; ?>
            </td>
            <td class="mono"><?= (int) $post['views'] ?></td>
            <td class="mono"><?= e(date('Y-m-d H:i', strtotime((string) $post['created_at']))) ?></td>
            <td>
              <div class="cell-actions">
                <form method="post" action="index.php" style="display:inline">
                  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="id" value="<?= (int) $post['id'] ?>">
                  <input type="hidden" name="action" value="toggle">
                  <button class="btn btn-sm" type="submit"><?= (int) $post['status'] === 1 ? '转为草稿' : '发布' ?></button>
                </form>
                <form method="post" action="index.php" style="display:inline" data-confirm="确定删除这篇文章吗？删除后不可恢复。">
                  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="id" value="<?= (int) $post['id'] ?>">
                  <input type="hidden" name="action" value="delete">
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

<?php include __DIR__ . '/_foot.php'; ?>
