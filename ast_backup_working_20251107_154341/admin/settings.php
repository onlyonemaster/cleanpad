<?php
/**
 * 시스템 설정 페이지
 */
require_once __DIR__ . '/../config/config.php';

// 관리자 권한 체크
requireAdmin();

$currentUser = getCurrentUser();

// 설정 저장 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_settings') {
    try {
        $pdo = getDB();

        // 각 설정 저장
        $settings = [
            // 기본 정보
            'company_name' => $_POST['company_name'] ?? '',
            'ceo_name' => $_POST['ceo_name'] ?? '',
            'business_number' => $_POST['business_number'] ?? '',
            'company_address' => $_POST['company_address'] ?? '',
            'company_phone' => $_POST['company_phone'] ?? '',
            'company_email' => $_POST['company_email'] ?? '',

            // 정산 비율
            'investor_share' => $_POST['investor_share'] ?? '',
            'company_share' => $_POST['company_share'] ?? '',
            'research_share' => $_POST['research_share'] ?? '',
            'headquarters_share' => $_POST['headquarters_share'] ?? '',

            // 파트너 수수료율
            'partner_basic_rate' => $_POST['partner_basic_rate'] ?? '',
            'partner_pro_rate' => $_POST['partner_pro_rate'] ?? '',
            'partner_elite_rate' => $_POST['partner_elite_rate'] ?? '',
            'partner_referral_rate' => $_POST['partner_referral_rate'] ?? '',

            // 고정비
            'fixed_cost_threshold' => $_POST['fixed_cost_threshold'] ?? '',
            'fixed_cost_low' => $_POST['fixed_cost_low'] ?? '',
            'fixed_cost_rate' => $_POST['fixed_cost_rate'] ?? '',

            // 계좌 정보
            'bank_name' => $_POST['bank_name'] ?? '',
            'account_number' => $_POST['account_number'] ?? '',
            'account_holder' => $_POST['account_holder'] ?? '',

            // SMS 설정
            'sms_sender_number' => $_POST['sms_sender_number'] ?? '',
            'sms_api_key' => $_POST['sms_api_key'] ?? '',
            'sms_daily_limit' => $_POST['sms_daily_limit'] ?? '',
            'sms_auto_send' => $_POST['sms_auto_send'] ?? '0',

            // 환율 (usd_to_krw_rate로 저장)
            'usd_to_krw_rate' => $_POST['usd_to_krw'] ?? '',
            'auto_update_rate' => $_POST['auto_update_rate'] ?? '0',

            // 시스템 옵션
            'maintenance_mode' => $_POST['maintenance_mode'] ?? '0',
            'allow_registration' => $_POST['allow_registration'] ?? '1',
            'login_fail_limit' => $_POST['login_fail_limit'] ?? '',
            'session_timeout' => $_POST['session_timeout'] ?? ''
        ];

        foreach ($settings as $key => $value) {
            setSystemSetting($key, $value);
        }

        // 활동 로그
        logActivity($currentUser['member_id'], 'update', '시스템 설정 수정', 'system_settings', null);

        setSuccessMessage('시스템 설정이 저장되었습니다.');
        redirectTo('settings.php');

    } catch (Exception $e) {
        error_log("시스템 설정 저장 오류: " . $e->getMessage());
        setErrorMessage('설정 저장 중 오류가 발생했습니다.');
    }
}

