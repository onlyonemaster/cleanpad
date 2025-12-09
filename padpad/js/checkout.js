// ===========================
// 전역 변수
// ===========================
let orderData = {
    package: '1box',
    basePrice: 4800,
    quantity: 1,
    discount: 11200,
    shipping: 2500
};

// 패키지 정보
const packageInfo = {
    '1box': {
        name: '1박스 (24매)',
        basePrice: 16000,
        salePrice: 7200,
        discount: 8800,
        shipping: 2500,
        discountRate: '55%할인',
        pricePerUnit: 300,
        image: 'images/product_box1.jpg'
    },
    '3box': {
        name: '3박스 (72매)',
        basePrice: 48000,
        salePrice: 19200,
        discount: 28800,
        shipping: 0,
        discountRate: '60%할인',
        pricePerUnit: 6500,
        image: 'images/product_box1.jpg'
    },
    '10box': {
        name: '10박스 (240매)',
        basePrice: 160000,
        salePrice: 56000,
        discount: 104000,
        shipping: 0,
        discountRate: '65%할인',
        pricePerUnit: 5600,
        image: 'images/product_box2.jpg'
    }
};

// ===========================
// 초기화
// ===========================
document.addEventListener('DOMContentLoaded', function() {
    loadOrderData();
    setupEventListeners();
    updateSummary();
});

// ===========================
// URL 파라미터에서 주문 정보 로드
// ===========================
function loadOrderData() {
    const urlParams = new URLSearchParams(window.location.search);
    let packageType = urlParams.get('package');
    let price = parseInt(urlParams.get('price'));

    // URL 파라미터 없으면 localStorage에서 가져오기
    if (!packageType || !price) {
        const savedData = localStorage.getItem('orderData');
        if (savedData) {
            const parsed = JSON.parse(savedData);
            packageType = parsed.package || '1box';
            price = parsed.price || 7200;
        } else {
            packageType = '1box';
            price = 7200;
        }
    }

    // 패키지 정보가 존재하는지 확인
    if (!packageInfo[packageType]) {
        packageType = '1box';
    }

    orderData.package = packageType;

    // 패키지 정보로 주문 데이터 업데이트
    const pkg = packageInfo[packageType];
    if (pkg) {
        orderData.basePrice = pkg.salePrice;
        orderData.discount = pkg.discount;
        orderData.shipping = pkg.shipping;
        orderData.quantity = 1;

        // 화면에 표시
        document.getElementById('packageInfo').textContent = pkg.name;
        document.getElementById('productImage').src = pkg.image;
    }
}

// ===========================
// 이벤트 리스너 설정
// ===========================
function setupEventListeners() {
    // 전화번호 자동 포맷팅
    const phoneInputs = document.querySelectorAll('input[type="tel"]');
    phoneInputs.forEach(input => {
        input.addEventListener('input', formatPhoneNumber);
    });
    
    // 배송 메시지 선택
    document.getElementById('deliveryMessage').addEventListener('change', function() {
        const customInput = document.getElementById('customDeliveryMessage');
        if (this.value === '직접입력') {
            customInput.style.display = 'block';
            customInput.focus();
        } else {
            customInput.style.display = 'none';
        }
    });
    
    // 전체 동의 체크박스
    document.getElementById('agreePrivacy').addEventListener('change', updateAgreeAll);
    document.getElementById('agreePurchase').addEventListener('change', updateAgreeAll);
}

// ===========================
// 수량 조절
// ===========================
function increaseQuantity() {
    const quantityInput = document.getElementById('quantity');
    let quantity = parseInt(quantityInput.value);
    if (quantity < 10) {
        quantity++;
        quantityInput.value = quantity;
        orderData.quantity = quantity;
        updateSummary();
    }
}

function decreaseQuantity() {
    const quantityInput = document.getElementById('quantity');
    let quantity = parseInt(quantityInput.value);
    if (quantity > 1) {
        quantity--;
        quantityInput.value = quantity;
        orderData.quantity = quantity;
        updateSummary();
    }
}

// ===========================
// 금액 요약 업데이트
// ===========================
function updateSummary() {
    const quantity = orderData.quantity;
    const basePrice = orderData.basePrice;
    const discount = orderData.discount;
    const shipping = orderData.shipping;
    const totalPrice = (basePrice * quantity) + shipping;
    
    // 화면 업데이트
    document.getElementById('productPrice').textContent = formatCurrency(basePrice * quantity);
    document.getElementById('summaryQuantity').textContent = quantity + '개';
    document.getElementById('discountAmount').textContent = '-' + formatCurrency(discount * quantity);
    
    // 배송비 표시
    const shippingElement = document.querySelector('.summary-row:nth-child(4) span:last-child');
    if (shippingElement) {
        if (shipping === 0) {
            shippingElement.textContent = '무료';
            shippingElement.className = 'free';
        } else {
            shippingElement.textContent = formatCurrency(shipping);
            shippingElement.className = '';
        }
    }
    
    document.getElementById('totalPrice').textContent = formatCurrency(totalPrice);
    document.getElementById('payButtonText').textContent = formatCurrency(totalPrice) + ' 주문하기';
}

