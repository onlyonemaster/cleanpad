// ===========================
// 전역 변수
// ===========================
let stickyBar = null;
let fadeElements = [];

// ===========================
// 초기화
// ===========================
document.addEventListener('DOMContentLoaded', function() {
    init();
});

function init() {
    stickyBar = document.getElementById('stickyBar');
    fadeElements = document.querySelectorAll('.fade-in');
    
    // 스크롤 이벤트 리스너
    window.addEventListener('scroll', handleScroll);
    
    // 초기 스크롤 체크
    handleScroll();
    
    // 카운트다운 시작
    startCountdown();
    
    // Intersection Observer 설정 (성능 최적화)
    setupIntersectionObserver();
}

// ===========================
// 스크롤 핸들러
// ===========================
function handleScroll() {
    const scrollY = window.scrollY;
    
    // 하단 고정 바 표시/숨김
    if (scrollY > 300) {
        stickyBar.classList.add('visible');
    } else {
        stickyBar.classList.remove('visible');
    }
}

// ===========================
// Intersection Observer (스크롤 애니메이션)
// ===========================
function setupIntersectionObserver() {
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -100px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                // 한 번 보이면 관찰 중지 (성능 최적화)
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);
    
    fadeElements.forEach(element => {
        observer.observe(element);
    });
}

// ===========================
// 카운트다운 타이머
// ===========================
function startCountdown() {
    const hoursEl = document.getElementById('hours');
    const minutesEl = document.getElementById('minutes');
    const secondsEl = document.getElementById('seconds');
    
    if (!hoursEl || !minutesEl || !secondsEl) return;
    
    function updateCountdown() {
        const now = new Date();
        const midnight = new Date();
        midnight.setHours(24, 0, 0, 0);
        
        const diff = midnight - now;
        
        if (diff <= 0) {
            hoursEl.textContent = '00';
            minutesEl.textContent = '00';
            secondsEl.textContent = '00';
            return;
        }
        
        const hours = Math.floor(diff / (1000 * 60 * 60));
        const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
        const seconds = Math.floor((diff % (1000 * 60)) / 1000);
        
        hoursEl.textContent = String(hours).padStart(2, '0');
        minutesEl.textContent = String(minutes).padStart(2, '0');
        secondsEl.textContent = String(seconds).padStart(2, '0');
    }
    
    // 초기 실행
    updateCountdown();
    
    // 1초마다 업데이트
    setInterval(updateCountdown, 1000);
}

// ===========================
// 결제 페이지로 이동
// ===========================
function goToCheckout(packageType, price) {
    // 선택 정보를 localStorage에 저장
    const orderData = {
        package: packageType,
        price: price,
        timestamp: new Date().getTime()
    };
    
    localStorage.setItem('orderData', JSON.stringify(orderData));
    
    // 결제 페이지로 이동
    window.location.href = `checkout.html?package=${packageType}&price=${price}`;
}

// ===========================
// 부드러운 스크롤
// ===========================
function smoothScrollTo(targetId) {
    const target = document.getElementById(targetId);
    if (target) {
        target.scrollIntoView({
            behavior: 'smooth',
            block: 'start'
        });
    }
}

// ===========================
// 동영상 플레이어 자동 초기화
// ===========================
document.addEventListener('DOMContentLoaded', function() {
    // 모든 비디오 요소에 playsinline 속성 추가 (모바일 최적화)
    const videos = document.querySelectorAll('video');
    videos.forEach(video => {
        video.setAttribute('playsinline', '');
        video.setAttribute('webkit-playsinline', '');
    });
});

// ===========================
// 성능 최적화: 이미지 레이지 로딩
// ===========================
if ('loading' in HTMLImageElement.prototype) {
    const images = document.querySelectorAll('img');
    images.forEach(img => {
        if (!img.hasAttribute('loading')) {
            img.setAttribute('loading', 'lazy');
        }
    });
}

// ===========================
// 모바일 터치 최적화
// ===========================
let touchStartY = 0;
let touchEndY = 0;

document.addEventListener('touchstart', function(e) {
    touchStartY = e.changedTouches[0].screenY;
}, false);

document.addEventListener('touchend', function(e) {
    touchEndY = e.changedTouches[0].screenY;
    handleSwipe();
}, false);

function handleSwipe() {
    const swipeThreshold = 50;
    const diff = touchStartY - touchEndY;
    
    // 아래에서 위로 스와이프 (스크롤 다운)
    if (diff > swipeThreshold) {
        // 필요시 추가 동작
    }
    
    // 위에서 아래로 스와이프 (스크롤 업)
    if (diff < -swipeThreshold) {
        // 필요시 추가 동작
    }
}

// ===========================
// 구매 전환 추적 (Google Analytics 연동 준비)
// ===========================
function trackPurchaseIntent(packageType, price) {
    // Google Analytics 이벤트 전송
    if (typeof gtag !== 'undefined') {
        gtag('event', 'begin_checkout', {
            'currency': 'KRW',
            'value': price,
            'items': [{
                'item_name': '쌩얼 올인원 클렌징 드라이 패드',
                'item_variant': packageType,
                'price': price,
                'quantity': 1
            }]
        });
    }
    
    // Facebook Pixel 이벤트 전송
    if (typeof fbq !== 'undefined') {
        fbq('track', 'InitiateCheckout', {
            value: price,
            currency: 'KRW',
            content_name: '쌩얼 올인원 클렌징 드라이 패드',
            content_type: 'product'
        });
    }
    
    console.log('Purchase intent tracked:', packageType, price);
}

// ===========================
// 에러 핸들링
// ===========================
window.addEventListener('error', function(e) {
    console.error('JavaScript error:', e.error);
    // 프로덕션에서는 에러 로깅 서비스로 전송
});

// ===========================
// 페이지 로드 완료 추적
// ===========================
window.addEventListener('load', function() {
    console.log('Page fully loaded');
    
    // 페이지 로드 시간 측정
    if (window.performance) {
        const perfData = window.performance.timing;
        const pageLoadTime = perfData.loadEventEnd - perfData.navigationStart;
        console.log('Page load time:', pageLoadTime + 'ms');
    }
});