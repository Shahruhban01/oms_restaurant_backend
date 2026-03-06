# 🍴 RestaurantOS — Multi-Tenant Restaurant Management System

A full-stack, production-ready Restaurant Order Management & POS system built with
**React + Vite** (frontend) and **PHP 8.1+ / MySQL** (backend).
Supports multiple restaurants (SaaS), role-based access, real-time kitchen display,
billing, inventory tracking, and detailed reporting — all in one system.

---

## 📋 Table of Contents

- [Features](#-features)
- [Tech Stack](#-tech-stack)
- [System Architecture](#-system-architecture)
- [User Roles](#-user-roles)
- [Project Structure](#-project-structure)
- [Database Schema](#-database-schema)
- [Getting Started](#-getting-started)
  - [Prerequisites](#prerequisites)
  - [Backend Setup](#backend-setup)
  - [Frontend Setup](#frontend-setup)
  - [First-Time SuperAdmin Setup](#first-time-superadmin-setup)
- [Environment Variables](#-environment-variables)
- [API Reference](#-api-reference)
- [Deployment](#-deployment)
- [Plan Limits](#-plan-limits)
- [Real-Time Polling](#-real-time-polling)
- [Security](#-security)
- [Troubleshooting](#-troubleshooting)
- [Roadmap](#-roadmap)
- [License](#-license)

---

## ✨ Features

### 🏢 Multi-Tenant SaaS
- Unlimited restaurants under one deployment
- Each restaurant is fully isolated (data, staff, menu, orders)
- SuperAdmin manages all tenants from a central dashboard
- Flexible plan system: Free / Pro One-Time / Pro Monthly / Enterprise

### 👥 Role-Based Access Control
- 5 distinct roles: `superadmin`, `admin`, `waiter`, `kitchen`, `cashier`
- JWT-based authentication with per-request tenant validation
- Staff can only access their own restaurant's data

### 🍽️ Order Management
- Waiters create/modify orders table-by-table
- Per-item notes (e.g. "no chilli", "extra sauce")
- Order-level notes and discount support
- Live status tracking: `pending → preparing → ready → served`

### 👨‍🍳 Kitchen Display System (KDS)
- Real-time order board with polling (4-second interval)
- Tab-hidden polling pauses automatically (saves battery on tablets)
- Audio notification on new orders (`/public/notification.mp3`)
- One-tap order advancement: Start Preparing → Mark Ready

### 💳 Billing & Payments
- Bill preview with itemized breakdown
- Tax rate per restaurant (configured by SuperAdmin)
- Discount support at order level
- Payment methods: Cash / Card / UPI / Other
- Daily revenue summary with breakdown by payment method

### 📦 Inventory Management
- Track ingredients/stock with unit-level precision (3 decimal places)
- Low stock threshold alerts with visual badges
- Manual stock adjustment with reason logging
- Full stock history log per item

### 📈 Reports & Analytics
- Daily revenue summary (with date picker)
- Weekly last-7-days breakdown
- Monthly day-by-day breakdown
- Best-selling items (configurable limit)
- Staff performance (orders handled, revenue)

### 🏬 Admin Controls
- Add/edit/disable/delete staff
- Password reset for any staff member
- Table management with live status
- Full menu management (categories + items, sort order, hide/show)
- Plan usage dashboard with visual progress bars

### 🛡️ SuperAdmin Controls
- Create new restaurants with admin credentials
- Suspend / activate restaurants instantly
- Update restaurant plan
- Reset restaurant admin passwords
- System-wide activity log
- Full user list across all tenants

---

## 🛠 Tech Stack

### Frontend
| Technology | Version | Purpose |
|---|---|---|
| React | 19.2 | UI Framework |
| React Router DOM | 7.2 | Client-side routing |
| Axios | 1.7 | HTTP client |
| Vite | 7.3 | Build tool & dev server |

> No UI library (MUI, Tailwind, etc.) — 100% custom CSS-in-JS with CSS variables.
> No Redux — Context API + `useApi` hook pattern throughout.

### Backend
| Technology | Version | Purpose |
|---|---|---|
| PHP | 8.1+ | Backend language |
| MySQL | 8.0+ | Primary database |
| JWT (custom) | — | Authentication tokens |
| Apache / .htaccess | — | URL rewriting |

> Zero framework — custom Router, BaseController, BaseRepository pattern.
> PDO with prepared statements throughout for SQL injection protection.

---

## 🏗 System Architecture

```
┌─────────────────────────────────────────────────────┐
│                    FRONTEND (React)                  │
│                                                      │
│  AuthContext ──→ api.js (Axios) ──→ Backend API      │
│  ToastContext                                        │
│                                                      │
│  Pages:                                              │
│  /login  /register  /setup/superadmin               │
│  /superadmin/*   /admin/*                           │
│  /waiter/*   /kitchen/*   /cashier/*                │
└───────────────────────┬─────────────────────────────┘
                        │ HTTPS REST API
                        ▼
┌─────────────────────────────────────────────────────┐
│               BACKEND (PHP 8.1+)                    │
│                                                      │
│  public/index.php (Front Controller)                │
│       │                                             │
│       ├── Router → Middleware Chain                 │
│       │     ├── RateLimitMiddleware                 │
│       │     ├── CorsMiddleware                      │
│       │     ├── AuthMiddleware (JWT)                │
│       │     ├── TenantMiddleware (restaurant_id)    │
│       │     └── SuperAdminMiddleware                │
│       │                                             │
│       ├── Controllers                               │
│       │     └── Services → Repositories → MySQL     │
│       │                                             │
│       └── ActivityLogger (every mutation logged)   │
└───────────────────────┬─────────────────────────────┘
                        │
                        ▼
┌─────────────────────────────────────────────────────┐
│                  MySQL Database                      │
│                                                      │
│  plans · restaurants · users · tables               │
│  categories · menu_items · orders · order_items     │
│  payments · inventory · inventory_logs              │
│  inventory_menu_map · activity_logs                 │
│  daily_summaries                                    │
└─────────────────────────────────────────────────────┘
```

---

## 👤 User Roles

| Role | Access | Dashboard Route |
|---|---|---|
| `superadmin` | Full system access — all restaurants | `/superadmin/dashboard` |
| `admin` | Full access to their own restaurant | `/admin/dashboard` |
| `waiter` | Create/view orders, table map | `/waiter/dashboard` |
| `kitchen` | View & advance order status | `/kitchen/board` |
| `cashier` | Process payments, daily summary | `/cashier/billing` |

---

## 📁 Project Structure

```
restaurantOS/
├── backend/
│   ├── config/
│   │   ├── .env                     # Environment config (never commit)
│   │   ├── database.php             # PDO connection singleton
│   │   ├── constants.php            # Plan limits, app constants
│   │   └── env.php                  # .env file parser
│   ├── core/
│   │   ├── Router.php               # Custom regex router
│   │   ├── BaseController.php       # Auth helpers, request parsing
│   │   ├── BaseRepository.php       # PDO query helpers
│   │   └── GlobalExceptionHandler.php
│   ├── middleware/
│   │   ├── AuthMiddleware.php       # JWT verification
│   │   ├── TenantMiddleware.php     # restaurant_id scoping
│   │   ├── SuperAdminMiddleware.php
│   │   ├── RateLimitMiddleware.php  # IP-based rate limiting
│   │   └── CorsMiddleware.php
│   ├── controllers/
│   │   ├── AuthController.php
│   │   ├── SuperAdminController.php
│   │   ├── RestaurantAdminController.php
│   │   ├── StaffController.php
│   │   ├── TableController.php
│   │   ├── MenuController.php
│   │   ├── OrderController.php
│   │   ├── KitchenController.php
│   │   ├── PaymentController.php
│   │   ├── InventoryController.php
│   │   └── ReportController.php
│   ├── services/
│   │   ├── AuthService.php
│   │   ├── OrderService.php         # Inventory deduction on order
│   │   ├── InventoryService.php
│   │   ├── ReportService.php
│   │   ├── PlanEnforcementService.php
│   │   └── ActivityLogger.php
│   ├── repositories/
│   │   ├── UserRepository.php
│   │   ├── RestaurantRepository.php
│   │   ├── TableRepository.php
│   │   ├── CategoryRepository.php
│   │   ├── MenuItemRepository.php
│   │   ├── OrderRepository.php
│   │   ├── OrderItemRepository.php
│   │   ├── PaymentRepository.php
│   │   ├── InventoryRepository.php
│   │   └── ActivityLogRepository.php
│   ├── helpers/
│   │   ├── Response.php             # JSON response wrapper
│   │   ├── Validator.php            # Input validation
│   │   └── IdValidator.php          # Route param validation
│   ├── exceptions/
│   │   └── AppException.php
│   ├── lib/
│   │   └── JWT.php                  # Custom JWT encode/decode
│   ├── storage/
│   │   └── logs/                    # Daily error logs
│   ├── database/
│   │   ├── schema.sql               # Full DB schema (14 tables)
│   │   └── seed.sql                 # Default plans + setup note
│   └── public/
│       ├── index.php                # Front controller / entry point
│       └── .htaccess                # Route all requests to index.php
│
└── frontend/
    ├── public/
    │   └── notification.mp3         # Kitchen new-order sound
    ├── src/
    │   ├── main.jsx
    │   ├── App.jsx                  # Routes + Auth guards
    │   ├── index.css                # Global CSS variables + reset
    │   ├── context/
    │   │   ├── AuthContext.jsx      # Login, logout, user state
    │   │   └── ToastContext.jsx     # Global toast notifications
    │   ├── hooks/
    │   │   ├── usePolling.js        # Smart polling with tab-visibility
    │   │   ├── useApi.js            # Loading/error/execute wrapper
    │   │   └── usePlanLimits.js     # Plan usage checker
    │   ├── services/
    │   │   └── api.js               # All API calls (Axios)
    │   ├── utils/
    │   │   ├── auth.js              # Token/user helpers
    │   │   ├── formatters.js        # Currency, date, status colors
    │   │   └── constants.js         # Poll intervals, enums
    │   ├── components/
    │   │   ├── layout/
    │   │   │   ├── AppLayout.jsx    # Shell: sidebar + topbar + outlet
    │   │   │   ├── Sidebar.jsx      # Role-based nav links
    │   │   │   └── TopBar.jsx       # Header with user avatar
    │   │   ├── ui/
    │   │   │   ├── Button.jsx       # 5 variants, sizes, loading state
    │   │   │   ├── Input.jsx        # input/select/textarea unified
    │   │   │   ├── Modal.jsx        # Accessible overlay modal
    │   │   │   ├── Table.jsx        # Data table with loading/empty
    │   │   │   ├── Badge.jsx        # Status/label badges
    │   │   │   ├── Card.jsx         # Container card with header
    │   │   │   ├── Spinner.jsx      # SVG loading spinner
    │   │   │   ├── Toast.jsx        # Toast + ToastStack components
    │   │   │   └── ConfirmDialog.jsx
    │   │   └── shared/
    │   │       ├── PlanLimitBanner.jsx
    │   │       └── ErrorBoundary.jsx
    │   └── pages/
    │       ├── auth/
    │       │   ├── Login.jsx
    │       │   ├── Register.jsx
    │       │   └── SuperAdminSetup.jsx  # One-time setup page
    │       ├── superadmin/
    │       │   ├── SuperDashboard.jsx
    │       │   ├── Restaurants.jsx
    │       │   ├── RestaurantDetail.jsx
    │       │   └── ActivityLogs.jsx
    │       ├── admin/
    │       │   ├── AdminDashboard.jsx
    │       │   ├── ManageStaff.jsx
    │       │   ├── ManageTables.jsx
    │       │   ├── ManageMenu.jsx
    │       │   ├── ManageInventory.jsx
    │       │   └── Reports.jsx
    │       ├── waiter/
    │       │   ├── WaiterDashboard.jsx
    │       │   └── CreateOrder.jsx
    │       ├── kitchen/
    │       │   └── KitchenBoard.jsx
    │       └── cashier/
    │           └── BillingPanel.jsx
    ├── index.html
    ├── vite.config.js
    ├── package.json
    └── .env
```

---

## 🗄 Database Schema

14 tables with full foreign keys and indexes:

| Table | Purpose |
|---|---|
| `plans` | Available subscription plans |
| `restaurants` | Tenant restaurant records |
| `users` | All users across all restaurants |
| `tables` | Restaurant floor tables |
| `categories` | Menu categories per restaurant |
| `menu_items` | Menu items per category |
| `orders` | Customer orders per table |
| `order_items` | Line items within each order |
| `payments` | Payment record per order |
| `inventory` | Stock items per restaurant |
| `inventory_menu_map` | Links inventory items to menu items |
| `inventory_logs` | Audit log of every stock change |
| `activity_logs` | System-wide audit trail |
| `daily_summaries` | Pre-aggregated daily revenue cache |

---

## 🚀 Getting Started

### Prerequisites

- **PHP** 8.1 or higher
- **MySQL** 8.0 or higher
- **Apache** with `mod_rewrite` enabled
- **Node.js** 18+ and **npm** (for frontend build)
- A web server or shared hosting (DirectAdmin, cPanel, etc.)

---

### Backend Setup

**1. Clone the repository**
```bash
git clone https://github.com/yourname/restaurantOS.git
cd restaurantOS
```

**2. Configure environment**
```bash
cp backend/config/.env.example backend/config/.env
```

Edit `backend/config/.env`:
```ini
APP_ENV=production
APP_BASE_PATH=/backend

DB_HOST=localhost
DB_PORT=3306
DB_NAME=restaurant_saas
DB_USER=your_db_user
DB_PASS=your_db_password

JWT_SECRET=your_64_character_random_secret_string_here
JWT_EXPIRY=86400

CORS_ORIGIN=https://yourdomain.com

SUPERADMIN_SETUP_KEY=your_secret_one_time_key

RATE_LIMIT_MAX=60
RATE_LIMIT_WINDOW=60
```

**3. Create the database**
```bash
mysql -u root -p -e "CREATE DATABASE restaurant_saas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

**4. Run schema and seed**
```bash
mysql -u your_db_user -p restaurant_saas < backend/database/schema.sql
mysql -u your_db_user -p restaurant_saas < backend/database/seed.sql
```

**5. Set directory permissions**
```bash
chmod 755 backend/storage/
chmod 755 backend/storage/logs/
chmod 640 backend/config/.env
```

---

### Frontend Setup

**1. Install dependencies**
```bash
cd frontend
npm install
```

**2. Configure environment**
```bash
cp .env.example .env
```

Edit `frontend/.env`:
```ini
VITE_API_URL=https://yourdomain.com/backend/api
```

**3. Run development server**
```bash
npm run dev
# → http://localhost:5173
```

**4. Build for production**
```bash
npm run build
# Output → frontend/dist/
```

---

### First-Time SuperAdmin Setup

After deploying, visit:
```
https://yourdomain.com/setup/superadmin
```

Fill in:
- Your full name
- Email address
- Password (min 8 chars, strength meter shown)
- The `SUPERADMIN_SETUP_KEY` from your `.env` file

> ⚠️ This page works **exactly once**. After the first successful submission,
> the backend permanently rejects all future requests to this endpoint.
> Keep your setup key secret before use.

Once complete, log in at `/login` and start creating restaurants.

---

## 🔧 Environment Variables

### Backend (`backend/config/.env`)

| Variable | Required | Description |
|---|---|---|
| `APP_ENV` | ✅ | `production` or `development` |
| `APP_BASE_PATH` | ✅ | URL prefix if deployed in a subfolder (e.g. `/backend`) |
| `DB_HOST` | ✅ | MySQL host (usually `localhost`) |
| `DB_PORT` | ✅ | MySQL port (default `3306`) |
| `DB_NAME` | ✅ | Database name |
| `DB_USER` | ✅ | Database username |
| `DB_PASS` | ✅ | Database password |
| `JWT_SECRET` | ✅ | Min 32-char random string for signing tokens |
| `JWT_EXPIRY` | ✅ | Token lifetime in seconds (`86400` = 24h) |
| `CORS_ORIGIN` | ✅ | Exact frontend URL (no trailing slash) |
| `SUPERADMIN_SETUP_KEY` | ✅ | One-time key for `/setup/superadmin` |
| `RATE_LIMIT_MAX` | ❌ | Max requests per window (default `60`) |
| `RATE_LIMIT_WINDOW` | ❌ | Rate limit window in seconds (default `60`) |

### Frontend (`frontend/.env`)

| Variable | Required | Description |
|---|---|---|
| `VITE_API_URL` | ✅ | Full URL to backend API (e.g. `https://yourdomain.com/backend/api`) |

---

## 📡 API Reference

All endpoints return JSON in the format:
```json
{
  "success": true,
  "data": { ... },
  "message": "Optional message"
}
```

Errors:
```json
{
  "success": false,
  "message": "Error description",
  "code": 422
}
```

### Auth
| Method | Endpoint | Auth | Description |
|---|---|---|---|
| `POST` | `/api/auth/login` | Public | Login for all roles |
| `POST` | `/api/auth/register` | Public | Register new restaurant + admin |
| `POST` | `/api/auth/superadmin/setup` | Public (once) | Create first SuperAdmin |
| `GET` | `/api/auth/me` | Bearer | Get current user info |

### SuperAdmin
| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/superadmin/dashboard` | System stats |
| `GET` | `/api/superadmin/restaurants` | List all restaurants |
| `POST` | `/api/superadmin/restaurants` | Create restaurant |
| `PUT` | `/api/superadmin/restaurants/{id}/toggle` | Suspend/activate |
| `PUT` | `/api/superadmin/restaurants/{id}/plan` | Update plan |
| `POST` | `/api/superadmin/restaurants/{id}/reset-password` | Reset admin password |
| `GET` | `/api/superadmin/activity-logs` | System audit log |

### Admin
| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/admin/dashboard` | Restaurant stats |
| `GET` | `/api/admin/plan-usage` | Current plan usage |
| `GET/POST/PUT/DELETE` | `/api/admin/staff` | Staff CRUD |
| `GET/POST/PUT/DELETE` | `/api/tables` | Table CRUD |
| `GET/POST/PUT/DELETE` | `/api/menu/categories` | Category CRUD |
| `GET/POST/PUT/DELETE` | `/api/menu/items` | Menu item CRUD |

### Orders
| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/orders` | All orders (paginated) |
| `GET` | `/api/orders/active` | Active unpaid orders |
| `GET` | `/api/orders/poll?since=` | Delta poll for new orders |
| `POST` | `/api/orders` | Create order |
| `PUT` | `/api/orders/{id}/items` | Update items |
| `PUT` | `/api/orders/{id}/status` | Update status |

### Kitchen
| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/kitchen/board` | Full kitchen queue |
| `GET` | `/api/kitchen/poll?since=` | Delta poll |
| `PUT` | `/api/kitchen/orders/{id}/status` | Advance order status |
| `PUT` | `/api/kitchen/items/{id}/status` | Advance item status |

### Billing
| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/billing/{order_id}/preview` | Bill preview |
| `POST` | `/api/billing/{order_id}/pay` | Process payment |
| `GET` | `/api/billing/daily-summary` | Today's revenue summary |

### Inventory
| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/inventory` | All inventory items |
| `GET` | `/api/inventory/low-stock` | Items below threshold |
| `POST` | `/api/inventory` | Add item |
| `PUT` | `/api/inventory/{id}/adjust` | Manual stock adjust |
| `GET` | `/api/inventory/{id}/logs` | Stock history |

### Reports
| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/reports/daily?date=` | Daily revenue |
| `GET` | `/api/reports/weekly` | Last 7 days |
| `GET` | `/api/reports/monthly?year=&month=` | Monthly breakdown |
| `GET` | `/api/reports/best-selling?limit=` | Top selling items |
| `GET` | `/api/reports/staff-performance` | Per-staff stats |

---

## 🌐 Deployment

### Shared Hosting (DirectAdmin / cPanel)

**1. Database** — Create via hosting panel, import `schema.sql` + `seed.sql` via phpMyAdmin.

**2. Backend** — Upload `backend/` folder to `public_html/backend/` via FTP.

**3. Frontend build** — Run `npm run build` locally, upload contents of `dist/` to `public_html/`.

**4. SPA routing** — Create `public_html/.htaccess`:
```apache
Options -Indexes
RewriteEngine On
RewriteBase /
RewriteRule ^index\.html$ - [L]
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule . /index.html [L]
```

**5. Backend routing** — Ensure `backend/public/.htaccess` exists:
```apache
Options -Indexes
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [QSA,L]
```

### VPS / Docker

```bash
# Backend — point Apache/Nginx document root to backend/public/
# Frontend — serve dist/ from Nginx

# Nginx config example for frontend SPA:
location / {
    try_files $uri $uri/ /index.html;
}

# Nginx config for backend API:
location /api/ {
    root /var/www/backend/public;
    try_files $uri $uri/ /index.php?$query_string;
}
```

---

## 📊 Plan Limits

| Feature | Free | Pro (One-Time) | Pro (Monthly) | Enterprise |
|---|---|---|---|---|
| Staff members | 3 | 20 | 20 | Unlimited |
| Tables | 5 | 30 | 30 | Unlimited |
| Orders/day | 50 | 500 | 500 | Unlimited |
| Price | ₹0 | ₹4,999 (once) | ₹999/month | Custom |

Limits are enforced server-side by `PlanEnforcementService` on every create operation.
Admins see a live usage bar on their dashboard and a warning banner when approaching 85%.

---

## ⏱ Real-Time Polling

RestaurantOS uses **smart HTTP polling** instead of WebSockets for maximum compatibility
with shared hosting environments.

| Screen | Interval | Method |
|---|---|---|
| Kitchen Board | 4 seconds | Delta poll (`/kitchen/poll?since=`) |
| Waiter Table View | 6 seconds | Full reload (`/tables`) |
| Billing Panel | On-demand | Manual refresh |

### Tab Visibility Optimization
The `usePolling` hook listens to the browser's `visibilitychange` event.
Polling **automatically pauses** when the tab is hidden and **resumes** when the tab
is focused again — saving battery on kitchen tablets and mobile devices.

```js
document.addEventListener('visibilitychange', () => {
  if (document.visibilityState === 'visible') start();
  else stop();
});
```

---

## 🔒 Security

| Layer | Implementation |
|---|---|
| **Authentication** | JWT Bearer tokens, 24h expiry, invalidated on logout |
| **Tenant Isolation** | Every DB query scoped to `restaurant_id` from JWT payload |
| **SQL Injection** | 100% PDO prepared statements, zero raw query interpolation |
| **Rate Limiting** | IP-based, 60 requests/minute on public endpoints |
| **CORS** | Strict origin whitelist from `.env`, credentials not exposed |
| **Password Hashing** | PHP `password_hash()` with `BCRYPT` + cost factor 12 |
| **Setup Endpoint** | One-time key validation, permanently locked after first use |
| **Input Validation** | Server-side validation on every endpoint via `Validator` helper |
| **Error Logging** | Full errors logged to `storage/logs/`, only safe messages returned to client |
| **File Access** | `.htaccess` blocks direct access to `config/`, `storage/`, `lib/` |
| **XSS** | React's JSX escapes all output by default; no `dangerouslySetInnerHTML` |

---

## 🔧 Troubleshooting

### Backend Returns 500
```bash
# Check daily error log
tail -f backend/storage/logs/error_$(date +%Y-%m-%d).log
```

### CORS Error in Browser
- Verify `CORS_ORIGIN` in `.env` exactly matches your frontend URL
- No trailing slash: `https://yourdomain.com` ✅ not `https://yourdomain.com/` ❌

### 404 on Page Refresh (Frontend)
- Ensure `public_html/.htaccess` SPA rewrite rules are in place
- Verify Apache `mod_rewrite` is enabled

### JWT Token Expired
- Token lifetime is controlled by `JWT_EXPIRY` in `.env` (default 86400 = 24h)
- Frontend auto-redirects to `/login` on any `401` response via Axios interceptor

### Database Connection Failed
```bash
# Test credentials directly
mysql -h localhost -u your_db_user -p restaurant_saas
```

### Kitchen Board Not Auto-Refreshing
- Check browser console for polling errors
- Verify the tab is in foreground (polling pauses on hidden tabs by design)
- Confirm `VITE_API_URL` is correct in `frontend/.env`

### Plan Limit Errors
- SuperAdmin can upgrade a restaurant's plan via `/superadmin/restaurants`
- Free plan: 3 staff, 5 tables, 50 orders/day

---

## 🗺 Roadmap

- [ ] WebSocket upgrade for zero-latency kitchen display
- [ ] Customer-facing QR code menu & self-ordering
- [ ] Multi-branch support per restaurant account
- [ ] Receipt printing (thermal printer integration)
- [ ] Mobile app (React Native / Flutter)
- [ ] Loyalty points system
- [ ] Staff shift scheduling & attendance
- [ ] Automated inventory deduction on order completion
- [ ] WhatsApp/SMS order notifications
- [ ] Data export (CSV/PDF) for reports
- [ ] Dark mode toggle
- [ ] Multi-language support (i18n)

---

## 📄 License

MIT License — free to use, modify, and deploy commercially.

```
MIT License

Copyright (c) 2026 RestaurantOS

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in
all copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT.
```

---

## 🙏 Acknowledgements

Built with zero external UI dependencies — every component is hand-crafted.
Designed for real-world Indian restaurant operations with ₹ currency,
`en-IN` locale formatting, and UPI payment support baked in.

---

<div align="center">
  Made with ❤️ for the restaurant industry
  <br/>
  <strong>RestaurantOS</strong> — Order smarter, serve faster.
</div>