// ===========================
// 금액 포맷팅
// ===========================
function formatCurrency(amount) {
    return amount.toLocaleString('ko-KR') + '원';
}

// ===========================
// 전화번호 포맷팅
// ===========================
function formatPhoneNumber(e) {
    const input = e.target;
    let value = input.value.replace(/[^0-9]/g, '');
    
    if (value.length <= 3) {
        input.value = value;
    } else if (value.length <= 7) {
        input.value = value.slice(0, 3) + '-' + value.slice(3);
    } else {
        input.value = value.slice(0, 3) + '-' + value.slice(3, 7) + '-' + value.slice(7, 11);
    }
}

// ===========================
// 주문자와 동일 체크
// ===========================
function fillSameAddress() {
    const checked = document.getElementById('sameAsOrderer').checked;
    
    if (checked) {
        const name = document.getElementById('name').value;
        const phone = document.getElementById('phone').value;
        
        document.getElementById('recipientName').value = name;
        document.getElementById('recipientPhone').value = phone;
    } else {
        document.getElementById('recipientName').value = '';
        document.getElementById('recipientPhone').value = '';
    }
}

// ===========================
// 주소 검색 (다음 우편번호 API)
// ===========================
function searchAddress() {
    const searchInput = document.getElementById('addressSearch').value.trim();

    if (!searchInput || searchInput.length < 2) {
        alert('도로명주소를 2글자 이상 입력해주세요.');
        document.getElementById('addressSearch').focus();
        return;
    }

    // 서버에 검색 요청
    fetch('search_address.php?q=' + encodeURIComponent(searchInput))
        .then(response => response.json())
        .then(data => {
            showAddressResults(data.results);
        })
        .catch(error => {
            console.error('주소 검색 오류:', error);
            alert('주소 검색 중 오류가 발생했습니다.');
        });
}

function showAddressResults(results) {
    const resultsDiv = document.getElementById('addressResults');

    if (results.length === 0) {
        resultsDiv.innerHTML = '<div style="padding: 10px; text-align: center; color: #999;">검색 결과가 없습니다.</div>';
        resultsDiv.style.display = 'block';
        return;
    }

    let html = '<div style="border: 1px solid #ddd; border-top: none; max-height: 200px; overflow-y: auto;">';

    results.forEach((item, index) => {
        html += `
            <div style="padding: 10px; border-bottom: 1px solid #eee; cursor: pointer; background: #fff; font-size: 13px;"
                 onmouseover="this.style.background='#f5f5f5'"
                 onmouseout="this.style.background='#fff'"
                 onclick="selectAddress('${item.postcode}', '${item.address}')">
                <div style="font-weight: 500; margin-bottom: 3px;">${escapeHtml(item.address)}</div>
                <div style="font-size: 12px; color: #999;">${item.road} (${item.postcode})</div>
            </div>
        `;
    });

    html += '</div>';
    resultsDiv.innerHTML = html;
    resultsDiv.style.display = 'block';
}

function selectAddress(postcode, address) {
    document.getElementById('postcode').value = postcode;
    document.getElementById('address').value = address;
    document.getElementById('addressResults').style.display = 'none';
    document.getElementById('addressSearch').value = '';
    document.getElementById('detailAddress').focus();
}

function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, m => map[m]);
}

// ===========================
// 전체 동의 체크박스
// ===========================
function toggleAllAgreements() {
    const agreeAll = document.getElementById('agreeAll').checked;
    document.getElementById('agreePrivacy').checked = agreeAll;
    document.getElementById('agreePurchase').checked = agreeAll;
}

function updateAgreeAll() {
    const privacy = document.getElementById('agreePrivacy').checked;
    const purchase = document.getElementById('agreePurchase').checked;
    document.getElementById('agreeAll').checked = privacy && purchase;
}

