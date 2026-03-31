# Product Requirements Document (PRD) — FINAL
# ระบบจัดการคำสั่งซื้อ Order Management System (OMS)

**Version:** 1.0  
**Date:** 2026-03-31  
**Status:** Final  

---

## 1. Project Information

| รายการ | รายละเอียด |
|---|---|
| ชื่อระบบ | Order Management System (OMS) |
| ประเภท | Web Application — Server-Side Rendering |
| เทคโนโลยี | PHP 7.x, MySQL 5.7, HTML/CSS |
| สถาปัตยกรรม | Monolithic — PHP รวม Logic + View ในไฟล์เดียว ไม่แยก Frontend/Backend |
| DB Access | `mysqli_connect()` — ไม่ใช้ Prepared Statement (raw string query) |
| Session | PHP Native Session (`$_SESSION`) |
| Password Storage | Plain Text (ไม่ Hash) |
| Deployment | Docker: `php:7.4-apache` + `mysql:5.7`, expose `8080:80` |
| Security Scope | ไม่พิจารณาในระยะนี้ |

---

## 2. Business Requirement

บริษัทต้องการพัฒนาระบบ Web Application สำหรับจัดการคลังสินค้าและคำสั่งซื้อ (Order Management System) สำหรับร้านค้า E-commerce ขนาดเล็ก ระบบต้องรองรับ:

- การ Seed ข้อมูลเริ่มต้นอัตโนมัติ (สินค้า + สถานะอ้างอิง)
- การจัดการบัญชีผู้ใช้ (Register / Login)
- การแสดงรายการสินค้าพร้อมเลือกสินค้าใส่ตะกร้า
- การสร้าง / แก้ไข / ยืนยันคำสั่งซื้อ (User)
- หน้า Admin สำหรับค้นหาและ Bulk Update สถานะคำสั่งซื้อ

---

## 3. User Roles

| Role | สิทธิ์การใช้งาน |
|---|---|
| **user** | Register, Login, ดูสินค้า, สร้าง Order, แก้ไข Order, ยืนยัน Order |
| **admin** | Login, ค้นหา Order, ดูรายละเอียด Order, Bulk Update สถานะ Order |

---

## 4. Database Schema

### 4.1 `Users`

| Column | Type | Constraints | Description |
|---|---|---|---|
| user_id | INT | PK, AUTO_INCREMENT | รหัสผู้ใช้ภายใน |
| email | VARCHAR(255) | UNIQUE, NOT NULL | อีเมล (ใช้เป็น Account — ห้ามซ้ำ แต่ไม่ใช่ PK) |
| first_name | VARCHAR(100) | NOT NULL | ชื่อ |
| last_name | VARCHAR(100) | NOT NULL | นามสกุล |
| phone | VARCHAR(20) | NOT NULL | เบอร์โทร |
| password | VARCHAR(255) | NOT NULL | รหัสผ่าน (Plain Text) |
| role | VARCHAR(20) | DEFAULT 'user' | 'user' หรือ 'admin' |

### 4.2 `Products`

| Column | Type | Constraints | Description |
|---|---|---|---|
| product_number | VARCHAR(50) | PK | รหัส SKU (เช่น SKU-001) |
| name | VARCHAR(255) | NOT NULL | ชื่อสินค้า |
| price | DECIMAL(10,2) | NOT NULL | ราคา (บาท) |
| stock_quantity | INT | NOT NULL | จำนวนคงเหลือ |

### 4.3 `Status_Reference`

| Column | Type | Constraints | Description |
|---|---|---|---|
| status_id | INT | PK, AUTO_INCREMENT | รหัสสถานะ |
| status_name | VARCHAR(100) | UNIQUE, NOT NULL | ชื่อสถานะ |

**ข้อมูลอ้างอิง:**

| status_id | status_name |
|---|---|
| 1 | รอยืนยันคำสั่งซื้อ |
| 2 | ยืนยันคำสั่งซื้อ |

### 4.4 `Orders`

| Column | Type | Constraints | Description |
|---|---|---|---|
| order_number | VARCHAR(50) | PK | เลขคำสั่งซื้อ (เช่น ORD-20260331-1234) |
| user_email | VARCHAR(255) | FK → Users.email, NOT NULL | อีเมลผู้สั่ง |
| status_id | INT | FK → Status_Reference.status_id, NOT NULL | สถานะ (1 = รอยืนยัน, 2 = ยืนยันแล้ว) |
| shipping_address | TEXT | NULLABLE | ที่อยู่จัดส่ง (กรอกตอนยืนยัน Order) |
| order_date | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | วันที่สร้าง |

