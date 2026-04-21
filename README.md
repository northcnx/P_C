# UP Net Zero — ระบบบันทึกข้อมูลก๊าซเรือนกระจก

ระบบ Login พร้อม Role-Based Access Control (RBAC) สำหรับบันทึกข้อมูลการปล่อยก๊าซเรือนกระจก (GHG)  
ใช้ PHP + MySQL (phpMyAdmin) | Database: `upnetzero`

---

## 📁 โครงสร้างไฟล์

```
R1/
├── README.md                    ← ไฟล์นี้
├── login.php                    ← หน้า Login (Entry Point)
├── logout.php                   ← ออกจากระบบ + destroy session
│
├── config/
│   └── db.php                   ← PDO Connection (upnetzero DB)
│
├── includes/
│   ├── auth.php                 ← Session guard / timeout / role check
│   ├── ping.php                 ← AJAX endpoint ต่ออายุ session
│   └── 403.php                  ← หน้า Forbidden (403)
│
├── assets/
│   ├── css/
│   │   ├── login.css            ← Glassmorphism + animated bg
│   │   ├── admin.css            ← Dark admin panel theme
│   │   └── user.css             ← Teal user portal theme
│   └── js/
│       └── session-timer.js     ← Countdown + auto-logout JS
│
├── admin/                       ← [admin, admin_c เท่านั้น]
│   ├── index.php                ← Admin Dashboard (scope summary)
│   ├── users.php                ← จัดการ User [admin เท่านั้น]
│   └── items.php                ← จัดการ Emission Factor
│
└── user/                        ← [user, user_n เท่านั้น]
    ├── index.php                ← User Dashboard (ดูข้อมูลตัวเอง)
    └── submit.php               ← กรอกข้อมูล [user เท่านั้น]
```

---

## 🗄️ ฐานข้อมูล — `upnetzero`

**Host:** 127.0.0.1 | **Port:** 3306 | **Charset:** utf8mb4

### ตาราง (Tables)

#### `users` — บัญชีผู้ใช้งาน
| Column | Type | รายละเอียด |
|--------|------|------------|
| `id` | int AUTO_INCREMENT | Primary Key |
| `username` | varchar(50) UNIQUE | ชื่อผู้ใช้ |
| `password` | varchar(50) | รหัสผ่าน (plain text ปัจจุบัน) |
| `firstname` | varchar(100) | ชื่อจริง |
| `lastname` | varchar(100) | นามสกุล |
| `role` | enum | `admin`, `user`, `admin_c`, `user_n` |
| `profile_image` | varchar(255) | path รูปโปรไฟล์ |
| `Affiliation` | int (FK) | → `affiliation_id.id` |
| `email` | varchar(255) UNIQUE | อีเมล |
| `created_at` | timestamp | วันที่สร้าง |

#### `admin_g` — กลุ่ม Scope
| Column | Type | รายละเอียด |
|--------|------|------------|
| `id` | int AUTO_INCREMENT | Primary Key |
| `scope` | int | 1=Scope1, 2=Scope2, 3=Scope3 |
| `name_tiem` | varchar(255) UNIQUE | ชื่อประเภทการปล่อย |

**ข้อมูล:**
- Scope 1: การเผาไหม้อยู่กับที่, On Road, Off Road
- Scope 2: การใช้ไฟฟ้า
- Scope 3: การซื้อวัตถุดิบ, สินค้าทุน

#### `admin_year` — ปีงบประมาณ
| Column | Type | รายละเอียด |
|--------|------|------------|
| `id` | int AUTO_INCREMENT | Primary Key |
| `year` | int UNIQUE | ปี พ.ศ. |
| `created_at` | timestamp | วันที่เพิ่ม |

#### `admin_item` — รายการ Emission Factor
| Column | Type | รายละเอียด |
|--------|------|------------|
| `id` | int AUTO_INCREMENT | Primary Key |
| `year_id` | int (FK) | → `admin_year.id` CASCADE DELETE |
| `scope` | int (FK) | → `admin_g.id` |
| `name_tiem` | varchar(255) | ชื่อรายการ |
| `unit` | varchar(255) | หน่วยวัด |
| `AD` | float | Activity Data / Emission Factor |
| `created_at` | timestamp | วันที่สร้าง |

**Unique:** (`year_id`, `scope`, `name_tiem`)

#### `affiliation_id` — หน่วยงาน / คณะ
| Column | Type | รายละเอียด |
|--------|------|------------|
| `id` | int AUTO_INCREMENT | Primary Key |
| `affiliation_item` | varchar(255) | ชื่อหน่วยงาน |

**ข้อมูล:** 19 คณะ/หน่วยงานของมหาวิทยาลัยพะเยา

#### `user_item` — ข้อมูลที่ User กรอก
| Column | Type | รายละเอียด |
|--------|------|------------|
| `id` | int AUTO_INCREMENT | Primary Key |
| `admin_item_id` | int (FK) | → `admin_item.id` CASCADE DELETE |
| `affiliation_id` | int (FK) | → `affiliation_id.id` |
| `year_id` | int (FK) | → `admin_year.id` CASCADE DELETE |
| `Vol` | decimal(13,4) | ปริมาณการใช้ |
| `pdf_import` | text | ไฟล์แนบ (path) |
| `create_year` | date | วันที่บันทึก |

**Unique:** (`admin_item_id`, `affiliation_id`, `year_id`)

---

## 🔐 ระบบสิทธิ์ (Role-Based Access)

