<?php
declare(strict_types=1);

defined('BLOG_BOOT') || exit('No direct access');

/**
 * 极简 SMTP 发信客户端（QQ 邮箱：ssl://smtp.qq.com:465，授权码登录）
 * 不依赖任何第三方库，PHP 8.2 直接可用
 */
class SmtpMailer
{
    /** @var resource|null */
    private $fp = null;

    /**
     * 发送邮件
     * @return array{ok:bool, error:string}
     */
    public function send(string $to, string $subject, string $htmlBody): array
    {
        $host = SMTP_HOST . ':' . SMTP_PORT;
        $this->fp = @stream_socket_client($host, $errno, $errstr, 15);
        if (!$this->fp) {
            return ['ok' => false, 'error' => '无法连接邮件服务器'];
        }
        stream_set_timeout($this->fp, 10);

        try {
            if (!$this->expect('220')) {
                return ['ok' => false, 'error' => '服务器无响应'];
            }
            $this->cmd('EHLO ' . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
            if (!$this->expect('250')) {
                return ['ok' => false, 'error' => 'EHLO 失败'];
            }
            $this->cmd('AUTH LOGIN');
            if (!$this->expect('334')) {
                return ['ok' => false, 'error' => '服务器不支持 AUTH LOGIN'];
            }
            $this->cmd(base64_encode(SMTP_USER));
            if (!$this->expect('334')) {
                return ['ok' => false, 'error' => '账号被拒绝'];
            }
            $this->cmd(base64_encode(SMTP_PASS));
            if (!$this->expect('235')) {
                return ['ok' => false, 'error' => '授权码认证失败'];
            }
            $this->cmd('MAIL FROM: <' . SMTP_USER . '>');
            if (!$this->expect('250')) {
                return ['ok' => false, 'error' => '发件人被拒绝'];
            }
            $this->cmd('RCPT TO: <' . $to . '>');
            if (!$this->expect('250')) {
                return ['ok' => false, 'error' => '收件人被拒绝'];
            }
            $this->cmd('DATA');
            if (!$this->expect('354')) {
                return ['ok' => false, 'error' => 'DATA 被拒绝'];
            }

            $fromName = '=?UTF-8?B?' . base64_encode(SMTP_FROM_NAME) . '?=';
            $headers = "From: {$fromName} <" . SMTP_USER . ">\r\n"
                . "To: <{$to}>\r\n"
                . "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n"
                . "Date: " . date('r') . "\r\n"
                . "MIME-Version: 1.0\r\n"
                . "Content-Type: text/html; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n"
                . "\r\n";
            $body = chunk_split(base64_encode($htmlBody), 76, "\r\n");
            $this->raw($headers . $body . "\r\n.");
            if (!$this->expect('250')) {
                return ['ok' => false, 'error' => '邮件投递失败'];
            }
            $this->cmd('QUIT');
            return ['ok' => true, 'error' => ''];
        } finally {
            if (is_resource($this->fp)) {
                fclose($this->fp);
            }
            $this->fp = null;
        }
    }

    private function cmd(string $c): void
    {
        fwrite($this->fp, $c . "\r\n");
    }

    private function raw(string $c): void
    {
        fwrite($this->fp, $c);
    }

    /** 读取一行响应并校验状态码 */
    private function expect(string $code): bool
    {
        $line = fgets($this->fp, 512);
        if ($line === false) {
            return false;
        }
        return strncmp(ltrim($line), $code, strlen($code)) === 0;
    }
}

/** 发送注册验证码邮件，返回 ['ok'=>bool,'error'=>string] */
function send_verify_code_email(string $to, string $code): array
{
    $subject = SITE_NAME . ' 注册验证码';
    $body = '<div style="font:14px/1.9 sans-serif;color:#222;max-width:480px;margin:0 auto;padding:24px">'
        . '<h2 style="font-size:18px;margin:0 0 12px">' . e(SITE_NAME) . ' 邮箱验证</h2>'
        . '<p>您正在注册 ' . e(SITE_NAME) . '，验证码为：</p>'
        . '<p style="font-size:26px;font-weight:700;letter-spacing:6px;margin:12px 0">' . e($code) . '</p>'
        . '<p style="color:#888">验证码 ' . CODE_EXPIRE_MINUTES . ' 分钟内有效，请勿泄露给他人。如非本人操作请忽略本邮件。</p>'
        . '</div>';
    $mailer = new SmtpMailer();
    return $mailer->send($to, $subject, $body);
}
