<!-- 모바일 섹션 자동 분리 스크립트 v3.1 - Original Element Hiding Fix (<?php echo time(); ?>) -->
<script>
// 페이지 로드 후 섹션 자동 생성
document.addEventListener('DOMContentLoaded', function() {
    console.log('=== Mobile Sections Helper v3.1 - Original Element Hiding Fix ===');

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

    const currentPath = window.location.pathname;
    console.log('Current page:', currentPath);

    // 모든 주요 요소 찾기
    const statsGrid = document.querySelector('.stats-grid');
    const contentGrid = document.querySelector('.content-grid');

    // .card 선택 시 stats-grid 내부는 제외 (stat-card와 혼동 방지)
    const allCards = Array.from(document.querySelectorAll('.card')).filter(card => {
        // stats-grid 내부가 아닌 카드만 선택
        return !card.closest('.stats-grid');
    });

    // .table-container도 선택 (소속 투자자 목록, 최근 정산 내역 등)
    const allTableContainers = Array.from(document.querySelectorAll('.table-container'));

    const allElements = Array.from(mainContent.children);

    console.log('Stats grid found:', !!statsGrid);
    console.log('Content grid found:', !!contentGrid);
    console.log('Total cards (excluding stat-cards):', allCards.length);
    console.log('Total table-containers:', allTableContainers.length);

    // 모든 카드 제목 출력
    allCards.forEach((card, i) => {
        const title = card.querySelector('.card-title');
        console.log(`Card ${i}:`, title ? title.textContent.trim() : 'No title');
    });

    // 파트너 대시보드
    if (currentPath.includes('partner_dashboard')) {
        console.log('Processing Partner Dashboard');

        // 섹션별 요소 수집
        const homeElements = [];
        const investorsElements = [];
        const commissionElements = [];
        const myinfoElements = [];

        // 홈 섹션: 통계 그리드
        if (statsGrid) {
            homeElements.push(statsGrid);
        }

        // content-grid 내부의 카드들을 개별 분류
        if (contentGrid) {
            const cardsInGrid = Array.from(contentGrid.querySelectorAll('.card'));
            cardsInGrid.forEach(card => {
                const title = card.querySelector('.card-title');
                if (!title) return;
                const titleText = title.textContent.trim();
                console.log('Card in content-grid:', titleText);

                // 월별 수익 추이 -> 수수료 섹션
                if (titleText.includes('월별 수익') || titleText.includes('추이')) {
                    commissionElements.push(card);
                }
                // 파트너 정보 -> 내정보 섹션
                else if (titleText.includes('파트너 정보')) {
                    myinfoElements.push(card);
                }
            });
        }

        // content-grid 외부의 개별 카드들 분류
        allCards.forEach(card => {
            // content-grid 내부 카드는 스킵
            if (contentGrid && contentGrid.contains(card)) return;

            const title = card.querySelector('.card-title');
            if (!title) return;
            const titleText = title.textContent.trim();
            console.log('Card outside content-grid:', titleText);

            // 소속 투자자 목록 -> 투자자 섹션만
            if (titleText.includes('소속 투자자')) {
                investorsElements.push(card);
            }
            // 최근 정산 내역 -> 수수료 섹션만
            else if (titleText.includes('최근 정산')) {
                commissionElements.push(card);
            }
        });

        // table-container들 분류
        allTableContainers.forEach(container => {
            const title = container.querySelector('.card-title, h2, h3');
            if (!title) return;
            const titleText = title.textContent.trim();
            console.log('Table container:', titleText);

            // 소속 투자자 목록 -> 투자자 섹션만
            if (titleText.includes('소속 투자자')) {
                investorsElements.push(container);
            }
            // 최근 정산 내역 -> 수수료 섹션만
            else if (titleText.includes('최근 정산')) {
                commissionElements.push(container);
            }
        });

        console.log('Home elements:', homeElements.length);
        console.log('Investors elements:', investorsElements.length);
        console.log('Commission elements:', commissionElements.length);
        console.log('MyInfo elements:', myinfoElements.length);

        // 섹션 생성
        createSection(mainContent, 'home', homeElements, true);
        createSection(mainContent, 'investors', investorsElements, false);
        createSection(mainContent, 'commission', commissionElements, false);
        createSection(mainContent, 'myinfo', myinfoElements, false);

        console.log('=== Hiding original elements (Partner) ===');

        // 원본 stats-grid 숨기기
        if (statsGrid) {
            statsGrid.style.display = 'none';
            statsGrid.style.setProperty('display', 'none', 'important');
            statsGrid.setAttribute('data-original-hidden', 'true');
            console.log('✓ Stats grid hidden');
        }

        // 원본 content-grid 숨기기
        if (contentGrid) {
            contentGrid.style.display = 'none';
            contentGrid.style.setProperty('display', 'none', 'important');
            contentGrid.setAttribute('data-original-hidden', 'true');
            console.log('✓ Content grid hidden');
        }

        // 원본 카드들 숨기기
        let hiddenCardCount = 0;
        allCards.forEach(card => {
            if (!card.hasAttribute('data-original-hidden')) {
                card.style.display = 'none';
                card.style.setProperty('display', 'none', 'important');
                card.setAttribute('data-original-hidden', 'true');
                hiddenCardCount++;
                const title = card.querySelector('.card-title');
                console.log('  ✓ Card hidden:', title ? title.textContent.trim() : 'No title');
            }
        });
        console.log(`✓ Total ${hiddenCardCount} cards hidden`);

        // 원본 table-container들 숨기기
        let hiddenTableCount = 0;
        allTableContainers.forEach(container => {
            if (!container.hasAttribute('data-original-hidden')) {
                container.style.display = 'none';
                container.style.setProperty('display', 'none', 'important');
                container.setAttribute('data-original-hidden', 'true');
                hiddenTableCount++;
                const title = container.querySelector('.card-title, h2, h3');
                console.log('  ✓ Table container hidden:', title ? title.textContent.trim() : 'No title');
            }
        });
        console.log(`✓ Total ${hiddenTableCount} table containers hidden`);
    }

    // 투자자 대시보드
    else if (currentPath.includes('investor_dashboard')) {
        console.log('Processing Investor Dashboard');

        const homeElements = [];
        const settlementsElements = [];
        const profitElements = [];
        const myinfoElements = [];

        // 홈에 통계 그리드 추가
        if (statsGrid) {
            homeElements.push(statsGrid);
        }

        // content-grid 내부의 카드들을 개별 분류
        if (contentGrid) {
            const cardsInGrid = Array.from(contentGrid.querySelectorAll('.card'));
            cardsInGrid.forEach(card => {
                const title = card.querySelector('.card-title');
                if (!title) return;
                const titleText = title.textContent.trim();

                console.log('Card in content-grid:', titleText);

                if (titleText.includes('월별 수익') || titleText.includes('차트') || titleText.includes('추이')) {
                    profitElements.push(card);
                }
                else if (titleText.includes('투자자 정보')) {
                    myinfoElements.push(card);
                }
            });
        }

        // table-container들도 분류
        allTableContainers.forEach(container => {
            const title = container.querySelector('.card-title, h2, h3');
            if (!title) return;
            const titleText = title.textContent.trim();
            console.log('Table container:', titleText);

            // 최근 정산 내역 -> 정산내역 섹션만
            if (titleText.includes('최근 정산') || titleText.includes('정산 내역')) {
                settlementsElements.push(container);
            }
        });

        console.log('Home elements:', homeElements.length);
        console.log('Settlements elements:', settlementsElements.length);
        console.log('Profit elements:', profitElements.length);
        console.log('MyInfo elements:', myinfoElements.length);

        createSection(mainContent, 'home', homeElements, true);
        createSection(mainContent, 'settlements', settlementsElements, false);
        createSection(mainContent, 'profit', profitElements, false);
        createSection(mainContent, 'myinfo', myinfoElements, false);

        // 원본 stats-grid 숨기기
        if (statsGrid) {
            statsGrid.style.display = 'none';
            statsGrid.setAttribute('data-original-hidden', 'true');
        }

        // 원본 content-grid 숨기기
        if (contentGrid) {
            contentGrid.style.display = 'none';
            contentGrid.setAttribute('data-original-hidden', 'true');
        }

        // 원본 table-container들 숨기기
        allTableContainers.forEach(container => {
            if (!container.hasAttribute('data-original-hidden')) {
                container.style.display = 'none';
                container.setAttribute('data-original-hidden', 'true');
            }
        });
    }

    // 영업본부 대시보드
    else if (currentPath.includes('headquarters_dashboard')) {
        console.log('Processing Headquarters Dashboard');

        const homeElements = [];
        const partnersElements = [];
        const performanceElements = [];
        const myinfoElements = [];

        if (statsGrid) {
            homeElements.push(statsGrid);
        }

        // content-grid 내부의 카드들을 개별 분류
        if (contentGrid) {
            const cardsInGrid = Array.from(contentGrid.querySelectorAll('.card'));
            cardsInGrid.forEach(card => {
                const title = card.querySelector('.card-title');
                if (!title) return;
                const titleText = title.textContent.trim();
                console.log('Card in content-grid:', titleText);

                // 월별 실적 추이 -> 실적 섹션
                if (titleText.includes('월별') || titleText.includes('실적') || titleText.includes('추이')) {
                    performanceElements.push(card);
                }
                // 본부 정보 -> 내정보 섹션
                else if (titleText.includes('영업본부 정보') || titleText.includes('본부 정보')) {
                    myinfoElements.push(card);
                }
            });
        }

        // content-grid 외부의 개별 카드들 분류
        allCards.forEach(card => {
            // content-grid 내부 카드는 스킵
            if (contentGrid && contentGrid.contains(card)) return;

            const title = card.querySelector('.card-title');
            if (!title) return;
            const titleText = title.textContent.trim();
            console.log('Card outside content-grid:', titleText);

            if (titleText.includes('소속 파트너') || titleText.includes('파트너 목록')) {
                partnersElements.push(card);
            }
            else if (titleText.includes('정산') || titleText.includes('최근')) {
                performanceElements.push(card);
            }
        });

        console.log('Home elements:', homeElements.length);
        console.log('Partners elements:', partnersElements.length);
        console.log('Performance elements:', performanceElements.length);
        console.log('MyInfo elements:', myinfoElements.length);

        createSection(mainContent, 'home', homeElements, true);
        createSection(mainContent, 'partners', partnersElements, false);
        createSection(mainContent, 'performance', performanceElements, false);
        createSection(mainContent, 'myinfo', myinfoElements, false);

        // 원본 stats-grid 숨기기
        if (statsGrid) {
            statsGrid.style.display = 'none';
            statsGrid.setAttribute('data-original-hidden', 'true');
        }

        // 원본 content-grid 숨기기
        if (contentGrid) {
            contentGrid.style.display = 'none';
            contentGrid.setAttribute('data-original-hidden', 'true');
        }

        // 원본 카드들 숨기기
        allCards.forEach(card => {
            if (!card.hasAttribute('data-original-hidden')) {
                card.style.display = 'none';
                card.setAttribute('data-original-hidden', 'true');
            }
        });

        // 원본 table-container들 숨기기
        allTableContainers.forEach(container => {
            if (!container.hasAttribute('data-original-hidden')) {
                container.style.display = 'none';
                container.setAttribute('data-original-hidden', 'true');
            }
        });
    }

    console.log('=== Section creation completed ===');
});

