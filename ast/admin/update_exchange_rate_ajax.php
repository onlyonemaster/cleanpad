<?php
/**
 * 환율 수동 업데이트 AJAX 엔드포인트
 */

require_once __DIR__ . '/../config/config.php';

// 관리자 권한 체크
requireAdmin();

header('Content-Type: application/json; charset=utf-8');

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
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($httpCode !== 200) {
        throw new Exception("API 요청 실패: HTTP $httpCode");
    }

    if (empty($response)) {
        throw new Exception("API 응답이 비어있습니다");
    }

    $data = json_decode($response, true);

    if (!isset($data['rates']['KRW'])) {
        throw new Exception("환율 데이터를 찾을 수 없습니다");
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

    // 활동 로그 기록
    logActivity(
        $_SESSION['user_id'],
        'update',
        "환율 수동 업데이트: {$newRate}원",
        'system_settings',
        null
    );

    echo json_encode([
        'success' => true,
        'rate' => $newRate,
        'message' => '환율이 성공적으로 업데이트되었습니다.',
        'updated_at' => date('Y.m.d H:i')
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    error_log("환율 수동 업데이트 오류: " . $e->getMessage());

    // 백업: 실패 시 다른 API 시도
    try {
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

            logActivity(
                $_SESSION['user_id'],
                'update',
                "환율 수동 업데이트 (백업 API): {$newRate}원",
                'system_settings',
                null
            );

            echo json_encode([
                'success' => true,
                'rate' => $newRate,
                'message' => '환율이 성공적으로 업데이트되었습니다 (백업 API 사용).',
                'updated_at' => date('Y.m.d H:i')
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }

    } catch (Exception $e2) {
        error_log("환율 백업 API 오류: " . $e2->getMessage());
    }

    // 모든 API 실패
    echo json_encode([
        'success' => false,
        'message' => '환율 업데이트 실패: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
