<?php
session_start();

header('Content-Type: image/png');

// --- 配置 ---
$width = 120;
$height = 40;
$char_length = 5;
$font_size = 20;
$font = __DIR__ . '/assets/fonts/arial.ttf'; // 需要一个字体文件, 这里假设存在

// --- 创建图像 ---
$image = imagecreatetruecolor($width, $height);

// --- 填充背景色 ---
$bg_color = imagecolorallocate($image, 245, 245, 245);
imagefilledrectangle($image, 0, 0, $width, $height, $bg_color);

// --- 生成随机验证码字符串 ---
$charset = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
$captcha_code = '';
for ($i = 0; $i < $char_length; $i++) {
    $captcha_code .= $charset[mt_rand(0, strlen($charset) - 1)];
}
$_SESSION['captcha'] = strtolower($captcha_code);

// --- 绘制文字 ---
$text_color = imagecolorallocate($image, 50, 50, 50);
if (file_exists($font)) {
    for ($i = 0; $i < $char_length; $i++) {
        $char = $captcha_code[$i];
        $angle = mt_rand(-15, 15);
        $x = 10 + $i * ($width / $char_length - 5);
        $y = $height - 10;
        imagettftext($image, $font_size, $angle, $x, $y, $text_color, $font, $char);
    }
} else {
    // 降级处理：如果字体文件不存在，使用内置字体
    $x = ($width - imagefontwidth(5) * $char_length) / 2;
    $y = ($height - imagefontheight(5)) / 2;
    imagestring($image, 5, $x, $y, $captcha_code, $text_color);
}


// --- 添加干扰元素 ---
for ($i = 0; $i < 5; $i++) {
    $line_color = imagecolorallocate($image, mt_rand(150, 220), mt_rand(150, 220), mt_rand(150, 220));
    imageline($image, mt_rand(0, $width), mt_rand(0, $height), mt_rand(0, $width), mt_rand(0, $height), $line_color);
}
for ($i = 0; $i < 50; $i++) {
    $pixel_color = imagecolorallocate($image, mt_rand(180, 230), mt_rand(180, 230), mt_rand(180, 230));
    imagesetpixel($image, mt_rand(0, $width), mt_rand(0, $height), $pixel_color);
}


// --- 输出图像并销毁 ---
imagepng($image);
imagedestroy($image);
