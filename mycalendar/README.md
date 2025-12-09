# 통합 캘린더 (Integrated Calendar)

개인의 모든 정보를 한 곳에서 확인할 수 있는 통합 캘린더 애플리케이션입니다.

## 🎯 주요 기능

- **캘린더 뷰**: 월/주/일 단위로 모든 활동을 시각적으로 표시
- **다양한 데이터 통합**:
  - 📧 이메일 (Gmail)
  - 💬 문자 메시지
  - 📝 메모
  - 📅 일정 (Google Calendar)
  - 💬 SNS 대화 (카카오톡, 라인 등)
  - 📞 통화 내역

- **타임라인 뷰**: 선택한 날짜의 모든 활동을 시간순으로 정렬
- **필터링**: 이벤트 타입별로 필터링 가능
- **통계**: 일일 활동 통계 제공

## 📁 파일 구조

```
/var/www/html/mycalendar/
├── index.html        # 메인 캘린더 UI
├── import.php        # 데이터 가져오기 페이지
├── api.php           # REST API 엔드포인트
├── db_config.php     # 데이터베이스 연결 설정
└── README.md         # 이 파일
```

## 🗄️ 데이터베이스

**데이터베이스명**: integrated_calendar

**테이블 구조**:
- `users` - 사용자 정보
- `events` - 통합 이벤트 데이터
- `data_sources` - 데이터 소스 연동 정보

## 🚀 시작하기

### 1. 캘린더 열기
브라우저에서 다음 주소로 접속:
```
http://onlyonegpt.mycafe24.com/mycalendar/
```

### 2. 샘플 데이터 생성
```
http://onlyonegpt.mycafe24.com/mycalendar/import.php
```
위 주소에서 "샘플 데이터 생성하기" 버튼을 클릭

### 3. 이벤트 추가
- 캘린더에서 "+ 이벤트 추가" 버튼 클릭
- 이벤트 정보 입력 후 저장

## 🔌 API 사용법

### 이벤트 조회
```bash
GET /mycalendar/api.php?action=get_events&user_id=1&start_date=2025-10-01&end_date=2025-10-31
```

### 특정 날짜의 이벤트 조회
```bash
GET /mycalendar/api.php?action=get_events_by_date&user_id=1&date=2025-10-15
```

### 이벤트 추가
```bash
POST /mycalendar/api.php?action=add_event
Content-Type: application/json

{
  "user_id": 1,
  "event_type": "memo",
  "title": "할 일 메모",
  "content": "프로젝트 마무리하기",
  "event_date": "2025-10-15 14:00:00",
  "sender": "",
  "receiver": ""
}
```

### 이벤트 삭제
```bash
GET /mycalendar/api.php?action=delete_event&event_id=1&user_id=1
```

### 통계 조회
```bash
GET /mycalendar/api.php?action=get_stats&user_id=1&date=2025-10-15
```

## 📊 이벤트 타입

| 타입 | 값 | 색상 | 설명 |
|------|-----|------|------|
| 이메일 | `email` | 빨강 | 이메일 수발신 내역 |
| 문자 | `sms` | 초록 | SMS 문자 메시지 |
| 메모 | `memo` | 노랑 | 개인 메모 및 할일 |
| 일정 | `calendar` | 파랑 | 캘린더 일정 |
| SNS | `sns` | 보라 | SNS 대화 내역 |
| 통화 | `call` | 주황 | 전화 통화 기록 |

## 🔒 보안

- 데이터베이스 비밀번호는 `db_config.php`에 저장됨
- 실제 운영 환경에서는 환경 변수 사용 권장
- API 키 및 OAuth 토큰은 암호화하여 저장 필요

## 🛠️ 향후 개발 계획

- [ ] Gmail API 연동
- [ ] Google Calendar API 연동
- [ ] 카카오톡 API 연동
- [ ] 모바일 앱 개발 (SMS, 통화기록 연동)
- [ ] 사용자 인증 시스템
- [ ] 데이터 암호화
- [ ] 검색 기능
- [ ] 데이터 백업/복원
- [ ] 알림 기능

## 📝 기술 스택

- **Frontend**: HTML5, CSS3, JavaScript, FullCalendar.js
- **Backend**: PHP 8.0
- **Database**: MariaDB 10.6
- **Server**: Apache 2.4

## 📞 문의

문제가 발생하거나 문의사항이 있으면 연락 주세요.

---

**생성일**: 2025-10-15
**버전**: 1.0.0
