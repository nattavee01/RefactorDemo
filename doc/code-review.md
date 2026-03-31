# Code Review Report — OMS (Order Management System)

**Reviewer:** Senior Software Engineer (GitHub Copilot)  
**Date:** 2026-03-31  
**Branch:** `review`  
**Scope:** All PHP source files in `public/` and `public/actions/`  
**Tech Stack:** PHP 7.4, MySQL (mysqli), Server-Side Rendering  

---

## Summary

| Category | Critical 🔴 | Important 🟡 | Suggestion 🟢 |
|---|---|---|---|
| Security | 6 | 2 | 1 |
| Performance | 0 | 2 | 2 |
| Code Quality | 0 | 3 | 4 |
| Architecture | 0 | 2 | 2 |
| Testing | 1 | 0 | 0 |
| **รวม** | **7** | **9** | **9** |

---

## 🔴 Critical Issues (ต้องแก้ก่อน merge)

---

### 🔴 C1 — Security: SQL Injection ในทุก Action File

**ไฟล์ที่ได้รับผล:**
- `actions/login_action.php` บรรทัด 8
- `actions/register_action.php` บรรทัด 16, 22
- `actions/edit_order_action.php` บรรทัด 13–18
- `actions/confirm_order_action.php` บรรทัด 12
- `actions/add_order_action.php` บรรทัด 14, 21
- `admin.php` บรรทัด 18–27
- `my_orders.php` บรรทัด 11–16

**ปัญหา:**  
ทุกไฟล์ใช้การต่อ string ตรงๆ ใน SQL query โดยไม่มีการ sanitize หรือ escape ค่าที่รับจาก user input (`$_POST`, `$_GET`) เลย ทำให้ผู้โจมตีสามารถใส่ SQL ใดก็ได้เข้ามาในระบบ

**ตัวอย่างโค้ดปัญหา** (`login_action.php:8`):
```php
// ❌ ปัญหา: SQL Injection
$sql = "SELECT * FROM Users WHERE email='" . $email . "' AND password='" . $pw . "'";
```

ผู้โจมตีส่ง email: `admin@test.com' OR '1'='1' --`  
→ SQL กลายเป็น: `WHERE email='admin@test.com' OR '1'='1' --' AND password=...`  
→ Login สำเร็จโดยไม่ต้องรู้รหัสผ่าน

**แนวทางแก้ไข (แบบ legacy/mysqli):**
```php
// ✅ แก้ด้วย mysqli_real_escape_string()
$email = mysqli_real_escape_string($conn, $_POST['email']);
$pw    = mysqli_real_escape_string($conn, $_POST['password']);
$sql = "SELECT * FROM Users WHERE email='" . $email . "' AND password='" . $pw . "'";
```

**แนวทางแก้ไข (แนะนำ — Prepared Statement):**
```php
// ✅ วิธีที่ดีที่สุด
$stmt = mysqli_prepare($conn, "SELECT * FROM Users WHERE email=? AND password=?");
mysqli_stmt_bind_param($stmt, "ss", $email, $pw);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
```

**ความเสี่ยง:** OWASP A03 — Injection. ผู้โจมตีสามารถ bypass login, dump ข้อมูลทั้งหมด, ลบตาราง หรือแก้ไขข้อมูลในฐานข้อมูล

---

### 🔴 C2 — Security: SQL Injection (Array) ใน Bulk Update

**ไฟล์:** `actions/bulk_update_action.php` บรรทัด 10–12

**ปัญหา:**  
รับ array `$_POST['selected_orders']` แล้วนำ element ทุกตัวมาต่อใน SQL โดยไม่มีการ escape เลย ผู้โจมตีสามารถส่ง `selected_orders[]` ที่มีค่าเป็น SQL fragment ได้

```php
// ❌ ปัญหา
$ids = implode("','", $_POST['selected_orders']);
$sql = "UPDATE Orders SET status_id = 2 WHERE order_number IN ('" . $ids . "')";
```

