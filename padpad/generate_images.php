<?php
// GD 라이브러리를 사용한 이미지 생성

// 제품 이미지 생성
$img1 = imagecreatetruecolor(600, 700);
$bgColor = imagecolorallocate($img1, 255, 240, 245);
$textColor = imagecolorallocate($img1, 255, 20, 147);
imagefill($img1, 0, 0, $bgColor);

// 간단한 사각형 그리기 (제품 형태)
$boxColor = imagecolorallocate($img1, 200, 100, 150);
imagerectangle($img1, 150, 150, 450, 600, $boxColor);
imagefilledrectangle($img1, 152, 152, 448, 598, $textColor);

// 텍스트
imagestring($img1, 5, 200, 350, "CLEAN PAD", imagecolorallocate($img1, 255, 255, 255));

imagepng($img1, '/var/www/html/padpad/images/product.png');
imagedestroy($img1);

echo "Images generated successfully";
?>
