/**
 * AST 모바일 메뉴 JavaScript
 */

// 관리자 페이지 - 햄버거 메뉴
function initAdminMobileMenu() {
    console.log('Initializing admin mobile menu...');

    // 햄버거 버튼이 없으면 생성
    if (!document.querySelector('.hamburger-menu')) {
        console.log('Creating hamburger button...');
        const hamburger = document.createElement('button');
        hamburger.className = 'hamburger-menu';
        hamburger.setAttribute('aria-label', '메뉴');
        hamburger.innerHTML = '<span></span><span></span><span></span>';
        document.body.insertBefore(hamburger, document.body.firstChild);

        // 오버레이 생성
        const overlay = document.createElement('div');
        overlay.className = 'mobile-menu-overlay';
        document.body.appendChild(overlay);

        // 사이드바에 active 클래스 토글
        hamburger.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            console.log('Hamburger clicked!');

            const sidebar = document.querySelector('.sidebar');
            console.log('Sidebar found:', sidebar);

            if (sidebar) {
                const isActive = hamburger.classList.toggle('active');
                sidebar.classList.toggle('active');
                overlay.classList.toggle('active');

                console.log('Menu active:', isActive);

                // body 스크롤 방지
                if (isActive) {
                    document.body.style.overflow = 'hidden';
                } else {
                    document.body.style.overflow = '';
                }
            } else {
                console.error('Sidebar not found!');
            }
        });

        // 오버레이 클릭 시 메뉴 닫기
        overlay.addEventListener('click', function() {
            hamburger.classList.remove('active');
            document.querySelector('.sidebar').classList.remove('active');
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        });

        // 메뉴 아이템 클릭 시 메뉴 닫기 (모바일에서만)
        if (window.innerWidth <= 768) {
            const menuItems = document.querySelectorAll('.sidebar .menu-item');
            menuItems.forEach(item => {
                item.addEventListener('click', function() {
                    hamburger.classList.remove('active');
                    document.querySelector('.sidebar').classList.remove('active');
                    overlay.classList.remove('active');
                    document.body.style.overflow = '';
                });
            });
        }
    }
}

// 회원 페이지 - 하단 네비게이션
function initUserBottomNav() {
    console.log('Initializing user bottom nav...');

    // 현재 페이지 확인
    const currentPath = window.location.pathname;
    const currentPage = currentPath.split('/').pop().replace('.php', '');

    // 하단 네비게이션이 없으면 생성
    if (!document.querySelector('.bottom-nav')) {
        const bottomNav = document.createElement('div');
        bottomNav.className = 'bottom-nav';

        // 역할별 메뉴 구성
        let navItems = [];

        // 투자자 메뉴
        if (currentPath.includes('investor_dashboard')) {
            navItems = [
                { icon: '🏠', label: '홈', section: 'home' },
                { icon: '💰', label: '정산내역', section: 'settlements' },
                { icon: '📊', label: '수익현황', section: 'profit' },
                { icon: '👤', label: '내정보', section: 'myinfo' }
            ];
        }
        // 파트너 메뉴
        else if (currentPath.includes('partner_dashboard')) {
            navItems = [
                { icon: '🏠', label: '홈', section: 'home' },
                { icon: '👥', label: '투자자', section: 'investors' },
                { icon: '💵', label: '수수료', section: 'commission' },
                { icon: '👤', label: '내정보', section: 'myinfo' }
            ];
        }
        // 영업본부 메뉴
        else if (currentPath.includes('headquarters_dashboard')) {
            navItems = [
                { icon: '🏠', label: '홈', section: 'home' },
                { icon: '🤝', label: '파트너', section: 'partners' },
                { icon: '📈', label: '실적', section: 'performance' },
                { icon: '👤', label: '내정보', section: 'myinfo' }
            ];
        }
        // 기본 메뉴
        else {
            navItems = [
                { icon: '🏠', label: '홈', section: 'home' },
                { icon: '📊', label: '대시보드', section: 'dashboard' },
                { icon: '👤', label: '내정보', section: 'myinfo' }
            ];
        }

        // 네비게이션 HTML 생성
        let navHTML = '<div class="bottom-nav-container">';
        navItems.forEach((item, index) => {
            const isActive = index === 0 ? 'active' : '';
            navHTML += `
                <button type="button" data-section="${item.section}" class="bottom-nav-item ${isActive}">
                    <div class="bottom-nav-icon">${item.icon}</div>
                    <div class="bottom-nav-label">${item.label}</div>
                </button>
            `;
        });
        navHTML += '</div>';

        bottomNav.innerHTML = navHTML;
        document.body.appendChild(bottomNav);

        // body에 user-page 클래스 추가 (CSS 적용용)
        document.body.classList.add('user-page');

        // 네비게이션 클릭 이벤트
        setupBottomNavigation();

        // 초기 섹션 표시 (홈만 표시)
        showSection('home');
    }
}

