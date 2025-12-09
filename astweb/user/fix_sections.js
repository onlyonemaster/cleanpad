// v3.1 강제 실행 스크립트
(function() {
    console.log('=== Manual v3.1 Execution ===');

    // 기존 섹션 제거
    document.querySelectorAll('[data-section-content]').forEach(s => s.remove());

    // 원본 요소 복구
    document.querySelectorAll('[data-original-hidden]').forEach(el => {
        el.style.display = '';
        el.removeAttribute('data-original-hidden');
    });

    const mainContent = document.querySelector('.main-content') || document.querySelector('.container');
    const statsGrid = document.querySelector('.stats-grid');
    const contentGrid = document.querySelector('.content-grid');
    const allCards = Array.from(document.querySelectorAll('.card')).filter(card => !card.closest('.stats-grid'));
    const allTableContainers = Array.from(document.querySelectorAll('.table-container'));

    const homeElements = [];
    const investorsElements = [];
    const commissionElements = [];
    const myinfoElements = [];

    if (statsGrid) homeElements.push(statsGrid);

    if (contentGrid) {
        const cardsInGrid = Array.from(contentGrid.querySelectorAll('.card'));
        cardsInGrid.forEach(card => {
            const title = card.querySelector('.card-title');
            if (!title) return;
            const titleText = title.textContent.trim();

            if (titleText.includes('월별 수익') || titleText.includes('추이')) {
                commissionElements.push(card);
            } else if (titleText.includes('파트너 정보')) {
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
        } else if (titleText.includes('최근 정산')) {
            commissionElements.push(card);
        }
    });

    allTableContainers.forEach(container => {
        const title = container.querySelector('.card-title, h2, h3');
        if (!title) return;
        const titleText = title.textContent.trim();

        if (titleText.includes('소속 투자자')) {
            investorsElements.push(container);
        } else if (titleText.includes('최근 정산')) {
            commissionElements.push(container);
        }
    });

    console.log('Home:', homeElements.length, 'Investors:', investorsElements.length,
                'Commission:', commissionElements.length, 'MyInfo:', myinfoElements.length);

    function createSection(container, sectionName, elements, isVisible) {
        if (elements.length === 0) return;
        const section = document.createElement('div');
        section.setAttribute('data-section-content', sectionName);
        section.style.display = isVisible ? 'flex' : 'none';
        section.classList.add('mobile-section');
        section.style.flexDirection = 'column';
        section.style.gap = '24px';

        elements.forEach(element => {
            const clone = element.cloneNode(true);
            clone.removeAttribute('data-original-hidden');
            clone.style.display = 'block';
            clone.style.margin = '0';
            section.appendChild(clone);
        });

        container.appendChild(section);
        console.log('✓ Section', sectionName, 'created');
    }

    createSection(mainContent, 'home', homeElements, true);
    createSection(mainContent, 'investors', investorsElements, false);
    createSection(mainContent, 'commission', commissionElements, false);
    createSection(mainContent, 'myinfo', myinfoElements, false);

    // 원본 숨기기
    [statsGrid, contentGrid].forEach(el => {
        if (el) {
            el.style.setProperty('display', 'none', 'important');
            el.setAttribute('data-original-hidden', 'true');
            console.log('✓ Hidden:', el.className);
        }
    });

    allCards.forEach(card => {
        card.style.setProperty('display', 'none', 'important');
        card.setAttribute('data-original-hidden', 'true');
    });

    allTableContainers.forEach(container => {
        container.style.setProperty('display', 'none', 'important');
        container.setAttribute('data-original-hidden', 'true');
    });

    console.log('✅ v3.1 Applied Successfully!');
})();
