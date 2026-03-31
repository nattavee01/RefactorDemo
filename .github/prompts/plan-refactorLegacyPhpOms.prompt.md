# Plan: พัฒนา OMS ตาม Spec — Refactor Legacy PHP → Laravel

**TL;DR:** สร้าง Laravel app ใหม่แบบ greenfield ใน `refactored/` แทน legacy PHP 7.4 ทั้งหมด แบ่งเป็น 5 เฟสหลัก (รวม 33 steps) — แก้ช่องโหว่ OWASP Top 10 ครบทุกข้อ, ใช้ Eloquent ORM, Blade + Tailwind CSS, Breeze auth, Form Request Validation, Pest tests

---

**Steps**

### เฟส A — Infrastructure & Database (ไม่มี dependency กับเฟสอื่น)

1. สร้าง Laravel project ใหม่ใน `refactored/` ด้วย `composer create-project laravel/laravel`
2. แก้ `Dockerfile` → base `php:8.3-apache` + extensions (`pdo_mysql`, `mbstring`, `xml`, `zip`)
3. แก้ `docker-compose.yml` → service `app` (port 8080:80) + `db` (mysql:8.0) + network `omsnet`
4. ตั้งค่า `.env` + `.env.example` — ย้าย credentials ออกจาก source code; เพิ่ม `.env` ใน `.gitignore`
5. ตั้ง session cookie ใน `config/session.php` — `secure`, `httponly`, `samesite=strict`
6. สร้าง Migration 5 ตาราง: `users`, `products`, `status_references`, `orders`, `order_details` — FK `orders.user_id → users.id` (เปลี่ยนจาก email FK), เพิ่ม `unit_price` ใน order_details
7. สร้าง Seeders: `StatusReferenceSeeder`, `ProductSeeder` (8 สินค้า), `AdminUserSeeder` (bcrypt password)

### เฟส B — Eloquent Models & Auth (*depends on A*)

8. สร้าง 5 Models พร้อม relationships:
   - `User` → `hasMany(Order)`, method `isAdmin(): bool`
   - `Product` → `hasMany(OrderDetail)`
   - `StatusReference` → `hasMany(Order)`
   - `Order` → `belongsTo(User)`, `belongsTo(StatusReference)`, `hasMany(OrderDetail)`
   - `OrderDetail` → `belongsTo(Order)`, `belongsTo(Product)`
9. ติดตั้ง Laravel Breeze (`blade`) → ได้ login/register views + `@csrf` อัตโนมัติ
10. ปรับ Auth controller — เพิ่ม `session()->regenerate()` หลัง login, redirect ตาม role (admin → `/admin`, user → `/products`)
11. ตั้ง `throttle:6,1` middleware บน login route (OWASP A04)

### เฟส C — Business Logic Layer (*depends on B*)

12. สร้าง `EnsureIsAdmin` middleware — ตรวจ `Auth::user()->isAdmin()` → abort(403)
13. ตั้ง Route groups ใน `routes/web.php`:
    - Guest: `login`, `register`
    - Auth: `/products`, `/my-orders`, `/orders/*`
    - Admin: `/admin/*` (middleware `auth` + `admin`)
14. สร้าง `OrderService` ใน `app/Services/`:
    - `createOrder()` — stock check server-side + `DB::transaction()` + `lockForUpdate()` + snapshot `unit_price` + generate order_number ด้วย `Str::random(8)`
    - `saveShippingAddress()` — update address **ไม่เปลี่ยน status**
    - `bulkApprove()` — `whereIn()->update(['status_id' => 2])`
15. สร้าง `OrderPolicy` — `update()` / `saveAddress()` ตรวจ ownership `$user->id === $order->user_id`
16. สร้าง 4 Form Requests:
    - `CreateOrderRequest` — `product_number.*`, `quantity.*` validate + `exists:products`
    - `UpdateOrderDetailRequest` — `quantity: integer|min:0`
    - `ConfirmOrderRequest` — `shipping_address: required|max:500`
    - `BulkUpdateRequest` — `selected_orders: array|min:1`, `selected_orders.*: exists:orders`
17. สร้าง Controllers:
    - `ProductController@index` — query `Product::all()` → view
    - `OrderController` — `index()` (eager load N+1 fix), `store()`, `updateDetail()`, `saveAddress()`
    - `AdminOrderController` — `index()` (search with parameter binding), `bulkApprove()`

### เฟส D — Views & Frontend (*parallel with C steps 14-17*)