### 4.5 `Order_Details`

| Column | Type | Constraints | Description |
|---|---|---|---|
| detail_id | INT | PK, AUTO_INCREMENT | รหัสรายละเอียด |
| order_number | VARCHAR(50) | FK → Orders.order_number, NOT NULL | เลขคำสั่งซื้อ |
| product_number | VARCHAR(50) | FK → Products.product_number, NOT NULL | รหัสสินค้า |
| quantity | INT | NOT NULL | จำนวนที่สั่ง |

### ER Diagram

```
Users (1) ──────< Orders (1) ──────< Order_Details >────── Products
                     │
                     └── FK ──> Status_Reference
```

---

## 5. Functional Specifications

---

### F1: Seed Data (Auto)

**ไฟล์:** `public/seed.php`  
**ทริกเกอร์:** รันอัตโนมัติเมื่อตาราง Products หรือ Status_Reference ว่างเปล่า

**Logic:**
1. ตรวจ `SELECT COUNT(*) FROM Products` — ถ้า = 0 → INSERT สินค้า
2. ตรวจ `SELECT COUNT(*) FROM Status_Reference` — ถ้า = 0 → INSERT สถานะ

**Seed Products:**

| product_number | name | price | stock_quantity |
|---|---|---|---|
| SKU-001 | แล็ปท็อป Asus VivoBook 15 | 18900.00 | 13 |
| SKU-002 | เมาส์ Logitech MX Master 3 | 3200.00 | 48 |
| SKU-003 | คีย์บอร์ด Keychron K2 Wireless | 2800.00 | 30 |
| SKU-004 | จอมอนิเตอร์ Dell 24" FHD | 5500.00 | 12 |
| SKU-005 | หูฟัง Sony WH-1000XM5 | 9800.00 | 20 |
| SKU-006 | เว็บแคม Logitech C920 | 2100.00 | 0 |
| SKU-007 | SSD Samsung 1TB NVMe | 2900.00 | 45 |
| SKU-008 | กระเป๋าโน้ตบุ๊ค 15.6" | 850.00 | 60 |

**Seed Status_Reference:**

| status_id | status_name |
|---|---|
| 1 | รอยืนยันคำสั่งซื้อ |
| 2 | ยืนยันคำสั่งซื้อ |

---

### F2: Create User Account (Register)

**ไฟล์:** `public/register.php` (ฟอร์ม) · `public/actions/register_action.php` (ประมวลผล)

**Input Fields:**

| Field | Type | Rule |
|---|---|---|
| email | text | Required, ต้องไม่ซ้ำใน DB |
| first_name | text | Required |
| last_name | text | Required |
| phone | text | Required |
| password | password | Required |
| confirm_password | password | Required, ต้องตรงกับ password |

**Processing Flow:**
1. รับจาก `$_POST`
2. ตรวจ `password === confirm_password`
3. ตรวจซ้ำ: `SELECT email FROM Users WHERE email = '$email'`
4. INSERT:
   ```sql
   INSERT INTO Users (email, first_name, last_name, phone, password, role)
   VALUES ('$email', '$first_name', '$last_name', '$phone', '$password', 'user')
   ```
5. สำเร็จ → Redirect `login.php` | ล้มเหลว → กลับ `register.php` พร้อม error

---

### F3: User Login

**ไฟล์:** `public/login.php` (ฟอร์ม) · `public/actions/login_action.php` (ประมวลผล)

**Input:** email, password

**Processing Flow:**
1. Query: `SELECT * FROM Users WHERE email = '$email' AND password = '$password'`
2. พบ record:
   - `session_start()`
   - ตั้ง `$_SESSION['user_email']`, `$_SESSION['user_name']`, `$_SESSION['role']`
   - role = 'admin' → Redirect `admin.php`
   - role = 'user' → Redirect `index.php`
3. ไม่พบ → แสดง error "อีเมลหรือรหัสผ่านไม่ถูกต้อง"

---

### F4: Admin — ค้นหาและจัดการคำสั่งซื้อ