**ตัวอย่างการโจมตี:**  
ส่ง `selected_orders[] = "'); DROP TABLE Orders; --"`  
→ SQL: `WHERE order_number IN (''); DROP TABLE Orders; --')`

**แนวทางแก้ไข:**
```php
// ✅ escape ทุก element ก่อน implode
$escaped = array_map(function($id) use ($conn) {
    return mysqli_real_escape_string($conn, $id);
}, $_POST['selected_orders']);
$ids = implode("','", $escaped);
$sql = "UPDATE Orders SET status_id = 2 WHERE order_number IN ('" . $ids . "')";
```

**ความเสี่ยง:** OWASP A03 — Injection. อาจ drop table หรือ update ทุก order ในระบบ

---

### 🔴 C3 — Security: Plain Text Password Storage

**ไฟล์:** `actions/register_action.php` บรรทัด 22, `actions/login_action.php` บรรทัด 8

**ปัญหา:**  
รหัสผ่านถูกเก็บและเปรียบเทียบเป็น plain text ตรงๆ ในฐานข้อมูล หาก DB ถูก breach ข้อมูล password ของผู้ใช้ทุกคนจะรั่วทันที

```php
// ❌ Register: เก็บ plain text
VALUES ('" . $email . "', ..., '" . $pw . "', 'user')

// ❌ Login: เปรียบเทียบ plain text
WHERE email='" . $email . "' AND password='" . $pw . "'
```

**แนวทางแก้ไข:**
```php
// ✅ Register: hash ก่อนเก็บ (PHP 7.4 รองรับ)
$hashed = password_hash($pw, PASSWORD_BCRYPT);
// ... INSERT ... VALUES (..., '$hashed', ...)

// ✅ Login: ดึงมาก่อนแล้วค่อย verify
$sql = "SELECT * FROM Users WHERE email='" . $email_escaped . "'";
$u = mysqli_fetch_assoc(mysqli_query($conn, $sql));
if ($u && password_verify($pw, $u['password'])) {
    // login สำเร็จ
}
```

**ความเสี่ยง:** OWASP A02 — Cryptographic Failures

---

### 🔴 C4 — Security: Broken Object-Level Authorization (IDOR)

**ไฟล์:** `actions/edit_order_action.php`, `actions/confirm_order_action.php`

**ปัญหา:**  
ทั้งสองไฟล์ตรวจแค่ว่า user login อยู่หรือเปล่า (`isset($_SESSION['user_email'])`) แต่ **ไม่ตรวจว่า order_number ที่ส่งมาเป็นของ user คนนี้จริงหรือไม่** User A สามารถแก้ไขหรือยืนยัน Order ของ User B ได้

```php
// ❌ ตรวจแค่ login แต่ไม่ตรวจ ownership
$o = $_POST['order_number'];  // User อาจส่ง order ของคนอื่น
$sql = "UPDATE Order_Details SET quantity=... WHERE order_number='$o'";
```

**แนวทางแก้ไข:**
```php
// ✅ ตรวจ ownership ก่อนเสมอ
$email_escaped = mysqli_real_escape_string($conn, $_SESSION['user_email']);
$o_escaped = mysqli_real_escape_string($conn, $_POST['order_number']);

$chk = "SELECT order_number FROM Orders WHERE order_number='$o_escaped' AND user_email='$email_escaped'";
$r = mysqli_query($conn, $chk);
if (mysqli_num_rows($r) === 0) {
    http_response_code(403);
    die('Access denied');
}
// ดำเนินการต่อ...
```

**ความเสี่ยง:** OWASP A01 — Broken Access Control

---

### 🔴 C5 — Security: Session Fixation

**ไฟล์:** `actions/login_action.php` บรรทัด 10–19

**ปัญหา:**  
หลัง login สำเร็จ ไม่มีการเรียก `session_regenerate_id()` ทำให้ผู้โจมตีที่รู้ Session ID ก่อน login สามารถ hijack session ของ user ได้ (Session Fixation Attack)

```php
// ❌ ไม่มี session_regenerate_id
if ($u) {
    $_SESSION['user_email'] = $u['email'];
    // ... ตั้ง session ...
    header('Location: ../index.php');
}
```

