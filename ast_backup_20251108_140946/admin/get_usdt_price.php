<?php
/**
 * AST 투자컨설팅 - USDT 가격 조회 프록시
 * CORS 및 Rate Limiting 문제 해결
 */
@error_reporting(E_ALL);
@ini_set('display_errors', 0);
@ini_set('log_errors', 1);

session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

try {
    $cacheKey = 'usdt_price_data';
    $cacheTimeKey = 'usdt_price_time';
    $cacheExpiry = 60; // 60초 동안 캐시 유지

    // 캐시된 데이터가 있고 유효한 경우 반환
    if (isset($_SESSION[$cacheKey]) &&
        isset($_SESSION[$cacheTimeKey]) &&
        (time() - $_SESSION[$cacheTimeKey]) < $cacheExpiry) {

        echo json_encode($_SESSION[$cacheKey]);
        exit;
    }

    // Upbit API에서 새로운 데이터 가져오기
    $url = 'https://api.upbit.com/v1/ticker?markets=KRW-USDT';

    $options = [
        'http' => [
            'method' => 'GET',
            'header' => 'Accept: application/json',
            'timeout' => 5
        ]
    ];

    $context = stream_context_create($options);
    $response = @file_get_contents($url, false, $context);

    if ($response === false) {
        // API 호출 실패 시, 캐시된 데이터가 있으면 반환 (만료되어도)
        if (isset($_SESSION[$cacheKey])) {
            $cachedData = $_SESSION[$cacheKey];
            $cachedData['cached'] = true;
            $cachedData['cache_age'] = time() - $_SESSION[$cacheTimeKey];
            echo json_encode($cachedData);
            exit;
        }

        throw new Exception('USDT 가격 조회에 실패했습니다.');
    }

    $data = json_decode($response, true);

    if (!$data || !isset($data[0]['trade_price'])) {
        throw new Exception('잘못된 API 응답입니다.');
    }

    // 캐시에 저장
    $result = [
        'success' => true,
        'price' => $data[0]['trade_price'],
        'timestamp' => time(),
        'cached' => false
    ];

    $_SESSION[$cacheKey] = $result;
    $_SESSION[$cacheTimeKey] = time();

    echo json_encode($result);
    exit;

} catch (Exception $e) {
    error_log("USDT Price Proxy Error: " . $e->getMessage());

    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
    exit;
}
