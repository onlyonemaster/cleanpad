# 해피미(HappyMe) 설치 가이드

## 📋 시스템 요구사항

- **OS**: Rocky Linux 9.5 이상
- **웹서버**: Apache 2.4 이상
- **PHP**: 8.0 이상
- **MySQL**: MariaDB 10.6 이상
- **디스크 용량**: 최소 500MB 이상

## 🚀 설치 방법

### 1. 파일 업로드

오픈서버(172.233.72.208)에 SSH로 접속합니다:

```bash
ssh root@172.233.72.208
# 비밀번호: onlyOpen12#$
```

웹 루트 디렉토리로 이동:

```bash
cd /var/www/html
```

로컬에서 파일을 서버로 업로드 (로컬 터미널에서):

```bash
scp -r /home/learn/happyme root@172.233.72.208:/var/www/html/
```

또는 서버에서 직접 파일 생성 후 업로드

### 2. 데이터베이스 생성

MySQL에 접속:

```bash
mysql -u root -p
# 비밀번호: onlyOpen12dbdb
```

데이터베이스 스키마 실행:

```sql
source /var/www/html/happyme/database/schema.sql
```

또는:

```bash
mysql -u root -ponlyOpen12dbdb < /var/www/html/happyme/database/schema.sql
```

### 3. 파일 권한 설정

```bash
cd /var/www/html/happyme

# 디렉토리 권한 설정
find . -type d -exec chmod 755 {} \;

# 파일 권한 설정
find . -type f -exec chmod 644 {} \;

# Apache 소유자 설정
chown -R apache:apache /var/www/html/happyme

# 업로드 디렉토리 생성 및 권한
mkdir -p assets/uploads
chmod 777 assets/uploads
```

### 4. Apache 설정

가상 호스트 설정 파일 생성:

```bash
vi /etc/httpd/conf.d/happyme.conf
```

다음 내용 입력:

```apache
<VirtualHost *:80>
    ServerName 172.233.72.208
    DocumentRoot /var/www/html/happyme

    <Directory /var/www/html/happyme>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog /var/log/httpd/happyme_error.log
    CustomLog /var/log/httpd/happyme_access.log combined
</VirtualHost>
```

Apache 재시작:

```bash
systemctl restart httpd
```

### 5. PHP 설정 확인

```bash
php -v  # PHP 버전 확인
```

필요한 PHP 확장 모듈 확인:

```bash
php -m | grep -E 'pdo|mysql|mbstring|json'
```

누락된 모듈 설치 (필요시):

```bash
dnf install php-pdo php-mysqlnd php-mbstring php-json
systemctl restart httpd
```

### 6. .htaccess 파일 생성

```bash
vi /var/www/html/happyme/.htaccess
```

다음 내용 입력:

```apache
# 보안 설정
Options -Indexes
ServerSignature Off

# PHP 설정
php_flag display_errors Off
php_value upload_max_filesize 10M
php_value post_max_size 10M
php_value max_execution_time 300

# URL Rewrite (선택사항)
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteBase /happyme/

    # HTTPS 강제 (SSL 인증서 설치 후)
    # RewriteCond %{HTTPS} off
    # RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
</IfModule>

# 보안 헤더
<IfModule mod_headers.c>
    Header set X-Content-Type-Options "nosniff"
    Header set X-Frame-Options "SAMEORIGIN"
    Header set X-XSS-Protection "1; mode=block"
</IfModule>
```

### 7. 설정 파일 수정

데이터베이스 연결 정보 확인:

```bash
vi /var/www/html/happyme/config/database.php
```

필요시 수정:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'happyme_db');
define('DB_USER', 'root');
define('DB_PASS', 'onlyOpen12dbdb');
```

### 8. 방화벽 설정

HTTP 포트 허용:

```bash
firewall-cmd --permanent --add-service=http
firewall-cmd --permanent --add-service=https
firewall-cmd --reload
```

### 9. SELinux 설정 (필요시)

```bash
# SELinux 상태 확인
getenforce

# SELinux 정책 설정
setsebool -P httpd_can_network_connect 1
setsebool -P httpd_can_network_connect_db 1

# 또는 임시로 비활성화 (권장하지 않음)
# setenforce 0
```

## 🔍 설치 확인

### 1. 웹 브라우저에서 접속

```
http://172.233.72.208/happyme/
```

### 2. 관리자 계정 로그인 테스트

관리자 페이지: `http://172.233.72.208/happyme/admin/`

- 아이디: admin
- 비밀번호: admin123