**ไฟล์:** `public/admin.php`  
**เงื่อนไข:** `$_SESSION['role'] === 'admin'`

**ค้นหา:** order_number, first_name, last_name โดยใช้ `LIKE '%keyword%'`

**SQL (JOIN):**
```sql
SELECT o.order_number, o.order_date, o.shipping_address,
       u.first_name, u.last_name, u.email,
       s.status_name, s.status_id
FROM Orders o
JOIN Users u ON o.user_email = u.email
JOIN Status_Reference s ON o.status_id = s.status_id
WHERE o.order_number LIKE '%$search%'
   OR u.first_name LIKE '%$search%'
   OR u.last_name LIKE '%$search%'
ORDER BY o.order_date DESC
```

**Data Return — Order List:** order_number, ชื่อ-นามสกุล, วันที่, สถานะ, ที่อยู่จัดส่ง

**Data Return — Order Detail (ต่อ Order):**

| Column | Source |
|---|---|
| Product Number | Order_Details.product_number |
| ชื่อสินค้า | Products.name |
| จำนวน | Order_Details.quantity |
| ราคาต่อชิ้น | Products.price |
| ราคารวม | price × quantity |

---

### F5: เพิ่มคำสั่งซื้อสินค้า (Add Order)

**ไฟล์:** `public/actions/add_order_action.php`  
**เงื่อนไข:** Login แล้ว (role = user)

**Input:** Array ของสินค้า + จำนวน ส่งผ่าน `$_POST` หรือจาก `$_SESSION['cart']`

```
items[0][product_number] = SKU-001
items[0][quantity] = 2
items[1][product_number] = SKU-003
items[1][quantity] = 1
```

**Processing Flow:**
1. สร้าง OrderNumber: `'ORD-' . date('Ymd') . '-' . rand(1000, 9999)`
2. ดึง `$user_email` จาก `$_SESSION['user_email']`
3. INSERT Orders:
   ```sql
   INSERT INTO Orders (order_number, user_email, status_id)
   VALUES ('$order_number', '$user_email', 1)
   ```
4. Loop แต่ละ item → INSERT Order_Details:
   ```sql
   INSERT INTO Order_Details (order_number, product_number, quantity)
   VALUES ('$order_number', '$product_number', $quantity)
   ```
5. ล้าง `$_SESSION['cart']`
6. Redirect `my_orders.php` พร้อมแสดง OrderNumber ที่สร้างสำเร็จ

---

### F6: แก้ไขคำสั่งซื้อ (Edit Order)

**ไฟล์:** `public/actions/edit_order_action.php`

**Input:**

| Field | Description |
|---|---|
| order_number | เลขคำสั่งซื้อ |
| product_number | รหัสสินค้าที่แก้ไข |
| quantity | จำนวนใหม่ |

**Processing Flow:**
- quantity > 0:
  ```sql
  UPDATE Order_Details SET quantity = $quantity
  WHERE order_number = '$order_number' AND product_number = '$product_number'
  ```
- quantity = 0 → ลบรายการ:
  ```sql
  DELETE FROM Order_Details
  WHERE order_number = '$order_number' AND product_number = '$product_number'
  ```
- Redirect กลับหน้ารายละเอียด Order

---

### F7: User ยืนยันคำสั่งซื้อ (Confirm Order)

**ไฟล์:** `public/actions/confirm_order_action.php`

**Input:**

| Field | Description |
|---|---|
| order_number | เลขคำสั่งซื้อ |
| shipping_address | ที่อยู่จัดส่ง |

**Processing Flow:**
```sql
UPDATE Orders SET shipping_address = '$shipping_address'
WHERE order_number = '$order_number'
```
Redirect กลับ `my_orders.php` พร้อมแจ้ง success

> **หมายเหตุ:** ฟังก์ชันนี้บันทึกที่อยู่จัดส่งเท่านั้น — สถานะ Order จะเปลี่ยนได้โดย Admin เท่านั้น (F8)

---

### F8: Admin Bulk Update สถานะคำสั่งซื้อ

**ไฟล์:** `public/actions/bulk_update_action.php`  
**เงื่อนไข:** `$_SESSION['role'] === 'admin'`

**Input:** Array ของ order_number ที่ถูก select ผ่าน Checkbox → `$_POST['selected_orders']`