| Role | Login Redirect | Dashboard | กรอกข้อมูล | จัดการ Scope | จัดการ User |
|------|---------------|-----------|------------|-------------|------------|
| **admin** | `/admin/` | ✅ | ➖ | ✅ | ✅ |
| **admin_c** | `/admin/` | ✅ | ➖ | 👁️ ดูได้ | ❌ |
| **user** | `/user/` | ✅ | ✅ | ➖ | ❌ |
| **user_n** | `/user/` | 👁️ ดูได้ | ❌ | ➖ | ❌ |

---

## ⏰ Session Management

- **Timeout:** 1 ชั่วโมง (3600 วินาที) นับจาก last activity
- **Countdown Timer:** แสดงในทุกหน้า (header)
- **Warning Modal:** แสดงเมื่อเหลือ 2 นาที → สามารถกด "ต่ออายุ"
- **Auto Logout:** redirect `/logout.php?timeout=1` เมื่อหมดเวลา
- **Endpoint:** `includes/ping.php` รีเซ็ต last_activity ผ่าน AJAX

---

## 🛡️ Security

1. **PDO Prepared Statements** — ทุก query ป้องกัน SQL Injection
2. **session_regenerate_id(true)** — ป้องกัน Session Fixation หลัง login
3. **HttpOnly Cookie** — ป้องกัน JS อ่าน session cookie
4. **Role Guard** — `require_role()` ทุกหน้า admin/user
5. **htmlspecialchars()** — ทุก output ป้องกัน XSS

> ⚠️ **TODO Password Hashing**: ปัจจุบัน DB เก็บ plain text  
> ควรอัพเกรดเป็น `password_hash(PASSWORD_BCRYPT)` + `password_verify()`

---

## 🚀 วิธีติดตั้งและการเปิดใช้งาน (Deployment guide)

ระบบรองรับการตั้งค่าผ่านไฟล์ `.env` เพื่อความปลอดภัยและง่ายต่อการย้าย Environment

### 1. การตั้งค่าระบบฐานข้อมูล (Database Setup)
1. ติดตั้ง XAMPP หรือสร้าง Database บน Server
2. Import SQL schema เข้าฐานข้อมูล (ระบบใช้ฐานข้อมูลชื่อ `upnetzero` เป็นค่าเริ่มต้น)
3. คัดลอกไฟล์ `.env.example` แล้วเปลี่ยนชื่อเป็น `.env` ในโฟลเดอร์รันไทม์ (Root folder)
4. แก้ไขข้อมูลในไฟล์ `.env` ตามเซิร์ฟเวอร์ฐานข้อมูลจริงของคุณ:
   ```ini
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=upnetzero
   DB_USER=root
   DB_PASS=
   ```

### 2. การเปิดเซิร์ฟเวอร์ทดสอบ (Local Test Server)
ถ้าคุณใช้ **XAMPP / WAMP / Windows Local**:
1. นำโฟลเดอร์โปรเจกต์ `R1/` ไปวางที่ `C:\xampp\htdocs\R1\`
2. เปิด XAMPP Control Panel และกด Start ที่ **Apache** และ **MySQL**
3. เข้าเบราว์เซอร์ไปที่: 👉 `http://localhost`

ถ้าคุณมีเครื่องติดตั้ง PHP ในตัว (เช่นรันผ่าน Terminal):
1. เปิด Terminal ในโฟลเดอร์โปรเจกต์
2. รันคำสั่ง `php -S localhost:3000`
3. เข้าเบราว์เซอร์ไปที่: 👉 `http://localhost:3000`

### 3. การเปิดเซิร์ฟเวอร์แบบ Public (Production Server)
เมื่อต้องการนำขึ้น Hosting จริง หรือให้ผู้อื่นเข้าใช้งานผ่าน Internet (Public):
1. **อัปโหลดไฟล์:** นำไฟล์ทั้งหมดในโฟลเดอร์นี้ ไปอัปโหลดไว้ที่ `public_html/` หรือโฟลเดอร์ root ของ Web Hosting
2. **แก้ไข `.env`:** เปลี่ยน `DB_HOST`, `DB_USER`, `DB_PASS` ให้ตรงกับ Database บน Hosting หลัก
3. **ตรวจสอบสิทธิ์โฟลเดอร์ (Permissions):** 
   - หากมีการอัปโหลดไฟล์/รูป ให้ตั้ง permission โฟลเดอร์ที่เก็บไฟล์ (เช่น `assets/images/`) ให้เป็น `755` เพื่อการอ่านเขียนที่ประยุกต์ใช้ได้
4. **ตั้งค่ารหัสผ่านใหม่ (Security):** เปลี่ยนรหัสผ่านของแอดมินหรือฐานข้อมูลให้รัดกุม 100%
5. เข้าเว็บไซต์ผ่าน Domain Name ที่คุณตั้งค่าไว้ 👉 `https://your-domain.com/login.php`

### Test Accounts
| Username | Password | Role |
|----------|----------|------|
| user1 | 1234 | admin |
| user2 | 1234 | user |
| user3 | 1234 | user |

---

## 📊 ER Diagram (Relationships)

```
affiliation_id ─────┐
                    │ (FK)
users ──────────────┘

admin_year ─────────┐
                    │ (FK, CASCADE)
admin_item ─────────┤
    │               │
    │ (FK)    admin_g (scope groups)
    │
user_item ──────────┐
    │               │ (FK)
    └───────────────┘ affiliation_id, year_id
```

---

*Generated by UP Net Zero System — มหาวิทยาลัยพะเยา*
