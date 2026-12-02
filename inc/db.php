<?php
declare(strict_types=1);

defined('BLOG_BOOT') || exit('No direct access');

/**
 * 数据库连接：首次访问自动完成安装
 * 1) 数据库 blog 不存在则自动创建
 * 2) 全部数据表不存在则自动创建
 * 3) 种子用户组 / 称号，写入默认管理员 admin / admin123
 */
function db(): mysqli
{
    static $conn = null;
    if ($conn instanceof mysqli) {
        return $conn;
    }

    mysqli_report(MYSQLI_REPORT_OFF);
    $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, null, DB_PORT);
    if ($conn->connect_errno) {
        http_response_code(500);
        exit(
            '<div style="font:15px/1.9 sans-serif;padding:32px 36px;max-width:640px;margin:60px auto;'
            . 'border:1px solid #ddd;border-radius:10px;color:#333">'
            . '<b style="font-size:17px">数据库连接失败</b><br>'
            . '请确认 MySQL 已启动，并在 <code>inc/config.php</code> 中填写正确的数据库账号和密码。<br>'
            . '错误信息：' . htmlspecialchars($conn->connect_error, ENT_QUOTES, 'UTF-8')
            . '</div>'
        );
    }
    $conn->set_charset('utf8mb4');

    blog_auto_install($conn);

    return $conn;
}