**แนวทางแก้ไข:**
```php
// ✅ regenerate session ID หลัง login สำเร็จ
if ($u) {
    session_regenerate_id(true); // true = ลบ session เก่า
    $_SESSION['user_email'] = $u['email'];
    // ...
}
```

**ความเสี่ยง:** OWASP A07 — Identification and Authentication Failures

---

### 🔴 C6 — Security: No CSRF Protection

**ไฟล์:** ทุกฟอร์ม POST — `login.php`, `register.php`, `my_orders.php`, `admin.php`

**ปัญหา:**  
ไม่มี CSRF token ในฟอร์มใดเลย ผู้โจมตีสามารถสร้างหน้าเว็บปลอมที่มี form ชี้ไปยัง `actions/bulk_update_action.php` หรือ `confirm_order_action.php` แล้วหลอก admin/user ให้กดได้

**แนวทางแก้ไข:**
```php
// ✅ สร้าง CSRF token ใน session เมื่อแสดงฟอร์ม
session_start();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
```

```html
<!-- ✅ ใส่ token ในทุกฟอร์ม -->
<input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
```

```php
// ✅ ตรวจสอบใน action
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    die('CSRF validation failed');
}
```

**ความเสี่ยง:** OWASP A01 — Broken Access Control

---

### 🔴 C7 — Testing: ไม่มี Test Coverage เลย

**ปัญหา:**  
ไม่มี unit test, integration test, หรือ functional test ใดๆ ในโปรเจกต์ ฟังก์ชัน business-critical เช่น การสร้าง Order, Bulk Update สถานะ, และ authentication ไม่มีการทดสอบอัตโนมัติ

**ความเสี่ยง:** การเปลี่ยนแปลงโค้ดใดๆ อาจเกิด regression โดยไม่มี safety net

**แนวทางแก้ไขขั้นต้น:**  
เพิ่ม PHPUnit และเขียน test basic cases เช่น:
```php
// ตัวอย่าง test ที่ควรมี
public function test_login_fails_with_wrong_password() { ... }
public function test_create_order_requires_authentication() { ... }
public function test_user_cannot_edit_others_order() { ... }
```

---

## 🟡 Important Issues (ควรแก้ไข)

---

### 🟡 I1 — Performance: N+1 Query Problem

**ไฟล์:** `admin.php` บรรทัด 101–110, `my_orders.php` บรรทัด 64–71

**ปัญหา:**  
ทั้งสองหน้าวน loop ผ่าน Orders แล้วยิง query แยกสำหรับ Order_Details ของแต่ละ Order ถ้ามี 100 orders = 101 queries

```php
// ❌ N+1: query ใน loop
foreach ($orders as $o) {
    $dq = "SELECT od.product_number ... WHERE od.order_number='" . $o['order_number'] . "'";
    $dr = mysqli_query($conn, $dq);  // 1 query ต่อ 1 order!
}
```

**แนวทางแก้ไข:**
```php
// ✅ ดึงทุก detail ในครั้งเดียวด้วย JOIN หรือ IN clause
// วิธีที่ 1: ดึง order_numbers มาก่อน แล้ว query IN
$order_numbers = array_column($orders, 'order_number');
$escaped_ids = array_map(fn($id) => "'" . mysqli_real_escape_string($conn, $id) . "'", $order_numbers);
$in_clause = implode(',', $escaped_ids);

$dq = "SELECT od.order_number, od.product_number, od.quantity, p.name, p.price
       FROM Order_Details od
       JOIN Products p ON od.product_number = p.product_number
       WHERE od.order_number IN ($in_clause)";

// จากนั้น group ด้วย PHP:
$all_details = [];
while ($dd = mysqli_fetch_assoc(mysqli_query($conn, $dq))) {
    $all_details[$dd['order_number']][] = $dd;
}
```

---

### 🟡 I2 — Performance: Seed ทำงานทุก Request

**ไฟล์:** `config.php` บรรทัด 13

