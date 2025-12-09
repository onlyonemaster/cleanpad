<?php
/**
 * AST 투자컨설팅 - 역할별 자동 메시지 생성 API
 */
@error_reporting(E_ALL);
@ini_set('display_errors', 0);
@ini_set('log_errors', 1);
ob_start(); // 출력 버퍼링 시작

require_once dirname(__DIR__) . '/config/config.php';

// 관리자 권한 체크
requireAdmin();

// 버퍼 지우고 JSON 응답 헤더 설정
ob_end_clean();
ob_start();
header('Content-Type: application/json; charset=utf-8');

try {
    // POST 데이터 받기
    $input = json_decode(file_get_contents('php://input'), true);

    // 디버깅용 로그
    error_log("SMS Auto Send - Input: " . print_r($input, true));

    if (!$input) {
        throw new Exception('잘못된 요청입니다.');
    }

    $recipientIds = $input['recipient_ids'] ?? [];
    $year = intval($input['year'] ?? date('Y'));
    $month = intval($input['month'] ?? date('n'));

    if (empty($recipientIds)) {
        throw new Exception('수신자를 선택해주세요.');
    }

    $pdo = getDB();
    $messages = [];

    // 각 수신자별로 처리
    foreach ($recipientIds as $memberId) {
        // 회원 정보 조회
        $stmt = $pdo->prepare("SELECT member_id, name, phone, role FROM members WHERE member_id = ?");
        $stmt->execute([$memberId]);
        $member = $stmt->fetch();

        if (!$member) {
            continue;
        }

        $personalizedMessage = '';
        $roleKr = '';

        // 역할에 따라 정산 데이터 조회 및 메시지 생성
        switch ($member['role']) {
            case 'investor':
                $personalizedMessage = generateInvestorMessage($pdo, $member, $year, $month);
                $roleKr = '투자자';
                break;

            case 'partner':
                $personalizedMessage = generatePartnerMessage($pdo, $member, $year, $month);
                $roleKr = '파트너';
                break;

            case 'headquarters':
                $personalizedMessage = generateHeadquartersMessage($pdo, $member, $year, $month);
                $roleKr = '영업본부';
                break;

            default:
                continue 2; // 다음 수신자로
        }

        if ($personalizedMessage) {
            $messages[] = [
                'member_id' => $member['member_id'],
                'name' => $member['name'],
                'phone' => $member['phone'],
                'role' => $member['role'],
                'role_kr' => $roleKr,
                'message' => $personalizedMessage
            ];
        }
    }

    if (empty($messages)) {
        throw new Exception('생성된 메시지가 없습니다. 정산 데이터를 확인해주세요.');
    }

    ob_end_clean(); // 이전 버퍼 지우기
    echo json_encode([
        'success' => true,
        'messages' => $messages,
        'total' => count($messages)
    ], JSON_UNESCAPED_UNICODE);
    exit;

} catch (Exception $e) {
    error_log("SMS Auto Send Error: " . $e->getMessage());
    error_log("SMS Auto Send Error Trace: " . $e->getTraceAsString());

    ob_end_clean(); // 에러 발생 시도 버퍼 지우기
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'debug' => [
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ]
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * 투자자용 개인화 메시지 생성
 */
function generateInvestorMessage($pdo, $member, $year, $month) {
    // 해당 월의 정산 데이터 조회
    $stmt = $pdo->prepare("
        SELECT
            ms.*,
            i.investor_id
        FROM monthly_settlements ms
        INNER JOIN investors i ON ms.investor_id = i.investor_id
        WHERE i.member_id = ?
        AND YEAR(ms.settlement_date) = ?
        AND MONTH(ms.settlement_date) = ?
        ORDER BY ms.settlement_date DESC
        LIMIT 1
    ");
    $stmt->execute([$member['member_id'], $year, $month]);
    $settlement = $stmt->fetch();

    if (!$settlement) {
        return ''; // 정산 데이터 없음
    }

    // 소개자 리워드는 현재 구조에서 지원하지 않음
    $referralRewardText = '';

    // 템플릿 변수 치환
    $template = "[AST 투자컨설팅]\n\n안녕하세요 {이름}님,\n{년}년 {월}월 정산이 완료되었습니다.\n\n📊 정산 내역\n- 투자금: {투자금} ({투자금원화})\n- 실현손익: {실현손익} ({실현손익원화})\n- 손익률: {손익률}\n- 고정비: {고정비} ({고정비원화})\n- 투자자 수익: {투자자수익} ({투자자수익원화})\n{소개자리워드}\n\n💰 본사로 입금할 금액: {입금액} ({입금액원화})\n\n아래 계좌로 입금 부탁드립니다.\n감사합니다.\n\n입금계좌:\n{은행명} {계좌번호}\n{예금주}\n\n상세 내역은 관리자 페이지에서 확인하실 수 있습니다.";

    $investmentKrw = number_format($settlement['investment_amount'] * USD_TO_KRW);
    $profitKrw = number_format($settlement['realized_profit'] * USD_TO_KRW);
    $fixedCostKrw = number_format($settlement['fixed_cost'] * USD_TO_KRW);
    $investorProfitKrw = number_format($settlement['investor_profit'] * USD_TO_KRW);
    $depositKrw = number_format($settlement['deposit_amount'] * USD_TO_KRW);

    $message = str_replace(
        ['{이름}', '{년}', '{월}', '{투자금}', '{투자금원화}', '{실현손익}', '{실현손익원화}', '{손익률}', '{고정비}', '{고정비원화}', '{투자자수익}', '{투자자수익원화}', '{소개자리워드}', '{입금액}', '{입금액원화}', '{은행명}', '{계좌번호}', '{예금주}'],
        [$member['name'], $year, $month, '$' . number_format($settlement['investment_amount'], 2), $investmentKrw . '원', '$' . number_format($settlement['realized_profit'], 2), $profitKrw . '원', number_format($settlement['profit_rate'], 2) . '%', '$' . number_format($settlement['fixed_cost'], 2), $fixedCostKrw . '원', '$' . number_format($settlement['investor_profit'], 2), $investorProfitKrw . '원', $referralRewardText, '$' . number_format($settlement['deposit_amount'], 2), $depositKrw . '원', BANK_NAME, ACCOUNT_NUMBER, ACCOUNT_HOLDER],
        $template
    );

    return $message;
}

/**
 * 파트너용 개인화 메시지 생성
 */
function generatePartnerMessage($pdo, $member, $year, $month) {
    // 해당 파트너가 관리하는 투자자들의 정산 데이터 집계
    $stmt = $pdo->prepare("
        SELECT
            COUNT(DISTINCT ms.investor_id) as investor_count,
            SUM(ms.investment_amount) as total_investment,
            SUM(ms.realized_profit) as total_profit,
            SUM(ms.fixed_cost) as total_fixed_cost,
            SUM(ms.partner_profit) as partner_profit
        FROM monthly_settlements ms
        INNER JOIN investors i ON ms.investor_id = i.investor_id
        WHERE i.partner_id = ?
        AND YEAR(ms.settlement_date) = ?
        AND MONTH(ms.settlement_date) = ?
    ");
    $stmt->execute([$member['member_id'], $year, $month]);
    $settlement = $stmt->fetch();

    if (!$settlement || $settlement['investor_count'] == 0) {
        return ''; // 정산 데이터 없음
    }

    // 소개자 리워드는 현재 구조에서 지원하지 않음
    $referralRewardText = '';

    // 템플릿
    $template = "[AST 투자컨설팅]\n\n안녕하세요 {이름}님,\n{년}년 {월}월 파트너 정산이 완료되었습니다.\n\n📊 정산 내역\n- 관리 투자자: {투자자수}명\n- 총 투자금: {총투자금} ({총투자금원화})\n- 총 실현손익: {총실현손익} ({총실현손익원화})\n- 총 고정비: {총고정비} ({총고정비원화})\n- 파트너 수익: {파트너수익} ({파트너수익원화})\n{소개자리워드}\n\n상세 내역은 관리자 페이지에서 확인하실 수 있습니다.\n감사합니다.";

    $investmentKrw = number_format($settlement['total_investment'] * USD_TO_KRW);
    $profitKrw = number_format($settlement['total_profit'] * USD_TO_KRW);
    $fixedCostKrw = number_format($settlement['total_fixed_cost'] * USD_TO_KRW);
    $partnerProfitKrw = number_format($settlement['partner_profit'] * USD_TO_KRW);

    $message = str_replace(
        ['{이름}', '{년}', '{월}', '{투자자수}', '{총투자금}', '{총투자금원화}', '{총실현손익}', '{총실현손익원화}', '{총고정비}', '{총고정비원화}', '{파트너수익}', '{파트너수익원화}', '{소개자리워드}'],
        [$member['name'], $year, $month, $settlement['investor_count'], '$' . number_format($settlement['total_investment'], 2), $investmentKrw . '원', '$' . number_format($settlement['total_profit'], 2), $profitKrw . '원', '$' . number_format($settlement['total_fixed_cost'], 2), $fixedCostKrw . '원', '$' . number_format($settlement['partner_profit'], 2), $partnerProfitKrw . '원', $referralRewardText],
        $template
    );

    return $message;
}

/**
 * 영업본부용 개인화 메시지 생성
 */
function generateHeadquartersMessage($pdo, $member, $year, $month) {
    // 해당 본부의 투자자와 파트너 정산 데이터 집계
    $stmt = $pdo->prepare("
        SELECT
            COUNT(DISTINCT ms.investor_id) as investor_count,
            COUNT(DISTINCT i.partner_id) as partner_count,
            SUM(ms.investment_amount) as total_investment,
            SUM(ms.realized_profit) as total_profit,
            SUM(ms.fixed_cost) as total_fixed_cost,
            SUM(ms.headquarters_profit) as headquarters_profit
        FROM monthly_settlements ms
        INNER JOIN investors i ON ms.investor_id = i.investor_id
        WHERE i.headquarters_id = ?
        AND YEAR(ms.settlement_date) = ?
        AND MONTH(ms.settlement_date) = ?
    ");
    $stmt->execute([$member['member_id'], $year, $month]);
    $settlement = $stmt->fetch();

    if (!$settlement || $settlement['investor_count'] == 0) {
        return ''; // 정산 데이터 없음
    }

    // 소개자 리워드는 현재 구조에서 지원하지 않음
    $referralRewardText = '';

    // 템플릿
    $template = "[AST 투자컨설팅]\n\n안녕하세요 {이름}님,\n{년}년 {월}월 영업본부 정산이 완료되었습니다.\n\n📊 정산 내역\n- 투자자: {투자자수}명\n- 파트너: {파트너수}명\n- 총 투자금: {총투자금} ({총투자금원화})\n- 총 실현손익: {총실현손익} ({총실현손익원화})\n- 총 고정비: {총고정비} ({총고정비원화})\n- 영업본부 수익: {영업본부수익} ({영업본부수익원화})\n{소개자리워드}\n\n상세 내역은 관리자 페이지에서 확인하실 수 있습니다.\n감사합니다.";

    $investmentKrw = number_format($settlement['total_investment'] * USD_TO_KRW);
    $profitKrw = number_format($settlement['total_profit'] * USD_TO_KRW);
    $fixedCostKrw = number_format($settlement['total_fixed_cost'] * USD_TO_KRW);
    $hqProfitKrw = number_format($settlement['headquarters_profit'] * USD_TO_KRW);

    $message = str_replace(
        ['{이름}', '{년}', '{월}', '{투자자수}', '{파트너수}', '{총투자금}', '{총투자금원화}', '{총실현손익}', '{총실현손익원화}', '{총고정비}', '{총고정비원화}', '{영업본부수익}', '{영업본부수익원화}', '{소개자리워드}'],
        [$member['name'], $year, $month, $settlement['investor_count'], $settlement['partner_count'], '$' . number_format($settlement['total_investment'], 2), $investmentKrw . '원', '$' . number_format($settlement['total_profit'], 2), $profitKrw . '원', '$' . number_format($settlement['total_fixed_cost'], 2), $fixedCostKrw . '원', '$' . number_format($settlement['headquarters_profit'], 2), $hqProfitKrw . '원', $referralRewardText],
        $template
    );

    return $message;
}