### 3. 회원 가입 테스트

메인 페이지에서 "회원가입" 버튼 클릭하여 테스트

## 📁 디렉토리 구조

```
happyme/
├── admin/              # 관리자 페이지
├── user/               # 회원 페이지
│   ├── login.php
│   ├── register.php
│   ├── dashboard.php
│   ├── network.php
│   ├── autoship.php
│   └── bonus.php
├── config/             # 설정 파일
│   ├── config.php
│   └── database.php
├── includes/           # 공통 함수
│   └── functions.php
├── assets/             # 리소스 파일
│   ├── css/
│   │   └── style.css
│   ├── js/
│   └── images/
├── database/           # 데이터베이스 스키마
│   └── schema.sql
└── index.php           # 메인 페이지
```

## 🛠️ 주요 기능

### 회원 관리
- ✅ 회원 가입/로그인
- ✅ 회원 정보 관리
- ✅ 추천인/후원인 관리
- ✅ 직급 관리 및 승급

### 네트워크 계보
- ✅ 후원인 계보 조회
- ✅ 추천인 계보 조회
- ✅ 트리형 시각화
- ✅ 하위 회원 분석

### 오토쉽
- ✅ 오토쉽 등록
- ✅ 자동 결제 관리
- ✅ 결제 내역 조회
- ✅ 배송 정보 관리

### 수당 관리
- ✅ 수당 발생 내역
- ✅ 월별 수당 집계
- ✅ 수당 지급 내역
- ✅ 원천징수 관리

### 대시보드
- ✅ 실시간 통계
- ✅ 최근 주문 내역
- ✅ 수당 현황
- ✅ 네트워크 정보

## 🔐 보안 설정

### 1. 비밀번호 변경 (필수!)

데이터베이스 비밀번호 변경:

```bash
mysql -u root -p
```

```sql
ALTER USER 'root'@'localhost' IDENTIFIED BY '새로운비밀번호';
FLUSH PRIVILEGES;
```

관리자 비밀번호 변경:

```sql
USE happyme_db;
UPDATE admin SET password = '$2y$10$새로운해시값' WHERE username = 'admin';
```

### 2. SSL 인증서 설치 (권장)

Let's Encrypt 사용:

```bash
dnf install certbot python3-certbot-apache
certbot --apache -d yourdomain.com
```

### 3. 데이터베이스 보안

별도의 데이터베이스 사용자 생성:

```sql
CREATE USER 'happyme_user'@'localhost' IDENTIFIED BY '강력한비밀번호';
GRANT ALL PRIVILEGES ON happyme_db.* TO 'happyme_user'@'localhost';
FLUSH PRIVILEGES;
```

### 4. 파일 업로드 보안

```bash
# 업로드 디렉토리에 .htaccess 생성
vi /var/www/html/happyme/assets/uploads/.htaccess
```

```apache
# PHP 실행 방지
php_flag engine off
AddType text/plain .php .php3 .phtml .pht
```

## 📝 설정 커스터마이징

### 사이트 정보 변경

`config/config.php` 파일 수정:

```php
define('SITE_NAME', '해피미');
define('SITE_URL', 'http://172.233.72.208/happyme');
define('SITE_EMAIL', 'support@happyme.com');
```

### 수당 비율 변경

`database/schema.sql`의 bonus_type 데이터 수정

### 직급 체계 변경

`database/schema.sql`의 rank 데이터 수정

## ⚠️ 문제 해결

### Apache 에러 확인

```bash
tail -f /var/log/httpd/happyme_error.log
```

### PHP 에러 확인

```bash
tail -f /var/log/httpd/error_log
```

### 데이터베이스 연결 오류

```bash
# MySQL 서비스 확인
systemctl status mariadb

# MySQL 재시작
systemctl restart mariadb
```

### 권한 오류

```bash
# 소유자 재설정
chown -R apache:apache /var/www/html/happyme

# SELinux 컨텍스트 복원
restorecon -Rv /var/www/html/happyme
```

## 📞 지원

문제가 발생하면 다음을 확인하세요:

1. PHP 버전: `php -v`
2. Apache 상태: `systemctl status httpd`
3. MySQL 상태: `systemctl status mariadb`
4. 에러 로그: `/var/log/httpd/happyme_error.log`
5. PHP 에러: `/var/log/httpd/error_log`

## 🎉 설치 완료!

모든 설정이 완료되었습니다.

메인 페이지에 접속하여 시스템을 사용하세요:
**http://172.233.72.208/happyme/**

행복한 비즈니스 되세요! 💝