// 하단 네비게이션 클릭 처리
function setupBottomNavigation() {
    const navItems = document.querySelectorAll('.bottom-nav-item');

    navItems.forEach(item => {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            console.log('Nav item clicked:', this.dataset.section);

            // 모든 아이템에서 active 제거
            navItems.forEach(nav => nav.classList.remove('active'));

            // 현재 아이템에 active 추가
            this.classList.add('active');

            // 해당 섹션 표시
            const section = this.dataset.section;
            
            // window.showSection이 있으면 사용 (페이지별 커스텀 로직)
            if (typeof window.showSection === 'function') {
                window.showSection(section);
            } else {
                showSection(section);
            }
        });
    });
}

// 섹션 표시/숨김
function showSection(sectionName) {
    console.log('Showing section:', sectionName);

    // 모든 섹션 숨김
    const sections = document.querySelectorAll('[data-section-content]');
    sections.forEach(section => {
        section.style.display = 'none';
    });

    // 해당 섹션만 표시
    const targetSection = document.querySelector(`[data-section-content="${sectionName}"]`);
    if (targetSection) {
        targetSection.style.display = 'block';
        console.log('Section found and displayed:', sectionName);
    } else {
        console.warn('Section not found:', sectionName);
        // 섹션이 없으면 모든 컨텐츠 표시
        sections.forEach(section => {
            section.style.display = 'block';
        });
    }

    // 페이지 맨 위로 스크롤
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

// 테이블 가로 스크롤 래퍼 추가
function initTableMobileWrapper() {
    const tables = document.querySelectorAll('table');
    tables.forEach(table => {
        // 이미 래퍼가 있는지 확인
        if (!table.parentElement.classList.contains('table-container')) {
            const wrapper = document.createElement('div');
            wrapper.className = 'table-container';
            table.parentNode.insertBefore(wrapper, table);
            wrapper.appendChild(table);
        }
    });
}

// 뷰포트 메타 태그 확인 및 추가
function ensureViewportMeta() {
    if (!document.querySelector('meta[name="viewport"]')) {
        const meta = document.createElement('meta');
        meta.name = 'viewport';
        meta.content = 'width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes';
        document.head.appendChild(meta);
    }
}

// 리사이즈 이벤트 핸들러
function handleResize() {
    const width = window.innerWidth;

    // 데스크톱으로 전환 시 모바일 메뉴 초기화
    if (width > 768) {
        const hamburger = document.querySelector('.hamburger-menu');
        const sidebar = document.querySelector('.sidebar');
        const overlay = document.querySelector('.mobile-menu-overlay');

        if (hamburger) hamburger.classList.remove('active');
        if (sidebar) sidebar.classList.remove('active');
        if (overlay) overlay.classList.remove('active');
        document.body.style.overflow = '';
    }
}

// 초기화
document.addEventListener('DOMContentLoaded', function() {
    // 뷰포트 메타 태그 확인
    ensureViewportMeta();

    // 테이블 래퍼 추가
    initTableMobileWrapper();

    // 페이지 타입에 따라 메뉴 초기화
    const isAdminPage = window.location.pathname.includes('/admin/');
    const isUserPage = window.location.pathname.includes('/user/');

    if (isAdminPage) {
        // 관리자 페이지 - 햄버거 메뉴
        initAdminMobileMenu();
    } else if (isUserPage) {
        // 회원 페이지 - 하단 네비게이션
        initUserBottomNav();
    }

    // 리사이즈 이벤트
    let resizeTimer;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(handleResize, 250);
    });
});

// 페이지 전환 시에도 초기화 (SPA 방식인 경우)
if ('navigation' in window) {
    window.navigation.addEventListener('navigate', function() {
        setTimeout(() => {
            initTableMobileWrapper();
        }, 100);
    });
}