// 현재 설정 로드
$settings = [
    // 기본 정보
    'company_name' => getSystemSetting('company_name', 'AST 투자컨설팅'),
    'ceo_name' => getSystemSetting('ceo_name', ''),
    'business_number' => getSystemSetting('business_number', ''),
    'company_address' => getSystemSetting('company_address', ''),
    'company_phone' => getSystemSetting('company_phone', ''),
    'company_email' => getSystemSetting('company_email', ''),

    // 정산 비율
    'investor_share' => getSystemSetting('investor_share', '50'),
    'company_share' => getSystemSetting('company_share', '50'),
    'research_share' => getSystemSetting('research_share', '40'),
    'headquarters_share' => getSystemSetting('headquarters_share', '60'),

    // 파트너 수수료율
    'partner_basic_rate' => getSystemSetting('partner_basic_rate', '30'),
    'partner_pro_rate' => getSystemSetting('partner_pro_rate', '40'),
    'partner_elite_rate' => getSystemSetting('partner_elite_rate', '50'),
    'partner_referral_rate' => getSystemSetting('partner_referral_rate', '10'),

    // 고정비
    'fixed_cost_threshold' => getSystemSetting('fixed_cost_threshold', '14300'),
    'fixed_cost_low' => getSystemSetting('fixed_cost_low', '715'),
    'fixed_cost_rate' => getSystemSetting('fixed_cost_rate', '5'),

    // 계좌 정보
    'bank_name' => getSystemSetting('bank_name', 'SC제일은행'),
    'account_number' => getSystemSetting('account_number', '35420403026'),
    'account_holder' => getSystemSetting('account_holder', '㈜온리원셀링'),

    // SMS 설정
    'sms_sender_number' => getSystemSetting('sms_sender_number', ''),
    'sms_api_key' => getSystemSetting('sms_api_key', ''),
    'sms_daily_limit' => getSystemSetting('sms_daily_limit', '1000'),
    'sms_auto_send' => getSystemSetting('sms_auto_send', '0'),

    // 환율
    'usd_to_krw' => getSystemSetting('usd_to_krw_rate', '1400'),
    'auto_update_rate' => getSystemSetting('auto_update_rate', '0'),

    // 시스템 옵션
    'maintenance_mode' => getSystemSetting('maintenance_mode', '0'),
    'allow_registration' => getSystemSetting('allow_registration', '1'),
    'login_fail_limit' => getSystemSetting('login_fail_limit', '5'),
    'session_timeout' => getSystemSetting('session_timeout', '3600')
];

