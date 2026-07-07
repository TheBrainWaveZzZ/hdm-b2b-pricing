# HDM B2B Pricing

Professional B2B pricing plugin for WooCommerce.

Developed by HDM bv.

---

# Features

## Pricing Engine

- Standard WooCommerce pricing
- B2B customer role
- Multiple reseller tiers
    - Silver
    - Gold
    - Platinum
    - VIP
- Legacy pricing mode
- Tier pricing mode
- Automatic fallback pricing
- Recommended Retail Price (RRP/MSRP)
- Guest price visibility options
- VAT display options

---

## Customer Management

- B2B Customer role
- Reseller tier assignment
- Payment term assignment
- Debug information
- User Switching compatible

---

## Admin

- Product B2B Pricing tab
- Global plugin settings
- Pricing mode selector
- Debug mode
- CSV import
- Order audit trail (planned)

---

## Front-end

- Professional pricing box
- Login prompt
- Guest catalogue mode
- Hide Add-to-Cart
- Tier pricing display
- Recommended retail price
- Future Elementor widget

---

# Project Structure

```
hdm-b2b-pricing/
│
├── assets/
│   ├── css/
│   └── js/
│
├── includes/
│   ├── admin/
│   ├── frontend/
│   ├── pricing/
│   ├── import/
│   ├── helpers/
│   └── roles/
│
├── languages/
│
├── templates/
│
├── hdm-b2b-pricing.php
│
└── README.md
```

---

# Development Environment

Ubuntu & Windows are identical.

## Requirements

- Git
- Docker
- Docker Compose
- DDEV
- VS Code

---

## Local project

```
~/projects/wp-plugin-dev
```

Start environment

```bash
ddev start
```

Launch

```bash
ddev launch
```

Launch admin

```bash
ddev launch wp-admin
```

Stop

```bash
ddev stop
```

---

# Installing WordPress

```bash
ddev wp core download

ddev wp config create \
    --dbname=db \
    --dbuser=db \
    --dbpass=db \
    --dbhost=db

ddev wp core install \
    --url=https://wp-plugin-dev.ddev.site \
    --title="HDM B2B Dev" \
    --admin_user=admin \
    --admin_password=admin \
    --admin_email=admin@example.com
```

---

# WooCommerce

```bash
ddev wp plugin install woocommerce --activate
```

---

# Development Plugins

Recommended

- User Switching
- Query Monitor
- WP Mail Logging
- Code Snippets (optional)

Install

```bash
ddev wp plugin install user-switching --activate
ddev wp plugin install query-monitor --activate
ddev wp plugin install wp-mail-logging --activate
```

---

# Git Workflow

Clone

```bash
git clone git@github.com:USERNAME/hdm-b2b-pricing.git
```

Daily

```bash
git pull
```

After changes

```bash
git add .

git commit -m "Describe changes"

git push
```

---

# Useful Commands

Plugin list

```bash
ddev wp plugin list
```

Activate plugin

```bash
ddev wp plugin activate hdm-b2b-pricing
```

Deactivate

```bash
ddev wp plugin deactivate hdm-b2b-pricing
```

Flush cache

```bash
ddev wp cache flush
```

---

# Test Users

Admin

admin / admin

Silver

username: silver

password: password

Gold

username: gold

password: password

Platinum

username: platinum

password: password

VIP

username: vip

password: password

---

## Create Test Users

```bash
# Silver
ddev wp user create silver silver@test.local --role=b2b_customer --user_pass=password
ddev wp user meta update silver reseller_tier silver

# Gold
ddev wp user create gold gold@test.local --role=b2b_customer --user_pass=password
ddev wp user meta update gold reseller_tier gold

# Platinum
ddev wp user create platinum platinum@test.local --role=b2b_customer --user_pass=password
ddev wp user meta update platinum reseller_tier platinum

# VIP
ddev wp user create vip vip@test.local --role=b2b_customer --user_pass=password
ddev wp user meta update vip reseller_tier vip
```

---

# Roadmap

## Phase 1

- ✅ Pricing engine
- ✅ Tier pricing
- ✅ Guest mode
- ✅ Admin settings
- ✅ Product pricing tab
- ✅ CSV import

## Phase 2

- Order audit trail
- Debug mode
- Login improvements
- Registration workflow

## Phase 3

- Customer approval
- Dealer dashboard
- Quotations
- Discounts
- Payment terms
- Reports

## Phase 4

- REST API
- Elementor widgets
- Analytics
- Import/export improvements

---

# Coding Standards

- WordPress Coding Standards
- PHP 8+
- WooCommerce compatible
- Prefix everything with `hdm_`
- Escape output
- Sanitize input
- Translation ready

---

# License

Internal HDM Development