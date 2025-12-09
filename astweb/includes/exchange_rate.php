<?php
/**
 * 환율 관리 함수
 */

/**
 * 현재 환율 정보 가져오기
 */
function getExchangeRate() {
    static $rate = null;

    if ($rate === null) {
        $pdo = getDB();
        $stmt = $pdo->query("SELECT setting_value, updated_at FROM system_settings WHERE setting_key = 'usd_to_krw_rate'");
        $result = $stmt->fetch();

        $rate = [
            'rate' => floatval($result['setting_value'] ?? 1400),
            'updated_at' => $result['updated_at'] ?? date('Y-m-d H:i:s')
        ];
    }

    return $rate;
}

/**
 * 환율 업데이트
 */
function updateExchangeRate($newRate) {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("
            UPDATE system_settings
            SET setting_value = ?, updated_at = NOW()
            WHERE setting_key = 'usd_to_krw_rate'
        ");
        $stmt->execute([$newRate]);

        // 캐시 초기화
        $GLOBALS['exchange_rate_cache'] = null;

        logActivity(
            $_SESSION['user_id'] ?? 0,
            'update',
            "환율 업데이트: {$newRate}원",
            'system_settings',
            null
        );

        return true;
    } catch (PDOException $e) {
        error_log("환율 업데이트 오류: " . $e->getMessage());
        return false;
    }
}

/**
 * 환율 표시 포맷 (날짜 포함)
 */
function formatExchangeRate() {
    $rateInfo = getExchangeRate();
    $date = date('Y.m.d H:i', strtotime($rateInfo['updated_at']));
    return number_format($rateInfo['rate']) . '원 (' . $date . ')';
}

/**
 * USD를 KRW로 변환
 */
function convertUSDToKRW($usd) {
    $rateInfo = getExchangeRate();
    return $usd * $rateInfo['rate'];
}

/**
 * 외부 API에서 환율 가져오기 (선택적)
 */
function fetchExchangeRateFromAPI() {
    // 한국수출입은행 API 사용 (무료)
    // API 키가 필요하면 여기에 추가

    // 예시: exchangerate-api.com (무료, 등록 필요 없음)
    $url = "https://open.er-api.com/v6/latest/USD";

    try {
        $response = @file_get_contents($url);
        if ($response === false) {
            return false;
        }

        $data = json_decode($response, true);
        if (isset($data['rates']['KRW'])) {
            return round($data['rates']['KRW'], 2);
        }

        return false;
    } catch (Exception $e) {
        error_log("환율 API 조회 오류: " . $e->getMessage());
        return false;
    }
}