**ปัญหา:**  
`config.php` include `seed.php` ทุกครั้งที่มี request ทำให้มีการยิง query ตรวจสอบ `COUNT(*)` ของตาราง Products และ Status_Reference ทุก page load แม้จะมีข้อมูลแล้ว

```php
// ❌ seed.php รันทุก request
include __DIR__ . '/seed.php';
```

**แนวทางแก้ไข:**
```php
// ✅ ตรวจ session flag ก่อน หรือ include เฉพาะที่ seed.php
// วิธี 1: ใช้ session flag (ง่ายสุด)
if (!isset($_SESSION['seeded'])) {
    include __DIR__ . '/seed.php';
    $_SESSION['seeded'] = true;
}

// วิธี 2: เรียก seed.php เป็น standalone script แยก
// แล้วไม่ include ใน config.php
```

---

### 🟡 I3 — Code Quality: ชื่อตัวแปรไม่สื่อความหมาย

**ไฟล์:** ทุกไฟล์ใน `actions/`

**ปัญหา:**  
ตัวแปรชื่อสั้น 1 ตัวอักษรใช้แพร่หลายทั่วโปรเจกต์ ทำให้อ่านและ debug ยาก

```php
// ❌ ไม่ชัดเจน
$o = $_POST['order_number'];
$p = $_POST['product_number'];
$q = (int)$_POST['quantity'];
$r = mysqli_query($conn, $sql);
$d = mysqli_fetch_assoc($r);
```

**แนวทางแก้ไข:**
```php
// ✅ ชื่อที่สื่อความหมาย
$order_number   = $_POST['order_number'];
$product_number = $_POST['product_number'];
$quantity       = (int)$_POST['quantity'];
$result         = mysqli_query($conn, $sql);
$row            = mysqli_fetch_assoc($result);
```

---

### 🟡 I4 — Code Quality: ไม่มี Error Handling สำหรับ DB Queries

**ไฟล์:** ทุก action file

**ปัญหา:**  
ทุก `mysqli_query()` ไม่มีการตรวจสอบว่า query สำเร็จหรือไม่ ถ้า query ล้มเหลว (เช่น FK constraint violation) โค้ดจะทำงานต่อโดยไม่แจ้ง error

```php
// ❌ ไม่ตรวจสอบผลลัพธ์
mysqli_query($conn, $sql);  // อาจ fail แบบเงียบๆ
header('Location: ../my_orders.php?created=' . $ord_no);
```

**แนวทางแก้ไข:**
```php
// ✅ ตรวจสอบ และ fallback
$result = mysqli_query($conn, $sql);
if (!$result) {
    // อย่าง minimal: log error แล้ว redirect พร้อม error message
    error_log('DB Error: ' . mysqli_error($conn));
    header('Location: ../my_orders.php?err=db');
    exit;
}
```

---

### 🟡 I5 — Code Quality: `SELECT *` แทนที่จะระบุ Column

**ไฟล์:** `actions/login_action.php` บรรทัด 8, `public/index.php` บรรทัด 5

**ปัญหา:**  
`SELECT *` ดึงทุก column รวมถึง `password` ซึ่งไม่จำเป็น นอกจากเปลือง bandwidth แล้ว ยังเสี่ยงต่อการ expose ข้อมูล sensitive ถ้าโค้ด log หรือ debug ข้อมูล row ทั้งหมด

```php
// ❌ ดึง password มาทั้งที่ไม่ต้องใช้นอกจาก verify
$sql = "SELECT * FROM Users WHERE ...";
```

**แนวทางแก้ไข:**
```php
// ✅ ระบุเฉพาะ column ที่ต้องการ
$sql = "SELECT user_id, email, first_name, last_name, role, password FROM Users WHERE ...";
```

---

### 🟡 I6 — Architecture: ไม่มีการตรวจสอบ Ownership ของ Order ใน my_orders.php

**ไฟล์:** `my_orders.php` บรรทัด 11–16

