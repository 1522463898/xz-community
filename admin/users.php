<?php
declare(strict_types=1);
require __DIR__ . '/../inc/config.php';
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/smtp.php';
require __DIR__ . '/../inc/functions.php';

$adminUser = require_admin();
$adminTitle = '用户管理';

$groups = db()->query('SELECT gid, name FROM `user_groups` ORDER BY gid')->fetch_all(MYSQLI_ASSOC);
$titles = db()->query('SELECT id, name FROM `titles` ORDER BY id')->fetch_all(MYSQLI_ASSOC);

// 操作：改组 / 授称号 / 调积分 / 封禁解禁
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        exit('非法请求');
    }
    $action = (string) ($_POST['action'] ?? '');

    // 认证审核不需要 user_id 参数（从申请记录取），先于通用校验处理
    if ($action === 'verify_approve' || $action === 'verify_reject') {
        $reqId = (int) ($_POST['request_id'] ?? 0);
        $req = db()->query('SELECT * FROM `verify_requests` WHERE id = ' . $reqId . ' AND status = 0 LIMIT 1')->fetch_assoc();
        if ($req) {
            if ($action === 'verify_approve') {
                $up = db()->prepare('UPDATE `users` SET verified = 1, verify_name = ?, verify_bio = ? WHERE id = ?');
                $up->bind_param('ssi', $req['apply_name'], $req['apply_bio'], $req['user_id']);
                $up->execute();
                $up->close();
                $st = db()->prepare('UPDATE `verify_requests` SET status = 1 WHERE id = ?');
                $st->bind_param('i', $reqId);
                $st->execute();
                $st->close();
                notify((int) $req['user_id'], '认证已通过', '你的官方认证申请已通过，现已获得蓝 V 标识（' . $req['apply_name'] . '）。');
                $_SESSION['flash'] = '已通过认证申请。';
            } else {
                $st = db()->prepare('UPDATE `verify_requests` SET status = 2 WHERE id = ?');
                $st->bind_param('i', $reqId);
                $st->execute();
                $st->close();
                notify((int) $req['user_id'], '认证未通过', '你的官方认证申请未通过，可修改资料后重新提交。');
                $_SESSION['flash'] = '已拒绝认证申请。';
            }
        }
        header('Location: users.php');
        exit;
    }

    $uid = (int) ($_POST['user_id'] ?? 0);
    $target = $uid > 0 ? user_by_id($uid) : null;
    if (!$target) {
        $_SESSION['flash'] = '用户不存在。';
        header('Location: users.php');
        exit;
    }
    // 不允许操作自己，防止误封/误改组导致失去管理员
    if ($uid === (int) $adminUser['id'] && $action !== 'credits') {
        $_SESSION['flash'] = '不能对自己执行该操作。';
        header('Location: users.php');
        exit;
    }

    if ($action === 'group') {
        $gid = (int) ($_POST['gid'] ?? 0);
        $stmt = db()->prepare('UPDATE `users` SET gid = ? WHERE id = ?');
        $stmt->bind_param('ii', $gid, $uid);
        $stmt->execute();
        $stmt->close();
        $_SESSION['flash'] = '用户组已调整。';
    } elseif ($action === 'title') {
        $titleId = (int) ($_POST['title_id'] ?? 0);
        $auto = ((int) ($_POST['title_auto'] ?? 0)) === 1 ? 1 : 0;
        $stmt = db()->prepare('UPDATE `users` SET title_id = ?, title_auto = ? WHERE id = ?');
        $stmt->bind_param('iii', $titleId, $auto, $uid);
        $stmt->execute();
        $stmt->close();
        $_SESSION['flash'] = '称号已授予。';
    } elseif ($action === 'credits') {
        $n = (int) ($_POST['credits'] ?? 0);
        if ($n !== 0) {
            add_credits($uid, $n);
            $_SESSION['flash'] = '积分已调整（' . ($n > 0 ? '+' : '') . $n . '）。';
        }
    } elseif ($action === 'ban' || $action === 'unban') {
        $gid = $action === 'ban' ? GID_BANNED : 101;
        $stmt = db()->prepare('UPDATE `users` SET gid = ? WHERE id = ?');
        $stmt->bind_param('ii', $gid, $uid);
        $stmt->execute();
        $stmt->close();
        $_SESSION['flash'] = $action === 'ban' ? '用户已封禁（移入禁止用户组）。' : '用户已解禁。';
    } elseif ($action === 'verify' || $action === 'unverify') {
        $v = $action === 'verify' ? 1 : 0;
        $stmt = db()->prepare('UPDATE `users` SET verified = ?, verify_name = ?, verify_bio = ? WHERE id = ?');
        $empty = '';
        $stmt->bind_param('issi', $v, $empty, $empty, $uid);
        $stmt->execute();
        $stmt->close();
        $_SESSION['flash'] = $action === 'verify' ? '已授予官方认证。' : '已取消官方认证。';
    }
    header('Location: users.php');
    exit;
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$pendingReqs = db()->query(
    'SELECT r.*, u.username FROM `verify_requests` r JOIN `users` u ON u.id = r.user_id WHERE r.status = 0 ORDER BY r.id ASC'
)->fetch_all(MYSQLI_ASSOC);

