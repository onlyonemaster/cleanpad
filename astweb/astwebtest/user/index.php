<?php
/**
 * 회원 메인 페이지 (역할별 대시보드 라우팅 - 다중 역할 지원)
 */
require_once __DIR__ . '/../config/config.php';

// 세션 디버깅
error_log("Index.php - Session ID: " . session_id());
error_log("Index.php - Session data: " . print_r($_SESSION, true));
error_log("Index.php - isLoggedIn: " . (isLoggedIn() ? "YES" : "NO"));
// 로그인 필수
requireLogin();

$currentUser = getCurrentUser();

if (!$currentUser) {
    redirectTo(SITE_URL . '/user/login.php');
}

try {
    $pdo = getDB();

    // 사용자의 모든 역할 확인
    $roles = [];

    // 기본 role
    $roles[] = $currentUser['role'];

    // 투자자 여부 확인
    $stmt = $pdo->prepare("SELECT investor_id FROM investors WHERE member_id = ?");
    $stmt->execute([$currentUser['member_id']]);
    if ($stmt->fetch()) {
        if (!in_array('investor', $roles)) {
            $roles[] = 'investor';
        }
    }

    // 역할 전환 요청 처리
    if (isset($_GET['switch_to']) && in_array($_GET['switch_to'], $roles)) {
        $switchTo = $_GET['switch_to'];
    } else {
        // 기본 역할로 리다이렉트
        $switchTo = $currentUser['role'];
    }

    // 역할별 대시보드로 리다이렉트 (다중 역할인 경우 선택 화면)
    if (count($roles) > 1 && !isset($_GET['switch_to'])) {
        // 다중 역할 선택 화면 표시
        ?>
        <!DOCTYPE html>
        <html lang="ko">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>역할 선택 - <?php echo SITE_NAME; ?></title>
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
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    padding: 20px;
                }

                .container {
                    max-width: 800px;
                    width: 100%;
                }

                .header {
                    text-align: center;
                    color: white;
                    margin-bottom: 40px;
                }

                .header h1 {
                    font-size: 32px;
                    margin-bottom: 12px;
                }

                .header p {
                    font-size: 16px;
                    opacity: 0.9;
                }

                .roles-grid {
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                    gap: 20px;
                }

                .role-card {
                    background: white;
                    border-radius: 16px;
                    padding: 32px;
                    text-align: center;
                    text-decoration: none;
                    color: #2c3e50;
                    transition: all 0.3s;
                    box-shadow: 0 4px 16px rgba(0,0,0,0.1);
                }

                .role-card:hover {
                    transform: translateY(-8px);
                    box-shadow: 0 8px 24px rgba(0,0,0,0.15);
                }

                .role-icon {
                    font-size: 64px;
                    margin-bottom: 16px;
                }

                .role-title {
                    font-size: 20px;
                    font-weight: 700;
                    margin-bottom: 8px;
                }

                .role-desc {
                    font-size: 14px;
                    color: #7f8c8d;
                }

                .logout-btn {
                    display: block;
                    text-align: center;
                    color: white;
                    text-decoration: none;
                    margin-top: 24px;
                    font-size: 14px;
                    opacity: 0.8;
                    transition: opacity 0.3s;
                }

                .logout-btn:hover {
                    opacity: 1;
                }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>👋 환영합니다, <?php echo htmlspecialchars($currentUser['username']); ?>님</h1>
                    <p>원하시는 역할을 선택해주세요</p>
                </div>

                <div class="roles-grid">
                    <?php if (in_array('investor', $roles)): ?>
                        <a href="?switch_to=investor" class="role-card">
                            <div class="role-icon">💼</div>
                            <div class="role-title">투자자</div>
                            <div class="role-desc">내 투자 내역 확인</div>
                        </a>
                    <?php endif; ?>

                    <?php if (in_array('partner', $roles)): ?>
                        <a href="?switch_to=partner" class="role-card">
                            <div class="role-icon">🤝</div>
                            <div class="role-title">파트너</div>
                            <div class="role-desc">소속 투자자 관리</div>
                        </a>
                    <?php endif; ?>

                    <?php if (in_array('headquarters', $roles)): ?>
                        <a href="?switch_to=headquarters" class="role-card">
                            <div class="role-icon">🏢</div>
                            <div class="role-title">영업본부</div>
                            <div class="role-desc">파트너 및 투자자 관리</div>
                        </a>
                    <?php endif; ?>

                    <?php if (in_array('admin', $roles)): ?>
                        <a href="<?php echo SITE_URL; ?>/admin/index.php" class="role-card">
                            <div class="role-icon">⚙️</div>
                            <div class="role-title">관리자</div>
                            <div class="role-desc">시스템 관리</div>
                        </a>
                    <?php endif; ?>
                </div>

                <a href="<?php echo SITE_URL; ?>/user/logout.php" class="logout-btn">로그아웃</a>
            </div>
        </body>
        </html>
        <?php
        exit;
    }

    // 단일 역할 또는 역할 선택 완료 시 해당 대시보드로 리다이렉트
    switch ($switchTo) {
        case 'admin':
            redirectTo(SITE_URL . '/admin/index.php?PHPSESSID=' . session_id());
            break;
        case 'investor':
            redirectTo(SITE_URL . '/user/investor_dashboard.php?PHPSESSID=' . session_id());
            break;
        case 'partner':
            redirectTo(SITE_URL . '/user/partner_dashboard.php?PHPSESSID=' . session_id());
            break;
        case 'headquarters':
            redirectTo(SITE_URL . '/user/headquarters_dashboard.php?PHPSESSID=' . session_id());
            break;
        default:
            die('알 수 없는 사용자 역할입니다.');
    }

} catch (PDOException $e) {
    error_log("역할 확인 오류: " . $e->getMessage());
    die('역할 확인 중 오류가 발생했습니다.');
}
