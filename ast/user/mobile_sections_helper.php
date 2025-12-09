<!-- 모바일 섹션 자동 분리 스크립트 -->
<script>
// 페이지 로드 후 섹션 자동 생성
document.addEventListener('DOMContentLoaded', function() {
    console.log('Auto-creating mobile sections...');

    // 메인 컨테이너 찾기
    const mainContent = document.querySelector('.main-content') || document.querySelector('.container');

    if (!mainContent) {
        console.warn('Main content not found');
        return;
    }

    // 기존 섹션이 이미 있으면 스킵
    if (document.querySelector('[data-section-content]')) {
        console.log('Sections already exist');
        return;
    }

    // 주요 요소들 찾기
    const statsGrid = document.querySelector('.stats-grid');
    const cards = document.querySelectorAll('.card');

    console.log('Found stats grid:', statsGrid);
    console.log('Found cards:', cards.length);

    // 홈 섹션: 통계 카드들
    if (statsGrid) {
        const homeSection = document.createElement('div');
        homeSection.setAttribute('data-section-content', 'home');
        homeSection.style.display = 'block';

        // 통계 그리드를 홈 섹션으로 래핑
        statsGrid.parentNode.insertBefore(homeSection, statsGrid);
        homeSection.appendChild(statsGrid);

        console.log('Home section created');
    }

    // 섹션별로 카드 분류
    const settlementCards = [];
    const profitCards = [];
    const myinfoCards = [];

    cards.forEach((card, index) => {
        const title = card.querySelector('.card-title');
        if (!title) return;

        const titleText = title.textContent.trim();
        console.log('Card title:', titleText);

        if (titleText.includes('최근 정산') || titleText.includes('정산 내역')) {
            settlementCards.push(card);
        }
        else if (titleText.includes('월별 수익') || titleText.includes('차트') || titleText.includes('추이')) {
            profitCards.push(card);
        }
        else if (titleText.includes('투자자 정보') || titleText.includes('내 정보') || titleText.includes('프로필')) {
            myinfoCards.push(card);
        }
    });

    // 정산내역 섹션 생성
    if (settlementCards.length > 0) {
        const settlementsSection = document.createElement('div');
        settlementsSection.setAttribute('data-section-content', 'settlements');
        settlementsSection.style.display = 'none';

        settlementCards.forEach(card => {
            settlementsSection.appendChild(card.cloneNode(true));
            card.style.display = 'none'; // 원본 숨김
        });

        mainContent.appendChild(settlementsSection);
        console.log('Settlements section created with', settlementCards.length, 'cards');
    }

    // 수익현황 섹션 생성
    if (profitCards.length > 0) {
        const profitSection = document.createElement('div');
        profitSection.setAttribute('data-section-content', 'profit');
        profitSection.style.display = 'none';

        profitCards.forEach(card => {
            profitSection.appendChild(card.cloneNode(true));
            card.style.display = 'none'; // 원본 숨김
        });

        mainContent.appendChild(profitSection);
        console.log('Profit section created with', profitCards.length, 'cards');
    }

    // 내정보 섹션 생성
    if (myinfoCards.length > 0) {
        const myinfoSection = document.createElement('div');
        myinfoSection.setAttribute('data-section-content', 'myinfo');
        myinfoSection.style.display = 'none';

        myinfoCards.forEach(card => {
            myinfoSection.appendChild(card.cloneNode(true));
            card.style.display = 'none'; // 원본 숨김
        });

        mainContent.appendChild(myinfoSection);
        console.log('MyInfo section created with', myinfoCards.length, 'cards');
    }

    // 파트너 페이지 처리
    if (window.location.pathname.includes('partner_dashboard')) {
        const investorCards = [];
        const commissionCards = [];
        const partnerInfoCards = [];

        cards.forEach(card => {
            const title = card.querySelector('.card-title');
            if (!title) return;
            const titleText = title.textContent.trim();

            if (titleText.includes('투자자') || titleText.includes('소속')) {
                investorCards.push(card);
            }
            else if (titleText.includes('수수료') || titleText.includes('보상') || titleText.includes('정산')) {
                commissionCards.push(card);
            }
            else if (titleText.includes('파트너 정보') || titleText.includes('내 정보')) {
                partnerInfoCards.push(card);
            }
        });

        if (investorCards.length > 0) {
            const investorsSection = document.createElement('div');
            investorsSection.setAttribute('data-section-content', 'investors');
            investorsSection.style.display = 'none';
            investorCards.forEach(card => {
                investorsSection.appendChild(card.cloneNode(true));
                card.style.display = 'none';
            });
            mainContent.appendChild(investorsSection);
            console.log('Investors section created');
        }

        if (commissionCards.length > 0) {
            const commissionSection = document.createElement('div');
            commissionSection.setAttribute('data-section-content', 'commission');
            commissionSection.style.display = 'none';
            commissionCards.forEach(card => {
                commissionSection.appendChild(card.cloneNode(true));
                card.style.display = 'none';
            });
            mainContent.appendChild(commissionSection);
            console.log('Commission section created');
        }

        if (partnerInfoCards.length > 0) {
            const myinfoSection = document.createElement('div');
            myinfoSection.setAttribute('data-section-content', 'myinfo');
            myinfoSection.style.display = 'none';
            partnerInfoCards.forEach(card => {
                myinfoSection.appendChild(card.cloneNode(true));
                card.style.display = 'none';
            });
            mainContent.appendChild(myinfoSection);
            console.log('Partner MyInfo section created');
        }
    }

    // 영업본부 페이지 처리
    if (window.location.pathname.includes('headquarters_dashboard')) {
        const partnerCards = [];
        const performanceCards = [];
        const hqInfoCards = [];

        cards.forEach(card => {
            const title = card.querySelector('.card-title');
            if (!title) return;
            const titleText = title.textContent.trim();

            if (titleText.includes('파트너') || titleText.includes('소속')) {
                partnerCards.push(card);
            }
            else if (titleText.includes('실적') || titleText.includes('통계') || titleText.includes('정산')) {
                performanceCards.push(card);
            }
            else if (titleText.includes('영업본부 정보') || titleText.includes('내 정보')) {
                hqInfoCards.push(card);
            }
        });

        if (partnerCards.length > 0) {
            const partnersSection = document.createElement('div');
            partnersSection.setAttribute('data-section-content', 'partners');
            partnersSection.style.display = 'none';
            partnerCards.forEach(card => {
                partnersSection.appendChild(card.cloneNode(true));
                card.style.display = 'none';
            });
            mainContent.appendChild(partnersSection);
            console.log('Partners section created');
        }

        if (performanceCards.length > 0) {
            const performanceSection = document.createElement('div');
            performanceSection.setAttribute('data-section-content', 'performance');
            performanceSection.style.display = 'none';
            performanceCards.forEach(card => {
                performanceSection.appendChild(card.cloneNode(true));
                card.style.display = 'none';
            });
            mainContent.appendChild(performanceSection);
            console.log('Performance section created');
        }

        if (hqInfoCards.length > 0) {
            const myinfoSection = document.createElement('div');
            myinfoSection.setAttribute('data-section-content', 'myinfo');
            myinfoSection.style.display = 'none';
            hqInfoCards.forEach(card => {
                myinfoSection.appendChild(card.cloneNode(true));
                card.style.display = 'none';
            });
            mainContent.appendChild(myinfoSection);
            console.log('HQ MyInfo section created');
        }
    }

    console.log('Section auto-creation completed');
});
</script>
