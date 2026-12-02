<?php
declare(strict_types=1);
require __DIR__ . '/../inc/config.php';
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/smtp.php';
require __DIR__ . '/../inc/functions.php';

// 后台登录已与全站登录合并：管理员组用户直接从前台登录入口进
if (current_user()) {
    header('Location: index.php');
    exit;
}

$error = '';
$hint = using_default_password(1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        $error = '表单已过期，请重新提交。';
    } else {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        if ($username === '' || $password === '') {
            $error = '请输入账号和密码。';
        } else {
            $stmt = db()->prepare('SELECT id, password FROM `users` WHERE username = ? OR email = ? LIMIT 1');
            $stmt->bind_param('ss', $username, $username);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$row || !password_verify($password, $row['password'])) {
                $error = '账号或密码不正确。';
                usleep(500000);
            } else {
                // 联表取用户组信息（user_by_id 已 JOIN user_groups）
                $user = user_by_id((int) $row['id']);
                if (!$user || (int) ($user['group_is_admin'] ?? 0) !== 1) {
                    $error = '该账号不是管理员。';
                } elseif ((int) $user['gid'] === GID_BANNED) {
                    $error = '账号已被封禁。';
                } else {
                    session_regenerate_id(true);
                    $_SESSION['uid'] = (int) $user['id'];
                    header('Location: index.php');
                    exit;
                }
            }
        }
    }
}

$adminTitle = '登录';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>后台登录 - <?= e(SITE_NAME) ?></title>
<link rel="icon" type="image/png" href="../assets/favicon.png">
<link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<main class="mx-auto max-w-[560px] px-4 py-20">
  <form class="form-card" method="post" action="login.php">
    <h1>后台登录</h1>
    <?php if ($error !== ''): ?>
      <p class="form-error"><?= e($error) ?></p>
    <?php elseif ($hint): ?>
      <p class="form-tip">初始账号 <b><?= e(DEFAULT_ADMIN_USER) ?></b>，初始密码见项目 README；登录后请立即修改密码。</p>
    <?php endif; ?>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <label for="username">管理员账号</label>
    <input type="text" id="username" name="username" required autofocus autocomplete="username">
    <label for="password">密码</label>
    <input type="password" id="password" name="password" required autocomplete="current-password">
    <div class="form-actions">
      <button class="btn btn-primary" type="submit">登录</button>
    </div>
    <p class="form-foot"><a href="../login.php">← 返回站点登录</a></p>
  </form>
</main>
</body>
</html>
