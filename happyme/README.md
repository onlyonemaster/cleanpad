# 💝 해피미(HappyMe) - MLM 네트워크 마케팅 시스템

따뜻하고 아름다운 디자인의 MLM(다단계 네트워크 마케팅) 관리 시스템입니다.

## ✨ 주요 특징

### 🎨 디자인
- 따뜻한 그라데이션 컬러 (핑크/오렌지/피치)
- 반응형 웹 디자인
- 부드러운 애니메이션 효과
- 직관적이고 사용하기 쉬운 UI/UX

### 👥 회원 관리
- 회원 가입/로그인 시스템
- 추천인/후원인 관리
- 직급 체계 및 자동 승급
- 회원 정보 조회 및 검색

### 🌳 네트워크 계보
- 후원인 계보 (Sponsor Tree)
- 추천인 계보 (Referral Tree)
- 시각적 트리 구조
- 하위 회원 분석

### 🔄 오토쉽(Autoship)
- 정기 자동 결제 시스템
- 상품 자동 배송
- 결제 내역 관리
- PV 자동 적립

### 💰 수당 관리
- 멤버십 보너스
- 팀 보너스
- 매칭 보너스
- 리더십 보너스
- 승급 보너스
- 자동 세금 계산 (원천징수)
- 월별 수당 집계
- 수당 지급 내역

### 📊 대시보드
- 실시간 통계
- 당월 실적 현황
- 최근 주문 내역
- 수당 발생 현황
- 네트워크 정보

## 🛠️ 기술 스택

- **Backend**: PHP 8.0
- **Database**: MySQL (MariaDB 10.6)
- **Frontend**: HTML5, CSS3, JavaScript
- **Server**: Apache 2.4
- **OS**: Rocky Linux 9.5

## 📋 시스템 요구사항

- PHP 8.0 이상
- MySQL 5.7 이상 또는 MariaDB 10.3 이상
- Apache 2.4 이상
- 최소 500MB 디스크 공간

## 🚀 설치 방법

자세한 설치 방법은 [INSTALL.md](INSTALL.md) 파일을 참조하세요.

### 빠른 시작

1. 파일 업로드
```bash
scp -r happyme root@172.233.72.208:/var/www/html/
```

2. 데이터베이스 생성
```bash
mysql -u root -p < database/schema.sql
```

3. 권한 설정
```bash
chown -R apache:apache /var/www/html/happyme
chmod -R 755 /var/www/html/happyme
```

4. 브라우저에서 접속
```
http://172.233.72.208/happyme/
```

## 📁 디렉토리 구조

```
happyme/
├── admin/              # 관리자 페이지
├── user/               # 회원 페이지
│   ├── login.php       # 로그인
│   ├── register.php    # 회원가입
│   ├── dashboard.php   # 대시보드
│   ├── network.php     # 네트워크 계보
│   ├── autoship.php    # 오토쉽 관리
│   ├── bonus.php       # 수당 관리
│   └── logout.php      # 로그아웃
├── config/             # 설정 파일
│   ├── config.php      # 기본 설정
│   └── database.php    # DB 연결
├── includes/           # 공통 함수
│   └── functions.php   # 유틸리티 함수
├── assets/             # 리소스
│   ├── css/
│   │   └── style.css   # 메인 스타일시트
│   ├── js/
│   └── images/
├── database/           # 데이터베이스
│   └── schema.sql      # DB 스키마
├── index.php           # 메인 페이지
├── README.md           # 이 파일
└── INSTALL.md          # 설치 가이드
```

## 📊 데이터베이스 구조

### 주요 테이블

1. **member** - 회원 정보
2. **rank** - 직급 정보
3. **rank_log** - 직급 변동 이력
4. **network_tree** - 네트워크 계보
5. **product** - 상품 정보
6. **orders** - 주문 정보
7. **order_detail** - 주문 상세
8. **autoship** - 오토쉽 정보
9. **autoship_product** - 오토쉽 상품
10. **autoship_payment_log** - 오토쉽 결제 로그
11. **bonus_type** - 수당 유형
12. **bonus_log** - 수당 발생 로그
13. **bonus_summary** - 수당 집계
14. **bonus_payment** - 수당 지급
15. **tax_withhold** - 원천징수

전체 스키마는 [database/schema.sql](database/schema.sql) 참조

## 🎨 디자인 가이드

