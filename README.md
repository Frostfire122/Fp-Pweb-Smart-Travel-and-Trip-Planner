# Smart Travel & Trip Planner (PHP + PDO)

Final group project (3 members) built with **PHP 8+, MySQL/PDO, Secure JWT/Session Auth, and External REST APIs**.

## Team Members & Modules
1. **Shared Foundation:** User Management (`Admin` & `Traveler` roles, bcrypt password hashing, JWT + session authentication, CSRF protection, and sliding-window rate limiting).
2. **Member 1 — `niszahra26` (Issue #1):** Itinerary & Destination Module (`trips` ↔ `itinerary_items` + Open-Meteo Weather API).
3. **Member 2 — `R3n254` (Issue #2):** Expense & Currency Tracker Module (`trips` ↔ `expenses` ↔ `categories` + ExchangeRate/Frankfurter API).
4. **Member 3 — `Frostfire122` (Issue #3):** Flight/Place Discovery & Reviews Module (`saved_places` ↔ `reviews` + Nominatim/Geoapify & REST Countries APIs).

---

## Quick Start (XAMPP on Windows)

1. **Start Apache & MySQL** in XAMPP Control Panel.
2. **Database Setup:** Ensure `smart_travel_db` is imported in phpMyAdmin (`http://localhost/phpmyadmin`).
3. **Run the PHP Server** from the project root:
   ```powershell
   C:\xampp\php\php.exe -S localhost:8000 -t public public/index.php
   ```
4. Open **http://localhost:8000** in your browser and log in:
   * **Demo Traveler Login:** `traveler@smarttravel.test` / `password`
   * **Demo Admin Login:** `admin@smarttravel.test` / `password`

---

## Member 1 (Issue #1) — Itinerary & Destination API Endpoints

| Method | Endpoint | Description | Security Controls |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/trips` | List authenticated user's trips (`?status=upcoming\|ongoing\|past`) | Auth + Prepared statements |
| `POST` | `/api/trips` | Create a new trip | Auth + CSRF + Rate limit (15/min) |
| `GET` | `/api/trips/{id}` | View trip details + itinerary items | Auth + **Owner or Admin check (403)** |
| `PUT` | `/api/trips/{id}` | Update trip details | Auth + CSRF + **Owner or Admin check (403)** |
| `DELETE` | `/api/trips/{id}` | Delete trip & cascade itinerary items | Auth + CSRF + **Owner or Admin check (403)** |
| `GET` | `/api/trips/{id}/weather` | Fetch 7-day forecast via Open-Meteo API | Auth + Rate limit (20/min) + Owner check |
| `GET` | `/api/trips/{id}/itinerary` | List daily itinerary items for a trip | Auth + **Owner or Admin check (403)** |
| `POST` | `/api/trips/{id}/itinerary` | Add an itinerary activity | Auth + CSRF + Rate limit (20/min) + Owner check |
| `PUT` | `/api/itinerary/{id}` | Update an itinerary activity | Auth + CSRF + **Owner or Admin check (403)** |
| `DELETE` | `/api/itinerary/{id}` | Delete an itinerary activity | Auth + CSRF + **Owner or Admin check (403)** |

---

## Member 3 (Issue #3) — Place Discovery & Reviews API Endpoints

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
* **XSS Prevention:** Input tag/control-character stripping (`Validator::sanitizeText`), strict HTML escaping (`Validator::escapeHtml`), safe DOM `textContent` rendering, and `Content-Security-Policy` headers.
* **Authentication & RBAC:** HMAC-SHA256 signed JWT tokens + `HttpOnly`/`SameSite=Lax` sessions, plus `RoleMiddleware::requireOwnershipOrAdmin()` preventing IDOR.
* **Rate Limiting:** Sliding-window `RateLimiter` returning `429 Too Many Requests` and `Retry-After` headers on login, external API lookups, itinerary writes, and review submissions.
* **CSRF Protection:** Cryptographic token (`random_bytes(32)`) verified via `hash_equals()` on session-authenticated state-changing requests.