**ปัญหา:**  
Query ใช้ `$_SESSION['user_email']` ซึ่งถูกต้อง แต่ session value นี้ถูก populate จาก DB โดยตรง ถ้ามีการแก้ไข session ด้วย PHP session injection การ filter อาจล้มเหลว — ควร validate ค่า session ก่อนใช้

```php
// ⚠️ ควร validate ก่อนนำไปใช้ใน query
$email = $_SESSION['user_email'];  // ยังไม่ validate รูปแบบ email
```

---

### 🟡 I7 — Architecture: Collision Risk ใน Order Number

**ไฟล์:** `actions/add_order_action.php` บรรทัด 10

**ปัญหา:**  
`rand(1000, 9999)` มีค่าได้แค่ 9,000 ค่า ถ้าวันเดียวสั่งซื้อมากกว่า 9,000 order หรือมีการสร้าง Order พร้อมกัน (race condition) จะเกิด duplicate order_number ทำให้ INSERT ล้มเหลวแบบเงียบๆ

```php
// ❌ อาจ collision
$ord_no = 'ORD-' . date('Ymd') . '-' . rand(1000, 9999);
```

**แนวทางแก้ไข:**
```php
// ✅ ใช้ uniqid หรือ microtime
$ord_no = 'ORD-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
// หรือใช้ AUTO_INCREMENT ใน DB แทน

// ✅ อย่างน้อยเพิ่ม retry logic ถ้า INSERT ล้มเหลว
```

---

### 🟡 I8 — Security: DB Credentials Hardcoded ใน Source Code

**ไฟล์:** `public/config.php` บรรทัด 2–5

**ปัญหา:**  
Credentials ถูกเขียนตรงๆ ใน source code ถ้า repository เป็น public หรือมีการ leak code จะเห็น credentials ทันที

```php
// ❌ hardcoded
$host = 'db';
$db   = 'omsdb';
$user = 'omsuser';
$pass = 'omspass';
```

**แนวทางแก้ไข:**
```php
// ✅ อ่านจาก environment variable
$host = getenv('DB_HOST') ?: 'db';
$db   = getenv('DB_NAME') ?: 'omsdb';
$user = getenv('DB_USER') ?: 'omsuser';
$pass = getenv('DB_PASS') ?: 'omspass';
```

แล้วตั้งค่าใน `docker-compose.yml`:
```yaml
environment:
  DB_HOST: db
  DB_NAME: omsdb
  DB_USER: omsuser
  DB_PASS: omspass
```

---

### 🟡 I9 — Performance: Client-Side Search ไม่ Scalable

**ไฟล์:** `public/index.php` บรรทัด 5–12 (PHP), บรรทัด 165–171 (JS `filterProducts()`)

**ปัญหา:**  
ดึงสินค้า **ทั้งหมด** จาก DB (`SELECT * FROM Products`) แล้วค่อย filter ด้วย JavaScript ฝั่ง client ถ้าสินค้ามีหลายพัน item จะ render HTML ขนาดใหญ่โดยไม่จำเป็น

**แนวทางแก้ไข (server-side search):**
```php
// ✅ filter ฝั่ง server เมื่อมี search query
$search = isset($_GET['s']) ? mysqli_real_escape_string($conn, $_GET['s']) : '';
if ($search !== '') {
    $sql = "SELECT * FROM Products WHERE name LIKE '%$search%' OR product_number LIKE '%$search%'";
} else {
    $sql = "SELECT * FROM Products";
}
```

---

## 🟢 Suggestions (ปรับปรุงได้)

---

### 🟢 S1 — Code Quality: Navbar HTML ซ้ำกันทุกหน้า

**ไฟล์:** `index.php`, `my_orders.php`, `admin.php`

**ปัญหา:**  
Navbar code ถูก copy วางซ้ำในทุกไฟล์ ถ้าต้องแก้ไข Navbar ต้องแก้ทุกที่

**แนวทางแก้ไข:**
```php
// ✅ แยกเป็น partial ไฟล์
// public/partials/navbar.php
include __DIR__ . '/partials/navbar.php';
```

---

