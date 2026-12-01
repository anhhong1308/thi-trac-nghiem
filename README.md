# DEV NOTES – THI TRẮC NGHIỆM

> Sổ tay ghi nhớ khi phát triển, chạy thử và kiểm tra hệ thống.
> Cập nhật sau mỗi lần hoàn thành một chức năng.

## 1. Thông tin môi trường

- Project: `D:\ĐACN\thi-trac-nghiem`
- Laravel: `12.70.2`
- PHP: `8.5.12`
- Composer: `2.10.3`
- Node.js: `24.21.0`
- Git: `2.55.0.windows.5`
- Database: `thi_trac_nghiem`
- DB Host: `127.0.0.1`
- DB Port: `3306`
- GitHub: https://github.com/anhhong1308/thi-trac-nghiem
- Branch: `master`
## Tài khoản thử nghiệm

Dùng chung mật khẩu: `12345678`

| Tài khoản | Vai trò | Mật khẩu |
|---|---|---|
| `vanbinh@ued.com` | Sinh viên | `12345678` |
| `admin@test.com` | Admin | `12345678` |
| `teacher@test.com` | Giảng viên | `12345678` |
| `admin@test.com` | Admin thử nghiệm | `12345678` |
| `vankhagiangvien@ued.com` | Giảng viên | ` 12345678` |

**Lưu ý khi kiểm thử:**
- Sử dụng các tài khoản trên để kiểm tra chức năng theo từng vai trò.
- Không sử dụng tài khoản thử nghiệm cho môi trường thực tế.
- Không đưa mật khẩu thật hoặc thông tin đăng nhập nhạy cảm lên GitHub công khai.
- Nếu tài khoản không đăng nhập được, kiểm tra lại email, vai trò và trạng thái tài khoản trong bảng `users` của database.


## 2. Cách chạy project

### Trước khi chạy
1. Mở XAMPP.
2. Khởi động MySQL.
3. Kiểm tra database `thi_trac_nghiem`.
4. Mở PowerShell tại thư mục project.

### Chạy Laravel

```powershell
php artisan serve 
```

### Chạy Vite

Mở terminal thứ hai:

```powershell
npm.cmd run dev
```

### Build frontend

```powershell
npm.cmd run build
```

### Kiểm tra route

```powershell
php artisan route:list
```

### Kiểm tra cú pháp PHP

```powershell
php -l đường/dẫn/file.php
```

## 4. Quy tắc nghiệp vụ đã thống nhất

### Vai trò

- `admin`: Quản trị viên.
- `teacher`: Giảng viên.
- `student`: Sinh viên.

Không cho phép người dùng tự đăng ký Admin.

### Trạng thái tài khoản

- `pending`: Chờ duyệt.
- `approved`: Đã duyệt.
- `rejected`: Bị từ chối.

### Đăng ký tài khoản

- Sinh viên đăng ký: tự động `approved`.
- Giảng viên đăng ký: tự động `pending`.
- Giảng viên pending được đăng nhập nhưng không được sử dụng chức năng giảng viên.
- Admin chính duyệt tài khoản giảng viên.
- Tài khoản Admin hiện tại không bị ảnh hưởng.

## 5. Các lỗi và kinh nghiệm cần nhớ

### Laravel và PHP

- Nếu Laravel báo lỗi class hoặc route, kiểm tra `route:list`.
- Nếu PHP báo lỗi cú pháp, dùng `php -l`.
- Nếu sửa route hoặc cấu hình mà hệ thống chưa nhận, kiểm tra cache trước khi xử lý tiếp.

### Vue và Vite

- Nếu trang Vue trắng, kiểm tra Console trình duyệt.
- Kiểm tra tên file và đường dẫn Inertia render có khớp không.
- Sau khi sửa Vue, chạy `npm.cmd run build`.
- Không cần chạy Vite build để sử dụng mỗi lần nếu đang chạy `npm.cmd run dev`.

### Git

Kiểm tra thay đổi:

```powershell
git status
```

Xem lịch sử:

```powershell
git log --oneline -10
```

Commit:

```powershell
git add .
git commit -m "Mo ta thay doi"
```

Push:

```powershell
git push origin master
```

