<?php
declare(strict_types=1);
require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/smtp.php';
require __DIR__ . '/inc/functions.php';

$me = require_login();
$pageTitle = '个人设置';
$error = '';
$ok = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        $error = '表单已过期，请重新提交。';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        $uid = (int) $me['id'];

        if ($action === 'profile') {
            $bio = trim((string) ($_POST['bio'] ?? ''));
            if (mb_strlen($bio) > 255) {
                $error = '简介太长（最多 255 字）。';
            } else {
                // 头像上传
                $avatar = (string) $me['avatar'];
                if (!empty($_FILES['avatar']['name'])) {
                    if ((int) $me['allow_upload'] !== 1) {
                        $error = '当前用户组没有上传权限。';
                    } else {
                        $saved = save_upload_image($_FILES['avatar'], MAX_AVATAR_BYTES);
                        if ($saved === null) {
                            $error = '头像图片无效（支持 jpg/png/gif/webp，不超过 1MB）。';
                        } else {
                            $avatar = $saved;
                        }
                    }
                }
                if ($error === '') {
                    $stmt = db()->prepare('UPDATE `users` SET bio = ?, avatar = ? WHERE id = ?');
                    $stmt->bind_param('ssi', $bio, $avatar, $uid);
                    $stmt->execute();
                    $stmt->close();
                    $ok = '资料已保存。';
                }
            }
        } elseif ($action === 'password') {
            $old = (string) ($_POST['old_password'] ?? '');
            $new = (string) ($_POST['new_password'] ?? '');
            $confirm = (string) ($_POST['confirm_password'] ?? '');
            if ($old === '' || $new === '' || $confirm === '') {
                $error = '请填写完整。';
            } elseif (mb_strlen($new) < 8) {
                $error = '新密码至少 8 位。';
            } elseif ($new !== $confirm) {
                $error = '两次输入的新密码不一致。';
            } else {
                $stmt = db()->prepare('SELECT password FROM `users` WHERE id = ? LIMIT 1');
                $stmt->bind_param('i', $uid);
                $stmt->execute();
                $row = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                if (!$row || !password_verify($old, $row['password'])) {
                    $error = '原密码不正确。';
                } else {
                    $hash = password_hash($new, PASSWORD_DEFAULT);
                    $up = db()->prepare('UPDATE `users` SET password = ? WHERE id = ?');
                    $up->bind_param('si', $hash, $uid);
                    $up->execute();
                    $up->close();
                    $ok = '密码已修改。';
                }
            }
        } elseif ($action === 'title') {
            $titleId = (int) ($_POST['title_id'] ?? 0);
            $stmt = db()->prepare('SELECT id, grant_type, auto_posts FROM `titles` WHERE id = ? LIMIT 1');
            $stmt->bind_param('i', $titleId);
            $stmt->execute();
            $title = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            $posts = (int) $me['posts'];
            if (!$title) {
                $error = '称号不存在。';
            } elseif ((int) $title['grant_type'] === 1 && (int) $title['auto_posts'] > $posts) {
                $error = '该称号还未达成（需发布 ' . (int) $title['auto_posts'] . ' 条动态）。';
            } else {
                $auto = (int) $title['grant_type'] === 1 ? 1 : 0;
                $up = db()->prepare('UPDATE `users` SET title_id = ?, title_auto = ? WHERE id = ?');
                $up->bind_param('iii', $titleId, $auto, $uid);
                $up->execute();
                $up->close();
                $ok = '称号已更换。';
            }
        } elseif ($action === 'verify_apply') {
            $applyName = trim((string) ($_POST['apply_name'] ?? ''));
            $applyBio = trim((string) ($_POST['apply_bio'] ?? ''));
            if ($applyName === '' || mb_strlen($applyName) > 64) {
                $error = '认证名称不能为空且不超过 64 字。';
            } elseif (mb_strlen($applyBio) > 255) {
                $error = '认证简介过长（最多 255 字）。';
            } elseif ((int) $me['verified'] === 1) {
                $error = '你已通过认证，无需重复申请。';
            } else {
                $pending = db()->prepare('SELECT 1 FROM `verify_requests` WHERE user_id = ? AND status = 0 LIMIT 1');
                $pending->bind_param('i', $uid);
                $pending->execute();
                $hasPending = (bool) $pending->get_result()->fetch_assoc();
                $pending->close();
                if ($hasPending) {
                    $error = '你已提交过申请，正在审核中。';
                } else {
                    $stmt = db()->prepare('INSERT INTO `verify_requests` (user_id, apply_name, apply_bio) VALUES (?, ?, ?)');
                    $stmt->bind_param('iss', $uid, $applyName, $applyBio);
                    $stmt->execute();
                    $stmt->close();
                    $ok = '认证申请已提交，请等待管理员审核。';
                }
            }
        }
    }
    $isModal = ($_POST['modal'] ?? '') === '1' || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
    if ($isModal) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => $error === '',
            'message' => $error === '' ? ($ok ?? '已保存。') : $error,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($error === '') {
        $_SESSION['flash'] = $ok;
        header('Location: settings.php');
        exit;
    }
}

