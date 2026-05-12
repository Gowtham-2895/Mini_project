# WholesaleIQ — AI-Enabled Wholesale Order Optimization

**Tagline:** Order smarter. Profit more.
**Stack:** PHP 8.2 · MySQL 8 · Bootstrap 5 · Chart.js · DataTables.js · vanilla JS

---

## Setup (XAMPP / WAMP / LAMP)

1. **Copy the folder** `wholesaleiq/` into your web root (e.g. `C:\xampp\htdocs\wholesaleiq` on Windows or `/opt/lampp/htdocs/wholesaleiq` on Linux).
2. **Start Apache and MySQL** from the XAMPP control panel.
3. **Import the database**:
   - Open phpMyAdmin → `http://localhost/phpmyadmin`
   - Click **Import**, choose `schema.sql`, click Go.
   - This creates the `wholesaleiq` database, all 13 tables, the audit triggers, and seed data.
4. **Configure DB credentials** in `config/db.php` if your MySQL user/password differs from the defaults (`root` / empty for stock XAMPP).
5. Open **`http://localhost/wholesaleiq/login.php`** in your browser.

## Demo Logins

| Email | Password | Role |
|---|---|---|
| admin@wholesaleiq.in | Admin@123 | admin |
| manager@wholesaleiq.in | Manager@123 | manager |
| staff1@wholesaleiq.in | Staff@123 | staff |
| staff2@wholesaleiq.in | Staff@123 | staff |

> Note: the bcrypt hashes in `schema.sql` are placeholders. The first time you log in with each demo account, `login.php` detects the placeholder and rewrites the password with a valid `password_hash()` value automatically. You can keep using those credentials thereafter.

## Feature Map

| Module | File |
|---|---|
| Dashboard, KPIs, charts, Who's-Online, activity feed | `index.php` |
| Real-time presence heartbeat | `api/presence.php` + `assets/js/presence.js` |
| Record locking (PO / SO edit) | `api/record_lock.php` + `assets/js/record_lock.js` |
| Products & Inventory CRUD | `products.php`, `inventory.php` |
| Suppliers (GSTIN validation, SupplierScore badge) | `suppliers.php` |
| Purchase Orders (lifecycle + PDF print + NegotiationIQ) | `purchase_orders.php` |
| Sales Orders (lifecycle + CGST/SGST invoice + inventory decrement) | `sales_orders.php` |
| User management (admin only) | `users.php`, `register.php` |
| DemandPulse — Holt double-exp smoothing | `demand_forecast.php` |
| SmartBundle — simplified Apriori | `smart_bundle.php` |
| SupplierScore — weighted 4-KPI index | `supplier_score.php` |
| AuditTrail — diff timeline + CSV export | `audit_trail.php`, `audit_export.php` |
| NegotiationIQ — price-drift + counter-offers + printable brief | `negotiation_iq.php`, `negotiation_brief.php` |

## Notes

- **GST:** 18% intra-state (CGST 9% + SGST 9%) — see `config/constants.php`.
- **Currency:** Indian grouping (`₹X,XX,XXX.XX`) via `formatINR()` in `includes/functions.php`.
- **Dates:** DD-MM-YYYY via `formatDate()`.
- **Triggers** capture `UPDATE` and `DELETE` on `purchase_orders` and `sales_orders` into `audit_log`, using `@current_user_*` MySQL session variables set by `config/db.php` on each connection.
- **PHP version:** 8.2+. All DB access uses **PDO prepared statements** — no string concatenation.
- **No Composer / no frameworks.** Pure PHP.

## File Layout

```
wholesaleiq/
├── config/        db.php  auth.php  constants.php
├── includes/      header.php  footer.php  functions.php
├── assets/
│   ├── css/style.css
│   └── js/        app.js  presence.js  record_lock.js  negotiation.js
├── api/           presence.php  record_lock.php
├── schema.sql
├── login.php / logout.php / register.php
├── index.php
├── products.php / inventory.php / suppliers.php / users.php
├── purchase_orders.php / sales_orders.php
├── demand_forecast.php / smart_bundle.php / supplier_score.php
├── audit_trail.php / audit_export.php
└── negotiation_iq.php / negotiation_brief.php
```