/** 自动安装：建库 -> 建表 -> 种子数据 */
function blog_auto_install(mysqli $conn): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    // 1. 数据库
    if (!$conn->select_db(DB_NAME)) {
        $conn->query('CREATE DATABASE `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        if (!$conn->select_db(DB_NAME)) {
            http_response_code(500);
            exit(
                '<div style="font:15px/1.9 sans-serif;padding:32px 36px;max-width:680px;margin:60px auto;'
                . 'border:1px solid #ddd;border-radius:10px;color:#333">'
                . '<b style="font-size:17px">数据库 blog 不存在，且自动创建失败</b><br>'
                . '请先在 MySQL 中执行以下 SQL（账号需对 blog 库有全部权限）：<br>'
                . '<pre style="background:#f5f5f5;padding:12px 14px;border-radius:6px;overflow-x:auto">'
                . "CREATE DATABASE `blog` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\n"
                . "CREATE USER 'blog'@'localhost' IDENTIFIED BY '你的数据库密码';\n"
                . "GRANT ALL PRIVILEGES ON `blog`.* TO 'blog'@'localhost';\n"
                . 'FLUSH PRIVILEGES;'
                . '</pre></div>'
            );
        }
    }

    // 2. 数据表
    $tables = [
        // 用户组（Xiuno 模型：积分区间自动升降组 + 权限位）
        "CREATE TABLE IF NOT EXISTS `user_groups` (
            gid INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(32) NOT NULL,
            color VARCHAR(16) NOT NULL DEFAULT '#8f8f99',
            creditsfrom INT NOT NULL DEFAULT 0,
            creditsto INT NOT NULL DEFAULT 0,
            is_admin TINYINT UNSIGNED NOT NULL DEFAULT 0,
            allow_post TINYINT UNSIGNED NOT NULL DEFAULT 1,
            allow_comment TINYINT UNSIGNED NOT NULL DEFAULT 1,
            allow_upload TINYINT UNSIGNED NOT NULL DEFAULT 1,
            allow_chat TINYINT UNSIGNED NOT NULL DEFAULT 1,
            allow_group TINYINT UNSIGNED NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // 用户
        "CREATE TABLE IF NOT EXISTS `users` (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(32) NOT NULL UNIQUE,
            email VARCHAR(128) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            gid INT UNSIGNED NOT NULL DEFAULT 101,
            credits INT NOT NULL DEFAULT 0,
            title_id INT UNSIGNED NOT NULL DEFAULT 0,
            title_auto TINYINT UNSIGNED NOT NULL DEFAULT 1,
            verified TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '官方认证 0=否 1=是',
            verify_name VARCHAR(64) NOT NULL DEFAULT '' COMMENT '认证名称',
            verify_bio VARCHAR(255) NOT NULL DEFAULT '' COMMENT '认证简介',
            bio VARCHAR(255) NOT NULL DEFAULT '',
            avatar VARCHAR(255) NOT NULL DEFAULT '',
            posts INT UNSIGNED NOT NULL DEFAULT 0,
            comments INT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            last_login_at DATETIME DEFAULT NULL,
            KEY idx_gid (gid)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // 称号
        "CREATE TABLE IF NOT EXISTS `titles` (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(32) NOT NULL,
            color VARCHAR(16) NOT NULL DEFAULT '#8f8f99',
            description VARCHAR(128) NOT NULL DEFAULT '',
            grant_type TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0=手动授予 1=自动(发帖数)',
            auto_posts INT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // 关注
        "CREATE TABLE IF NOT EXISTS `follows` (
            follower_id INT UNSIGNED NOT NULL,
            follow_id INT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (follower_id, follow_id),
            KEY idx_follow (follow_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // 社区动态
        "CREATE TABLE IF NOT EXISTS `community_posts` (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            content TEXT NOT NULL,
            image VARCHAR(255) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_user_created (user_id, created_at),
            KEY idx_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // 动态点赞
        "CREATE TABLE IF NOT EXISTS `post_likes` (
            post_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (post_id, user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // 收藏
        "CREATE TABLE IF NOT EXISTS `favorites` (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            post_id INT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uk_user_post (user_id, post_id),
            KEY idx_post (post_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // 动态评论
        "CREATE TABLE IF NOT EXISTS `comments` (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            post_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            content VARCHAR(255) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_post (post_id, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // 私聊
        "CREATE TABLE IF NOT EXISTS `messages` (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            from_id INT UNSIGNED NOT NULL,
            to_id INT UNSIGNED NOT NULL,
            content TEXT NOT NULL,
            is_read TINYINT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_pair (from_id, to_id, id),
            KEY idx_to_unread (to_id, is_read)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // 群聊
        "CREATE TABLE IF NOT EXISTS `chat_groups` (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(64) NOT NULL,
            description VARCHAR(255) NOT NULL DEFAULT '',
            owner_id INT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS `chat_group_members` (
            group_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            role TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0=成员 1=群主',
            joined_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (group_id, user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS `chat_group_messages` (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            group_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            content TEXT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_group (group_id, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // 邮箱验证码
        "CREATE TABLE IF NOT EXISTS `email_codes` (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(128) NOT NULL,
            code VARCHAR(6) NOT NULL,
            purpose VARCHAR(16) NOT NULL DEFAULT 'register',
            tries TINYINT UNSIGNED NOT NULL DEFAULT 0,
            used TINYINT UNSIGNED NOT NULL DEFAULT 0,
            expires_at DATETIME NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_email_purpose (email, purpose, used)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // 认证申请
        "CREATE TABLE IF NOT EXISTS `verify_requests` (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            apply_name VARCHAR(64) NOT NULL,
            apply_bio VARCHAR(255) NOT NULL DEFAULT '',
            status TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0待审 1通过 2拒绝',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // 站内通知
        "CREATE TABLE IF NOT EXISTS `notifications` (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            type VARCHAR(16) NOT NULL DEFAULT 'system',
            title VARCHAR(64) NOT NULL,
            content VARCHAR(255) NOT NULL DEFAULT '',
            is_read TINYINT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_user (user_id, is_read)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // 积分日志
        "CREATE TABLE IF NOT EXISTS `credits_log` (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            amount INT NOT NULL,
            balance INT NOT NULL DEFAULT 0,
            reason VARCHAR(64) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // 任务定义
        "CREATE TABLE IF NOT EXISTS `tasks` (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(64) NOT NULL,
            description VARCHAR(255) NOT NULL DEFAULT '',
            type VARCHAR(16) NOT NULL DEFAULT 'daily' COMMENT 'daily=每日 once=一次性',
            action VARCHAR(32) NOT NULL DEFAULT 'login' COMMENT '触发动作 post/comment/like/login',
            target INT NOT NULL DEFAULT 1,
            credits INT NOT NULL DEFAULT 0,
            sort INT NOT NULL DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // 任务进度
        "CREATE TABLE IF NOT EXISTS `task_progress` (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            task_id INT UNSIGNED NOT NULL,
            progress INT NOT NULL DEFAULT 0,
            claimed TINYINT UNSIGNED NOT NULL DEFAULT 0,
            day VARCHAR(10) NOT NULL DEFAULT '' COMMENT '每日任务日期，一次性任务为空',
            UNIQUE KEY uk_user_task_day (user_id, task_id, day)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // 博客文章（仅管理员发布）
        "CREATE TABLE IF NOT EXISTS `blog_posts` (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            content MEDIUMTEXT NOT NULL,
            user_id INT UNSIGNED NOT NULL DEFAULT 1 COMMENT '作者用户ID',
            category_id INT UNSIGNED NOT NULL DEFAULT 1,
            tags VARCHAR(255) NOT NULL DEFAULT '',
            status TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '1=已发布 0=草稿',
            views INT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_status_created (status, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // 文章分类
        "CREATE TABLE IF NOT EXISTS `categories` (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(32) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // 板块（子比式权限：按用户组勾选可见/可发，留空不限制）
        "CREATE TABLE IF NOT EXISTS `boards` (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(64) NOT NULL,
            description VARCHAR(255) NOT NULL DEFAULT '',
            icon VARCHAR(16) NOT NULL DEFAULT '',
            color VARCHAR(16) NOT NULL DEFAULT '#8f8f99',
            view_groups VARCHAR(255) NOT NULL DEFAULT '' COMMENT '可见用户组，空=所有人',
            post_groups VARCHAR(255) NOT NULL DEFAULT '' COMMENT '可发用户组，空=全部可发用户',
            sort INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // 友情链接
        "CREATE TABLE IF NOT EXISTS `links` (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(64) NOT NULL,
            url VARCHAR(255) NOT NULL,
            description VARCHAR(255) NOT NULL DEFAULT '',
            logo VARCHAR(255) NOT NULL DEFAULT '',
            sort INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];
    foreach ($tables as $sql) {
        $conn->query($sql);
    }

    // 3. 种子：用户组
    $count = (int) $conn->query('SELECT COUNT(*) AS c FROM `user_groups`')->fetch_assoc()['c'];
    if ($count === 0) {
        $conn->query("INSERT INTO `user_groups` (gid, name, color, creditsfrom, creditsto, is_admin) VALUES
            (1, '管理员组', '#d9705f', 0, 0, 1),
            (101, '会员组', '#8f8f99', 0, 49, 0),
            (102, '活跃会员', '#4da3ff', 50, 199, 0),
            (103, '资深会员', '#b48cff', 200, 499, 0),
            (104, '荣耀会员', '#ffb84d', 500, 99999999, 0),
            (7, '禁止用户组', '#62626c', 0, 0, 0)");
        // 禁止组关闭全部权限
        $conn->query('UPDATE `user_groups` SET allow_post=0, allow_comment=0, allow_upload=0, allow_chat=0, allow_group=0 WHERE gid=7');
    }

    // 4. 种子：称号
    $count = (int) $conn->query('SELECT COUNT(*) AS c FROM `titles`')->fetch_assoc()['c'];
    if ($count === 0) {
        $conn->query("INSERT INTO `titles` (name, color, description, grant_type, auto_posts) VALUES
            ('新用户', '#8f8f99', '默认称号', 1, 0),
            ('活跃用户', '#4da3ff', '发布 10 条动态自动获得', 1, 10),
            ('博主', '#b48cff', '发布 50 条动态自动获得', 1, 50),
            ('元老', '#ffb84d', '由管理员手动授予', 0, 0),
            ('管理员', '#d9705f', '站点管理员', 0, 0)");
    }

    // 5. 默认分类
    $count = (int) $conn->query('SELECT COUNT(*) AS c FROM `categories`')->fetch_assoc()['c'];
    if ($count === 0) {
        $conn->query("INSERT INTO `categories` (id, name) VALUES (1, '随笔')");
    }

    // 5.1 老库迁移：blog_posts.category_id -> board_id，分类 -> 板块
    $res = $conn->query("SHOW COLUMNS FROM `blog_posts` LIKE 'category_id'");
    if ($res && $res->num_rows > 0) {
        $hasBoard = $conn->query("SHOW COLUMNS FROM `blog_posts` LIKE 'board_id'");
        if (!$hasBoard || $hasBoard->num_rows === 0) {
            $conn->query('ALTER TABLE `blog_posts` ADD COLUMN `board_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER content');
        }
        $conn->query('UPDATE `blog_posts` SET board_id = category_id');
        $conn->query('ALTER TABLE `blog_posts` DROP COLUMN category_id');
    }

    // 5.1b 老库迁移：blog_posts 补 user_id 作者字段
    $hasUid = $conn->query("SHOW COLUMNS FROM `blog_posts` LIKE 'user_id'");
    if (!$hasUid || $hasUid->num_rows === 0) {
        $conn->query('ALTER TABLE `blog_posts` ADD COLUMN `user_id` INT UNSIGNED NOT NULL DEFAULT 1 COMMENT \'作者用户ID\' AFTER content');
    }

    // 5.2 板块种子（老分类自动搬过来）
    $count = (int) $conn->query('SELECT COUNT(*) AS c FROM `boards`')->fetch_assoc()['c'];
    if ($count === 0) {
        $cats = $conn->query('SELECT id, name FROM `categories` ORDER BY id');
        if ($cats && $cats->num_rows > 0) {
            while ($r = $cats->fetch_assoc()) {
                $conn->query('INSERT INTO `boards` (id, name, description) VALUES ('
                    . (int) $r['id'] . ", '" . $conn->real_escape_string((string) $r['name']) . "', '')");
            }
        }
        if ((int) $conn->query('SELECT COUNT(*) AS c FROM `boards`')->fetch_assoc()['c'] === 0) {
            $conn->query("INSERT INTO `boards` (id, name, description) VALUES (1, '随笔', '默认板块')");
        }
    }

    // 5.3 老库迁移：users 表补 verified 字段
    $hasVerified = $conn->query("SHOW COLUMNS FROM `users` LIKE 'verified'");
    if (!$hasVerified || $hasVerified->num_rows === 0) {
        $conn->query('ALTER TABLE `users` ADD COLUMN `verified` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT \'官方认证 0=否 1=是\' AFTER title_auto');
    }

    // 5.4 老库迁移：users 补 verify_name / verify_bio
    foreach (['verify_name' => "VARCHAR(64) NOT NULL DEFAULT ''", 'verify_bio' => "VARCHAR(255) NOT NULL DEFAULT ''"] as $col => $def) {
        $has = $conn->query("SHOW COLUMNS FROM `users` LIKE '{$col}'");
        if (!$has || $has->num_rows === 0) {
            $conn->query("ALTER TABLE `users` ADD COLUMN `{$col}` {$def} AFTER verified");
        }
    }

    // 5.5 默认任务
    if ((int) $conn->query('SELECT COUNT(*) AS c FROM `tasks`')->fetch_assoc()['c'] === 0) {
        $tasks = [
            ['每日签到', '每天登录站点一次', 'daily', 'login', 1, 2, 1],
            ['每日发文', '每天发布一篇文章', 'daily', 'post', 1, 10, 2],
            ['每日互动', '每天发表 3 条评论', 'daily', 'comment', 3, 5, 3],
            ['初次分享', '发布第一篇文章', 'once', 'post', 1, 20, 4],
        ];
        foreach ($tasks as [$name, $desc, $type, $action, $target, $credits, $sort]) {
            $stmt = $conn->prepare('INSERT INTO `tasks` (name, description, type, action, target, credits, sort) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('ssssiii', $name, $desc, $type, $action, $target, $credits, $sort);
            $stmt->execute();
            $stmt->close();
        }
    }

    // 6. 默认管理员（用户表为空时）
    $count = (int) $conn->query('SELECT COUNT(*) AS c FROM `users`')->fetch_assoc()['c'];
    if ($count === 0) {
        $stmt = $conn->prepare(
            'INSERT INTO `users` (username, email, password, gid, credits, title_id, title_auto)
             VALUES (?, ?, ?, ?, ?, ?, 0)'
        );
        $username = DEFAULT_ADMIN_USER;
        $email = DEFAULT_ADMIN_EMAIL;
        $hash = password_hash(DEFAULT_ADMIN_PASS, PASSWORD_DEFAULT);
        $gid = GID_ADMIN;
        $credits = 500;
        $titleId = 5; // 管理员称号
        $stmt->bind_param('sssiii', $username, $email, $hash, $gid, $credits, $titleId);
        $stmt->execute();
        $stmt->close();
    }
}