// 可装备称号列表
$titles = db()->query('SELECT * FROM `titles` ORDER BY grant_type, auto_posts, id')->fetch_all(MYSQLI_ASSOC);

include __DIR__ . '/inc/head.php';
?>

<h1 class="page-title">个人设置</h1>

<?php if ($error !== ''): ?><p class="form-error"><?= e($error) ?></p><?php endif; ?>

<section class="card form-card">
  <h2 class="card-title">基本资料</h2>
  <form method="post" action="settings.php" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="profile">
    <div class="avatar-edit">
      <?= avatar_html($me, 'avatar-lg') ?>
      <div>
        <div class="file-upload">
          <label class="file-btn" for="avatar"><i class="fa-solid fa-image mr-1"></i>选择图片</label>
          <input type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/gif,image/webp" data-file-name="avatar-name" data-file-preview="avatar-preview">
          <span class="file-name" id="avatar-name">未选择文件</span>
          <img class="file-preview" id="avatar-preview" alt="预览">
        </div>
        <p class="form-tip" style="margin-top:6px">支持 jpg/png/gif/webp，不超过 1MB。</p>
      </div>
    </div>
    <label for="bio">个人简介</label>
    <textarea id="bio" name="bio" rows="3" maxlength="255" placeholder="介绍一下自己…"><?= e((string) $me['bio']) ?></textarea>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit">保存资料</button>
    </div>
  </form>
</section>

<section class="card form-card">
  <h2 class="card-title">我的称号</h2>
  <p class="form-tip">当前：<?= title_badge($me) ?: '无' ?> · 用户组：<?= group_tag($me) ?> · 等级：<?= level_badge((int) $me['credits']) ?></p>
  <form method="post" action="settings.php">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="title">
    <label for="title_id">选择称号</label>
    <select id="title_id" name="title_id">
      <?php foreach ($titles as $t): ?>
        <?php
          $owned = (int) $t['grant_type'] === 0 || (int) $t['auto_posts'] <= (int) $me['posts'] || (int) $t['id'] === (int) $me['title_id'];
        ?>
        <option value="<?= (int) $t['id'] ?>"<?= (int) $t['id'] === (int) $me['title_id'] ? ' selected' : '' ?><?= $owned ? '' : ' disabled' ?>>
          <?= e((string) $t['name']) ?><?= $owned ? '' : '（未达成：需 ' . (int) $t['auto_posts'] . ' 条动态）' ?>
        </option>
      <?php endforeach; ?>
    </select>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit">更换称号</button>
    </div>
  </form>
</section>

<section class="card form-card">
  <h2 class="card-title">修改密码</h2>
  <form method="post" action="settings.php">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="password">
    <label for="old_password">原密码</label>
    <input type="password" id="old_password" name="old_password" required autocomplete="current-password">
    <label for="new_password">新密码（至少 8 位）</label>
    <input type="password" id="new_password" name="new_password" required minlength="8" autocomplete="new-password">
    <label for="confirm_password">确认新密码</label>
    <input type="password" id="confirm_password" name="confirm_password" required minlength="8" autocomplete="new-password">
    <div class="form-actions">
      <button class="btn btn-primary" type="submit">修改密码</button>
    </div>
  </form>
</section>

<?php include __DIR__ . '/inc/foot.php'; ?>
