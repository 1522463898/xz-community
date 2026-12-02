<?php
/** 后台页面头部（引入前需定义 $adminTitle，且已 require_admin） */ ?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($adminTitle) ?> - 后台管理 - <?= e(SITE_NAME) ?></title>
<link rel="icon" type="image/png" href="../assets/favicon.png">
<link rel="apple-touch-icon" href="../assets/apple-touch-icon.png">
<link rel="stylesheet" href="../assets/vendor/fonts/fonts.css">
<link rel="stylesheet" href="../assets/vendor/font-awesome/css/all.min.css">
<script src="../assets/vendor/tailwind.js"></script>
<link rel="stylesheet" href="../assets/style.css">
</head>
<body class="min-h-screen antialiased">

<header class="fixed top-0 inset-x-0 z-50 border-b border-black/[0.06] bg-white/70 backdrop-blur-xl">
  <div class="mx-auto max-w-[1720px] px-4 lg:px-6 h-16 flex items-center justify-between gap-4">
    <a class="flex items-center gap-3 shrink-0" href="index.php">
      <img class="w-9 h-9 logo-glow" src="../assets/logo.png" alt="<?= e(SITE_NAME) ?>">
      <span class="text-base font-bold tracking-widest">后台管理</span>
    </a>
    <nav class="flex items-center gap-1 text-[13.5px] flex-wrap justify-end">
      <?php
        $__adminNav = [
            ['index.php', 'fa-file-lines', '文章', '文章管理'],
            ['boards.php', 'fa-layer-group', '板块', '板块管理'],
            ['users.php', 'fa-users', '用户', '用户管理'],
            ['tasks.php', 'fa-list-check', '任务', '任务管理'],
            ['notify.php', 'fa-bell', '通知', '发送通知'],
            ['groups.php', 'fa-user-shield', '用户组', '用户组管理'],
            ['titles.php', 'fa-medal', '称号', '称号管理'],
            ['chat_groups.php', 'fa-comments', '群聊', '群聊管理'],
            ['links.php', 'fa-link', '友链', '友链管理'],
            ['password.php', 'fa-key', '密码', '修改密码'],
        ];
        $__curTitle = $adminTitle ?? '';
      ?>
      <?php foreach ($__adminNav as [$href, $icon, $label, $title]): ?>
        <a class="px-3 py-1.5 rounded-full whitespace-nowrap transition-all duration-300 <?= $__curTitle === $title ? 'bg-[#4f6ef7]/10 text-[#4f6ef7] font-semibold' : 'text-[#6b7280] hover:text-[#4f6ef7] hover:bg-[#4f6ef7]/5' ?>" href="<?= $href ?>">
          <i class="fa-solid <?= $icon ?> mr-1"></i><?= $label ?>
        </a>
      <?php endforeach; ?>
      <a class="px-3 py-1.5 rounded-full text-[#6b7280] hover:text-[#4f6ef7] hover:bg-[#4f6ef7]/5 transition-all duration-300 whitespace-nowrap" href="../index.php"><i class="fa-solid fa-eye mr-1"></i>站点</a>
      <a class="px-3 py-1.5 rounded-full text-[#e5484d] hover:bg-[#e5484d]/10 transition-all duration-300 whitespace-nowrap" href="logout.php"><i class="fa-solid fa-arrow-right-from-bracket mr-1"></i>退出</a>
    </nav>
  </div>
</header>
<div class="h-16"></div>
<main class="mx-auto max-w-[1720px] px-4 lg:px-6 py-6">
