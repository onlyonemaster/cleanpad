<!-- 모바일 섹션 자동 분리 스크립트 v3.4 - Notice Container Fix (<?php echo time(); ?>) -->
<script>
// 페이지 로드 후 섹션 자동 생성
document.addEventListener('DOMContentLoaded', function() {
    console.log('=== Mobile Sections Helper v3.4 - Notice Container Fix ===');

    // 화면 크기 체크 함수
    function isMobile() {
        return window.innerWidth <= 768;
    }

    // 데스크톱이면 아무것도 하지 않음
    if (!isMobile()) {
        console.log('Desktop detected - skipping mobile section creation');
        return;
    }

    console.log('Mobile detected - creating sections');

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
        return !card.closest('.stats-grid');
    });

    // .table-container도 선택
    const allTableContainers = Array.from(document.querySelectorAll('.table-container'));

    console.log('Stats grid found:', !!statsGrid);
    console.log('Content grid found:', !!contentGrid);
    console.log('Total cards (excluding stat-cards):', allCards.length);
    console.log('Total table-containers:', allTableContainers.length);

    // 투자자 대시보드
    if (currentPath.includes('investor_dashboard')) {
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

        console.log('=== Hiding original elements (Investor - Mobile Only) ===');

        // 모바일에서만 원본 숨기기
        if (statsGrid) {
            statsGrid.style.display = 'none';
            statsGrid.setAttribute('data-original-hidden', 'true');
            console.log('✓ Stats grid hidden');
        }

        if (contentGrid) {
            contentGrid.style.display = 'none';
            contentGrid.setAttribute('data-original-hidden', 'true');
            console.log('✓ Content grid hidden');
        }

        allTableContainers.forEach(container => {
            if (!container.hasAttribute('data-original-hidden')) {
                container.style.display = 'none';
                container.setAttribute('data-original-hidden', 'true');
            }
        });
    }

    // 파트너 대시보드
    else if (currentPath.includes('partner_dashboard')) {
        console.log('Processing Partner Dashboard');

        const homeElements = [];
        const investorsElements = [];
        const commissionElements = [];
        const myinfoElements = [];

        if (statsGrid) {
            homeElements.push(statsGrid);
        }

        if (contentGrid) {
            const cardsInGrid = Array.from(contentGrid.querySelectorAll('.card'));
            cardsInGrid.forEach(card => {
                const title = card.querySelector('.card-title');
                if (!title) return;
                const titleText = title.textContent.trim();

                if (titleText.includes('월별 수익') || titleText.includes('추이')) {
                    commissionElements.push(card);
                }
                else if (titleText.includes('파트너 정보')) {
                    myinfoElements.push(card);
                }
            });
        }

        allCards.forEach(card => {
            if (contentGrid && contentGrid.contains(card)) return;

            const title = card.querySelector('.card-title');
            if (!title) return;
            const titleText = title.textContent.trim();

            if (titleText.includes('소속 투자자')) {
                investorsElements.push(card);
            }
            else if (titleText.includes('최근 정산')) {
                commissionElements.push(card);
            }
        });

        allTableContainers.forEach(container => {
            const title = container.querySelector('.card-title, h2, h3');
            if (!title) return;
            const titleText = title.textContent.trim();

            if (titleText.includes('소속 투자자')) {
                investorsElements.push(container);
            }
            else if (titleText.includes('최근 정산')) {
                commissionElements.push(container);
            }
        });

        createSection(mainContent, 'home', homeElements, true);
        createSection(mainContent, 'investors', investorsElements, false);
        createSection(mainContent, 'commission', commissionElements, false);
        createSection(mainContent, 'myinfo', myinfoElements, false);

        // 모바일에서만 원본 숨기기
        if (statsGrid) {
            statsGrid.style.display = 'none';
            statsGrid.setAttribute('data-original-hidden', 'true');
        }

        if (contentGrid) {
            contentGrid.style.display = 'none';
            contentGrid.setAttribute('data-original-hidden', 'true');
        }

        allCards.forEach(card => {
            if (!card.hasAttribute('data-original-hidden')) {
                card.style.display = 'none';
                card.setAttribute('data-original-hidden', 'true');
            }
        });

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

        if (contentGrid) {
            const cardsInGrid = Array.from(contentGrid.querySelectorAll('.card'));
            cardsInGrid.forEach(card => {
                const title = card.querySelector('.card-title');
                if (!title) return;
                const titleText = title.textContent.trim();

                if (titleText.includes('월별') || titleText.includes('실적') || titleText.includes('추이')) {
                    performanceElements.push(card);
                }
                else if (titleText.includes('영업본부 정보') || titleText.includes('본부 정보')) {
                    myinfoElements.push(card);
                }
            });
        }

        allCards.forEach(card => {
            if (contentGrid && contentGrid.contains(card)) return;

            const title = card.querySelector('.card-title');
            if (!title) return;
            const titleText = title.textContent.trim();

            if (titleText.includes('소속 파트너') || titleText.includes('파트너 목록')) {
                partnersElements.push(card);
            }
            else if (titleText.includes('정산') || titleText.includes('최근')) {
                performanceElements.push(card);
            }
        });

        createSection(mainContent, 'home', homeElements, true);
        createSection(mainContent, 'partners', partnersElements, false);
        createSection(mainContent, 'performance', performanceElements, false);
        createSection(mainContent, 'myinfo', myinfoElements, false);

        // 모바일에서만 원본 숨기기
        if (statsGrid) {
            statsGrid.style.display = 'none';
            statsGrid.setAttribute('data-original-hidden', 'true');
        }

        if (contentGrid) {
            contentGrid.style.display = 'none';
            contentGrid.setAttribute('data-original-hidden', 'true');
        }

        allCards.forEach(card => {
            if (!card.hasAttribute('data-original-hidden')) {
                card.style.display = 'none';
                card.setAttribute('data-original-hidden', 'true');
            }
        });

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
    section.style.display = isVisible ? 'flex' : 'none';
    section.classList.add('mobile-section');
    section.style.flexDirection = 'column';
    section.style.gap = '24px';

    elements.forEach((element, index) => {
        const clone = element.cloneNode(true);
        clone.removeAttribute('data-original-hidden');
        clone.style.display = 'block';
        clone.style.margin = '0';
        
        // 복제된 요소 내의 모든 ID를 제거하여 중복 방지 (단, canvas는 제외)
        const elementsWithId = clone.querySelectorAll('[id]');
        elementsWithId.forEach(el => {
            // Canvas 요소는 Chart.js가 ID로 참조하므로 유지
            if (el.tagName.toLowerCase() === 'canvas') {
                console.log(`Keeping canvas ID: ${el.id}`);
                return;
            }
            const oldId = el.id;
            el.removeAttribute('id');
            el.setAttribute('data-cloned-from-id', oldId);
            console.log(`Removed duplicate ID: ${oldId}`);
        });
        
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

/* 모바일에서만 섹션 표시 */
@media (max-width: 768px) {
    /* 모바일: 원본 숨기고 섹션 표시 */
    [data-original-hidden] {
        display: none !important;
    }
}

/* 데스크톱에서는 기본 표시 유지 (JavaScript가 실행 안됨) */
@media (min-width: 769px) {
    [data-section-content] {
        display: none !important;
    }
}
</style>

<!-- 강제 간격 적용 스크립트 -->
<script>
window.addEventListener('load', function() {
    console.log('=== Forcing card spacing ===');
    
    const statCards = document.querySelectorAll('.stats-grid .stat-card');
    statCards.forEach((card, index) => {
        card.style.marginBottom = '20px';
        card.style.setProperty('margin-bottom', '20px', 'important');
    });

    const sections = document.querySelectorAll('[data-section-content]');
    sections.forEach(section => {
        const children = section.children;
        for (let i = 0; i < children.length; i++) {
            if (i < children.length - 1) {
                children[i].style.marginBottom = '24px';
                children[i].style.setProperty('margin-bottom', '24px', 'important');
            }
        }
    });

    console.log('=== Card spacing forced complete ===');
});
</script>
