# Decentralized Library Exchange (DLE)

A peer-to-peer community book-sharing web platform built with **Laravel 13**, **MySQL**, and **Tailwind CSS**, secured by **KYCAID e-KYC verification**, **200-meter GPS + 15-minute PIN handoffs**, and a **SHA-256 hash-chained transaction ledger**.

---

## Core Features

* **Identity Verification (e-KYC):** Integrates KYCAID 3D facial liveness and IC document verification with webhook processing (`POST /api/webhooks/kycaid`), human-in-the-loop Admin review (`/admin/kyc`), and route gating via `EnsureKycVerified`.
* **Geolocated Book Catalogue:** Supports keyword search and Haversine spatial radius filtering (`GET /books?lat=...&lng=...&radius=...`) with active-loan deletion guards.
* **Geofenced & PIN-Verified Handoffs:** Enforces physical handoffs within **200 meters** of the pickup coordinates using a time-bound **15-minute 6-digit PIN** (`TransactionSecurityService`), protected against concurrent double-requests via database row locking.
* **Tamper-Evident SHA-256 Ledger:** Records every borrow lifecycle event (`requested`, `approved`, `handoff_verified`, `returned`) in an immutable hash chain linking `previous_hash` and `current_hash`, with real-time tamper detection on `/admin/ledger`.
* **Trust Score, Messaging & Telegram Alerts:** Recalculates member `trust_score` after verified handoffs and 1–5★ peer reviews, provides in-app P2P messaging with unread counters, and sends real-time HTML notifications via the Telegram Bot API.
* **AI Book Assistant & Admin Command Center:** Includes a floating Gemini AI assistant for book discovery and an 8-module Admin Command Center (`/admin/*`) protected by `EnsureUserIsAdmin`.

---

## Tech Stack

* **Backend:** PHP 8.3+, Laravel 13
* **Database:** MySQL 8.0+ (Production/Local) / SQLite In-Memory (Automated Testing)
* **Frontend:** Blade, Tailwind CSS, Alpine.js, Vite
* **External Integrations:** KYCAID API, Telegram Bot API, Google Gemini API
* **Testing:** Pest PHP 4 (`tests/Feature/Phase9SystemIntegrationTest.php`)

---

## Local & Production Setup Instructions

### 1. Prerequisites
* PHP 8.3+ with `pdo_mysql`, `sqlite3`, `mbstring`, `openssl`, `curl`, and `fileinfo` extensions
* Composer 2.x
* Node.js 18+ & NPM
* MySQL 8.0+ (e.g., Laragon)

### 2. Clone & Install Dependencies
```bash
git clone [https://github.com/CodexSHa/DLE.git](https://github.com/CodexSHa/DLE.git)
cd DLE
composer install
npm install && npm run build