**Processing Flow:**
```php
$in = implode("','", $selected_orders);
$sql = "UPDATE Orders SET status_id = 2 WHERE order_number IN ('$in')";
```
Redirect กลับ `admin.php` พร้อมแจ้งจำนวน Order ที่อัปเดตสำเร็จ

---

## 6. File Structure

```
public/
├── config.php                     # DB connection (mysqli)
├── seed.php                       # Auto seed data
├── index.php                      # หน้ารายการสินค้า (User)
├── login.php                      # หน้า Login
├── register.php                   # หน้า Register
├── my_orders.php                  # หน้ารายการคำสั่งซื้อของ User
├── admin.php                      # หน้า Admin Dashboard
├── actions/
│   ├── login_action.php
│   ├── logout_action.php
│   ├── register_action.php
│   ├── add_order_action.php
│   ├── edit_order_action.php
│   ├── confirm_order_action.php
│   └── bulk_update_action.php
└── assets/
    └── style.css
```

---

## 7. UI/UX Specifications

### 7.1 Color Palette

| ชื่อ | Hex | ใช้สำหรับ |
|---|---|---|
| Primary Blue | #2563EB | ปุ่มหลัก, SKU Badge, ราคา, Active Tab |
| Primary Blue Dark | #1D4ED8 | Hover state, ปุ่ม "ดำเนินการสั่งซื้อ" |
| Light Blue BG | #EBF5FF | Cart Banner, Active Tab BG, Selected Row |
| White | #FFFFFF | พื้นหลัง, การ์ด, Navbar |
| Gray Border | #E5E7EB | กรอบการ์ด, เส้นตาราง |
| Gray Text | #6B7280 | ข้อความรอง |
| Dark Text | #111827 | ข้อความหลัก |
| Red | #EF4444 | Badge "สินค้าหมด" |
| Disabled Gray | #D1D5DB | ปุ่ม disabled |

### 7.2 Typography

| Element | Size | Weight | Color |
|---|---|---|---|
| H1 | 24px | Bold | #111827 |
| Subtitle | 14px | Normal | #6B7280 |
| Product Name | 16px | Semi-bold | #111827 |
| Price | 20px | Bold | #2563EB |
| Stock Text | 13px | Normal | #6B7280 |
| SKU Badge | 12px | Normal | #2563EB |
| Button Text | 14px | Semi-bold | #FFFFFF |

### 7.3 Component Specs

| Component | Border Radius | Padding | Border |
|---|---|---|---|
| Product Card | 12px | 16px | 1px solid #E5E7EB |
| Button Primary | 8px | 10px 16px | none |
| Button Disabled | 8px | 10px 16px | bg: #D1D5DB |
| Search Input | 8px | 8px 12px | 1px solid #E5E7EB |
| Navbar | 0 | 12px 24px | bottom 1px solid #E5E7EB |
| Cart Banner | 8px | 12px 16px | bg: #EBF5FF |
| Quantity Stepper | 8px | 8px | 1px solid #E5E7EB |

---

### 7.4 Global Navigation Bar (หน้าที่ Login แล้ว)

```
┌──────────────────────────────────────────────────────────────────┐
│  [■ OMS]   📦 สินค้า  |  📋 คำสั่งซื้อของฉัน    👤 ชื่อ-นามสกุล  ↪ ออก │
└──────────────────────────────────────────────────────────────────┘
```

- **ซ้าย:** Icon สี่เหลี่ยมสีน้ำเงิน + "OMS"
- **กลาง:** เมนู 2 Tab ("สินค้า" → `index.php`, "คำสั่งซื้อของฉัน" → `my_orders.php`) — Tab active มี bg สีฟ้าอ่อน + underline
- **ขวา:** ไอคอน User + ชื่อ (จาก `$_SESSION['user_name']`) + ปุ่ม "ออกจากระบบ" → `actions/logout_action.php`

---

### 7.5 หน้า Login (`login.php`)

```
┌─────────────────────────┐
│       เข้าสู่ระบบ          │
│                         │
│  Email:    [__________] │
│  Password: [__________] │
│                         │
│  [   เข้าสู่ระบบ   ]      │
│                         │
│  ยังไม่มีบัญชี? สมัครสมาชิก  │
└─────────────────────────┘
```

