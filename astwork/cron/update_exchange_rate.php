#!/usr/bin/env php
<?php
/**
 * 환율 자동 업데이트 스크립트
 * 실행: php /var/www/html/ast/cron/update_exchange_rate.php
 */

// CLI 환경 체크
if (php_sapi_name() !== 'cli') {
    die('This script can only be run from the command line.');
}

require_once __DIR__ . '/../config/config.php';

echo "[" . date('Y-m-d H:i:s') . "] 환율 업데이트 시작\n";

try {
    // 방법 1: exchangerate-api.com (무료, 등록 불필요)
    $url = "https://open.er-api.com/v6/latest/USD";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) {
        throw new Exception("API 요청 실패: HTTP $httpCode");
    }

    $data = json_decode($response, true);

    if (!isset($data['rates']['KRW'])) {
        throw new Exception("환율 데이터를 찾을 수 없습니다.");
    }

    $newRate = round($data['rates']['KRW'], 2);

    // 데이터베이스 업데이트
    $pdo = getDB();
    $stmt = $pdo->prepare("
        UPDATE system_settings
        SET setting_value = ?, updated_at = NOW()
        WHERE setting_key = 'usd_to_krw_rate'
    ");
    $stmt->execute([$newRate]);

    echo "[" . date('Y-m-d H:i:s') . "] 환율 업데이트 완료: " . number_format($newRate, 2) . "원\n";

    // 로그 기록 (크론잡용 - try-catch로 오류 무시)
    try {
        logActivity(null, 'system', "환율 자동 업데이트: {$newRate}원", 'system_settings', null);
    } catch (Exception $logError) {
        // 로그 기록 실패 무시 (환율 업데이트 자체는 성공)
        echo "[" . date('Y-m-d H:i:s') . "] 로그 기록 실패 (환율은 정상 업데이트됨)\n";
    }

    exit(0);

} catch (Exception $e) {
    echo "[" . date('Y-m-d H:i:s') . "] 오류: " . $e->getMessage() . "\n";
    error_log("환율 자동 업데이트 오류: " . $e->getMessage());

    // 백업: 실패 시 다른 API 시도
    try {
        echo "[" . date('Y-m-d H:i:s') . "] 백업 API 시도 중...\n";

        // 방법 2: frankfurter.app (무료 대체 API)
        $url2 = "https://api.frankfurter.app/latest?from=USD&to=KRW";

        $ch2 = curl_init();
        curl_setopt($ch2, CURLOPT_URL, $url2);
        curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch2, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch2, CURLOPT_SSL_VERIFYPEER, false);

        $response2 = curl_exec($ch2);
        curl_close($ch2);

        $data2 = json_decode($response2, true);

        if (isset($data2['rates']['KRW'])) {
            $newRate = round($data2['rates']['KRW'], 2);

            $pdo = getDB();
            $stmt = $pdo->prepare("
                UPDATE system_settings
                SET setting_value = ?, updated_at = NOW()
                WHERE setting_key = 'usd_to_krw_rate'
            ");
            $stmt->execute([$newRate]);

            echo "[" . date('Y-m-d H:i:s') . "] 백업 API로 환율 업데이트 완료: " . number_format($newRate, 2) . "원\n";

            // 로그 기록 (크론잡용 - try-catch로 오류 무시)
            try {
                logActivity(null, 'system', "환율 자동 업데이트 (백업 API): {$newRate}원", 'system_settings', null);
            } catch (Exception $logError) {
                echo "[" . date('Y-m-d H:i:s') . "] 로그 기록 실패 (환율은 정상 업데이트됨)\n";
            }

            exit(0);
        }

    } catch (Exception $e2) {
        echo "[" . date('Y-m-d H:i:s') . "] 백업 API도 실패: " . $e2->getMessage() . "\n";
        error_log("환율 백업 API 오류: " . $e2->getMessage());
    }

    exit(1);
}
