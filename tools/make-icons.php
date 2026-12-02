<?php
/**
 * 由源图生成站点图标：居中裁剪 + 圆角 + 白描边 + 投影
 * 用法（命令行）：
 *   php -d extension_dir=../php/ext -d extension=gd -d extension=mbstring tools/make-icons.php [源图路径]
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}
if (!extension_loaded('gd')) {
    fwrite(STDERR, "GD 扩展未加载\n");
    exit(1);
}

$src = $argv[1] ?? 'C:/Users/Administrator/.workbuddy/clipboard-images/clipboard-2026-10-14T15-30-59-491Z-5df435ca.jpg';
if (!is_file($src)) {
    fwrite(STDERR, "源图不存在：{$src}\n");
    exit(1);
}
$srcImg = @imagecreatefromjpeg($src);
if (!$srcImg) {
    fwrite(STDERR, "无法读取源图\n");
    exit(1);
}

// 居中裁剪为正方形
$sw = imagesx($srcImg);
$sh = imagesy($srcImg);
$side = min($sw, $sh);
$sx = (int) (($sw - $side) / 2);
$sy = (int) (($sh - $side) / 2);

/** 画圆角矩形填充 */
function rounded_fill($img, int $x1, int $y1, int $x2, int $y2, int $r, int $color): void
{
    $r = max(0, min($r, intdiv($x2 - $x1, 2), intdiv($y2 - $y1, 2)));
    imagefilledrectangle($img, $x1 + $r, $y1, $x2 - $r, $y2, $color);
    imagefilledrectangle($img, $x1, $y1 + $r, $x2, $y2 - $r, $color);
    imagefilledellipse($img, $x1 + $r, $y1 + $r, $r * 2, $r * 2, $color);
    imagefilledellipse($img, $x2 - $r, $y1 + $r, $r * 2, $r * 2, $color);
    imagefilledellipse($img, $x1 + $r, $y2 - $r, $r * 2, $r * 2, $color);
    imagefilledellipse($img, $x2 - $r, $y2 - $r, $r * 2, $r * 2, $color);
}

/** 圆角外像素设透明 */
function apply_rounded_alpha($img, int $r): void
{
    $w = imagesx($img);
    $h = imagesy($img);
    $trans = imagecolorallocatealpha($img, 0, 0, 0, 127);
    for ($y = 0; $y < $h; $y++) {
        for ($x = 0; $x < $w; $x++) {
            $inside = true;
            $rx = 0; $ry = 0;
            if ($x < $r && $y < $r) { $rx = $r; $ry = $r; }
            elseif ($x >= $w - $r && $y < $r) { $rx = $w - 1 - $r; $ry = $r; }
            elseif ($x < $r && $y >= $h - $r) { $rx = $r; $ry = $h - 1 - $r; }
            elseif ($x >= $w - $r && $y >= $h - $r) { $rx = $w - 1 - $r; $ry = $h - 1 - $r; }
            else { continue; }
            $dx = $x - $rx; $dy = $y - $ry;
            if ($dx * $dx + $dy * $dy > $r * $r) {
                imagesetpixel($img, $x, $y, $trans);
            }
        }
    }
}

/** 生成一枚带白描边+投影的圆角图标 */
function make_icon($srcImg, int $sx, int $sy, int $side, int $size, int $borderW, int $radius, string $out): void
{
    $blur = max(2, (int) round($size * 0.09));
    $off = max(2, (int) round($size * 0.05));
    $pad = $blur + $off + 6;
    $W = $size + $pad * 2;

    $canvas = imagecreatetruecolor($W, $W);
    imagesavealpha($canvas, true);
    imagealphablending($canvas, false);
    $trans = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
    imagefill($canvas, 0, 0, $trans);

    // 1. 阴影层（半透明黑 + 高斯模糊）
    $shadow = imagecreatetruecolor($W, $W);
    imagesavealpha($shadow, true);
    imagealphablending($shadow, false);
    imagefill($shadow, 0, 0, $trans);
    $sc = imagecolorallocatealpha($shadow, 0, 0, 0, 82);
    rounded_fill($shadow, $pad + $off, $pad + $off, $pad + $off + $size, $pad + $off + $size, $radius + $borderW, $sc);
    imagefilter($shadow, IMG_FILTER_GAUSSIAN_BLUR);
    imagecopy($canvas, $shadow, 0, 0, 0, 0, $W, $W);
    imagedestroy($shadow);

    // 2. 白描边层
    $white = imagecolorallocate($canvas, 255, 255, 255);
    rounded_fill($canvas, $pad - $borderW, $pad - $borderW, $pad + $size + $borderW, $pad + $size + $borderW, $radius + $borderW, $white);

    // 3. 图标层（缩放 + 圆角裁剪）
    $icon = imagecreatetruecolor($size, $size);
    imagesavealpha($icon, true);
    imagealphablending($icon, false);
    imagefill($icon, 0, 0, $trans);
    imagecopyresampled($icon, $srcImg, 0, 0, $sx, $sy, $size, $size, $side, $side);
    apply_rounded_alpha($icon, $radius);
    imagecopy($canvas, $icon, $pad, $pad, 0, 0, $size, $size);
    imagedestroy($icon);

    imagepng($canvas, $out);
    imagedestroy($canvas);
}

$outDir = __DIR__ . '/../assets';
make_icon($srcImg, $sx, $sy, $side, 160, 5, 34, "$outDir/logo.png");
make_icon($srcImg, $sx, $sy, $side, 64, 3, 14, "$outDir/favicon.png");
make_icon($srcImg, $sx, $sy, $side, 180, 6, 38, "$outDir/apple-touch-icon.png");

imagedestroy($srcImg);
echo "生成完成：logo.png(160) favicon.png(64) apple-touch-icon.png(180)，均带圆角白描边+投影\n";