### 컬러 팔레트

```css
--primary-color: #FF9A8B    /* 따뜻한 핑크 */
--primary-dark: #FF6F61     /* 진한 핑크 */
--primary-light: #FFB4A8    /* 연한 핑크 */
--secondary-color: #FFC3A0  /* 피치 */
--accent-color: #FFDAB9     /* 크림 */
```

### 그라데이션

```css
--gradient-warm: linear-gradient(135deg, #FF9A8B 0%, #FFC3A0 50%, #FFDAB9 100%);
```

### 특징

- 부드러운 모서리 (border-radius: 12px~24px)
- 은은한 그림자 효과
- 호버 시 부드러운 애니메이션
- 카드 기반 레이아웃
- 직관적인 아이콘 사용

## 🔐 보안

### 기본 보안 기능

- ✅ 비밀번호 해싱 (bcrypt)
- ✅ SQL Injection 방지 (PDO Prepared Statements)
- ✅ XSS 방지 (htmlspecialchars)
- ✅ CSRF 토큰 (구현 가능)
- ✅ 세션 관리
- ✅ 입력 데이터 검증

### 권장 추가 보안

- SSL/TLS 인증서 설치
- 방화벽 설정
- 정기적인 백업
- 보안 업데이트
- 강력한 비밀번호 정책

## 📱 반응형 디자인

- 데스크톱 (1200px+)
- 태블릿 (768px~1024px)
- 모바일 (768px 이하)

모든 페이지가 다양한 화면 크기에 최적화되어 있습니다.

## 🔧 커스터마이징

### 사이트 정보 변경

`config/config.php`:
```php
define('SITE_NAME', '해피미');
define('SITE_URL', 'http://yourdomain.com');
define('SITE_EMAIL', 'support@yourdomain.com');
```

### 디자인 변경

`assets/css/style.css`의 CSS 변수 수정:
```css
:root {
    --primary-color: #YOUR_COLOR;
    /* ... */
}
```

### 수당 비율 변경

데이터베이스의 `bonus_type` 테이블 수정

### 직급 체계 변경

데이터베이스의 `rank` 테이블 수정

## 🧪 테스트 계정

### 관리자
- 아이디: admin
- 비밀번호: admin123

*운영 환경에서는 반드시 비밀번호를 변경하세요!*

## 📝 주요 기능 목록

### 회원 기능
- [x] 회원가입 (추천인/후원인 등록)
- [x] 로그인/로그아웃
- [x] 대시보드 (실시간 통계)
- [x] 네트워크 계보 조회
- [x] 오토쉽 등록/관리
- [x] 수당 조회
- [x] 마이페이지
- [ ] 비밀번호 찾기
- [ ] 주문하기
- [ ] 상품 목록

### 관리자 기능
- [ ] 회원 관리
- [ ] 상품 관리
- [ ] 주문 관리
- [ ] 수당 계산 및 지급
- [ ] 통계 및 리포트
- [ ] 공지사항 관리
- [ ] 설정 관리

## 🐛 알려진 이슈

현재 알려진 이슈가 없습니다.

## 🚦 로드맵

### v1.1 (예정)
- [ ] 관리자 페이지 완성
- [ ] 상품 주문 시스템
- [ ] 결제 게이트웨이 연동
- [ ] 이메일 알림 기능
- [ ] 모바일 앱 (PWA)

### v1.2 (예정)
- [ ] 차트/그래프 (통계 시각화)
- [ ] 엑셀 다운로드
- [ ] PDF 명세서 생성
- [ ] 다국어 지원
- [ ] API 제공

## 📄 라이선스

이 프로젝트는 비공개 프로젝트입니다.
무단 복제 및 배포를 금지합니다.

## 🤝 기여

이 프로젝트는 현재 비공개이며 외부 기여를 받지 않습니다.

## 📞 지원

기술 지원이 필요하시면 다음으로 연락주세요:

- 이메일: support@happyme.com
- 전화: 1588-0000

## 📚 추가 문서

- [설치 가이드](INSTALL.md)
- [데이터베이스 스키마](database/schema.sql)

## 💝 감사의 말

해피미를 선택해 주셔서 감사합니다.
따뜻한 마음으로 함께 성장하는 네트워크를 만들어가요!

---

**해피미(HappyMe)** - 따뜻한 마음으로 함께하는 공간