// ===========================
// 폼 유효성 검사
// ===========================
function validateForm() {
    let isValid = true;
    
    // 이름 검증
    const name = document.getElementById('name').value.trim();
    if (name === '') {
        showError('nameError', '이름을 입력해주세요.');
        isValid = false;
    } else if (name.length < 2) {
        showError('nameError', '이름은 2자 이상 입력해주세요.');
        isValid = false;
    } else {
        clearError('nameError');
    }
    
    // 전화번호 검증
    const phone = document.getElementById('phone').value.trim();
    const phoneRegex = /^010-\d{4}-\d{4}$/;
    if (phone === '') {
        showError('phoneError', '휴대폰 번호를 입력해주세요.');
        isValid = false;
    } else if (!phoneRegex.test(phone)) {
        showError('phoneError', '올바른 휴대폰 번호 형식이 아닙니다. (010-0000-0000)');
        isValid = false;
    } else {
        clearError('phoneError');
    }
    
    // 이메일 검증
    const email = document.getElementById('email').value.trim();
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (email === '') {
        showError('emailError', '이메일을 입력해주세요.');
        isValid = false;
    } else if (!emailRegex.test(email)) {
        showError('emailError', '올바른 이메일 형식이 아닙니다.');
        isValid = false;
    } else {
        clearError('emailError');
    }
    
    // 수령인 정보 검증
    const recipientName = document.getElementById('recipientName').value.trim();
    if (recipientName === '') {
        showError('recipientNameError', '수령인 이름을 입력해주세요.');
        isValid = false;
    } else {
        clearError('recipientNameError');
    }
    
    const recipientPhone = document.getElementById('recipientPhone').value.trim();
    if (recipientPhone === '') {
        showError('recipientPhoneError', '수령인 연락처를 입력해주세요.');
        isValid = false;
    } else if (!phoneRegex.test(recipientPhone)) {
        showError('recipientPhoneError', '올바른 연락처 형식이 아닙니다.');
        isValid = false;
    } else {
        clearError('recipientPhoneError');
    }
    
    // 주소 검증
    // 우편번호 검증
    const postcode = document.getElementById("postcode").value.trim();
    if (postcode === "") {
        showError("postcodeError", "주소를 검색해주세요.");
        isValid = false;
    } else {
        clearError("postcodeError");
    }

    const address = document.getElementById('address').value.trim();
    if (address === '') {
        showError('addressError', '주소를 검색해주세요.');
        isValid = false;
    } else {
        clearError('addressError');
    }
    
    const detailAddress = document.getElementById('detailAddress').value.trim();
    if (detailAddress === '') {
        showError('detailAddressError', '상세주소를 입력해주세요.');
        isValid = false;
    } else {
        clearError('detailAddressError');
    }
    
    // 동의 항목 검증
    const agreePrivacy = document.getElementById('agreePrivacy').checked;
    const agreePurchase = document.getElementById('agreePurchase').checked;
    
    if (!agreePrivacy || !agreePurchase) {
        showError('agreementError', '필수 동의 항목에 모두 동의해주세요.');
        isValid = false;
    } else {
        clearError('agreementError');
    }
    
    return isValid;
}

// ===========================
// 에러 메시지 표시
// ===========================
function showError(elementId, message) {
    const errorElement = document.getElementById(elementId);
    if (errorElement) {
        errorElement.textContent = message;
        
        // 해당 입력 필드에 에러 클래스 추가
        const inputId = elementId.replace('Error', '');
        const inputElement = document.getElementById(inputId);
        if (inputElement) {
            inputElement.classList.add('error');
        }
    }
}

function clearError(elementId) {
    const errorElement = document.getElementById(elementId);
    if (errorElement) {
        errorElement.textContent = '';
        
        // 해당 입력 필드에서 에러 클래스 제거
        const inputId = elementId.replace('Error', '');
        const inputElement = document.getElementById(inputId);
        if (inputElement) {
            inputElement.classList.remove('error');
        }
    }
}

