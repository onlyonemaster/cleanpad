<?php
/**
 * 투자금은 있지만 이번 달 정산이 없는 투자자들의 정산을 자동 생성
 * 일회성 스크립트
 */
require_once __DIR__ . '/../config/config.php';

// 관리자 권한 체크
requireAdmin();

$currentUser = getCurrentUser();

try {
    $pdo = getDB();
    $currentMonth = date('Y-m-t'); // 이번 달 말일
    $currentYearMonth = date('Y-m');

    // 투자금이 있지만 이번 달 정산이 없는 투자자 조회
    $stmt = $pdo->prepare("
        SELECT i.*
        FROM investors i
        LEFT JOIN members m ON i.member_id = m.member_id
        LEFT JOIN (
            SELECT investor_id
            FROM monthly_settlements
            WHERE DATE_FORMAT(settlement_date, '%Y-%m') = ?
        ) ms ON i.investor_id = ms.investor_id
        WHERE m.status = 'active'
        AND i.investment_amount > 0
        AND ms.investor_id IS NULL
    ");
    $stmt->execute([$currentYearMonth]);
    $investors = $stmt->fetchAll();

    $createdCount = 0;
    $errors = [];

    foreach ($investors as $investor) {
        try {
            // 월별 정산 생성
            $stmt = $pdo->prepare("
                INSERT INTO monthly_settlements (
                    settlement_date, investor_name, investor_id,
                    investment_amount, realized_profit,
                    headquarters_id, partner_id, partner_level,
                    created_at
                ) VALUES (?, ?, ?, ?, 0, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $currentMonth,
                $investor['investor_name'],
                $investor['investor_id'],
                $investor['investment_amount'],
                $investor['headquarters_id'],
                $investor['partner_id'],
                $investor['partner_level']
            ]);

            $createdCount++;

            // 활동 로그
            logActivity($currentUser['member_id'], 'create', "자동 정산 생성 (투자자: {$investor['investor_name']}, 날짜: {$currentMonth})", 'monthly_settlements', $pdo->lastInsertId());

        } catch (PDOException $e) {
            $errors[] = "투자자 {$investor['investor_name']} 정산 생성 실패: " . $e->getMessage();
            error_log($errors[count($errors) - 1]);
        }
    }

    $message = "총 {$createdCount}건의 정산이 자동으로 생성되었습니다.";

    if (!empty($errors)) {
        $message .= "<br>오류 발생: " . implode("<br>", $errors);
    }

    if ($createdCount > 0) {
        setSuccessMessage($message);
    } else {
        setSuccessMessage('이번 달 정산이 필요한 투자자가 없습니다. 모든 투자자의 정산이 이미 생성되었습니다.');
    }

} catch (PDOException $e) {
    error_log("자동 정산 생성 오류: " . $e->getMessage());
    setErrorMessage('자동 정산 생성 중 오류가 발생했습니다.');
}

redirectTo('monthly_settlements.php');
