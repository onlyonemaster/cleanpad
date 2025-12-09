# 해피미(HappyMe) 서버 배포 가이드

## 📦 배포 준비

로컬에서 파일이 `/home/learn/happyme/` 에 준비되어 있습니다.
압축 파일: `/home/learn/happyme.tar.gz` (30KB)

## 🚀 오픈서버에 배포하기

### 서버 정보
- **IP**: 172.233.72.208
- **SSH 비밀번호**: onlyOpen12#$
- **MySQL root 비밀번호**: onlyOpen12dbdb
- **OS**: Rocky Linux 9.5
- **PHP**: 8.0.30
- **웹서버**: Apache 2.4.62
- **MySQL**: MariaDB 10.6.22

---

## 방법 1: SCP로 파일 업로드 (권장)

### 1단계: 압축 파일 업로드

로컬 터미널에서:

```bash
scp /home/learn/happyme.tar.gz root@172.233.72.208:/tmp/
```

### 2단계: 서버 접속

```bash
ssh root@172.233.72.208
# 비밀번호: onlyOpen12#$
```

### 3단계: 파일 압축 해제

```bash
cd /var/www/html
tar -xzf /tmp/happyme.tar.gz
```

---

## 방법 2: 서버에서 직접 다운로드

서버에 접속 후:

```bash
ssh root@172.233.72.208

# 웹 루트로 이동
cd /var/www/html

# Git이 설치되어 있다면 (파일이 Git 저장소에 있는 경우)
# git clone [repository-url]

# 또는 wget/curl로 다운로드 (파일이 웹에 있는 경우)
# wget [file-url]
```

---

## 방법 3: SFTP 클라이언트 사용

FileZilla, WinSCP 등 SFTP 클라이언트 사용:

1. **호스트**: 172.233.72.208
2. **포트**: 22
3. **프로토콜**: SFTP
4. **사용자명**: root
5. **비밀번호**: onlyOpen12#$

원격 경로: `/var/www/html/`
로컬 경로: `/home/learn/happyme/`

---

## 🗄️ 데이터베이스 설치

### 1단계: MySQL 접속

```bash
mysql -u root -ponlyOpen12dbdb
```

### 2단계: 스키마 실행

방법 A - MySQL 클라이언트에서:
```sql
source /var/www/html/happyme/database/schema.sql;
quit;
```

방법 B - 커맨드라인에서:
```bash
mysql -u root -ponlyOpen12dbdb < /var/www/html/happyme/database/schema.sql
```

### 3단계: 데이터베이스 확인

```bash
mysql -u root -ponlyOpen12dbdb
```

```sql
USE happyme_db;
SHOW TABLES;
SELECT COUNT(*) FROM member;  -- 0이어야 함 (신규 DB)
SELECT COUNT(*) FROM rank;    -- 6이어야 함 (기본 직급)
SELECT COUNT(*) FROM product; -- 5이어야 함 (샘플 상품)
quit;
```

---

## 🔧 서버 설정

### 1. 파일 권한 설정

```bash
cd /var/www/html/happyme

# 소유자 변경
chown -R apache:apache .

# 디렉토리 권한
find . -type d -exec chmod 755 {} \;

# 파일 권한
find . -type f -exec chmod 644 {} \;

# 업로드 디렉토리 생성
mkdir -p assets/uploads
chmod 777 assets/uploads
```

### 2. Apache 가상 호스트 설정

```bash
vi /etc/httpd/conf.d/happyme.conf
```

내용:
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

### 3. .htaccess 생성

```bash
cat > /var/www/html/happyme/.htaccess << 'EOF'
Options -Indexes
ServerSignature Off

php_flag display_errors Off
php_value upload_max_filesize 10M
php_value post_max_size 10M

<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteBase /happyme/
</IfModule>

<IfModule mod_headers.c>
    Header set X-Content-Type-Options "nosniff"
    Header set X-Frame-Options "SAMEORIGIN"
    Header set X-XSS-Protection "1; mode=block"
</IfModule>
EOF
```

### 4. Apache 재시작

```bash
# 설정 테스트
apachectl configtest

# 재시작
systemctl restart httpd

# 상태 확인
systemctl status httpd
```

### 5. 방화벽 설정

```bash
# HTTP 포트 열기
firewall-cmd --permanent --add-service=http
firewall-cmd --permanent --add-service=https
firewall-cmd --reload

# 확인
firewall-cmd --list-all
```

### 6. SELinux 설정 (필요시)

```bash
# SELinux 상태 확인
getenforce

# 정책 설정
setsebool -P httpd_can_network_connect 1
setsebool -P httpd_can_network_connect_db 1

# 컨텍스트 설정
chcon -R -t httpd_sys_content_t /var/www/html/happyme
chcon -R -t httpd_sys_rw_content_t /var/www/html/happyme/assets/uploads
```

---

## ✅ 설치 확인

### 1. PHP 동작 확인