$users = db()->query(
    'SELECT u.*, g.name AS group_name, g.color AS group_color, g.is_admin AS group_is_admin,
            t.name AS title_name, t.color AS title_color
     FROM `users` u
     LEFT JOIN `user_groups` g ON g.gid = u.gid
     LEFT JOIN `titles` t ON t.id = u.title_id
     ORDER BY u.id ASC'
)->fetch_all(MYSQLI_ASSOC);

include __DIR__ . '/_head.php';
?>

<div class="admin-head">
  <h1>用户管理</h1>
  <span class="mono">共 <?= count($users) ?> 人</span>
</div>

<?php if ($flash !== null): ?>
  <p class="flash"><?= e((string) $flash) ?></p>
<?php endif; ?>

<?php if ($pendingReqs): ?>
  <section class="card" style="margin-bottom:20px">
    <h2 class="card-title"><i class="fa-solid fa-circle-check mr-1.5" style="color:#2f6ff0"></i>待审核的认证申请（<?= count($pendingReqs) ?>）</h2>
    <?php foreach ($pendingReqs as $req): ?>
      <div style="display:flex;align-items:center;gap:14px;padding:12px 0;border-bottom:1px solid var(--line-soft);flex-wrap:wrap">
        <div style="flex:1;min-width:220px">
          <b><?= e((string) $req['username']) ?></b>
          <span class="mono">申请「<?= e((string) $req['apply_name']) ?>」<?= !empty($req['apply_bio']) ? ' · ' . e((string) $req['apply_bio']) : '' ?></span>
          <div class="mono"><?= e((string) $req['created_at']) ?></div>
        </div>
        <div class="cell-actions">
          <form method="post" action="users.php" style="display:inline">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="verify_approve">
            <input type="hidden" name="request_id" value="<?= (int) $req['id'] ?>">
            <button class="btn btn-sm btn-primary" type="submit">通过</button>
          </form>
          <form method="post" action="users.php" style="display:inline">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="verify_reject">
            <input type="hidden" name="request_id" value="<?= (int) $req['id'] ?>">
            <button class="btn btn-sm btn-danger" type="submit">拒绝</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </section>
<?php endif; ?>

<div class="table-scroll">
  <table class="table">
    <thead>
      <tr>
        <th>ID</th>
        <th>用户</th>
        <th>用户组</th>
        <th>称号</th>
        <th>积分</th>
        <th>动态/评论</th>
        <th>注册时间</th>
        <th>操作</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td class="mono"><?= (int) $u['id'] ?></td>
          <td class="cell-title">
            <a href="../user.php?id=<?= (int) $u['id'] ?>"><?= e((string) $u['username']) ?></a>
            <div class="mono"><?= e((string) $u['email']) ?></div>
          </td>
          <td>
            <form method="post" action="users.php" class="inline-form">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="group">
              <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
              <select name="gid" onchange="this.form.submit()">
                <?php foreach ($groups as $g): ?>
                  <option value="<?= (int) $g['gid'] ?>"<?= (int) $u['gid'] === (int) $g['gid'] ? ' selected' : '' ?>><?= e((string) $g['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </form>
          </td>
          <td>
            <form method="post" action="users.php" class="inline-form">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="title">
              <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
              <input type="hidden" name="title_auto" value="0">
              <select name="title_id" onchange="this.form.submit()">
                <option value="0"<?= (int) $u['title_id'] === 0 ? ' selected' : '' ?>>无</option>
                <?php foreach ($titles as $t): ?>
                  <option value="<?= (int) $t['id'] ?>"<?= (int) $u['title_id'] === (int) $t['id'] ? ' selected' : '' ?>><?= e((string) $t['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </form>
          </td>
          <td>
            <form method="post" action="users.php" class="inline-form credits-form">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="credits">
              <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
              <input type="text" name="credits" value="<?= (int) $u['credits'] ?>" size="6" inputmode="numeric">
              <button class="btn btn-sm" type="submit">调整</button>
            </form>
          </td>
          <td class="mono"><?= (int) $u['posts'] ?> / <?= (int) $u['comments'] ?></td>
          <td class="mono"><?= e(date('Y-m-d', strtotime((string) $u['created_at']))) ?></td>
          <td>
            <div class="cell-actions">
              <?php if ((int) $u['verified'] === 1): ?>
                <form method="post" action="users.php" style="display:inline">
                  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="unverify">
                  <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                  <button class="btn btn-sm" type="submit" title="取消官方认证"><i class="fa-solid fa-circle-check text-[#2f6ff0]"></i> 取消认证</button>
                </form>
              <?php else: ?>
                <form method="post" action="users.php" style="display:inline">
                  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="verify">
                  <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                  <button class="btn btn-sm" type="submit" title="授予官方认证">认证</button>
                </form>
              <?php endif; ?>
              <?php if ((int) $u['gid'] === GID_BANNED): ?>
                <form method="post" action="users.php" style="display:inline">
                  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="unban">
                  <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                  <button class="btn btn-sm" type="submit">解禁</button>
                </form>
              <?php else: ?>
                <form method="post" action="users.php" style="display:inline" data-confirm="确定封禁该用户吗？">
                  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="ban">
                  <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                  <button class="btn btn-sm btn-danger" type="submit">封禁</button>
                </form>
              <?php endif; ?>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . '/_foot.php'; ?>
