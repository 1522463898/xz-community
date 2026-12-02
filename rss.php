<?php
declare(strict_types=1);
require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/smtp.php';
require __DIR__ . '/inc/functions.php';

header('Content-Type: application/rss+xml; charset=UTF-8');

// RSS 只输出公开板块（view_groups 为空）的文章
$publicBoards = db()->query("SELECT GROUP_CONCAT(id) AS ids FROM `boards` WHERE view_groups = ''")->fetch_assoc();
$publicIn = $publicBoards && !empty($publicBoards['ids']) ? (string) $publicBoards['ids'] : '0';

$siteUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http')
    . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
$siteUrl = rtrim($siteUrl, '/');

$posts = db()->query(
    'SELECT id, title, content, created_at FROM `blog_posts`
     WHERE status = 1 AND board_id IN (' . $publicIn . ')
     ORDER BY created_at DESC, id DESC LIMIT 20'
)->fetch_all(MYSQLI_ASSOC);

echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
<channel>
<title><?= e(SITE_NAME) ?></title>
<link><?= e($siteUrl) ?>/blog.php</link>
<description><?= e(SITE_DESC) ?></description>
<language>zh-CN</language>
<atom:link href="<?= e($siteUrl) ?>/rss.php" rel="self" type="application/rss+xml"/>
<?php foreach ($posts as $p): ?>
<item>
<title><?= e((string) $p['title']) ?></title>
<link><?= e($siteUrl) ?>/post.php?id=<?= (int) $p['id'] ?></link>
<guid isPermaLink="true"><?= e($siteUrl) ?>/post.php?id=<?= (int) $p['id'] ?></guid>
<pubDate><?= e(date('r', strtotime((string) $p['created_at']))) ?></pubDate>
<description><?= e(excerpt((string) $p['content'], 200)) ?></description>
</item>
<?php endforeach; ?>
</channel>
</rss>