// ===========================
// 결제 처리
// ===========================
function processPayment() {
    // 폼 유효성 검사
    if (!validateForm()) {
        alert('입력 정보를 확인해주세요.');
        // 첫 번째 에러 필드로 스크롤
        const firstError = document.querySelector('.error');
        if (firstError) {
            firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
            firstError.focus();
        }
        return;
    }
    
    // 선택된 결제 수단
    const paymentMethod = document.querySelector('input[name="paymentMethod"]:checked').value;
    
    // 로딩 오버레이 표시
    showLoading();
    
    // 주문 데이터 수집
    const orderFormData = {
        // 주문 상품
        product: {
            name: '쌩얼 올인원 클렌징 드라이 패드',
            package: orderData.package,
            quantity: orderData.quantity,
            price: orderData.basePrice,
            totalPrice: orderData.basePrice * orderData.quantity
        },
        
        // 주문자 정보
        orderer: {
            name: document.getElementById('name').value.trim(),
            phone: document.getElementById('phone').value.trim(),
            email: document.getElementById('email').value.trim()
        },
        
        // 배송지 정보
        shipping: {
            recipientName: document.getElementById('recipientName').value.trim(),
            recipientPhone: document.getElementById('recipientPhone').value.trim(),
            postcode: document.getElementById('postcode').value.trim(),
            address: document.getElementById('address').value.trim(),
            detailAddress: document.getElementById('detailAddress').value.trim(),
            message: getDeliveryMessage()
        },
        
        // 결제 정보
        payment: {
            method: paymentMethod,
            amount: orderData.basePrice * orderData.quantity
        },
        
        // 타임스탬프
        timestamp: new Date().toISOString()
    };
    
    console.log('주문 데이터:', orderFormData);

    // 데이터베이스에 저장할 데이터
    const saveData = {
        name: document.getElementById('name').value.trim(),
        phone: document.getElementById('phone').value.trim(),
        email: document.getElementById('email').value.trim(),
        recipientName: document.getElementById('recipientName').value.trim(),
        recipientPhone: document.getElementById('recipientPhone').value.trim(),
        postcode: document.getElementById('postcode').value.trim(),
        address: document.getElementById('address').value.trim(),
        addressDetail: document.getElementById('detailAddress').value.trim(),
        deliveryMessage: getDeliveryMessage(),
        productName: '쌩얼 올인원 클렌징 드라이 패드',
        quantity: orderData.quantity,
        unitPrice: orderData.basePrice,
        totalPrice: orderData.basePrice * orderData.quantity,
        paymentMethod: paymentMethod
    };

    // PHP 서버에 주문 정보 저장
    fetch('save_order.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(saveData)
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();

        if (data.success) {
            alert('주문이 저장되었습니다!\n\n주문번호: ' + data.order_id + '\n\n주문 내역은 이메일로 발송됩니다.\n감사합니다!');
            setTimeout(() => {
                window.location.href = 'index.html';
            }, 1500);
        } else {
            alert('주문 저장 중 오류가 발생했습니다.\n\n' + (data.message || '다시 시도해주세요.'));
            console.error('에러:', data);
        }
    })
    .catch(error => {
        hideLoading();
        alert('네트워크 오류가 발생했습니다.\n\n' + error.message);
        console.error('요청 실패:', error);
    });
}

// ===========================
// 배송 메시지 가져오기
// ===========================
function getDeliveryMessage() {
    const select = document.getElementById('deliveryMessage');
    const customInput = document.getElementById('customDeliveryMessage');
    
    if (select.value === '직접입력') {
        return customInput.value.trim();
    } else {
        return select.value;
    }
}

// ===========================
// 로딩 표시/숨김
// ===========================
function showLoading() {
    document.getElementById('loadingOverlay').classList.add('active');
}

function hideLoading() {
    document.getElementById('loadingOverlay').classList.remove('active');
}

// ===========================
// 뒤로가기
// ===========================
function goBack() {
    if (confirm('입력한 정보가 사라집니다. 돌아가시겠습니까?')) {
        window.location.href = 'index.html';
    }
}

// ===========================
// 주문번호 생성 (데모용)
// ===========================
function generateOrderId() {
    const timestamp = Date.now();
    const random = Math.floor(Math.random() * 10000);
    return 'ORD' + timestamp + random;
}

// ===========================
// Google Analytics 전환 추적
// ===========================
function trackPurchase(orderData) {
    if (typeof gtag !== 'undefined') {
        gtag('event', 'purchase', {
            'transaction_id': orderData.orderId,
            'value': orderData.totalPrice,
            'currency': 'KRW',
            'items': [{
                'item_name': '쌩얼 올인원 클렌징 드라이 패드',
                'item_variant': orderData.package,
                'price': orderData.basePrice,
                'quantity': orderData.quantity
            }]
        });
    }
    
    // Facebook Pixel
    if (typeof fbq !== 'undefined') {
        fbq('track', 'Purchase', {
            value: orderData.totalPrice,
            currency: 'KRW',
            content_name: '쌩얼 올인원 클렌징 드라이 패드',
            content_type: 'product'
        });
    }
}

// ===========================
// 페이지 이탈 방지 (입력 중일 때)
// ===========================
let formModified = false;

document.addEventListener('DOMContentLoaded', function() {
    const inputs = document.querySelectorAll('input, select, textarea');
    inputs.forEach(input => {
        input.addEventListener('input', () => {
            formModified = true;
        });
    });
});

