<?php
declare(strict_types=1);
require __DIR__ . '/inc/config.php';

// 文章列表已合并到首页，blog.php 重定向
header('Location: index.php', true, 301);
exit;