```bash
echo "<?php phpinfo(); ?>" > /var/www/html/happyme/test.php
```

브라우저에서 접속:
```
http://172.233.72.208/happyme/test.php
```

확인 후 삭제:
```bash
rm /var/www/html/happyme/test.php
```

### 2. 데이터베이스 연결 테스트

```bash
cd /var/www/html/happyme
php -r "require 'config/database.php'; echo 'DB 연결 성공!';"
```

### 3. 웹사이트 접속

브라우저에서:
```
http://172.233.72.208/happyme/
```

다음 페이지가 보여야 합니다:
- 메인 페이지 (index.php)
- 로그인 페이지 (/user/login.php)
- 회원가입 페이지 (/user/register.php)

### 4. 테스트 회원가입

1. 회원가입 페이지에서 테스트 계정 생성
2. 로그인 테스트
3. 대시보드 접근 확인

---

## 🔍 트러블슈팅

### 문제: 페이지가 표시되지 않음

```bash
# Apache 에러 로그 확인
tail -f /var/log/httpd/happyme_error.log

# PHP 에러 로그
tail -f /var/log/httpd/error_log

# Apache 재시작
systemctl restart httpd
```

### 문제: 데이터베이스 연결 오류

```bash
# MySQL 상태 확인
systemctl status mariadb

# MySQL 재시작
systemctl restart mariadb

# 연결 테스트
mysql -u root -ponlyOpen12dbdb -e "SHOW DATABASES;"
```

### 문제: 권한 오류

```bash
# 소유자 재설정
chown -R apache:apache /var/www/html/happyme

# SELinux 문제
setenforce 0  # 임시
# 영구적으로는 /etc/selinux/config 수정
```

### 문제: 404 Not Found

```bash
# DocumentRoot 확인
grep -r "DocumentRoot" /etc/httpd/conf.d/

# 파일 존재 확인
ls -la /var/www/html/happyme/index.php

# Apache 재시작
systemctl restart httpd
```

---

## 🔐 보안 강화 (배포 후 필수!)

### 1. 관리자 비밀번호 변경

```sql
USE happyme_db;

-- 새 비밀번호 해시 생성 (PHP 실행)
-- php -r "echo password_hash('새비밀번호', PASSWORD_BCRYPT);"

UPDATE admin
SET password = '생성된_해시값'
WHERE username = 'admin';
```

### 2. 데이터베이스 사용자 생성

```sql
-- 전용 사용자 생성
CREATE USER 'happyme_user'@'localhost' IDENTIFIED BY '강력한비밀번호';
GRANT ALL PRIVILEGES ON happyme_db.* TO 'happyme_user'@'localhost';
FLUSH PRIVILEGES;
```

`config/database.php` 수정:
```php
define('DB_USER', 'happyme_user');
define('DB_PASS', '강력한비밀번호');
```

### 3. 에러 표시 비활성화

`config/config.php`:
```php
error_reporting(0);
ini_set('display_errors', 0);
```

### 4. 불필요한 파일 삭제

```bash
rm -f /var/www/html/happyme/INSTALL.md
rm -f /var/www/html/happyme/DEPLOY.md
rm -f /var/www/html/happyme/README.md
```

---

## 📋 배포 체크리스트

배포 전:
- [ ] 모든 파일이 준비되었는가?
- [ ] 데이터베이스 스키마가 준비되었는가?
- [ ] 서버 접속 정보를 확인했는가?

배포 중:
- [ ] 파일이 서버에 업로드되었는가?
- [ ] 데이터베이스가 생성되었는가?
- [ ] 파일 권한이 올바르게 설정되었는가?
- [ ] Apache 설정이 완료되었는가?

배포 후:
- [ ] 웹사이트가 정상적으로 표시되는가?
- [ ] 회원가입이 작동하는가?
- [ ] 로그인이 작동하는가?
- [ ] 대시보드에 접근할 수 있는가?

보안:
- [ ] 관리자 비밀번호를 변경했는가?
- [ ] 데이터베이스 비밀번호를 변경했는가?
- [ ] 에러 표시를 비활성화했는가?
- [ ] 불필요한 파일을 삭제했는가?
- [ ] 방화벽이 설정되었는가?

---

## 🎉 배포 완료!

모든 단계가 완료되면 다음 주소로 접속하세요:

**http://172.233.72.208/happyme/**

해피미 시스템을 즐겁게 사용하세요! 💝

---

## 📞 지원

배포 중 문제가 발생하면:

1. 에러 로그 확인
   - Apache: `/var/log/httpd/happyme_error.log`
   - PHP: `/var/log/httpd/error_log`

2. 서비스 상태 확인
   ```bash
   systemctl status httpd
   systemctl status mariadb
   ```

3. 파일 권한 확인
   ```bash
   ls -la /var/www/html/happyme/
   ```

문제가 지속되면 시스템 관리자에게 문의하세요.
