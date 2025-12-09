# 🧮 감성 계산기 앱 - 회원가입 시스템

감성적인 디자인과 회원가입/로그인 기능이 포함된 웹 기반 계산기 애플리케이션입니다.

## 🌐 도메인 정보
- **도메인**: http://calabc.kiam.kr
- **서버 IP**: 172.233.72.208
- **서버 계정**: root / onlyOpen12#$
- **MySQL 비밀번호**: onlyOpen12dbdb

## ✨ 주요 기능

- **계산기 기능**: 기본적인 사칙연산 및 퍼센트 계산
- **회원가입/로그인**: 사용자 계정 관리
- **계산 기록**: 개인별 계산 기록 저장 및 조회
- **반응형 디자인**: 모바일과 데스크톱 모두 지원
- **감성적인 UI**: 부드러운 색상과 애니메이션

## 🚀 설치 및 설정

### 1. 데이터베이스 초기화
먼저 `init_db.php`를 실행하여 데이터베이스와 테이블을 생성합니다:
```
http://calabc.kiam.kr/cal/init_db.php
```

### 2. 파일 구조
```
cal/
├── index.html          # 메인 계산기 페이지 (비로그인)
├── login.html          # 로그인 페이지
├── signup.html         # 회원가입 페이지
├── calculator.php      # 로그인된 사용자용 계산기
├── history.php         # 계산 기록 페이지
├── config.php          # 데이터베이스 연결 설정
├── init_db.php         # 데이터베이스 초기화
├── login_process.php   # 로그인 처리
├── signup_process.php  # 회원가입 처리
├── save_calculation.php # 계산 기록 저장
├── clear_history.php   # 계산 기록 삭제
├── logout.php          # 로그아웃 처리
└── README.md           # 이 파일
```

## 🗄️ 데이터베이스 구조

### users 테이블
- `id`: 사용자 고유 ID
- `username`: 아이디 (4-20자, 영문/숫자/언더스코어)
- `email`: 이메일 주소
- `password`: 암호화된 비밀번호
- `nickname`: 닉네임
- `created_at`: 계정 생성 시간
- `updated_at`: 정보 수정 시간

### calculation_history 테이블
- `id`: 기록 고유 ID
- `user_id`: 사용자 ID (외래키)
- `expression`: 계산식
- `result`: 계산 결과
- `created_at`: 계산 시간

## 🔧 설정 파일

`config.php`에서 데이터베이스 연결 정보를 수정하세요:

```php
$host = 'localhost';
$dbname = 'calculator_app';
$username = 'root';
$password = 'onlyOpen12dbdb';
```

## 📱 사용법

### 1. 회원가입
- `signup.html`에서 새 계정 생성
- 아이디, 이메일, 비밀번호, 닉네임 입력
- 유효성 검사 및 중복 확인

### 2. 로그인
- `login.html`에서 계정 정보 입력
- 로그인 성공 시 `calculator.php`로 이동

### 3. 계산기 사용
- 로그인된 사용자는 개인화된 계산기 사용
- 모든 계산 기록이 자동으로 저장됨

### 4. 계산 기록 확인
- "계산 기록 보기" 버튼으로 개인 기록 조회
- 최근 50개 계산 기록 표시
- 기록 삭제 기능 제공

## 🎨 디자인 특징

- **색상 팔레트**: 부드러운 파스텔 톤
- **반응형 레이아웃**: 모든 디바이스 지원
- **애니메이션**: 버튼 클릭 효과 및 호버 상태
- **타이포그래피**: 가독성 좋은 폰트 사용

## 🔒 보안 기능

- 비밀번호 해싱 (password_hash)
- SQL 인젝션 방지 (prepared statements)
- 세션 기반 인증
- 입력 데이터 검증 및 이스케이프

## 🌐 호환성

- **브라우저**: Chrome, Firefox, Safari, Edge
- **PHP**: 7.4 이상
- **데이터베이스**: MariaDB 10.5 이상
- **웹서버**: Apache 2.4 이상

## 📝 라이선스

이 프로젝트는 MIT 라이선스 하에 배포됩니다.

## 🤝 기여

버그 리포트나 기능 제안은 언제든 환영합니다!

---

**감성 계산기로 즐거운 계산 시간을 보내세요! 🧮✨**
