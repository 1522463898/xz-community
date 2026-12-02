<?php
declare(strict_types=1);

defined('BLOG_BOOT') || exit('No direct access');

/** HTML 转义 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** CSRF */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf_token'];
}

function csrf_verify($token): bool
{
    return !empty($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}

/* ============ 用户体系 ============ */

/** 当前登录用户（含用户组与称号信息） */
function current_user(): ?array
{
    static $cached = null;
    static $loaded = false;
    if ($loaded) {
        return $cached;
    }
    $loaded = true;
    if (empty($_SESSION['uid'])) {
        return null;
    }
    $cached = user_by_id((int) $_SESSION['uid']);
    return $cached;
}

/** 按 ID 取用户（关联用户组、称号） */
function user_by_id(int $id): ?array
{
    if ($id <= 0) {
        return null;
    }
    $stmt = db()->prepare(
        'SELECT u.*, g.name AS group_name, g.color AS group_color, g.is_admin AS group_is_admin,
                g.allow_post, g.allow_comment, g.allow_upload, g.allow_chat, g.allow_group,
                t.name AS title_name, t.color AS title_color
         FROM `users` u
         LEFT JOIN `user_groups` g ON g.gid = u.gid
         LEFT JOIN `titles` t ON t.id = u.title_id
         WHERE u.id = ? LIMIT 1'
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $user ?: null;
}

/** 批量取用户，返回 [id => user] */
function users_by_ids(array $ids): array
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    if (!$ids) {
        return [];
    }
    $in = implode(',', $ids);
    $rows = db()->query(
        'SELECT u.*, g.name AS group_name, g.color AS group_color, g.is_admin AS group_is_admin,
                t.name AS title_name, t.color AS title_color
         FROM `users` u
         LEFT JOIN `user_groups` g ON g.gid = u.gid
         LEFT JOIN `titles` t ON t.id = u.title_id
         WHERE u.id IN (' . $in . ')'
    )->fetch_all(MYSQLI_ASSOC);
    $map = [];
    foreach ($rows as $r) {
        $map[(int) $r['id']] = $r;
    }
    return $map;
}

/** 要求登录，未登录跳转登录页 */
function require_login(): array
{
    $user = current_user();
    if (!$user) {
        $uri = ltrim((string) ($_SERVER['REQUEST_URI'] ?? 'index.php'), '/');
        header('Location: login.php?next=' . urlencode($uri));
        exit;
    }
    return $user;
}

/** 是否管理员 */
function is_admin(?array $user = null): bool
{
    $user ??= current_user();
    return $user && (int) $user['group_is_admin'] === 1;
}

/** 要求管理员，未登录或非管理员跳转 */
function require_admin(): array
{
    $user = current_user();
    if (!$user) {
        header('Location: login.php');
        exit;
    }
    if ((int) $user['group_is_admin'] !== 1) {
        http_response_code(403);
        exit('<div style="font:15px/1.9 sans-serif;padding:32px;max-width:520px;margin:60px auto;'
            . 'border:1px solid #ddd;border-radius:10px;color:#333">无权访问后台。<a href="../index.php">返回首页</a></div>');
    }
    return $user;
}

/** 是否仍在使用初始默认密码（提醒修改） */
function using_default_password(int $userId): bool
{
    $stmt = db()->prepare('SELECT password FROM `users` WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ? password_verify(DEFAULT_ADMIN_PASS, $row['password']) : false;
}

/** 是否被封禁 */
function is_banned(?array $user = null): bool
{
    $user ??= current_user();
    return $user && (int) $user['gid'] === GID_BANNED;
}

/** 积分换算等级 */
function user_level(int $credits): int
{
    return 1 + intdiv(max(0, $credits), LEVEL_STEP);
}

/** 用户组标签 HTML */
function group_tag(array $user): string
{
    $name = (string) ($user['group_name'] ?? '会员组');
    $color = (string) ($user['group_color'] ?? '#8f8f99');
    return '<span class="badge badge-group" style="color:' . e($color) . ';border-color:' . e($color) . '66">' . e($name) . '</span>';
}

/** 称号标签 HTML */
function title_badge(array $user): string
{
    if (empty($user['title_name'])) {
        return '';
    }
    $color = (string) $user['title_color'];
    return '<span class="badge badge-title" style="color:' . e($color) . ';border-color:' . e($color) . '66;background:' . e($color) . '14">'
        . e((string) $user['title_name']) . '</span>';
}

/** 等级标签 HTML */
function level_badge(int $credits): string
{
    return '<span class="badge badge-level">Lv.' . user_level($credits) . '</span>';
}

/** 官方认证徽章（Xiuno 式蓝 V，带认证名称） */
function verified_badge(array $user): string
{
    if (empty($user['verified'])) {
        return '';
    }
    $name = !empty($user['verify_name']) ? (string) $user['verify_name'] : '官方认证';
    $bio = !empty($user['verify_bio']) ? ' — ' . (string) $user['verify_bio'] : '';
    return '<i class="fa-solid fa-circle-check xz-verified" title="' . e($name . $bio) . '"></i>';
}

/** 头像 HTML：上传了用上传的，否则用用户名首字圆形块 */
function avatar_html(array $user, string $extraClass = ''): string
{
    $name = (string) $user['username'];
    $alt = e($name);
    if (!empty($user['avatar'])) {
        return '<img class="avatar ' . e($extraClass) . '" src="' . e((string) $user['avatar']) . '" alt="' . $alt . '">';
    }
    $h = (ord($name[0] ?? 'X') * 7) % 360;
    $initial = mb_strtoupper(mb_substr($name, 0, 1));
    return '<span class="avatar avatar-text ' . e($extraClass) . '" style="background:hsl(' . $h . ',32%,26%);color:hsl(' . $h . ',45%,72%)" aria-hidden="true">'
        . e($initial) . '</span>';
}

/** 友好时间 */
function friend_time(string $datetime): string
{
    $ts = strtotime($datetime);
    if (!$ts) {
        return $datetime;
    }
    $today = strtotime(date('Y-m-d'));
    if ($ts >= $today) {
        return date('H:i', $ts);
    }
    if ($ts >= $today - 86400) {
        return '昨天 ' . date('H:i', $ts);
    }
    if (date('Y') === date('Y', $ts)) {
        return date('m-d H:i', $ts);
    }
    return date('Y-m-d', $ts);
}

/** 加积分并同步用户组（Xiuno 模型：按积分区间自动升降组） */
function add_credits(int $userId, int $n, string $reason = ''): void
{
    if ($userId <= 0 || $n === 0) {
        return;
    }
    $conn = db();
    $stmt = $conn->prepare('UPDATE `users` SET credits = credits + ? WHERE id = ?');
    $stmt->bind_param('ii', $n, $userId);
    $stmt->execute();
    $stmt->close();
    // 积分日志
    $balance = (int) $conn->query('SELECT credits AS c FROM `users` WHERE id = ' . $userId)->fetch_assoc()['c'];
    $log = $conn->prepare('INSERT INTO `credits_log` (user_id, amount, balance, reason) VALUES (?, ?, ?, ?)');
    $log->bind_param('iiis', $userId, $n, $balance, $reason);
    $log->execute();
    $log->close();
    adjust_group($userId);
}

/* ============ 通知 ============ */

/** 发送站内通知 */
function notify(int $userId, string $title, string $content = '', string $type = 'system'): void
{
    if ($userId <= 0) {
        return;
    }
    $stmt = db()->prepare('INSERT INTO `notifications` (user_id, type, title, content) VALUES (?, ?, ?, ?)');
    $stmt->bind_param('isss', $userId, $type, $title, $content);
    $stmt->execute();
    $stmt->close();
}

/** 未读通知数 */
function unread_notify_count(int $userId): int
{
    if ($userId <= 0) {
        return 0;
    }
    return (int) db()->query('SELECT COUNT(*) c FROM `notifications` WHERE user_id = ' . $userId . ' AND is_read = 0')->fetch_assoc()['c'];
}

/* ============ 任务 ============ */

/** 累计任务进度（按动作累加，自动按天/一次性区分） */
function task_progress_inc(int $userId, string $action): void
{
    if ($userId <= 0 || $action === '') {
        return;
    }
    $conn = db();
    $tasks = $conn->query('SELECT id, type, target FROM `tasks` WHERE action = \'' . $conn->real_escape_string($action) . '\'')->fetch_all(MYSQLI_ASSOC);
    foreach ($tasks as $t) {
        // 已领取的一次性任务不再累计
        $day = $t['type'] === 'daily' ? date('Y-m-d') : '';
        $chk = $conn->prepare('SELECT id, progress, claimed FROM `task_progress` WHERE user_id = ? AND task_id = ? AND day = ? LIMIT 1');
        $chk->bind_param('iis', $userId, $t['id'], $day);
        $chk->execute();
        $row = $chk->get_result()->fetch_assoc();
        $chk->close();
        if ($row && (int) $row['claimed'] === 1) {
            continue;
        }
        $newProgress = $row ? (int) $row['progress'] + 1 : 1;
        if ($newProgress > (int) $t['target']) {
            $newProgress = (int) $t['target'];
        }
        $ins = $conn->prepare(
            'INSERT INTO `task_progress` (user_id, task_id, progress, day) VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE progress = VALUES(progress)'
        );
        $ins->bind_param('iiis', $userId, $t['id'], $newProgress, $day);
        $ins->execute();
        $ins->close();
    }
}

/** 任务列表（带当前用户进度） */
function tasks_with_progress(int $userId): array
{
    $tasks = db()->query('SELECT * FROM `tasks` ORDER BY sort ASC, id ASC')->fetch_all(MYSQLI_ASSOC);
    if ($userId <= 0) {
        foreach ($tasks as &$t) {
            $t['progress'] = 0;
            $t['claimed'] = 0;
        }
        return $tasks;
    }
    $stmt = db()->prepare('SELECT task_id, progress, claimed, day FROM `task_progress` WHERE user_id = ?');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    $map = [];
    foreach ($rows as $r) {
        $map[(int) $r['task_id'] . '|' . (string) $r['day']] = $r;
    }
    $today = date('Y-m-d');
    foreach ($tasks as &$t) {
        $key = (int) $t['id'] . '|' . ($t['type'] === 'daily' ? $today : '');
        $p = $map[$key] ?? null;
        $t['progress'] = $p ? (int) $p['progress'] : 0;
        $t['claimed'] = $p ? (int) $p['claimed'] : 0;
    }
    return $tasks;
}

/** 领取任务奖励，返回提示信息 */
function task_claim(int $userId, int $taskId): string
{
    $task = db()->query('SELECT * FROM `tasks` WHERE id = ' . $taskId . ' LIMIT 1')->fetch_assoc();
    if (!$task) {
        return '任务不存在';
    }
    $day = $task['type'] === 'daily' ? date('Y-m-d') : '';
    $stmt = db()->prepare('SELECT id, progress, claimed FROM `task_progress` WHERE user_id = ? AND task_id = ? AND day = ? LIMIT 1');
    $stmt->bind_param('iis', $userId, $taskId, $day);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$row) {
        return '任务未完成';
    }
    if ((int) $row['claimed'] === 1) {
        return '奖励已领取';
    }
    if ((int) $row['progress'] < (int) $task['target']) {
        return '任务未完成';
    }
    $up = db()->prepare('UPDATE `task_progress` SET claimed = 1 WHERE id = ?');
    $up->bind_param('i', $row['id']);
    $up->execute();
    $up->close();
    add_credits($userId, (int) $task['credits'], '完成任务：' . $task['name']);
    notify($userId, '任务奖励已发放', '完成「' . $task['name'] . '」，获得 ' . (int) $task['credits'] . ' 积分。');
    return 'ok';
}

/** 按积分区间调整用户组（管理员组/禁止组不参与自动调整） */
function adjust_group(int $userId): void
{
    $user = user_by_id($userId);
    if (!$user || (int) $user['group_is_admin'] === 1 || (int) $user['gid'] === GID_BANNED) {
        return;
    }
    $credits = (int) $user['credits'];
    $row = db()->query(
        'SELECT gid FROM `user_groups`
         WHERE is_admin = 0 AND gid <> ' . GID_BANNED . ' AND creditsfrom <= ' . $credits . ' AND creditsto >= ' . $credits . '
         ORDER BY creditsfrom DESC LIMIT 1'
    )->fetch_assoc();
    if ($row && (int) $row['gid'] !== (int) $user['gid']) {
        $stmt = db()->prepare('UPDATE `users` SET gid = ? WHERE id = ?');
        $gid = (int) $row['gid'];
        $stmt->bind_param('ii', $gid, $userId);
        $stmt->execute();
        $stmt->close();
    }
}

/** 按发帖数同步自动称号（手动授予的称号优先，不覆盖） */
function adjust_auto_title(int $userId): void
{
    $user = user_by_id($userId);
    if (!$user || (int) $user['title_auto'] !== 1) {
        return;
    }
    $posts = (int) $user['posts'];
    $row = db()->query(
        'SELECT id FROM `titles` WHERE grant_type = 1 AND auto_posts <= ' . $posts . ' ORDER BY auto_posts DESC LIMIT 1'
    )->fetch_assoc();
    if ($row && (int) $row['id'] !== (int) $user['title_id']) {
        $stmt = db()->prepare('UPDATE `users` SET title_id = ? WHERE id = ?');
        $titleId = (int) $row['id'];
        $stmt->bind_param('ii', $titleId, $userId);
        $stmt->execute();
        $stmt->close();
    }
}

/** 关注 / 取消关注，返回 true=已关注 */
function toggle_follow(int $followerId, int $followId): bool
{
    if ($followerId <= 0 || $followId <= 0 || $followerId === $followId) {
        return false;
    }
    $conn = db();
    $stmt = $conn->prepare('SELECT 1 FROM `follows` WHERE follower_id = ? AND follow_id = ? LIMIT 1');
    $stmt->bind_param('ii', $followerId, $followId);
    $stmt->execute();
    $exists = (bool) $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($exists) {
        $del = $conn->prepare('DELETE FROM `follows` WHERE follower_id = ? AND follow_id = ?');
        $del->bind_param('ii', $followerId, $followId);
        $del->execute();
        $del->close();
        return false;
    }
    $ins = $conn->prepare('INSERT IGNORE INTO `follows` (follower_id, follow_id) VALUES (?, ?)');
    $ins->bind_param('ii', $followerId, $followId);
    $ins->execute();
    $ins->close();
    return true;
}

function is_following(int $followerId, int $followId): bool
{
    $stmt = db()->prepare('SELECT 1 FROM `follows` WHERE follower_id = ? AND follow_id = ? LIMIT 1');
    $stmt->bind_param('ii', $followerId, $followId);
    $stmt->execute();
    $ok = (bool) $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $ok;
}

/* ============ 内容助手 ============ */

/** Markdown 链接/图片地址安全校验 */
function md_safe_url(string $url): ?string
{
    $url = trim($url);
    if (preg_match('/^\s*(javascript|vbscript|data)\s*:/i', $url)) {
        return null;
    }
    return $url;
}

/** HTML 白名单过滤（所见即所得编辑器输出） */
function sanitize_html(string $html): string
{
    $allow = '<p><br><strong><b><em><i><u><s><h1><h2><h3><h4><h5><h6><ul><ol><li><blockquote><pre><code><a><img><hr><span><div><figure><figcaption>';
    $html = strip_tags($html, $allow);
    // 移除 on* 事件属性
    $html = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? $html;
    // 移除 javascript: / data: 链接
    $html = preg_replace('/\s(href|src)\s*=\s*(["\'])\s*(javascript|vbscript|data)\s*:[^"\']*\2/i', ' $1="#"', $html) ?? $html;
    return $html;
}

/** 统一内容渲染：HTML 直接白名单输出，否则按 Markdown 渲染 */
function render_content(string $content): string
{
    $trim = trim($content);
    if (preg_match('/^</', $trim) || preg_match('/<(p|h[1-6]|ul|ol|blockquote|pre|div|img|figure)[\s>]/i', $content)) {
        return sanitize_html($content);
    }
    return md_render($content);
}

/** Markdown 子集渲染（输入整体转义，安全） */
function md_render(string $text): string
{
    $text = str_replace(["\r\n", "\r"], "\n", $text);
    $t = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

    $codeStore = [];
    $t = preg_replace_callback(
        '/```([a-zA-Z0-9_+#-]*)\n(.*?)```/s',
        static function (array $m) use (&$codeStore): string {
            $codeStore[] = '<pre><code>' . trim($m[2]) . '</code></pre>';
            return "\x00C" . (count($codeStore) - 1) . "\x00";
        },
        $t
    ) ?? $t;

    $t = preg_replace('/`([^`\n]+)`/', '<code>$1</code>', $t) ?? $t;

    for ($i = 6; $i >= 1; $i--) {
        $t = preg_replace('/^' . str_repeat('#', $i) . ' (.*)$/m', '<h' . $i . '>$1</h' . $i . '>', $t) ?? $t;
    }

    $t = preg_replace('/^&gt; ?(.*)$/m', '<blockquote>$1</blockquote>', $t) ?? $t;
    $t = preg_replace('/<\/blockquote>\s*<blockquote>/', '<br>', $t) ?? $t;

    $t = preg_replace('/^(-{3,}|\*{3,})$/m', '<hr>', $t) ?? $t;

    $t = preg_replace_callback(
        '/!\[([^\]]*)\]\(([^()\s]*(?:\([^()\s]*\)[^()\s]*)*)\)/',
        static function (array $m): string {
            $src = md_safe_url($m[2]);
            return $src === null ? '' : '<img src="' . $src . '" alt="' . $m[1] . '" loading="lazy">';
        },
        $t
    ) ?? $t;
    $t = preg_replace_callback(
        '/\[([^\]]+)\]\(([^()\s]*(?:\([^()\s]*\)[^()\s]*)*)\)/',
        static function (array $m): string {
            $href = md_safe_url($m[2]);
            return $href === null ? $m[1] : '<a href="' . $href . '" target="_blank" rel="noopener">' . $m[1] . '</a>';
        },
        $t
    ) ?? $t;

    $t = preg_replace('/\*\*([^*\n]+)\*\*/', '<strong>$1</strong>', $t) ?? $t;
    $t = preg_replace('/__([^_\n]+)__/', '<strong>$1</strong>', $t) ?? $t;
    $t = preg_replace('/\*([^*\n]+)\*/', '<em>$1</em>', $t) ?? $t;

    $t = preg_replace_callback(
        '/(?:^- (.*)\n?)+/m',
        static function (array $m): string {
            $items = '';
            foreach (explode("\n", rtrim($m[0], "\n")) as $line) {
                $items .= '<li>' . preg_replace('/^- /', '', $line) . '</li>';
            }
            return '<ul>' . $items . '</ul>';
        },
        $t
    ) ?? $t;
    $t = preg_replace_callback(
        '/(?:^\d+\. (.*)\n?)+/m',
        static function (array $m): string {
            $items = '';
            foreach (explode("\n", rtrim($m[0], "\n")) as $line) {
                $items .= '<li>' . preg_replace('/^\d+\. /', '', $line) . '</li>';
            }
            return '<ol>' . $items . '</ol>';
        },
        $t
    ) ?? $t;

    if ($codeStore) {
        $t = preg_replace_callback(
            '/\x00C(\d+)\x00/',
            static fn(array $m): string => $codeStore[(int) $m[1]],
            $t
        ) ?? $t;
    }

    $out = [];
    foreach (preg_split('/\n{2,}/', $t) ?: [] as $block) {
        $block = trim($block);
        if ($block === '') {
            continue;
        }
        if (preg_match('/^<(h[1-6]|ul|ol|pre|blockquote|hr|p|div|img)\b/', $block)) {
            $out[] = $block;
            continue;
        }
        $out[] = '<p>' . str_replace("\n", '<br>', $block) . '</p>';
    }
    return implode("\n", $out);
}

/** 摘要 */
function excerpt(string $markdown, int $limit = 110): string
{
    $plain = trim((string) preg_replace('/\s+/u', ' ', strip_tags(html_entity_decode(render_content($markdown)))));
    if (mb_strlen($plain) <= $limit) {
        return $plain;
    }
    return rtrim(mb_substr($plain, 0, $limit)) . '…';
}

/** 分页导航 */
function pagination(int $page, int $pages, string $base = '?'): string
{
    if ($pages <= 1) {
        return '';
    }
    $sep = '';
    if ($base !== '' && !str_ends_with($base, '?')) {
        $sep = str_contains($base, '?') ? '&' : '?';
    }
    $html = '<nav class="pagination" aria-label="分页">';
    if ($page > 1) {
        $html .= '<a href="' . e($base . $sep . 'page=' . ($page - 1)) . '" rel="prev">上一页</a>';
    }
    for ($i = 1; $i <= $pages; $i++) {
        $html .= $i === $page
            ? '<span class="current">' . $i . '</span>'
            : '<a href="' . e($base . $sep . 'page=' . $i) . '">' . $i . '</a>';
    }
    if ($page < $pages) {
        $html .= '<a href="' . e($base . $sep . 'page=' . ($page + 1)) . '" rel="next">下一页</a>';
    }
    return $html . '</nav>';
}

/** 读取单篇博客文章；$countView 为 true 时阅读数 +1 */
function get_post(int $id, bool $countView = false): ?array
{
    $conn = db();
    $stmt = $conn->prepare('SELECT * FROM `blog_posts` WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $post = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$post) {
        return null;
    }
    if ($countView) {
        $up = $conn->prepare('UPDATE `blog_posts` SET views = views + 1 WHERE id = ?');
        $up->bind_param('i', $id);
        $up->execute();
        $up->close();
        $post['views'] = (int) $post['views'] + 1;
    }
    return $post;
}

/** 取动态（含作者、组、称号、点赞/评论数、当前用户是否点赞） */
function feed_query(int $viewerId, string $tab, int $limit, int $offset): array
{
    $where = '1=1';
    if ($tab === 'following' && $viewerId > 0) {
        $where = 'p.user_id IN (SELECT follow_id FROM `follows` WHERE follower_id = ' . $viewerId . ')';
    }
    $viewer = $viewerId > 0 ? $viewerId : 0;
    $sql =
        'SELECT p.*, u.username, u.avatar, u.credits, u.verified, u.verify_name, u.verify_bio,
                g.name AS group_name, g.color AS group_color,
                t.name AS title_name, t.color AS title_color,
                (SELECT COUNT(*) FROM `post_likes` l WHERE l.post_id = p.id) AS like_count,
                (SELECT COUNT(*) FROM `comments` c WHERE c.post_id = p.id) AS comment_count,
                (SELECT COUNT(*) FROM `post_likes` l2 WHERE l2.post_id = p.id AND l2.user_id = ' . $viewer . ') AS liked
         FROM `community_posts` p
         JOIN `users` u ON u.id = p.user_id
         LEFT JOIN `user_groups` g ON g.gid = u.gid
         LEFT JOIN `titles` t ON t.id = u.title_id
         WHERE ' . $where . '
         ORDER BY p.id DESC LIMIT ' . $limit . ' OFFSET ' . $offset;
    return db()->query($sql)->fetch_all(MYSQLI_ASSOC);
}

/** 动态的评论列表（含作者信息） */
function post_comments(int $postId): array
{
    $stmt = db()->prepare(
        'SELECT c.*, u.username, u.avatar, u.verified, u.verify_name, u.verify_bio,
                g.name AS group_name, g.color AS group_color,
                t.name AS title_name, t.color AS title_color
         FROM `comments` c
         JOIN `users` u ON u.id = c.user_id
         LEFT JOIN `user_groups` g ON g.gid = u.gid
         LEFT JOIN `titles` t ON t.id = u.title_id
         WHERE c.post_id = ? ORDER BY c.id ASC'
    );
    $stmt->bind_param('i', $postId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

/** 取单条动态（含作者，供评论/删除校验） */
function get_feed_post(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT p.*, u.username FROM `community_posts` p JOIN `users` u ON u.id = p.user_id WHERE p.id = ? LIMIT 1'
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

/** 保存上传图片，返回相对路径或 null */
function save_upload_image(array $file, int $maxBytes): ?string
{
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > $maxBytes || !is_uploaded_file($file['tmp_name'])) {
        return null;
    }
    $info = @getimagesize($file['tmp_name']);
    if (!$info) {
        return null;
    }
    $ext = match ($info['mime']) {
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        default => null,
    };
    if ($ext === null) {
        return null;
    }
    $dir = __DIR__ . '/../assets/uploads';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $name = bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return null;
    }
    return 'assets/uploads/' . $name;
}

/** 用户名合法性：2-20 位，中英文数字下划线 */
function valid_username(string $name): bool
{
    return (bool) preg_match('/^[\x{4e00}-\x{9fa5}A-Za-z0-9_]{2,20}$/u', $name);
}

/** 仅允许 QQ 邮箱注册 */
function valid_register_email(string $email): bool
{
    return (bool) preg_match('/^[1-9]\d{4,11}@qq\.com$/i', $email);
}

/* ============ 板块（子比式权限） ============ */

/** 全部板块（带文章数），按 sort 排序 */
function boards_list(): array
{
    return db()->query(
        'SELECT b.*, (SELECT COUNT(*) FROM `blog_posts` p WHERE p.board_id = b.id AND p.status = 1) AS articles
         FROM `boards` b ORDER BY b.sort ASC, b.id ASC'
    )->fetch_all(MYSQLI_ASSOC);
}

/** 单个板块 */
function board_by_id(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM `boards` WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

/** 组串（"1,101"）里是否包含某 gid */
function gid_in_list(int $gid, string $list): bool
{
    $list = trim($list);
    if ($list === '') {
        return false;
    }
    return in_array($gid, array_map('intval', explode(',', $list)), true);
}

/** 板块是否对用户可见（view_groups 空=所有人；管理员始终可见） */
function board_visible(array $board, ?array $user): bool
{
    $list = trim((string) $board['view_groups']);
    if ($list === '') {
        return true;
    }
    if (!$user) {
        return false;
    }
    if ((int) $user['group_is_admin'] === 1) {
        return true;
    }
    return gid_in_list((int) $user['gid'], $list);
}

/** 用户是否可在板块发文章（post_groups 空=所有有发帖权限的用户；管理员始终可发） */
function board_postable(array $board, ?array $user): bool
{
    if (!$user) {
        return false;
    }
    if ((int) $user['group_is_admin'] === 1) {
        return true;
    }
    if ((int) $user['allow_post'] !== 1) {
        return false;
    }
    $list = trim((string) $board['post_groups']);
    if ($list === '') {
        return true;
    }
    return gid_in_list((int) $user['gid'], $list);
}

/** 当前用户可见的板块 ID 列表（用于 SQL 过滤），返回 [ids数组, IN串] */
function visible_board_ids(?array $user): array
{
    $ids = [];
    foreach (boards_list() as $b) {
        if (board_visible($b, $user)) {
            $ids[] = (int) $b['id'];
        }
    }
    return [$ids, $ids ? implode(',', $ids) : '0'];
}

/** 板块标签 HTML */
function board_tag(array $board): string
{
    $icon = trim((string) ($board['icon'] ?? ''));
    $color = (string) ($board['color'] ?? '#8f8f99');
    return '<span class="badge badge-board" style="color:' . e($color) . ';border-color:' . e($color) . '66">'
        . ($icon !== '' ? e($icon) . ' ' : '') . e((string) $board['name']) . '</span>';
}

/* ============ 聊天 ============ */

/** 私聊消息（$afterId 之后的新消息） */
function dm_messages(int $meId, int $otherId, int $afterId): array
{
    $sql =
        'SELECT m.*, u.username, u.avatar FROM `messages` m
         JOIN `users` u ON u.id = m.from_id
         WHERE ((m.from_id = ' . $meId . ' AND m.to_id = ' . $otherId . ')
             OR (m.from_id = ' . $otherId . ' AND m.to_id = ' . $meId . '))
           AND m.id > ' . $afterId . '
         ORDER BY m.id ASC';
    return db()->query($sql)->fetch_all(MYSQLI_ASSOC);
}

/** 私聊会话列表（最近一条 + 未读数） */
function dm_conversations(int $meId): array
{
    $sql =
        'SELECT u.id, u.username, u.avatar, u.credits,
                g.name AS group_name, g.color AS group_color,
                t.name AS title_name, t.color AS title_color,
                (SELECT content FROM `messages` mm
                  WHERE (mm.from_id = u.id AND mm.to_id = ' . $meId . ')
                     OR (mm.from_id = ' . $meId . ' AND mm.to_id = u.id)
                  ORDER BY mm.id DESC LIMIT 1) AS last_content,
                (SELECT created_at FROM `messages` mm
                  WHERE (mm.from_id = u.id AND mm.to_id = ' . $meId . ')
                     OR (mm.from_id = ' . $meId . ' AND mm.to_id = u.id)
                  ORDER BY mm.id DESC LIMIT 1) AS last_time,
                (SELECT COUNT(*) FROM `messages` mu
                  WHERE mu.from_id = u.id AND mu.to_id = ' . $meId . ' AND mu.is_read = 0) AS unread
         FROM (
            SELECT DISTINCT IF(from_id = ' . $meId . ', to_id, from_id) AS id
            FROM `messages` WHERE from_id = ' . $meId . ' OR to_id = ' . $meId . '
         ) partners
         JOIN `users` u ON u.id = partners.id
         LEFT JOIN `user_groups` g ON g.gid = u.gid
         LEFT JOIN `titles` t ON t.id = u.title_id
         ORDER BY last_time DESC';
    return db()->query($sql)->fetch_all(MYSQLI_ASSOC);
}

/** 群聊消息（$afterId 之后） */
function group_messages(int $groupId, int $afterId): array
{
    $sql =
        'SELECT m.*, u.username, u.avatar FROM `chat_group_messages` m
         JOIN `users` u ON u.id = m.user_id
         WHERE m.group_id = ' . $groupId . ' AND m.id > ' . $afterId . '
         ORDER BY m.id ASC';
    return db()->query($sql)->fetch_all(MYSQLI_ASSOC);
}

/** 是否群成员 */
function is_group_member(int $groupId, int $userId): bool
{
    $stmt = db()->prepare('SELECT 1 FROM `chat_group_members` WHERE group_id = ? AND user_id = ? LIMIT 1');
    $stmt->bind_param('ii', $groupId, $userId);
    $stmt->execute();
    $ok = (bool) $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $ok;
}

/** 收藏 / 取消收藏，返回 true=已收藏 */
function toggle_favorite(int $userId, int $postId): bool
{
    if ($userId <= 0 || $postId <= 0) {
        return false;
    }
    $conn = db();
    $stmt = $conn->prepare('SELECT 1 FROM `favorites` WHERE user_id = ? AND post_id = ? LIMIT 1');
    $stmt->bind_param('ii', $userId, $postId);
    $stmt->execute();
    $exists = (bool) $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($exists) {
        $del = $conn->prepare('DELETE FROM `favorites` WHERE user_id = ? AND post_id = ?');
        $del->bind_param('ii', $userId, $postId);
        $del->execute();
        $del->close();
        return false;
    }
    $ins = $conn->prepare('INSERT IGNORE INTO `favorites` (user_id, post_id) VALUES (?, ?)');
    $ins->bind_param('ii', $userId, $postId);
    $ins->execute();
    $ins->close();
    return true;
}

/** 是否已收藏 */
function is_favorited(int $userId, int $postId): bool
{
    $stmt = db()->prepare('SELECT 1 FROM `favorites` WHERE user_id = ? AND post_id = ? LIMIT 1');
    $stmt->bind_param('ii', $userId, $postId);
    $stmt->execute();
    $ok = (bool) $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $ok;
}

/** 消息 JSON 行（供轮询接口） */
function chat_message_json(array $m, int $meId): array
{
    return [
        'id' => (int) $m['id'],
        'content' => (string) $m['content'],
        'author' => (string) $m['username'],
        'time' => friend_time((string) $m['created_at']),
        'mine' => (int) $m['from_id' === array_key_exists('from_id', $m) ? 'from_id' : 'user_id'] === $meId ? 1 : 0,
    ];
}

/* ============ 站点运行时间 ============ */

/** 本站已运行秒数 */
function site_uptime_seconds(): int
{
    $start = strtotime(SITE_START_AT);
    return $start ? max(0, time() - $start) : 0;
}

/** 秒数格式化为「X 天 X 时 X 分 X 秒」 */
function format_uptime(int $seconds): string
{
    $d = intdiv($seconds, 86400);
    $h = intdiv($seconds % 86400, 3600);
    $m = intdiv($seconds % 3600, 60);
    $s = $seconds % 60;
    return $d . ' 天 ' . $h . ' 时 ' . $m . ' 分 ' . $s . ' 秒';
}
