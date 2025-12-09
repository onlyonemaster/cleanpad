// ========================================
// 결제 관리
// ========================================

console.log('pricing.js 로딩 중...');

class PricingManager {
    constructor() {
        this.plans = {
            trial: {
                name: '무료 체험',
                price: 0,
                period: '14일',
                features: [
                    '14일간 무료 사용',
                    'AI 토큰 5,000 토큰',
                    '파일 업로드 200MB',
                    '회의녹음 저장 2시간',
                    '통화내용 자동 요약',
                    '캘린더 자동 연동',
                    '알림 기능',
                    '문자 전송 기능'
                ]
            },
            basic: {
                name: '베이직',
                price: 9900,
                period: '/월',
                features: [
                    '무료 체험의 모든 기능',
                    'AI 토큰 20,000 토큰',
                    '파일 업로드 1GB',
                    '회의녹음 저장 10시간'
                ]
            },
            pro: {
                name: '프로',
                price: 19900,
                period: '/월',
                features: [
                    '베이직의 모든 기능',
                    'AI 토큰 100,000 토큰',
                    '파일 업로드 5GB',
                    '회의녹음 저장 50시간',
                    '회의록 AI 자동 요약'
                ]
            },
            premium: {
                name: '프리미엄',
                price: 29000,
                period: '/월',
                features: [
                    '프로의 모든 기능',
                    'AI 토큰 300,000 토큰',
                    '파일 업로드 20GB',
                    '회의녹음 저장 200시간',
                    '우선 고객 지원',
                    '무제한 알림'
                ]
            }
        };
        
        this.selectedPlan = null;
    }
    
    init() {
        this.setupEventListeners();
    }
    
    setupEventListeners() {
        // 모든 "시작하기" / "선택하기" 버튼에 이벤트 리스너 추가
        document.querySelectorAll('.pricing-card .btn-select').forEach((button, index) => {
            button.addEventListener('click', () => {
                const planKeys = ['trial', 'basic', 'pro', 'premium'];
                const planKey = planKeys[index];
                this.showPaymentModal(planKey);
            });
        });
        
        // 결제 폼 제출
        const paymentForm = document.getElementById('payment-form');
        if (paymentForm) {
            paymentForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.handlePayment();
            });
        }
        
        // 모달 닫기 버튼
        document.querySelectorAll('#payment-modal .modal-close').forEach(btn => {
            btn.addEventListener('click', () => {
                this.closePaymentModal();
            });
        });
        
        // 모달 배경 클릭 시 닫기
        const paymentModal = document.getElementById('payment-modal');
        if (paymentModal) {
            paymentModal.addEventListener('click', (e) => {
                if (e.target === paymentModal) {
                    this.closePaymentModal();
                }
            });
        }
    }
    
    showPaymentModal(planKey) {
        console.log('💳 결제 모달 열기:', planKey);
        
        this.selectedPlan = planKey;
        const plan = this.plans[planKey];
        
        if (!plan) {
            console.error('❌ 플랜을 찾을 수 없습니다:', planKey);
            return;
        }
        
        // 플랜 정보 업데이트
        document.getElementById('payment-plan-name').textContent = plan.name;
        
        if (plan.price === 0) {
            document.getElementById('payment-amount').textContent = '무료';
            document.getElementById('payment-period').textContent = ' (' + plan.period + ')';
            document.getElementById('payment-total').textContent = '₩0';
        } else {
            document.getElementById('payment-amount').textContent = '₩' + plan.price.toLocaleString();
            document.getElementById('payment-period').textContent = plan.period;
            document.getElementById('payment-total').textContent = '₩' + plan.price.toLocaleString();
        }
        
        // 기능 목록 업데이트
        const featuresHtml = `
            <ul>
                ${plan.features.map(feature => `
                    <li><i class="fas fa-check"></i> ${feature}</li>
                `).join('')}
            </ul>
        `;
        document.getElementById('payment-features').innerHTML = featuresHtml;
        
        // 무료 체험인 경우 결제 방법 숨기기
        const paymentMethodGroup = document.querySelector('#payment-form .payment-methods').closest('.form-group');
        if (plan.price === 0) {
            paymentMethodGroup.style.display = 'none';
            document.querySelector('#payment-form button[type="submit"]').innerHTML = 
                '<i class="fas fa-check"></i> 무료 체험 시작하기';
        } else {
            paymentMethodGroup.style.display = 'block';
            document.querySelector('#payment-form button[type="submit"]').innerHTML = 
                '<i class="fas fa-credit-card"></i> 결제하기';
        }
        
        // 모달 열기
        const modal = document.getElementById('payment-modal');
        modal.classList.add('active');
        
        console.log('✅ 결제 모달 열림:', plan.name);
    }
    
    closePaymentModal() {
        const modal = document.getElementById('payment-modal');
        modal.classList.remove('active');
        
        // 폼 초기화
        document.getElementById('payment-form').reset();
        
        console.log('✅ 결제 모달 닫힘');
    }
    
    async handlePayment() {
        console.log('💳 결제 처리 시작...');
        
        const plan = this.plans[this.selectedPlan];
        const name = document.getElementById('payment-name').value;
        const email = document.getElementById('payment-email').value;
        const phone = document.getElementById('payment-phone').value;
        const paymentMethod = document.querySelector('input[name="payment-method"]:checked')?.value || 'none';
        const agree = document.getElementById('payment-agree').checked;
        
        // 유효성 검사
        if (!name || !email || !phone) {
            showToast('모든 필드를 입력해주세요.', 'error');
            return;
        }
        
        if (!agree) {
            showToast('이용약관에 동의해주세요.', 'error');
            return;
        }
        
        // 이메일 형식 검사
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email)) {
            showToast('올바른 이메일 형식을 입력해주세요.', 'error');
            return;
        }
        
        console.log('📋 결제 정보:', {
            plan: plan.name,
            name,
            email,
            phone,
            paymentMethod,
            amount: plan.price
        });
        
        try {
            showLoading('결제 처리 중...');
            
            // 실제로는 여기서 결제 API를 호출해야 합니다
            // 예: const result = await processPayment({ plan, name, email, phone, paymentMethod });
            
            // 시뮬레이션: 2초 대기
            await new Promise(resolve => setTimeout(resolve, 2000));
            
            hideLoading();
            
            if (plan.price === 0) {
                // 무료 체험
                showToast('🎉 무료 체험이 시작되었습니다! 14일간 모든 기능을 사용하실 수 있습니다.', 'success');
            } else {
                // 유료 결제
                showToast('✅ 결제가 완료되었습니다! 이메일을 확인해주세요.', 'success');
            }
            
            this.closePaymentModal();
            
            // 결제 완료 후 처리
            // 예: 사용자 상태 업데이트, 캘린더 새로고침 등
            
        } catch (error) {
            hideLoading();
            console.error('❌ 결제 실패:', error);
            showToast('결제 처리 중 오류가 발생했습니다. 다시 시도해주세요.', 'error');
        }
    }
}

// 전역 변수로 등록
window.PricingManager = PricingManager;

console.log('✅ pricing.js 로드 완료');
