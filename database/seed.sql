-- ============================================================
-- Seed: Default Plans + First SuperAdmin
-- Run ONCE after schema.sql
-- Replace password_hash with output from your setup page
-- ============================================================

-- Default Plans
INSERT INTO plans (name, type, price, description) VALUES
('Free',           'free',        0.00,   'Up to 3 staff, 5 tables, 50 orders/day'),
('Pro (One-Time)', 'pro_once',    4999.00,'Up to 20 staff, 30 tables, 500 orders/day - One time payment'),
('Pro (Monthly)',  'pro_monthly', 999.00, 'Up to 20 staff, 30 tables, 500 orders/day - Monthly'),
('Enterprise',     'enterprise',  0.00,   'Unlimited - Coming Soon');

-- NOTE: Create SuperAdmin via the setup page at:
-- POST /api/auth/superadmin/setup
-- { "name": "Super Admin", "email": "admin@yourdomain.com", "password": "...", "setup_key": "your_key" }
-- This seed is only for plans. SuperAdmin is created via the secure one-time setup endpoint.
