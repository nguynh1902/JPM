# JPM Marine — Hệ thống Quản lý & Tra cứu Phụ tùng Động cơ Thủy

Dự án gồm 2 phần chính:
- `BE_JPM/`: Backend API xây dựng bằng **Laravel 12** (PHP 8.2+, MySQL 8)
- `FE_JPM/`: Frontend SPA xây dựng bằng **Vue 3 + Vite**

---

## Cách 1: Chạy thử trên máy cá nhân (XAMPP / PHP + Node.js)

### Yêu cầu môi trường
- PHP >= 8.2 (bật các extension: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `zip`, `intl`)
- Composer
- MySQL 8 (hoặc MariaDB qua XAMPP)
- Node.js >= 20 & npm

### Bước 1: Tạo Database
Tạo cơ sở dữ liệu trống tên `db_jpm` (UTF8MB4) trong MySQL / phpMyAdmin.

### Bước 2: Cài đặt & chạy Backend (`BE_JPM`)
```bash
cd BE_JPM
composer install
cp .env.local.example .env
php artisan key:generate
php artisan storage:link
php artisan migrate --seed
php artisan serve
```
> Nếu trên Windows PowerShell, dùng `Copy-Item .env.local.example .env` thay cho `cp`.
> Backend chạy tại: `http://127.0.0.1:8000`

### Bước 3: Cài đặt & chạy Frontend (`FE_JPM`)
Mở terminal thứ 2:
```bash
cd FE_JPM
npm install
cp .env.local.example .env
npm run dev
```
> Frontend chạy tại: `http://localhost:5173`

---

## Cách 2: Chạy bằng Docker Compose (Production / Staging)

### Bước 1: Chuẩn bị file môi trường
```bash
cp .env.docker.example .env
cp BE_JPM/.env.example BE_JPM/.env
```
Mở `.env` (thư mục gốc) và `BE_JPM/.env`, cập nhật khớp mật khẩu `MYSQL_PASSWORD`, `REDIS_PASSWORD`, `APP_URL`, `FRONTEND_URL`, `CORS_ALLOWED_ORIGINS`.

### Bước 2: Tạo `APP_KEY` cho Backend
```bash
docker compose build backend
docker compose run --rm --no-deps backend php artisan key:generate --show
```
Dán giá trị `base64:...` vừa sinh ra vào dòng `APP_KEY=` trong `BE_JPM/.env`.

### Bước 3: Khởi động hệ thống & nạp dữ liệu ban đầu
```bash
docker compose up -d --build
docker compose exec backend php artisan db:seed --force
```
> Mặc định Nginx mở tại cổng `NGINX_HTTP_PORT` (mặc định `80`).

---

## Đường dẫn & Tài khoản kiểm thử mặc định (sau khi chạy `--seed`)

| Khu vực | Đường dẫn (Local) | Tài khoản mẫu | Mật khẩu |
|---|---|---|---|
| Trang Khách hàng | `http://localhost:5173` | Tự đăng ký mới | — |
| Cổng Quản trị (Admin) | `http://localhost:5173/portal/login` | `admin@jpm.com` | `12345678` |
| Cổng Nhân viên (Staff) | `http://localhost:5173/portal/login` | `staff@jpm.com` | `12345678` |

> **Lưu ý bảo mật:** Hãy đổi ngay mật khẩu của `admin@jpm.com` và `staff@jpm.com` khi đưa lên môi trường thật.

---

## Ghi chú gửi Email (OTP & Thông báo đơn hàng)
- Mặc định local đặt `MAIL_MAILER=log`: mọi email và mã OTP sẽ được ghi vào `BE_JPM/storage/logs/laravel.log` để kiểm thử nhanh không cần cấu hình SMTP.
- Khi cần gửi mail thật: vào **Admin → Cấu Hình Hệ Thống → Cấu Hình Gửi Mail**, nhập tài khoản Gmail + App Password (16 ký tự) và bật công tắc kích hoạt (Cách 1); hoặc chuyển `MAIL_MAILER=smtp` với `MAIL_SCHEME=smtp` (cổng `587`) / `MAIL_SCHEME=smtps` (cổng `465`) trong `BE_JPM/.env` (Cách 2).

---

## Chạy kiểm thử tự động (Automated Tests)
```bash
# Backend (Laravel Pest / PHPUnit - dùng SQLite in-memory, an toàn không chạm DB thật)
cd BE_JPM && php artisan test

# Frontend (Vitest + Build production)
cd FE_JPM && npm test -- --run && npm run build
```