### 🟢 S2 — Code Quality: ไม่มีการตรวจสอบ Input ขั้นพื้นฐาน

**ไฟล์:** `actions/register_action.php`

**ปัญหา:**  
ไม่มีการตรวจรูปแบบ email, ความยาว password, หรือรูปแบบเบอร์โทร

**แนวทางแก้ไข:**
```php
// ✅ เพิ่ม basic validation
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: ../register.php?err=email');
    exit;
}
if (strlen($pw) < 6) {
    header('Location: ../register.php?err=short_pw');
    exit;
}
```

---

### 🟢 S3 — Code Quality: `$_GET['created']` แสดงบน URL

**ไฟล์:** `public/my_orders.php` บรรทัด 9

**ปัญหา:**  
`?created=ORD-20260331-1234` บน URL สามารถถูก bookmark หรือ reload แล้วแสดง success message ซ้ำโดยไม่มีการสร้าง Order จริง

**แนวทางแก้ไข:**
```php
// ✅ ใช้ flash message ผ่าน session แทน GET parameter
// ใน add_order_action.php
$_SESSION['flash_success'] = 'สร้างคำสั่งซื้อ ' . $ord_no . ' เรียบร้อย';
header('Location: ../my_orders.php');

// ใน my_orders.php
if (isset($_SESSION['flash_success'])) {
    $msg = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
    // แสดง $msg
}
```

---

### 🟢 S4 — Code Quality: echo `$o['order_date']` ไม่ผ่าน htmlspecialchars

**ไฟล์:** `my_orders.php` บรรทัด 90, `admin.php` บรรทัด 122

**ปัญหา:**  
`order_date` มาจาก DB โดยตรง แม้โอกาส XSS ต่ำแต่ควร escape ทุกค่าที่ echo ออก HTML เพื่อ defense in depth

```php
// ❌ ไม่ escape
<td><?php echo $o['order_date']; ?></td>

// ✅ escape ทุกกรณี
<td><?php echo htmlspecialchars($o['order_date']); ?></td>
```

---

### 🟢 S5 — Architecture: ไม่มี Centralized Auth Guard

**ปัญหา:**  
แต่ละหน้าตรวจ auth ซ้ำๆ ด้วยโค้ดแตกต่างกันเล็กน้อย (`isset($_SESSION['user_email'])` vs `isset($_SESSION['role'])`)  
ถ้าเพิ่มหน้าใหม่มีโอกาสลืมใส่ auth check

**แนวทางแก้ไข:**
```php
// ✅ auth.php — centralized guard
function require_login() {
    if (!isset($_SESSION['user_email'])) {
        header('Location: login.php');
        exit;
    }
}

function require_admin() {
    require_login();
    if ($_SESSION['role'] !== 'admin') {
        header('Location: login.php');
        exit;
    }
}

// ใช้ใน action files:
require_once __DIR__ . '/../auth.php';
require_admin();
```

---

### 🟢 S6 — Architecture: Logout ควรใช้ POST ไม่ใช่ GET

**ไฟล์:** ทุก Navbar, `actions/logout_action.php`

**ปัญหา:**  
Logout เป็น link `<a href="...logout_action.php">` ทำให้ browser อาจ prefetch หรือ crawler อาจ crawl ทำให้ user logout โดยไม่ตั้งใจ

**แนวทางแก้ไข:**
```html
<!-- ✅ ใช้ form POST แทน link GET -->
<form method="post" action="actions/logout_action.php" style="display:inline">
  <button type="submit" class="btn-logout">ออกจากระบบ</button>
</form>
```

---

### 🟢 S7 — Architecture: DB Column `password` ควรเป็น `password_hash`

**ไฟล์:** `db/init.sql` บรรทัด 8, `public/config.php`

**ปัญหา:**  
ชื่อ column `password VARCHAR(255)` ถ้าในอนาคตเปลี่ยนมาใช้ bcrypt hash ควรขยายเป็น `VARCHAR(255)` ซึ่งรองรับอยู่แล้ว แต่ควรบันทึก intent ไว้ใน comment

---