- Card กลางหน้าจอ, shadow เบา
- Error banner สีแดงอ่อน (ถ้ามี)
- Link "สมัครสมาชิก" → `register.php`

---

### 7.6 หน้า Register (`register.php`)

```
┌──────────────────────────────┐
│         สมัครสมาชิก             │
│                              │
│  Email:           [________] │
│  ชื่อ:             [________] │
│  นามสกุล:          [________] │
│  เบอร์โทร:         [________] │
│  Password:        [________] │
│  Confirm Password:[________] │
│                              │
│  [      สมัครสมาชิก      ]    │
│                              │
│  มีบัญชีแล้ว? เข้าสู่ระบบ        │
└──────────────────────────────┘
```

---

### 7.7 หน้ารายการสินค้า (`index.php`) — หน้าหลัก User

#### Header Area
```
รายการสินค้า                  [📦 สร้าง Order (n)]  🔍 ค้นหาสินค้า...
เลือกสินค้าแล้วกด "สร้าง Order"
```

- ปุ่ม "สร้าง Order" มี Badge วงกลมแสดงจำนวนชนิดสินค้าในตะกร้า = `count($_SESSION['cart'])`
- Search Input: ค้นหาจาก product_number หรือ name

#### Cart Summary Banner (แสดงเมื่อมีสินค้าในตะกร้า)
```
┌────────────────────────────────────────────────────────────────────┐
│  เลือกไว้ X ชิ้น · ยอดรวม ฿XX,XXX              [ ดำเนินการสั่งซื้อ → ] │
└────────────────────────────────────────────────────────────────────┘
```
- พื้นหลัง #EBF5FF
- จำนวนชิ้น = `array_sum($_SESSION['cart'])`
- ยอดรวม = Σ (quantity × price)

#### Product Grid (4 Columns)

แต่ละ Card มีโครงสร้าง:
```
┌───────────────────────┐
│ [SKU-001]  [สินค้าหมด] │  ← Badge มุมบน (สินค้าหมด: เฉพาะ stock=0)
│                       │
│  ชื่อสินค้า             │
│  ฿18,900              │  ← Primary Blue, Bold
│  คงเหลือ 13 ชิ้น        │  ← Gray Small
│                       │
│  [ + เพิ่มในตะกร้า ]   │  ← State 1: Default
│  [ -  |  1  |  + ]   │  ← State 2: Selected (Stepper)
│  [ + เพิ่มในตะกร้า ]   │  ← State 3: Out of Stock (disabled)
└───────────────────────┘
```

**3 States ของปุ่มในการ์ด:**

| State | เงื่อนไข | ปุ่ม |
|---|---|---|
| Default | ยังไม่เลือก + มี stock | `[+ เพิ่มในตะกร้า]` — สีน้ำเงิน |
| Selected | เลือกแล้ว | Stepper `[-] [จำนวน] [+]` — ลดจาก 1 → ลบออกจากตะกร้า |
| Out of Stock | stock_quantity = 0 | `[+ เพิ่มในตะกร้า]` — สีเทา disabled |

#### Cart Mechanism (Session-Based)

```php
$_SESSION['cart'] = [
    'SKU-001' => 2,   // product_number => quantity
    'SKU-003' => 1,
];
```

- กด "เพิ่มในตะกร้า" → POST กลับ `index.php` พร้อม product_number
- กด `+` / `-` → POST กลับพร้อม action (increment/decrement)
- กด "สร้าง Order" / "ดำเนินการสั่งซื้อ" → POST ไป `actions/add_order_action.php`

---

### 7.8 หน้าคำสั่งซื้อของฉัน (`my_orders.php`)

```
คำสั่งซื้อของฉัน
┌──────────┬────────────┬────────────────────┬──────────┬─────────────┐
│ เลขที่ Order │ วันที่สั่ง     │ สถานะ               │ ยอดรวม    │ จัดการ       │
├──────────┼────────────┼────────────────────┼──────────┼─────────────┤
│ ORD-xxx  │ 31/03/2026 │ รอยืนยันคำสั่งซื้อ    │ ฿22,500  │ [ดู][แก้ไข] │
│ ORD-xxx  │ 30/03/2026 │ ยืนยันคำสั่งซื้อ      │ ฿5,500   │ [ดู]        │
└──────────┴────────────┴────────────────────┴──────────┴─────────────┘
```