18. ติดตั้ง Tailwind CSS ผ่าน Vite
19. สร้าง Layout: `layouts/app.blade.php` (navbar) + `layouts/admin.blade.php`
20. สร้าง Blade views:
    - `products/index.blade.php` — product grid 4 columns, JS cart + stepper, `@csrf` ที่ checkout form
    - `orders/index.blade.php` — ประวัติ order, edit quantity form, save address form (ทุกฟอร์มมี `@csrf`)
    - `admin/orders/index.blade.php` — search, checkbox bulk select, bulk update form
21. สร้าง custom error pages `errors/404.blade.php`, `errors/500.blade.php`

### เฟส E — Security, Tests & Cleanup (*depends on C, D*)

22. เพิ่ม Logging ด้วย `Log` facade — login success/fail, order created, bulk approved
23. เพิ่ม Security Headers middleware — `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`
24. ตั้ง `APP_DEBUG=false` สำหรับ production
25. เขียน Feature Tests (Pest):
    - `LoginTest` — valid/invalid login, throttle 429
    - `RegisterTest` — duplicate email, password mismatch, bcrypt hash check
    - `OrderCreationTest` — create order, stock decrement, out-of-stock 422
    - `OrderEditTest` — owner edit OK, non-owner 403
    - `OrderAddressTest` — save address ไม่เปลี่ยน status
    - `AdminBulkUpdateTest` — admin approve, non-admin 403
26. เขียน Unit Tests — `OrderServiceTest`, `OrderPolicyTest`
27. รัน Laravel Pint format code
28. อัปเดต `README.md` — docker setup, migrate, test commands

---

**Relevant files**

- [doc/requirements.md](doc/requirements.md) — Full PRD + database schema + functional specs
- [doc/spec.md](doc/spec.md) — Technical spec (F1–F8) + UI layout wireframes
- [doc/code-review.md](doc/code-review.md) — 7 critical + 9 important issues to fix
- [.github/copilot-instructions.md](.github/copilot-instructions.md) — Legacy constraints + refactor checklist
- [.github/prompts/plan-refactorLegacyPhpOms.prompt.md](.github/prompts/plan-refactorLegacyPhpOms.prompt.md) — Existing 10-phase plan (reference)
- `public/` — Legacy PHP files (reference for business logic migration)
- `db/init.sql` — Legacy DDL (reference for migration design)

---

**Verification**

1. `docker-compose up --build` → app running at `localhost:8080`
2. `php artisan migrate --seed` → 5 tables + seed data ครบ
3. `php artisan test` → all tests pass (green)
4. Manual: POST without CSRF token → 419
5. Manual: `' OR '1'='1` ในฟอร์ม login → ไม่ bypass
6. Manual: User A แก้ Order ของ User B → 403
7. Manual: Login ผิด 7 ครั้ง → 429
8. Manual: สั่งเกิน stock → 422
9. DB check: `users.password` ต้องเป็น bcrypt hash (`$2y$...`)
10. Manual: Save address → `status_id` ยังคงเป็น 1

---

**Decisions**

| ประเด็น | Decision |
|---|---|
| Approach | Greenfield — สร้าง Laravel project ใหม่ทั้งหมดใน `refactored/` |
| FK orders→users | เปลี่ยนจาก `user_email` FK → `user_id` INT FK |
| Confirm flow | คง logic เดิม: user save address only, admin bulk approve เปลี่ยน status |
| unit_price | เพิ่มคอลัมน์ใน `order_details` เพื่อ snapshot ราคา ณ เวลาสั่งซื้อ |
| order_number | `Str::random(8)` แทน `rand(1000,9999)` |
| Frontend | Blade + Tailwind CSS, Vanilla JS สำหรับ cart (ไม่ใช้ framework) |
| Stock | Server-side check + decrement ภายใน DB transaction + `lockForUpdate()` |

---

**Further Considerations**

1. **เฟส D สามารถทำ parallel กับ C ได้** — Views ไม่ block business logic, assign คนละคนได้
2. **Stock decrement:** ใช้ `lockForUpdate()` ภายใน transaction ป้องกัน race condition — หรือจะใช้ `decrementEach()` ซึ่ง atomic กว่า?
3. **Legacy code:** ย้ายไปไว้ใน `legacy/` branch หรือ folder แยก เพื่อเปรียบเทียบ before/after ได้ — แนะนำ branch แยกเพราะไม่ปนกัน