### 🟢 S8 — Documentation: ไม่มี README, Inline Comment, หรือ API Doc

**ปัญหา:**  
ไม่มี README.md อธิบายวิธีรันโปรเจกต์ ไม่มี inline comment บน logic สำคัญ ทำให้ผู้พัฒนาใหม่ต้องใช้เวลาทำความเข้าใจระบบ

---

## ✅ Good Practices (ทำได้ดี)

---

### ✅ G1 — Output Encoding ส่วนใหญ่ถูกต้อง

ค่าจาก user input ที่ echo ออก HTML ส่วนใหญ่ผ่าน `htmlspecialchars()` เช่น:
- `admin.php` บรรทัด 119: `htmlspecialchars($o['order_number'])`
- `admin.php` บรรทัด 120: `htmlspecialchars($o['first_name'] . ' ' . $o['last_name'])`
- `my_orders.php` บรรทัด 87: `htmlspecialchars($o['order_number'])`

---

### ✅ G2 — `exit` หลัง `header()` ทุกครั้ง

ทุก redirect ด้วย `header('Location: ...')` มีการเรียก `exit` ตามหลัง ป้องกัน PHP ทำงานต่อหลัง redirect

---

### ✅ G3 — Role-Based Access Control มีโครงสร้างชัดเจน

มีการแยก role ระหว่าง `user` และ `admin` และตรวจสอบใน admin pages อย่างสม่ำเสมอ:
```php
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header('Location: login.php');
    exit;
}
```

---

### ✅ G4 — UTF-8 ตลอดทั้ง Stack

- `db/init.sql`: `CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci`
- `config.php`: `mysqli_set_charset($conn, 'utf8mb4')`
- HTML: `<meta charset="UTF-8">`

ทุกชั้นใช้ utf8mb4 สอดคล้องกัน ป้องกันปัญหา encoding

---

### ✅ G5 — FK Constraints ตั้งค่าถูกต้องใน init.sql

`db/init.sql` กำหนด Foreign Key ครบถ้วน:
- `Orders.user_email → Users.email`
- `Orders.status_id → Status_Reference.status_id`
- `Order_Details.order_number → Orders.order_number`
- `Order_Details.product_number → Products.product_number`

---

### ✅ G6 — Type Casting ที่ Qty Input

`edit_order_action.php` และ `add_order_action.php` cast quantity เป็น `(int)` ก่อนใช้ใน query ป้องกัน injection จาก numeric fields:
```php
$q = (int)$_POST['quantity'];
```

---

### ✅ G7 — Seed Logic ตรวจสอบก่อน Insert

`seed.php` ใช้ `COUNT(*)` ตรวจว่ายังไม่มีข้อมูลก่อน Insert ป้องกัน duplicate seed data

---

## Priority Matrix สรุป

| ลำดับ | Issue | ไฟล์ | Impact |
|---|---|---|---|
| 1 | 🔴 C1 SQL Injection ทุก action | actions/*.php | ดึงข้อมูลทั้งหมด / ทำลาย DB |
| 2 | 🔴 C2 SQL Injection (Array) Bulk Update | bulk_update_action.php | DROP TABLE |
| 3 | 🔴 C4 IDOR — ไม่ตรวจ Order Ownership | edit/confirm_order_action.php | User แก้ Order ของคนอื่น |
| 4 | 🔴 C3 Plain Text Password | register/login_action.php | Credential breach |
| 5 | 🔴 C6 ไม่มี CSRF Token | ทุกฟอร์ม | Admin/User ถูก trick ให้กดฟอร์ม |
| 6 | 🔴 C5 Session Fixation | login_action.php | Session Hijacking |
| 7 | 🟡 I1 N+1 Query | admin.php, my_orders.php | Performance degradation |
| 8 | 🟡 I2 Seed ทุก Request | config.php | 2 extra queries/request |
| 9 | 🟡 I7 Order Number Collision | add_order_action.php | Silent order creation fail |

---

*รายงานนี้สร้างโดย GitHub Copilot Senior Code Review · 2026-03-31*