$pageTitle = '시스템 설정';
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo SITE_NAME; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .header {
            background: white;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            color: #2c3e50;
            font-size: 28px;
        }

        .header-actions {
            display: flex;
            gap: 12px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }

        .btn-secondary {
            background: white;
            color: #667eea;
            border: 2px solid #667eea;
        }

        .btn-secondary:hover {
            background: #667eea;
            color: white;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }

        .settings-form {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .settings-section {
            margin-bottom: 32px;
            padding-bottom: 32px;
            border-bottom: 2px solid #f0f0f0;
        }

        .settings-section:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }

        .section-title {
            font-size: 20px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-row.single {
            grid-template-columns: 1fr;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-size: 14px;
            font-weight: 600;
            color: #34495e;
            margin-bottom: 8px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 10px 14px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .form-group .input-suffix {
            position: relative;
        }

        .form-group .input-suffix input {
            padding-right: 50px;
        }

        .form-group .input-suffix span {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #7f8c8d;
            font-size: 14px;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 8px;
        }

        .checkbox-group input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }

        .checkbox-group label {
            margin: 0;
            cursor: pointer;
        }

        .alert {
            padding: 16px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            font-weight: 500;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            padding-top: 24px;
            border-top: 2px solid #f0f0f0;
        }

        .help-text {
            font-size: 12px;
            color: #7f8c8d;
            margin-top: 4px;
        }

        .sensitive-field {
            position: relative;
        }

        .sensitive-field input[type="password"] {
            font-family: monospace;
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }

            .header {
                flex-direction: column;
                gap: 16px;
            }
        }
    </style>
    <link rel="stylesheet" href="../assets/css/mobile.css">
    <script src="../assets/js/mobile-menu.js"></script>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>⚙️ <?php echo $pageTitle; ?></h1>
            <div class="header-actions">
                <a href="index.php" class="btn btn-secondary">대시보드로</a>
            </div>
        </div>

        <?php displayMessages(); ?>

        <form method="POST" class="settings-form">
            <input type="hidden" name="action" value="save_settings">

            <!-- 1. 기본 정보 -->
            <div class="settings-section">
                <h2 class="section-title">🏢 기본 정보</h2>
                <div class="form-row">
                    <div class="form-group">
                        <label for="company_name">회사명 *</label>
                        <input type="text" id="company_name" name="company_name" value="<?php echo clean($settings['company_name']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="ceo_name">대표자명</label>
                        <input type="text" id="ceo_name" name="ceo_name" value="<?php echo clean($settings['ceo_name']); ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="business_number">사업자등록번호</label>
                        <input type="text" id="business_number" name="business_number" value="<?php echo clean($settings['business_number']); ?>" placeholder="000-00-00000">
                    </div>
                    <div class="form-group">
                        <label for="company_phone">대표 전화번호</label>
                        <input type="text" id="company_phone" name="company_phone" value="<?php echo clean($settings['company_phone']); ?>" placeholder="02-0000-0000">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="company_email">대표 이메일</label>
                        <input type="email" id="company_email" name="company_email" value="<?php echo clean($settings['company_email']); ?>" placeholder="info@company.com">
                    </div>
                    <div class="form-group">
                        <label for="company_address">회사 주소</label>
                        <input type="text" id="company_address" name="company_address" value="<?php echo clean($settings['company_address']); ?>">
                    </div>
                </div>
            </div>

            <!-- 2. 정산 비율 설정 -->
            <div class="settings-section">
                <h2 class="section-title">💰 정산 비율 설정</h2>
                <div class="form-row">
                    <div class="form-group">
                        <label for="investor_share">투자자 배분율</label>
                        <div class="input-suffix">
                            <input type="number" id="investor_share" name="investor_share" value="<?php echo clean($settings['investor_share']); ?>" min="0" max="100" step="0.1" required>
                            <span>%</span>
                        </div>
                        <p class="help-text">실현손익에서 고정비를 뺀 금액의 투자자 배분 비율</p>
                    </div>
                    <div class="form-group">
                        <label for="company_share">본사 배분율</label>
                        <div class="input-suffix">
                            <input type="number" id="company_share" name="company_share" value="<?php echo clean($settings['company_share']); ?>" min="0" max="100" step="0.1" required>
                            <span>%</span>
                        </div>
                        <p class="help-text">실현손익에서 고정비를 뺀 금액의 본사 배분 비율</p>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="research_share">연구소 배분율</label>
                        <div class="input-suffix">
                            <input type="number" id="research_share" name="research_share" value="<?php echo clean($settings['research_share']); ?>" min="0" max="100" step="0.1" required>
                            <span>%</span>
                        </div>
                        <p class="help-text">본사 수익 중 연구소 배분 비율</p>
                    </div>
                    <div class="form-group">
                        <label for="headquarters_share">영업본부 배분율</label>
                        <div class="input-suffix">
                            <input type="number" id="headquarters_share" name="headquarters_share" value="<?php echo clean($settings['headquarters_share']); ?>" min="0" max="100" step="0.1" required>
                            <span>%</span>
                        </div>
                        <p class="help-text">본사 수익 중 영업본부 배분 비율</p>
                    </div>
                </div>
            </div>

            <!-- 3. 파트너 수수료율 -->
            <div class="settings-section">
                <h2 class="section-title">🤝 파트너 등급별 수수료율</h2>
                <div class="form-row">
                    <div class="form-group">
                        <label for="partner_basic_rate">BASIC 등급</label>
                        <div class="input-suffix">
                            <input type="number" id="partner_basic_rate" name="partner_basic_rate" value="<?php echo clean($settings['partner_basic_rate']); ?>" min="0" max="100" step="0.1" required>
                            <span>%</span>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="partner_pro_rate">PRO 등급</label>
                        <div class="input-suffix">
                            <input type="number" id="partner_pro_rate" name="partner_pro_rate" value="<?php echo clean($settings['partner_pro_rate']); ?>" min="0" max="100" step="0.1" required>
                            <span>%</span>
                        </div>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="partner_elite_rate">ELITE 등급</label>
                        <div class="input-suffix">
                            <input type="number" id="partner_elite_rate" name="partner_elite_rate" value="<?php echo clean($settings['partner_elite_rate']); ?>" min="0" max="100" step="0.1" required>
                            <span>%</span>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="partner_referral_rate">추천만 (Referral Only)</label>
                        <div class="input-suffix">
                            <input type="number" id="partner_referral_rate" name="partner_referral_rate" value="<?php echo clean($settings['partner_referral_rate']); ?>" min="0" max="100" step="0.1" required>
                            <span>%</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. 고정비 설정 -->
            <div class="settings-section">
                <h2 class="section-title">📊 고정비 설정</h2>
                <div class="form-row">
                    <div class="form-group">
                        <label for="fixed_cost_threshold">고정비 기준 금액</label>
                        <div class="input-suffix">
                            <input type="number" id="fixed_cost_threshold" name="fixed_cost_threshold" value="<?php echo clean($settings['fixed_cost_threshold']); ?>" min="0" step="0.01" required>
                            <span>USD</span>
                        </div>
                        <p class="help-text">실현손익이 이 금액 이하면 고정 금액, 초과하면 비율 적용</p>
                    </div>
                    <div class="form-group">
                        <label for="fixed_cost_low">기준 이하 고정비</label>
                        <div class="input-suffix">
                            <input type="number" id="fixed_cost_low" name="fixed_cost_low" value="<?php echo clean($settings['fixed_cost_low']); ?>" min="0" step="0.01" required>
                            <span>USD</span>
                        </div>
                        <p class="help-text">기준 금액 이하일 때 적용되는 고정 금액</p>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="fixed_cost_rate">기준 초과 고정비율</label>
                        <div class="input-suffix">
                            <input type="number" id="fixed_cost_rate" name="fixed_cost_rate" value="<?php echo clean($settings['fixed_cost_rate']); ?>" min="0" max="100" step="0.1" required>
                            <span>%</span>
                        </div>
                        <p class="help-text">기준 금액 초과 시 실현손익에 곱하는 비율</p>
                    </div>
                </div>
            </div>

            <!-- 5. 입금 계좌 정보 -->
            <div class="settings-section">
                <h2 class="section-title">🏦 입금 계좌 정보</h2>
                <div class="form-row">
                    <div class="form-group">
                        <label for="bank_name">은행명</label>
                        <input type="text" id="bank_name" name="bank_name" value="<?php echo clean($settings['bank_name']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="account_number">계좌번호</label>
                        <input type="text" id="account_number" name="account_number" value="<?php echo clean($settings['account_number']); ?>" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="account_holder">예금주</label>
                        <input type="text" id="account_holder" name="account_holder" value="<?php echo clean($settings['account_holder']); ?>" required>
                    </div>
                </div>
            </div>

            <!-- 6. SMS 설정 -->
            <div class="settings-section">
                <h2 class="section-title">📱 SMS 설정</h2>
                <div class="form-row">
                    <div class="form-group">
                        <label for="sms_sender_number">발신번호</label>
                        <input type="text" id="sms_sender_number" name="sms_sender_number" value="<?php echo clean($settings['sms_sender_number']); ?>" placeholder="010-0000-0000">
                        <p class="help-text">SMS 발송 시 사용할 발신번호</p>
                    </div>
                    <div class="form-group sensitive-field">
                        <label for="sms_api_key">SMS API 키</label>
                        <input type="password" id="sms_api_key" name="sms_api_key" value="<?php echo clean($settings['sms_api_key']); ?>" placeholder="API 키 입력">
                        <p class="help-text">알리고, 문자나라 등의 SMS API 키</p>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="sms_daily_limit">일일 발송 한도</label>
                        <div class="input-suffix">
                            <input type="number" id="sms_daily_limit" name="sms_daily_limit" value="<?php echo clean($settings['sms_daily_limit']); ?>" min="0">
                            <span>건</span>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>SMS 자동 발송</label>
                        <div class="checkbox-group">
                            <input type="checkbox" id="sms_auto_send" name="sms_auto_send" value="1" <?php echo $settings['sms_auto_send'] == '1' ? 'checked' : ''; ?>>
                            <label for="sms_auto_send">정산 완료 시 자동으로 SMS 발송</label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 7. 환율 설정 -->
            <div class="settings-section">
                <h2 class="section-title">💱 환율 설정</h2>
                <div class="form-row">
                    <div class="form-group">
                        <label for="usd_to_krw">USD → KRW 환율</label>
                        <div class="input-suffix">
                            <input type="number" id="usd_to_krw" name="usd_to_krw" value="<?php echo clean($settings['usd_to_krw']); ?>" min="0" step="0.01" required readonly style="background: #f8f9fa;">
                            <span>원</span>
                        </div>
                        <p class="help-text">
                            실시간 API에서 자동으로 업데이트됩니다.
                            마지막 업데이트: <?php
                                $rateInfo = getExchangeRate();
                                echo date('Y.m.d H:i', strtotime($rateInfo['updated_at']));
                            ?>
                            <button type="button" onclick="updateExchangeRateNow()" style="margin-left: 10px; padding: 4px 12px; background: #667eea; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 12px; font-weight: 600;">지금 업데이트</button>
                        </p>
                    </div>
                    <div class="form-group">
                        <label>환율 자동 업데이트</label>
                        <div class="checkbox-group">
                            <input type="checkbox" id="auto_update_rate" name="auto_update_rate" value="1" <?php echo $settings['auto_update_rate'] == '1' ? 'checked' : ''; ?>>
                            <label for="auto_update_rate">크론잡으로 매일 자동 업데이트 (이미 활성화됨)</label>
                        </div>
                        <p class="help-text" style="margin-left: 28px;">매일 오전 9시에 자동으로 환율이 업데이트됩니다.</p>
                    </div>
                </div>
            </div>

            <!-- 8. 시스템 옵션 -->
            <div class="settings-section">
                <h2 class="section-title">🔧 시스템 옵션</h2>
                <div class="form-row">
                    <div class="form-group">
                        <label>유지보수 모드</label>
                        <div class="checkbox-group">
                            <input type="checkbox" id="maintenance_mode" name="maintenance_mode" value="1" <?php echo $settings['maintenance_mode'] == '1' ? 'checked' : ''; ?>>
                            <label for="maintenance_mode">유지보수 모드 활성화 (관리자만 접속 가능)</label>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>신규 회원 가입</label>
                        <div class="checkbox-group">
                            <input type="checkbox" id="allow_registration" name="allow_registration" value="1" <?php echo $settings['allow_registration'] == '1' ? 'checked' : ''; ?>>
                            <label for="allow_registration">신규 회원 가입 허용</label>
                        </div>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="login_fail_limit">로그인 실패 제한</label>
                        <div class="input-suffix">
                            <input type="number" id="login_fail_limit" name="login_fail_limit" value="<?php echo clean($settings['login_fail_limit']); ?>" min="1" max="10">
                            <span>회</span>
                        </div>
                        <p class="help-text">이 횟수만큼 로그인 실패 시 계정 잠금</p>
                    </div>
                    <div class="form-group">
                        <label for="session_timeout">세션 타임아웃</label>
                        <div class="input-suffix">
                            <input type="number" id="session_timeout" name="session_timeout" value="<?php echo clean($settings['session_timeout']); ?>" min="300" step="60">
                            <span>초</span>
                        </div>
                        <p class="help-text">자동 로그아웃까지의 시간 (기본: 3600초 = 1시간)</p>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <a href="index.php" class="btn btn-secondary">취소</a>
                <button type="submit" class="btn btn-primary">💾 설정 저장</button>
            </div>
        </form>
    </div>

    <script>
        // 투자자/본사 배분율 합계 체크
        const investorShare = document.getElementById('investor_share');
        const companyShare = document.getElementById('company_share');

        function checkShareSum() {
            const total = parseFloat(investorShare.value || 0) + parseFloat(companyShare.value || 0);
            if (total !== 100) {
                investorShare.setCustomValidity('투자자와 본사 배분율의 합은 100%여야 합니다.');
                companyShare.setCustomValidity('투자자와 본사 배분율의 합은 100%여야 합니다.');
            } else {
                investorShare.setCustomValidity('');
                companyShare.setCustomValidity('');
            }
        }

        investorShare.addEventListener('input', checkShareSum);
        companyShare.addEventListener('input', checkShareSum);

        // 연구소/영업본부 배분율 합계 체크
        const researchShare = document.getElementById('research_share');
        const headquartersShare = document.getElementById('headquarters_share');

        function checkCompanyShareSum() {
            const total = parseFloat(researchShare.value || 0) + parseFloat(headquartersShare.value || 0);
            if (total !== 100) {
                researchShare.setCustomValidity('연구소와 영업본부 배분율의 합은 100%여야 합니다.');
                headquartersShare.setCustomValidity('연구소와 영업본부 배분율의 합은 100%여야 합니다.');
            } else {
                researchShare.setCustomValidity('');
                headquartersShare.setCustomValidity('');
            }
        }

        researchShare.addEventListener('input', checkCompanyShareSum);
        headquartersShare.addEventListener('input', checkCompanyShareSum);

        // 폼 제출 시 최종 검증
        document.querySelector('form').addEventListener('submit', function(e) {
            checkShareSum();
            checkCompanyShareSum();
        });

        // 환율 즉시 업데이트
        function updateExchangeRateNow() {
            const button = event.target;
            const originalText = button.textContent;
            button.disabled = true;
            button.textContent = '업데이트 중...';

            fetch('update_exchange_rate_ajax.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('환율이 업데이트되었습니다.\n새 환율: ' + Number(data.rate).toLocaleString() + '원');
                        location.reload();
                    } else {
                        alert('환율 업데이트 실패: ' + (data.message || '알 수 없는 오류'));
                        button.disabled = false;
                        button.textContent = originalText;
                    }
                })
                .catch(error => {
                    alert('환율 업데이트 중 오류가 발생했습니다.');
                    console.error('Error:', error);
                    button.disabled = false;
                    button.textContent = originalText;
                });
        }
    </script>
</body>
</html>
