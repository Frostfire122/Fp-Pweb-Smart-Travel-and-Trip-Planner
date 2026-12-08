# Smart Travel & Trip Planner (PHP + PDO)

Final group project (3 members) built with **PHP 8+, MySQL/PDO, Secure JWT/Session Auth, and External REST APIs**.

## Team Modules
1. **Shared Foundation:** User Management (`Admin` & `Traveler` roles, bcrypt password hashing, JWT + session authentication, CSRF & sliding-window rate limiting).
2. **Member 1 (Issue #1):** Itinerary & Destination Module (`trips` ↔ `itinerary_items` + Weather API).
3. **Member 2 (Issue #2):** Expense & Currency Tracker Module (`trips` ↔ `expenses` ↔ `categories` + ExchangeRate API).
4. **Member 3 (Issue #3):** Flight/Place Discovery & Reviews Module (`saved_places` ↔ `reviews` + Nominatim/Geoapify & REST Countries APIs).

---

## Quick Start (Local Testing)

1. **Create Database & Import Schema**
   Import `database.sql` into MySQL / MariaDB (via phpMyAdmin or CLI):
   ```bash
   mysql -u root -p < database.sql
   ```

2. **Configure Environment**
   Copy `.env.example` to `.env` and update `DB_USER` / `DB_PASS` / `JWT_SECRET` as needed:
   ```bash
   copy .env.example .env
   ```
   *(Nominatim & REST Countries external APIs work immediately without an API key; optionally add `GEOAPIFY_API_KEY` to use Geoapify.)*

3. **Run Built-in PHP Development Server**
   ```bash
   php -S localhost:8000 -t public
   ```
   Open http://localhost:8000 in your browser.
   * **Demo Traveler Login:** `traveler@smarttravel.test` / `password`
   * **Demo Admin Login:** `admin@smarttravel.test` / `password`

---

## Member 3 (Issue #3) — Secure API Endpoints

All endpoints require authentication (`Authorization: Bearer <jwt_token>` or active session):

| Method | Endpoint | Description | Security Controls |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/places/discover?q=Kyoto` | Search external places & country metadata | Auth + Rate limit (20/min) + Input sanitization |
| `GET` | `/api/places/country/{code}` | Country facts via REST Countries API | Auth + Rate limit (30/min) |
| `GET` | `/api/places` | List saved places (`?mine=1`, `?country=ID`) | Auth + Prepared statements |
| `GET` | `/api/places/{id}` | Get saved place + relational reviews | Auth + Prepared statements |
| `POST` | `/api/places` | Save a discovered place | Auth + CSRF + Rate limit + Coordinate/text validation |
| `PUT` | `/api/places/{id}` | Edit saved place notes/details | Auth + CSRF + **Owner or Admin check (403)** |
| `DELETE` | `/api/places/{id}` | Delete saved place & cascade reviews | Auth + CSRF + **Owner or Admin check (403)** |
| `POST` | `/api/places/review` | Submit a review (rating 1–5) | Auth + CSRF + **Rate limit (5/min)** + XSS sanitization |
| `GET` | `/api/reviews?place_id={id}` | List reviews for a place | Auth + Prepared statements |
| `PUT` | `/api/reviews/{id}` | Update own review | Auth + CSRF + **Owner or Admin check (403)** |
| `DELETE` | `/api/reviews/{id}` | Delete own review | Auth + CSRF + **Owner or Admin check (403)** |

---

## Security Hardening Checklist
* **SQL Injection Prevention:** `PDO::ATTR_EMULATE_PREPARES => false` with parameterized prepared statements across all models.
* **XSS Prevention:** Input tag/control-character stripping (`Validator::sanitizeText`), strict HTML escaping (`Validator::escapeHtml`), safe DOM `textContent` rendering in JS, and `Content-Security-Policy` headers.
* **Authentication & RBAC:** HMAC-SHA256 signed JWT tokens + `HttpOnly`/`SameSite=Lax` sessions, plus `RoleMiddleware::requireOwnershipOrAdmin()` preventing IDOR (Insecure Direct Object Reference).
* **Rate Limiting:** Sliding-window `RateLimiter` returning `429 Too Many Requests` and `Retry-After` headers on login, external search, and review submissions.
* **CSRF Protection:** Cryptographic token (`random_bytes(32)`) verified via `hash_equals()` on session-authenticated state-changing requests.
