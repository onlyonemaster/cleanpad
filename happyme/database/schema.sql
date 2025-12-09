-- 해피미(HappyMe) MLM 시스템 데이터베이스 스키마
-- 생성일: 2025-10-31

-- 데이터베이스 생성
CREATE DATABASE IF NOT EXISTS happyme_db DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE happyme_db;

-- 1. 회원 테이블 (member)
CREATE TABLE member (
    member_id INT AUTO_INCREMENT PRIMARY KEY COMMENT '회원 고유 ID',
    member_code VARCHAR(20) UNIQUE NOT NULL COMMENT '회원번호',
    username VARCHAR(50) UNIQUE NOT NULL COMMENT '아이디',
    password VARCHAR(255) NOT NULL COMMENT '비밀번호(해시)',
    name VARCHAR(100) NOT NULL COMMENT '이름',
    email VARCHAR(100) UNIQUE NOT NULL COMMENT '이메일',
    phone VARCHAR(20) COMMENT '연락처',
    birth_date DATE COMMENT '생년월일',

    -- 주소 정보
    zip_code VARCHAR(10) COMMENT '우편번호',
    address VARCHAR(255) COMMENT '주소',
    address_detail VARCHAR(255) COMMENT '상세주소',

    -- 네트워크 정보
    recommender_id INT COMMENT '추천인 ID',
    sponsor_id INT COMMENT '후원인 ID',
    position ENUM('left', 'right', 'center') DEFAULT NULL COMMENT '후원인 하위 포지션',

    -- 직급 정보
    rank_id INT DEFAULT 1 COMMENT '현재 직급 ID',
    rank_name VARCHAR(50) DEFAULT '일반회원' COMMENT '직급명',

    -- 포인트 및 실적
    total_pv DECIMAL(15,2) DEFAULT 0.00 COMMENT '총 누적 PV',
    current_month_pv DECIMAL(15,2) DEFAULT 0.00 COMMENT '당월 PV',

    -- 계정 상태
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active' COMMENT '계정 상태',
    email_verified BOOLEAN DEFAULT FALSE COMMENT '이메일 인증 여부',

    -- 시스템 정보
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '가입일시',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '수정일시',
    last_login_at TIMESTAMP NULL COMMENT '마지막 로그인',

    INDEX idx_member_code (member_code),
    INDEX idx_recommender (recommender_id),
    INDEX idx_sponsor (sponsor_id),
    INDEX idx_rank (rank_id),
    INDEX idx_status (status),
    FOREIGN KEY (recommender_id) REFERENCES member(member_id) ON DELETE SET NULL,
    FOREIGN KEY (sponsor_id) REFERENCES member(member_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='회원 정보';

-- 2. 직급 테이블 (rank)
CREATE TABLE rank (
    rank_id INT AUTO_INCREMENT PRIMARY KEY,
    rank_name VARCHAR(50) NOT NULL COMMENT '직급명',
    rank_level INT NOT NULL COMMENT '직급 레벨',
    required_pv DECIMAL(15,2) DEFAULT 0.00 COMMENT '필요 PV',
    required_downline INT DEFAULT 0 COMMENT '필요 하위회원 수',
    bonus_rate DECIMAL(5,2) DEFAULT 0.00 COMMENT '보너스 비율(%)',
    description TEXT COMMENT '직급 설명',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY uk_rank_level (rank_level)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='직급 정보';

-- 3. 직급 변동 이력 (rank_log)
CREATE TABLE rank_log (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT NOT NULL,
    old_rank_id INT COMMENT '이전 직급',
    new_rank_id INT NOT NULL COMMENT '신규 직급',
    old_rank_name VARCHAR(50),
    new_rank_name VARCHAR(50),
    change_reason TEXT COMMENT '변동 사유',
    change_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '변동일시',

    INDEX idx_member (member_id),
    FOREIGN KEY (member_id) REFERENCES member(member_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='직급 변동 이력';

-- 4. 네트워크 트리 (network_tree)
CREATE TABLE network_tree (
    tree_id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT NOT NULL,
    parent_id INT COMMENT '상위 회원 ID',
    tree_type ENUM('recommender', 'sponsor') NOT NULL COMMENT '계보 유형',
    depth INT DEFAULT 0 COMMENT '깊이(세대)',
    left_node INT COMMENT '왼쪽 노드',
    right_node INT COMMENT '오른쪽 노드',
    tree_path VARCHAR(1000) COMMENT '트리 경로',

    INDEX idx_member (member_id),
    INDEX idx_parent (parent_id),
    INDEX idx_tree_type (tree_type),
    FOREIGN KEY (member_id) REFERENCES member(member_id) ON DELETE CASCADE,
    FOREIGN KEY (parent_id) REFERENCES member(member_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='네트워크 계보 트리';

-- 5. 상품 테이블 (product)
CREATE TABLE product (
    product_id INT AUTO_INCREMENT PRIMARY KEY,
    product_code VARCHAR(50) UNIQUE NOT NULL COMMENT '상품코드',
    product_name VARCHAR(200) NOT NULL COMMENT '상품명',
    description TEXT COMMENT '상품 설명',
    price DECIMAL(10,2) NOT NULL COMMENT '판매가',
    pv DECIMAL(10,2) NOT NULL COMMENT 'PV(Point Value)',
    stock_quantity INT DEFAULT 0 COMMENT '재고수량',
    category VARCHAR(50) COMMENT '카테고리',
    image_url VARCHAR(255) COMMENT '이미지 URL',
    status ENUM('active', 'inactive', 'soldout') DEFAULT 'active' COMMENT '상품 상태',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_status (status),
    INDEX idx_category (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='상품 정보';

-- 6. 주문 테이블 (orders)
CREATE TABLE orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(50) UNIQUE NOT NULL COMMENT '주문번호',
    member_id INT NOT NULL COMMENT '주문 회원 ID',
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '주문일시',

    -- 금액 정보
    total_amount DECIMAL(10,2) NOT NULL COMMENT '총 주문금액',
    total_pv DECIMAL(10,2) NOT NULL COMMENT '총 PV',
    discount_amount DECIMAL(10,2) DEFAULT 0.00 COMMENT '할인금액',
    final_amount DECIMAL(10,2) NOT NULL COMMENT '최종 결제금액',

    -- 배송 정보
    recipient_name VARCHAR(100) NOT NULL COMMENT '수령인',
    recipient_phone VARCHAR(20) NOT NULL COMMENT '수령인 연락처',
    zip_code VARCHAR(10) COMMENT '우편번호',
    shipping_address VARCHAR(255) NOT NULL COMMENT '배송지',
    shipping_address_detail VARCHAR(255) COMMENT '상세주소',
    delivery_memo TEXT COMMENT '배송 메모',

    -- 주문 상태
    order_status ENUM('pending', 'paid', 'preparing', 'shipping', 'delivered', 'cancelled') DEFAULT 'pending' COMMENT '주문 상태',
    payment_method VARCHAR(50) COMMENT '결제수단',
    payment_date TIMESTAMP NULL COMMENT '결제일시',

    -- 오토쉽 관련
    is_autoship BOOLEAN DEFAULT FALSE COMMENT '오토쉽 여부',
    autoship_id INT COMMENT '오토쉽 ID',

    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_member (member_id),
    INDEX idx_order_status (order_status),
    INDEX idx_order_date (order_date),
    FOREIGN KEY (member_id) REFERENCES member(member_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='주문 정보';

-- 7. 주문 상세 테이블 (order_detail)
CREATE TABLE order_detail (
    detail_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(200) NOT NULL COMMENT '상품명(스냅샷)',
    quantity INT NOT NULL COMMENT '수량',
    unit_price DECIMAL(10,2) NOT NULL COMMENT '단가',
    unit_pv DECIMAL(10,2) NOT NULL COMMENT '단위 PV',
    subtotal DECIMAL(10,2) NOT NULL COMMENT '소계',
    subtotal_pv DECIMAL(10,2) NOT NULL COMMENT 'PV 소계',

    INDEX idx_order (order_id),
    INDEX idx_product (product_id),
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES product(product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='주문 상세';

-- 8. 오토쉽 테이블 (autoship)
CREATE TABLE autoship (
    autoship_id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT NOT NULL,

    -- 결제 정보
    payment_method VARCHAR(50) COMMENT '결제수단',
    card_number VARCHAR(20) COMMENT '카드번호(마스킹)',
    billing_key VARCHAR(100) COMMENT '빌링키(PG사)',

    -- 주기 설정
    payment_day INT NOT NULL COMMENT '결제일(1~31)',
    next_payment_date DATE NOT NULL COMMENT '다음 결제 예정일',

    -- 배송 정보
    recipient_name VARCHAR(100) NOT NULL,
    recipient_phone VARCHAR(20) NOT NULL,
    zip_code VARCHAR(10),
    shipping_address VARCHAR(255) NOT NULL,
    shipping_address_detail VARCHAR(255),
    delivery_memo TEXT,

    -- 상태
    status ENUM('active', 'paused', 'cancelled') DEFAULT 'active' COMMENT '오토쉽 상태',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_member (member_id),
    INDEX idx_status (status),
    INDEX idx_next_payment (next_payment_date),
    FOREIGN KEY (member_id) REFERENCES member(member_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='오토쉽 정보';

-- 9. 오토쉽 상품 테이블 (autoship_product)
CREATE TABLE autoship_product (
    autoship_product_id INT AUTO_INCREMENT PRIMARY KEY,
    autoship_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,

    INDEX idx_autoship (autoship_id),
    FOREIGN KEY (autoship_id) REFERENCES autoship(autoship_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES product(product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='오토쉽 상품';

-- 10. 오토쉽 결제 로그 (autoship_payment_log)
CREATE TABLE autoship_payment_log (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    autoship_id INT NOT NULL,
    member_id INT NOT NULL,
    order_id INT COMMENT '생성된 주문 ID',

    payment_date DATE NOT NULL COMMENT '결제 시도일',
    amount DECIMAL(10,2) NOT NULL COMMENT '결제금액',
    pv DECIMAL(10,2) NOT NULL COMMENT 'PV',

    status ENUM('success', 'failed', 'pending') DEFAULT 'pending' COMMENT '결제 상태',
    pg_response TEXT COMMENT 'PG사 응답',
    error_message TEXT COMMENT '에러 메시지',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_autoship (autoship_id),
    INDEX idx_member (member_id),
    INDEX idx_payment_date (payment_date),
    FOREIGN KEY (autoship_id) REFERENCES autoship(autoship_id) ON DELETE CASCADE,
    FOREIGN KEY (member_id) REFERENCES member(member_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='오토쉽 결제 로그';

-- 11. PV 로그 (pv_log)
CREATE TABLE pv_log (
    pv_id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT NOT NULL,
    order_id INT COMMENT '관련 주문 ID',
    pv_amount DECIMAL(10,2) NOT NULL COMMENT 'PV 금액',
    pv_type ENUM('purchase', 'autoship', 'bonus', 'adjustment') DEFAULT 'purchase' COMMENT 'PV 유형',
    description TEXT COMMENT '설명',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_member (member_id),
    INDEX idx_order (order_id),
    INDEX idx_created_at (created_at),
    FOREIGN KEY (member_id) REFERENCES member(member_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='PV 로그';

-- 12. 수당 유형 테이블 (bonus_type)
CREATE TABLE bonus_type (
    bonus_type_id INT AUTO_INCREMENT PRIMARY KEY,
    type_code VARCHAR(20) UNIQUE NOT NULL COMMENT '수당 코드',
    type_name VARCHAR(100) NOT NULL COMMENT '수당명',
    description TEXT COMMENT '수당 설명',
    calculation_rule TEXT COMMENT '계산 규칙',
    is_active BOOLEAN DEFAULT TRUE COMMENT '활성화 여부',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='수당 유형';

-- 13. 수당 발생 로그 (bonus_log)
CREATE TABLE bonus_log (
    bonus_id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT NOT NULL,
    bonus_type_id INT NOT NULL,
    bonus_type_name VARCHAR(100) COMMENT '수당명(스냅샷)',

    -- 금액 정보
    bonus_amount DECIMAL(10,2) NOT NULL COMMENT '수당 금액',
    source_order_id INT COMMENT '원천 주문 ID',
    source_member_id INT COMMENT '원천 회원 ID(추천/후원)',

    -- 계산 정보
    calculation_base DECIMAL(10,2) COMMENT '계산 기준금액',
    rate DECIMAL(5,2) COMMENT '적용 비율(%)',

    -- 상태
    status ENUM('pending', 'approved', 'paid', 'cancelled') DEFAULT 'pending' COMMENT '수당 상태',

    -- 지급 정보
    payment_batch_id INT COMMENT '지급 배치 ID',
    paid_date DATE COMMENT '지급일',

    description TEXT COMMENT '설명',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_member (member_id),
    INDEX idx_bonus_type (bonus_type_id),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at),
    FOREIGN KEY (member_id) REFERENCES member(member_id) ON DELETE CASCADE,
    FOREIGN KEY (bonus_type_id) REFERENCES bonus_type(bonus_type_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='수당 발생 로그';

-- 14. 수당 집계 (bonus_summary)
CREATE TABLE bonus_summary (
    summary_id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT NOT NULL,
    year INT NOT NULL COMMENT '년도',
    month INT NOT NULL COMMENT '월',

    -- 수당별 집계
    membership_bonus DECIMAL(10,2) DEFAULT 0.00 COMMENT '멤버십 보너스',
    team_bonus DECIMAL(10,2) DEFAULT 0.00 COMMENT '팀 보너스',
    matching_bonus DECIMAL(10,2) DEFAULT 0.00 COMMENT '매칭 보너스',
    leadership_bonus DECIMAL(10,2) DEFAULT 0.00 COMMENT '리더십 보너스',
    other_bonus DECIMAL(10,2) DEFAULT 0.00 COMMENT '기타 보너스',

    total_bonus DECIMAL(10,2) DEFAULT 0.00 COMMENT '총 수당',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uk_member_month (member_id, year, month),
    INDEX idx_year_month (year, month),
    FOREIGN KEY (member_id) REFERENCES member(member_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='월별 수당 집계';

-- 15. 수당 지급 배치 (bonus_payment_batch)
CREATE TABLE bonus_payment_batch (
    batch_id INT AUTO_INCREMENT PRIMARY KEY,
    batch_number VARCHAR(50) UNIQUE NOT NULL COMMENT '배치 번호',
    payment_date DATE NOT NULL COMMENT '지급일',
    year INT NOT NULL COMMENT '대상 년도',
    month INT NOT NULL COMMENT '대상 월',

    total_members INT DEFAULT 0 COMMENT '대상 회원 수',
    total_gross_amount DECIMAL(15,2) DEFAULT 0.00 COMMENT '총 지급액(세전)',
    total_tax_amount DECIMAL(15,2) DEFAULT 0.00 COMMENT '총 세금',
    total_net_amount DECIMAL(15,2) DEFAULT 0.00 COMMENT '총 실지급액',

    status ENUM('preparing', 'completed', 'cancelled') DEFAULT 'preparing' COMMENT '배치 상태',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    processed_at TIMESTAMP NULL COMMENT '처리 완료일시',

    INDEX idx_payment_date (payment_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='수당 지급 배치';

-- 16. 수당 지급 내역 (bonus_payment)
CREATE TABLE bonus_payment (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    batch_id INT NOT NULL,
    member_id INT NOT NULL,

    -- 금액 정보
    gross_amount DECIMAL(10,2) NOT NULL COMMENT '지급액(세전)',
    income_tax DECIMAL(10,2) DEFAULT 0.00 COMMENT '소득세(3.3%)',
    resident_tax DECIMAL(10,2) DEFAULT 0.00 COMMENT '주민세(0.33%)',
    total_tax DECIMAL(10,2) DEFAULT 0.00 COMMENT '총 세금',
    net_amount DECIMAL(10,2) NOT NULL COMMENT '실지급액',

    -- 계좌 정보
    bank_name VARCHAR(50) COMMENT '은행명',
    account_number VARCHAR(50) COMMENT '계좌번호',
    account_holder VARCHAR(100) COMMENT '예금주',

    payment_status ENUM('pending', 'completed', 'failed') DEFAULT 'pending' COMMENT '지급 상태',
    payment_date DATE COMMENT '지급일',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_batch (batch_id),
    INDEX idx_member (member_id),
    FOREIGN KEY (batch_id) REFERENCES bonus_payment_batch(batch_id) ON DELETE CASCADE,
    FOREIGN KEY (member_id) REFERENCES member(member_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='수당 지급 내역';

-- 17. 원천징수 내역 (tax_withhold)
CREATE TABLE tax_withhold (
    tax_id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT NOT NULL,
    payment_id INT NOT NULL,

    year INT NOT NULL COMMENT '과세년도',

    -- 금액 정보
    income_amount DECIMAL(10,2) NOT NULL COMMENT '소득금액',
    income_tax DECIMAL(10,2) NOT NULL COMMENT '소득세',
    resident_tax DECIMAL(10,2) NOT NULL COMMENT '주민세',
    total_tax DECIMAL(10,2) NOT NULL COMMENT '총 세액',

    -- 원천징수 정보
    withhold_date DATE NOT NULL COMMENT '원천징수일',
    report_status ENUM('pending', 'reported', 'completed') DEFAULT 'pending' COMMENT '신고 상태',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_member (member_id),
    INDEX idx_year (year),
    FOREIGN KEY (member_id) REFERENCES member(member_id) ON DELETE CASCADE,
    FOREIGN KEY (payment_id) REFERENCES bonus_payment(payment_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='원천징수 내역';

-- 18. 통계 테이블 (statistics)
CREATE TABLE statistics (
    stat_id INT AUTO_INCREMENT PRIMARY KEY,
    stat_date DATE NOT NULL COMMENT '통계 날짜',
    stat_type VARCHAR(50) NOT NULL COMMENT '통계 유형',

    -- 회원 통계
    total_members INT DEFAULT 0 COMMENT '총 회원 수',
    new_members INT DEFAULT 0 COMMENT '신규 회원',
    active_members INT DEFAULT 0 COMMENT '활성 회원',

    -- 매출 통계
    total_sales DECIMAL(15,2) DEFAULT 0.00 COMMENT '총 매출',
    total_orders INT DEFAULT 0 COMMENT '총 주문 건수',
    total_pv DECIMAL(15,2) DEFAULT 0.00 COMMENT '총 PV',

    -- 수당 통계
    total_bonus DECIMAL(15,2) DEFAULT 0.00 COMMENT '총 수당',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY uk_date_type (stat_date, stat_type),
    INDEX idx_stat_date (stat_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='통계';

-- 19. 관리자 테이블 (admin)
CREATE TABLE admin (
    admin_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    role ENUM('super', 'manager', 'operator') DEFAULT 'operator' COMMENT '권한',
    status ENUM('active', 'inactive') DEFAULT 'active',
    last_login_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='관리자';

-- 20. 공지사항 테이블 (notice)
CREATE TABLE notice (
    notice_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL COMMENT '제목',
    content TEXT NOT NULL COMMENT '내용',
    author_id INT COMMENT '작성자(관리자) ID',
    views INT DEFAULT 0 COMMENT '조회수',
    is_pinned BOOLEAN DEFAULT FALSE COMMENT '상단 고정',
    status ENUM('draft', 'published', 'archived') DEFAULT 'published',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='공지사항';

-- 기본 데이터 삽입

-- 직급 기본 데이터
INSERT INTO rank (rank_name, rank_level, required_pv, required_downline, bonus_rate, description) VALUES
('일반회원', 1, 0, 0, 0.00, '신규 가입 회원'),
('브론즈', 2, 100, 3, 5.00, '누적 PV 100 이상, 하위 3명'),
('실버', 3, 300, 10, 10.00, '누적 PV 300 이상, 하위 10명'),
('골드', 4, 1000, 30, 15.00, '누적 PV 1000 이상, 하위 30명'),
('플래티넘', 5, 3000, 100, 20.00, '누적 PV 3000 이상, 하위 100명'),
('다이아몬드', 6, 10000, 300, 25.00, '누적 PV 10000 이상, 하위 300명');

-- 수당 유형 기본 데이터
INSERT INTO bonus_type (type_code, type_name, description, calculation_rule) VALUES
('MEMBERSHIP', '멤버십 보너스', '직접 추천인 구매 시 지급', '추천인 구매액의 10%'),
('TEAM', '팀 보너스', '팀 전체 실적에 따른 보너스', '팀 실적의 3~5%'),
('MATCHING', '매칭 보너스', '좌우 균형 실적에 따른 보너스', '적은쪽 실적의 10%'),
('LEADERSHIP', '리더십 보너스', '일정 직급 이상 지급', '전체 매출의 일정 비율'),
('RANK_UP', '승급 보너스', '직급 승급 시 일회성 지급', '직급별 차등 지급');

-- 관리자 기본 계정 (비밀번호: admin123)
INSERT INTO admin (username, password, name, email, role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '시스템 관리자', 'admin@happyme.com', 'super');

-- 샘플 상품 데이터
INSERT INTO product (product_code, product_name, description, price, pv, stock_quantity, category, status) VALUES
('PRD001', '해피미 비타민C', '고농축 비타민C 1000mg', 35000, 35.00, 100, '건강식품', 'active'),
('PRD002', '해피미 오메가3', '프리미엄 알티지 오메가3', 45000, 45.00, 100, '건강식품', 'active'),
('PRD003', '해피미 프로바이오틱스', '100억 유산균', 40000, 40.00, 100, '건강식품', 'active'),
('PRD004', '해피미 콜라겐', '저분자 피쉬 콜라겐', 50000, 50.00, 100, '뷰티', 'active'),
('PRD005', '해피미 종합비타민', '하루 한알 종합영양제', 30000, 30.00, 100, '건강식품', 'active');
