// ===========================
// 클릭 추적 스크립트 (중복 방지)
// ===========================

// 세션 키 생성 (현재 페이지 로드 세션 고유 ID)
const SESSION_ID = 'click_tracked_' + Math.random().toString(36).substr(2, 9);

function detectDevice() {
    const ua = navigator.userAgent.toLowerCase();

    if (/mobile|android|iphone|ipad|phone/.test(ua)) {
        if (/ipad|tablet/.test(ua)) {
            return 'tablet';
        }
        return 'mobile';
    }

    return 'desktop';
}

function trackPageClick(pageName) {
    // 세션 저장소에서 이미 이 페이지에 대해 추적했는지 확인
    const trackedPages = JSON.parse(sessionStorage.getItem('tracked_pages') || '{}');

    if (trackedPages[pageName]) {
        console.log('이미 이 페이지에 대해 추적 기록됨:', pageName);
        return; // 이미 기록했으면 다시 기록하지 않음
    }

    const deviceType = detectDevice();
    const data = new FormData();
    data.append('page', pageName);
    data.append('device', deviceType);

    fetch('track_click.php', {
        method: 'POST',
        body: data
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            // 추적 완료 후 세션에 표시
            trackedPages[pageName] = true;
            sessionStorage.setItem('tracked_pages', JSON.stringify(trackedPages));
            console.log('클릭 추적 성공:', pageName);
        }
    })
    .catch(error => {
        console.error('클릭 추적 오류:', error);
    });
}

// 페이지 로드 시 자동 추적 (한 번만 실행)
document.addEventListener('DOMContentLoaded', function() {
    // 현재 페이지명 감지
    const currentPage = window.location.pathname.includes('checkout') ? 'checkout' : 'index';
    trackPageClick(currentPage);
});