// 섹션 생성 헬퍼 함수
function createSection(container, sectionName, elements, isVisible) {
    if (elements.length === 0) {
        console.warn('No elements for section:', sectionName);
        return;
    }

    const section = document.createElement('div');
    section.setAttribute('data-section-content', sectionName);
    section.style.display = isVisible ? 'block' : 'none';
    section.classList.add('mobile-section');

    // 섹션에 flex 레이아웃과 gap 적용
    section.style.display = isVisible ? 'flex' : 'none';
    section.style.flexDirection = 'column';
    section.style.gap = '24px';

    // 요소 복제 및 추가
    elements.forEach((element, index) => {
        const clone = element.cloneNode(true);
        // 클론에서 data-original-hidden 속성 제거
        clone.removeAttribute('data-original-hidden');
        clone.style.display = 'block';

        // gap이 적용되므로 개별 margin은 제거
        clone.style.margin = '0';

        section.appendChild(clone);
    });

    container.appendChild(section);
    console.log(`✓ Section "${sectionName}" created with ${elements.length} elements`);
}
</script>

<style>
/* 모바일 섹션 스타일 */
.mobile-section {
    width: 100%;
}

.mobile-section > * {
    margin-bottom: 20px !important;
}

.mobile-section > .card {
    margin-bottom: 20px !important;
}