**ฟอร์มแก้ไข Order (F6):** แสดงเฉพาะ Order สถานะ "รอยืนยัน" — แก้ไขจำนวนแต่ละ item + ปุ่ม "บันทึก"

**ฟอร์มยืนยัน Order (F7):** แสดงเมื่อ Order มีสถานะ "รอยืนยัน" — กรอก Textarea ที่อยู่จัดส่ง + ปุ่ม "ยืนยันคำสั่งซื้อ"

---

### 7.9 หน้า Admin Dashboard (`admin.php`)

```
จัดการคำสั่งซื้อ (Admin)              🔍 [ค้นหา Order / ชื่อ...]
[ ☑ ยืนยันคำสั่งซื้อที่เลือก ]

┌────┬──────────┬──────────────┬────────────┬────────────────────┬─────┐
│ ☐  │ เลขที่ Order │ ชื่อผู้สั่ง        │ วันที่สั่ง    │ สถานะ               │ ดู  │
├────┼──────────┼──────────────┼────────────┼────────────────────┼─────┤
│ ☐  │ ORD-xxx  │ สมชาย ใจดี    │ 31/03/2026 │ รอยืนยันคำสั่งซื้อ    │  ▶  │
│ ☐  │ ORD-xxx  │ สมหญิง ใจงาม  │ 30/03/2026 │ ยืนยันคำสั่งซื้อ      │  ▶  │
└────┴──────────┴──────────────┴────────────┴────────────────────┴─────┘
```

**องค์ประกอบ:**
1. **Search Bar:** ค้นหา order_number, first_name, last_name
2. **Master Checkbox** ที่ Header → Select All / Deselect All
3. **Row Checkbox:** แถวที่เลือก → พื้นหลัง #EBF5FF, Checkbox ≥ 24×24px
4. **ปุ่ม "ยืนยันคำสั่งซื้อที่เลือก":** Submit Checkbox ที่เลือกไป `bulk_update_action.php`
5. **ปุ่ม ▶:** ขยายดู Order_Details

---

## 8. Page Flow (Navigation Map)

```
login.php ─────────────────────────────────────────────┐
    │                                                   │
    ├─ (user) ──→ index.php ◄───────────────────────── ┤
    │                │                                  │
    │                └── สร้าง Order ──→ add_order_action.php ──→ my_orders.php
    │                                                   │
    │            my_orders.php                          │
    │                ├── แก้ไข ──→ edit_order_action.php ──→ my_orders.php
    │                ├── ยืนยัน ──→ confirm_order_action.php ──→ my_orders.php
    │                └── ออก ──→ logout_action.php ──→ login.php
    │
    └─ (admin) ──→ admin.php
                    ├── ค้นหา (GET/POST same page)
                    ├── Bulk Update ──→ bulk_update_action.php ──→ admin.php
                    └── ออก ──→ logout_action.php ──→ login.php

register.php ──→ register_action.php ──→ login.php
```

---

## 9. Docker Configuration

### `docker-compose.yml` (ยึดตาม):
- Service `app`: `php:7.4-apache`, expose `8080:80`, mount `./public:/var/www/html`
- Service `db`: `mysql:5.7`
- Environment: `MYSQL_DATABASE`, `MYSQL_USER`, `MYSQL_PASSWORD`, `MYSQL_ROOT_PASSWORD`
- Network เดียวกัน, `app` connect ไปที่ host `db`

### `Dockerfile`:
- Base `php:7.4-apache`
- Install `mysqli` extension (`docker-php-ext-install mysqli`)
- COPY `public/` → `/var/www/html/`

---

## 10. Non-Functional Notes

| หัวข้อ | รายละเอียด |
|---|---|
| Security | ไม่พิจารณา — ไม่ hash password, ไม่ใช้ prepared statement, ไม่ป้องกัน XSS/CSRF |
| Session | PHP native `session_start()` |
| Encoding | UTF-8 ทั้ง DB และ HTML |
| DB Connection | `mysqli_connect()` ตรงๆ ใน `config.php` |
| Error Handling | แสดง error เป็น HTML ธรรมดา |
| Responsive | Desktop-first, ไม่ต้อง responsive |
| Code Style | Legacy/Spaghetti — Logic + View ผสมกัน ไม่ต้อง Clean Architecture |
