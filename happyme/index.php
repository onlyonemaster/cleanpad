<?php
/**
 * 해피미(HappyMe) - 메인 랜딩 페이지
 */
require_once 'config/config.php';

// 이미 로그인된 경우 대시보드로
if (isLoggedIn()) {
    header('Location: user/dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - 따뜻한 마음으로 함께하는 공간</title>
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>/style.css">
    <style>
        .hero {
            background: var(--gradient-warm);
            color: white;
            padding: 5rem 0;
            text-align: center;
        }

        .hero h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
            animation: fadeIn 1s ease;
        }

        .hero p {
            font-size: 1.25rem;
            opacity: 0.9;
            margin-bottom: 2rem;
            animation: fadeIn 1.5s ease;
        }

        .features {
            padding: 4rem 0;
        }

        .feature-card {
            text-align: center;
            padding: 2rem;
        }

        .feature-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
            display: block;
        }

        .stats-section {
            background: var(--bg-secondary);
            padding: 3rem 0;
        }
    </style>
</head>
<body>
    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <h1 class="logo" style="font-size: 4rem; justify-content: center; margin-bottom: 2rem;">
                <span class="logo-icon">💝</span>
                <?php echo SITE_NAME; ?>
            </h1>
            <p>따뜻한 마음으로 함께 성장하는 네트워크</p>
            <p>건강과 행복을 나누며, 함께 풍요로운 미래를 만들어갑니다</p>

            <div class="d-flex gap-3" style="justify-content: center; margin-top: 2rem;">
                <a href="user/register.php" class="btn btn-lg" style="background: white; color: var(--primary-color);">
                    회원가입
                </a>
                <a href="user/login.php" class="btn btn-lg btn-outline" style="border-color: white; color: white;">
                    로그인
                </a>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features">
        <div class="container">
            <h2 class="text-center mb-4" style="font-size: 2.5rem; color: var(--text-primary);">
                해피미의 특별함
            </h2>

            <div class="grid grid-4">
                <div class="feature-card card">
                    <span class="feature-icon">🌟</span>
                    <h3 style="margin-bottom: 1rem;">공정한 보상</h3>
                    <p style="color: var(--text-secondary);">
                        투명한 수당 시스템으로 노력한 만큼 정당한 보상을 받으세요
                    </p>
                </div>

                <div class="feature-card card">
                    <span class="feature-icon">🤝</span>
                    <h3 style="margin-bottom: 1rem;">함께 성장</h3>
                    <p style="color: var(--text-secondary);">
                        네트워크를 통해 서로 돕고 함께 성장하는 커뮤니티
                    </p>
                </div>

                <div class="feature-card card">
                    <span class="feature-icon">📊</span>
                    <h3 style="margin-bottom: 1rem;">실시간 관리</h3>
                    <p style="color: var(--text-secondary);">
                        실시간으로 실적과 수당을 확인하고 관리할 수 있습니다
                    </p>
                </div>

                <div class="feature-card card">
                    <span class="feature-icon">💝</span>
                    <h3 style="margin-bottom: 1rem;">프리미엄 제품</h3>
                    <p style="color: var(--text-secondary);">
                        엄선된 건강식품으로 건강과 웰빙을 책임집니다
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats-section">
        <div class="container">
            <div class="grid grid-4">
                <div class="text-center">
                    <div style="font-size: 3rem; font-weight: 700; color: var(--primary-color); margin-bottom: 0.5rem;">
                        10,000+
                    </div>
                    <div style="color: var(--text-secondary);">회원 수</div>
                </div>

                <div class="text-center">
                    <div style="font-size: 3rem; font-weight: 700; color: var(--primary-color); margin-bottom: 0.5rem;">
                        50+
                    </div>
                    <div style="color: var(--text-secondary);">프리미엄 제품</div>
                </div>

                <div class="text-center">
                    <div style="font-size: 3rem; font-weight: 700; color: var(--primary-color); margin-bottom: 0.5rem;">
                        98%
                    </div>
                    <div style="color: var(--text-secondary);">만족도</div>
                </div>

                <div class="text-center">
                    <div style="font-size: 3rem; font-weight: 700; color: var(--primary-color); margin-bottom: 0.5rem;">
                        24/7
                    </div>
                    <div style="color: var(--text-secondary);">고객 지원</div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="features">
        <div class="container">
            <div class="card text-center" style="background: var(--gradient-warm); color: white; padding: 3rem;">
                <h2 style="font-size: 2.5rem; margin-bottom: 1rem;">
                    지금 시작하세요!
                </h2>
                <p style="font-size: 1.25rem; opacity: 0.9; margin-bottom: 2rem;">
                    해피미와 함께 새로운 기회를 만나보세요
                </p>
                <div>
                    <a href="user/register.php" class="btn btn-lg" style="background: white; color: var(--primary-color);">
                        무료 회원가입
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer style="background: var(--text-primary); color: white; padding: 2rem 0; text-align: center;">
        <div class="container">
            <p style="margin: 0; opacity: 0.8;">
                © 2025 <?php echo SITE_NAME; ?>. All rights reserved.
            </p>
            <p style="margin-top: 0.5rem; opacity: 0.6; font-size: 0.875rem;">
                고객센터: 1588-0000 | 이메일: <?php echo SITE_EMAIL; ?>
            </p>
        </div>
    </footer>
</body>
</html>
