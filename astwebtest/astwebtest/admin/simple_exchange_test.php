<?php
/**
 * 간단한 환율 API 테스트 (관리자 로그인 불필요)
 * 주의: 테스트 후 이 파일을 삭제하세요!
 */

echo "<h1>환율 API 테스트</h1>";
echo "<hr>";

// 1. exchangerate-api.com 테스트
echo "<h2>1. exchangerate-api.com 테스트</h2>";

$url1 = "https://open.er-api.com/v6/latest/USD";
$ch1 = curl_init();
curl_setopt($ch1, CURLOPT_URL, $url1);
curl_setopt($ch1, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch1, CURLOPT_TIMEOUT, 10);
curl_setopt($ch1, CURLOPT_SSL_VERIFYPEER, false);

$response1 = curl_exec($ch1);
$httpCode1 = curl_getinfo($ch1, CURLINFO_HTTP_CODE);
$error1 = curl_error($ch1);
curl_close($ch1);

echo "<p><strong>HTTP 코드:</strong> $httpCode1</p>";
if ($error1) {
    echo "<p style='color: red;'><strong>CURL 오류:</strong> $error1</p>";
}

if ($httpCode1 === 200 && !empty($response1)) {
    $data1 = json_decode($response1, true);
    if (isset($data1['rates']['KRW'])) {
        $rate1 = round($data1['rates']['KRW'], 2);
        echo "<p style='color: green;'><strong>✓ 성공!</strong></p>";
        echo "<p><strong>USD → KRW 환율:</strong> " . number_format($rate1) . "원</p>";
        echo "<p><strong>업데이트 시간:</strong> " . date('Y-m-d H:i:s') . "</p>";
    } else {
        echo "<p style='color: red;'><strong>✗ 환율 데이터를 찾을 수 없습니다</strong></p>";
    }
} else {
    echo "<p style='color: red;'><strong>✗ API 요청 실패</strong></p>";
}

echo "<hr>";

// 2. frankfurter.app 테스트
echo "<h2>2. frankfurter.app 테스트 (백업 API)</h2>";

$url2 = "https://api.frankfurter.app/latest?from=USD&to=KRW";
$ch2 = curl_init();
curl_setopt($ch2, CURLOPT_URL, $url2);
curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch2, CURLOPT_TIMEOUT, 10);
curl_setopt($ch2, CURLOPT_SSL_VERIFYPEER, false);

$response2 = curl_exec($ch2);
$httpCode2 = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
$error2 = curl_error($ch2);
curl_close($ch2);

echo "<p><strong>HTTP 코드:</strong> $httpCode2</p>";
if ($error2) {
    echo "<p style='color: red;'><strong>CURL 오류:</strong> $error2</p>";
}

if ($httpCode2 === 200 && !empty($response2)) {
    $data2 = json_decode($response2, true);
    if (isset($data2['rates']['KRW'])) {
        $rate2 = round($data2['rates']['KRW'], 2);
        echo "<p style='color: green;'><strong>✓ 성공!</strong></p>";
        echo "<p><strong>USD → KRW 환율:</strong> " . number_format($rate2) . "원</p>";
        echo "<p><strong>업데이트 시간:</strong> " . date('Y-m-d H:i:s') . "</p>";
    } else {
        echo "<p style='color: red;'><strong>✗ 환율 데이터를 찾을 수 없습니다</strong></p>";
    }
} else {
    echo "<p style='color: red;'><strong>✗ API 요청 실패</strong></p>";
}

echo "<hr>";

// 3. PHP/서버 정보
echo "<h2>3. PHP/서버 정보</h2>";
echo "<p><strong>PHP 버전:</strong> " . phpversion() . "</p>";
echo "<p><strong>CURL 설치 여부:</strong> " . (function_exists('curl_init') ? '✓ 설치됨' : '✗ 설치 안됨') . "</p>";
echo "<p><strong>allow_url_fopen:</strong> " . (ini_get('allow_url_fopen') ? '✓ 활성화' : '✗ 비활성화') . "</p>";

echo "<hr>";
echo "<p style='color: #666;'><em>테스트 완료 후 이 파일(simple_exchange_test.php)을 삭제하세요!</em></p>";
?>