window.addEventListener('beforeunload', function(e) {
    if (formModified) {
        e.preventDefault();
        e.returnValue = '';
        return '';
    }
});
// ===========================
// 카카오톡 브라우저 스크롤 대응
// ===========================
(function() {
    function fixKakaoTalkScroll() {
        // 중요: CSS와의 충돌을 피하기 위해 필요한 것만 설정
        // CSS에서 이미 height: 100%가 설정되어 있으므로 그대로 두고
        // 스크롤만 활성화

        document.documentElement.style.overflowY = 'auto';
        document.body.style.overflowY = 'auto';

        // -webkit 스크롤 성능 최적화 (iOS)
        document.body.style.WebkitOverflowScrolling = 'touch';

        // Main 요소 처리
        const main = document.querySelector('main') || document.querySelector('.checkout-main');
        if (main) {
            main.style.overflowY = 'visible';
        }

        // 버튼 터치 최적화
        const payButton = document.querySelector('.pay-button');
        if (payButton) {
            payButton.style.WebkitTouchCallout = 'none';
            payButton.style.WebkitUserSelect = 'none';
        }
    }

    // 페이지 로드 완료 후 실행
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', fixKakaoTalkScroll);
    } else {
        fixKakaoTalkScroll();
    }

    // 약간의 지연 후 다시 확인 (초기 렌더링 완료 대기)
    setTimeout(fixKakaoTalkScroll, 500);
})();

// ===========================
// kiam.kr Payment API 통합
// ===========================

/**
 * 신용카드 결제 처리 (kiam.kr Payment API 사용)
 */
function handleCardPayment(orderData) {
    console.log('신용카드 결제 시작...');
    
    // 신용카드 정보 가져오기
    const cardInputs = document.querySelectorAll('.card-info-form input');
    const cardData = {
        number: cardInputs[0]?.value || '',
        expiry: cardInputs[1]?.value || '',
        cvc: cardInputs[2]?.value || '',
        holder_name: cardInputs[3]?.value || ''
    };

    // 카드 정보 검증
    if (!cardData.number || !cardData.expiry || !cardData.cvc || !cardData.holder_name) {
        hideLoading();
        alert('카드 정보를 모두 입력해주세요.');
        return;
    }

    // kiam.kr Payment API 호출
    const paymentPayload = {
        order_id: 'ORDER-' + Date.now(),
        amount: orderData.totalPrice,
        currency: 'KRW',
        description: '쌩얼 올인원 클렌징 드라이 패드 - ' + orderData.quantity + '개',
        customer: {
            name: orderData.name,
            email: orderData.email,
            phone: orderData.phone
        },
        card_data: cardData
    };

    // Payment API 서버에 결제 요청
    fetch('https://kiam.kr/api/v1/process', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-API-Key': 'cleanpad-api-key-001'
        },
        body: JSON.stringify(paymentPayload)
    })
    .then(response => response.json())
    .then(paymentResult => {
        console.log('결제 API 응답:', paymentResult);

        if (paymentResult.success) {
            // 결제 성공 - 주문 저장
            orderData.paymentStatus = 'paid';
            orderData.transactionId = paymentResult.transaction_id;
            orderData.paymentDate = new Date().toISOString();
            
            saveOrderToDatabase(orderData);
        } else {
            hideLoading();
            alert('결제에 실패했습니다.\n\n오류: ' + (paymentResult.message || '알 수 없는 오류'));
            console.error('결제 오류:', paymentResult);
        }
    })
    .catch(error => {
        hideLoading();
        alert('결제 처리 중 네트워크 오류가 발생했습니다.\n\n' + error.message);
        console.error('결제 요청 실패:', error);
    });
}

/**
 * 주문 정보를 데이터베이스에 저장
 */
function saveOrderToDatabase(orderData) {
    console.log('주문 데이터베이스 저장 중...');

    fetch('save_order.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(orderData)
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();

        if (data.success) {
            const message = orderData.paymentMethod === 'credit_card' 
                ? '결제가 완료되었습니다!' 
                : '주문이 저장되었습니다!';
            
            alert(message + '\n\n주문번호: ' + data.order_id + '\n\n주문 내역은 이메일로 발송됩니다.\n감사합니다!');
            
            setTimeout(() => {
                window.location.href = 'index.html';
            }, 1500);
        } else {
            alert('주문 저장 중 오류가 발생했습니다.\n\n' + (data.message || '다시 시도해주세요.'));
            console.error('에러:', data);
        }
    })
    .catch(error => {
        hideLoading();
        alert('네트워크 오류가 발생했습니다.\n\n' + error.message);
        console.error('요청 실패:', error);
    });
}
