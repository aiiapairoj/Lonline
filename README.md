# Lonline — ระบบลาออนไลน์

ระบบจัดการการลาออนไลน์สำหรับองค์กรขนาดเล็ก-กลาง  
**Tech:** PHP 8 + MySQL/MariaDB + PDO + Tailwind CSS (CDN) + Chart.js  
**Style:** Glassmorphism · Dark/Light Toggle · Buddhist Era (พ.ศ.)

---

## ✨ ฟีเจอร์หลัก

- 🔐 ระบบ Login (CSRF, session regenerate, password_hash)
- 👥 RBAC 3 ระดับ: Admin / Manager / Employee
- 📝 CRUD ใบลา (สร้าง / ดูรายการ / ยกเลิก / ไฟล์แนบ)
- ✅ Workflow อนุมัติ 1 ขั้น (อนุมัติ / ปฏิเสธ + หมายเหตุ)
- 📅 ปฏิทินการลาแบบเดือน (interactive)
- 📊 Dashboard + กราฟ (Bar / Doughnut) Chart.js
- 📤 Export CSV (UTF-8 BOM พร้อม Excel ภาษาไทย)
- 📥 Import พนักงานจาก CSV
- 💬 LINE Messaging API (push notification)
- 📜 Audit Log บันทึกทุก action
- ⚙️ Config Panel ปรับการตั้งค่าระบบ
- 🌗 Dark/Light Mode + Sidebar Collapse + Fullscreen
- 📱 Responsive: Desktop / Tablet / Mobile

---

## 🚀 การติดตั้ง

### 1. วางโฟลเดอร์
```
C:\xampp\htdocs\Lonline\
```

### 2. Import ฐานข้อมูล
เปิด phpMyAdmin → New → Import `database/schema.sql`  
หรือใช้ command line:
```bash
mysql -u root -p < database/schema.sql
```

### 3. ปรับ config (ถ้าจำเป็น)
แก้ `config/config.php`:
```php
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'lonline');
define('DB_USER', 'root');
define('DB_PASS', '');
define('APP_URL', '/Lonline');  // ปรับให้ตรงกับ URL จริง
```

### 4. รัน Installer ครั้งแรก
เปิด `http://localhost/Lonline/install.php` → ติ๊กยืนยัน → ปุ่ม **ติดตั้ง**  
จะ reset password ของบัญชี seed ทั้งหมดให้ตรงตามค่าเริ่มต้น

### 5. ⚠️ ลบไฟล์ `install.php` ทิ้งหลังใช้งานเสร็จ

### 6. เข้าใช้งาน
`http://localhost/Lonline/`

| Username | Password | Role |
|----------|----------|------|
| admin    | admin123 | ผู้ดูแลระบบ |
| manager  | manager123 | หัวหน้างาน |
| employee | employee123 | พนักงาน |
| somsri   | employee123 | พนักงาน |
| preecha  | employee123 | พนักงาน |

---

## 📂 โครงสร้างโปรเจค

```
Lonline/
├── .htaccess               # Security headers + uploads protection
├── index.php               # Entry → redirect to dashboard
├── install.php             # Installer (ลบทิ้งหลังใช้)
├── README.md
├── config/
│   ├── config.php          # DB / Session / CSRF / APP_URL
│   └── helpers.php         # Thai date, auth, audit, etc.
├── auth/
│   ├── login.php           # หน้า Login + Glassmorphism
│   └── logout.php
├── includes/
│   ├── header.php          # <head> + Topbar
│   ├── sidebar.php         # Sidebar + RBAC menu
│   └── footer.php
├── pages/
│   ├── dashboard.php       # 📊 Dashboard + Charts
│   ├── leave-request.php   # 📝 My leave + new form
│   ├── leave-approval.php  # ✅ Approval (manager/admin)
│   ├── leave-report.php    # 📤 Report + CSV export
│   ├── calendar.php        # 📅 Calendar
│   ├── users.php           # 👥 User CRUD (admin)
│   ├── import.php          # 📥 Import CSV (admin)
│   ├── audit-log.php       # 📜 Audit (admin)
│   ├── settings.php        # ⚙️ Settings (admin)
│   └── profile.php         # 👤 My profile
├── api/
│   ├── leave-action.php    # AJAX approve/reject
│   └── line-notify.php     # LINE Messaging push helper
├── assets/
│   ├── css/glass.css
│   └── js/app.js
├── database/
│   └── schema.sql          # MySQL schema + seed data
└── uploads/                # ไฟล์แนบใบลา (PHP execution disabled)
```

---

## 🔒 Security

- **CSRF Protection** — ทุก POST request ตรวจสอบ token
- **PDO Prepared Statements** — ป้องกัน SQL Injection 100%
- **password_hash() / password_verify()** — bcrypt
- **Session regeneration** — ป้องกัน session fixation
- **HTTP-only cookies + SameSite=Lax**
- **htmlspecialchars()** ทุก output → กัน XSS
- **Upload validation** — ตรวจ extension + size + disable PHP exec in `/uploads`
- **RBAC enforcement** — `require_role()` ทุกหน้า admin/manager
- **Audit Log** — บันทึก IP / User-Agent / Action ครบ

---

## 💬 LINE Messaging API Setup

1. สร้าง Messaging API channel ที่ [LINE Developers Console](https://developers.line.biz/)
2. คัดลอก **Channel Access Token** (Long-lived)
3. ใน Lonline → **ตั้งค่าระบบ** → กรอก Token → เปิด toggle "เปิดใช้งาน"
4. ผู้ใช้แต่ละคน เพิ่ม **LINE User ID** ในหน้าโปรไฟล์
5. ผู้ใช้ต้องเป็นเพื่อนกับ Official Account ของระบบก่อน

ระบบจะ push ข้อความหา user เมื่อใบลาได้รับการอนุมัติ/ปฏิเสธ

---

## 📱 Responsive Breakpoints

| Device | Width | Behavior |
|--------|-------|----------|
| Mobile | < 640px | Sidebar slide-in overlay |
| Tablet | 640–1024px | Sidebar slide-in overlay |
| Desktop | ≥ 1024px | Sidebar sticky + collapsible |

---

## 🛠️ Customization

- **โทนสี** — แก้ใน `assets/css/glass.css` (Tailwind config inline ใน `header.php`)
- **เพิ่มประเภทการลา** — เพิ่ม row ใน table `leave_types`
- **แก้ Workflow เป็น 2 ขั้น** — เพิ่มคอลัมน์ `approver_2_id`, `status` enum เพิ่ม `partial_approved`

---

## 📦 Deploy Checklist

- [ ] เปลี่ยน DB credentials ใน `config/config.php`
- [ ] ปรับ `APP_URL` ให้ตรง production
- [ ] ลบ `install.php`
- [ ] ตั้งค่า HTTPS (แก้ session cookie `'secure' => true`)
- [ ] เปลี่ยน password seed accounts ทันที
- [ ] กรอก LINE Channel Token
- [ ] ตั้ง file permission: `uploads/` writable, อื่นๆ read-only

---

## 📜 License

โปรเจคนี้สร้างสำหรับใช้งานภายในองค์กร · MIT-flavored