.mobile-section > .table-container {
    margin-bottom: 20px !important;
}

.mobile-section > .stats-grid {
    margin-bottom: 20px !important;
}

/* 데스크톱에서는 원본 표시, 모바일에서는 섹션 표시 */
@media (min-width: 769px) {
    /* 데스크톱: 섹션 숨기고 원본 표시 */
    [data-section-content] {
        display: none !important;
    }

    [data-original-hidden] {
        display: block !important;
    }
}

@media (max-width: 768px) {
    /* 모바일: 원본 숨기고 섹션 표시 */
    [data-original-hidden] {
        display: none !important;
    }
}
</style>

<!-- 강제 간격 적용 스크립트 -->
<script>
// 페이지 로드 완료 후 간격 강제 적용
window.addEventListener('load', function() {
    console.log('=== Forcing card spacing ===');
    
    // stats-grid의 모든 stat-card에 강제 margin 적용
    const statCards = document.querySelectorAll('.stats-grid .stat-card');
    statCards.forEach((card, index) => {
        card.style.marginBottom = '20px';
        card.style.setProperty('margin-bottom', '20px', 'important');
        console.log('Stat card ' + index + ' margin set');
    });

    // 모든 섹션의 자식 요소들에 강제 margin 적용
    const sections = document.querySelectorAll('[data-section-content]');
    sections.forEach(section => {
        const children = section.children;
        for (let i = 0; i < children.length; i++) {
            if (i < children.length - 1) { // 마지막 제외
                children[i].style.marginBottom = '24px';
                children[i].style.setProperty('margin-bottom', '24px', 'important');
            }
        }
        console.log('Section spacing applied:', section.getAttribute('data-section-content'));
    });

    console.log('=== Card spacing forced complete ===');
});
</script>
