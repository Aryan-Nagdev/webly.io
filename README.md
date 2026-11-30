# AI Builds My Website

An intelligent web application that allows any business owner to create a complete, professional, business-specific website without manually coding or designing anything.

The user provides whatever information they have—business name, city, social media links, Google Business listing, PDF menus/catalogues, price lists, or real business photographs—and Google Gemini analyzes the information, verifies business facts, and generates a tailored website.

---

## Technology Stack

- **Backend**: PHP 8.2+ · Laravel 12 · Blade Templating · Eloquent ORM
- **Frontend**: HTML5 · CSS3 · Modern JavaScript · Bootstrap 5 · Bootstrap Icons
- **Database**: MySQL 8.0+ (`ai_builds_my_website`) · Laravel Migrations
- **AI Integration**: Google Gemini API (`gemini-3.1-flash-lite`, `gemini-flash-lite-latest`, `gemini-3.5-flash-lite`, `gemini-3.8-flash`)

---

## Core Application Architecture

```
User Inputs (Flexible Combination)
  ├─ Business name & City
  ├─ Notes & Social media links
  ├─ Google Business Listing URL
  ├─ PDF Documents & Price Lists
  └─ Real Business Photographs
            │
            ▼
Multi-Source Information Collection
  ├─ Gemini PDF Understanding (with Smalot parser fallback)
  ├─ Gemini Multimodal Vision for photos & menus
  ├─ Safe HTTP Link Fetcher (SSRF protection)
  └─ Web Research with Gemini grounding (DuckDuckGo fallback)
            │
            ▼
Fact Verification & Conflict Detection
  ├─ Preserves source references for every claim
  ├─ Never invents unverified phone numbers, prices, or hours
  └─ Prompts user to confirm conflicting or missing details
            │
            ▼
AI Website Generation
  ├─ Category Identification (Restaurant, Clinic, Retail, Construction, Services)
  ├─ Custom Theme, Palette & Typography tailored per industry
  ├─ Structured JSON Validation & Safe Blade Components
  └─ Business-specific sections (Menu, Services, Portfolio, Reviews, Location)
            │
            ▼
Website Editor & Live Preview
  ├─ Live responsive iframe preview
  ├─ Inline content, headings, and paragraph editing
  ├─ Color palette & theme customization
  ├─ Add or remove sections dynamically
  ├─ Independent Section Regeneration (never overwrites other sections)
  └─ Revision history tracking
            │
            ▼
Website Publishing
  ├─ Unique public URL: /sites/{slug} & /s/{slug}
  ├─ Publicly accessible without login
  ├─ Draft vs. Published snapshot isolation
  └─ Safe public image serving (private assets protected)
```

---

## Business-Specific Website Designs

The application generates tailored designs based on the business type and verified data:

- **Restaurant Website**: Warm, appetizing palette (`Fraunces` / `Playfair Display`), mouth-watering hero, food gallery, verified menu with exact dish prices (e.g. Butter Chicken ₹350, Paneer Tikka ₹250), location and hours.
- **Medical Clinic**: Clean, reassuring healthcare palette (`Plus Jakarta Sans`), verified medical treatments and clinical specialties, practitioner information, appointment booking details, and clinic hours.
- **Clothing / Retail Store**: Editorial fashion aesthetic (`Playfair Display`), product collections, lookbooks, product details, and store contact.
- **Construction / Contractor**: Bold, sturdy industrial palette (`Outfit`), capabilities, completed project portfolio, verified credentials, and quote contact.

---

## Local Setup & Installation

### 1. Requirements
- PHP 8.2 or higher (with `pdo_mysql`, `curl`, `mbstring`, `fileinfo`, `openssl` extensions enabled)
- Composer 2.x
- MySQL 8.0+ or MariaDB running on `127.0.0.1:3306`

### 2. Clone / Open Project
```bash
cd "D:\ALL assigment projects\AI_Web_builder"
```

### 3. Install Dependencies
```bash
composer install
```

### 4. Configure Environment
Copy `.env.example` to `.env` if `.env` does not already exist:
```bash
cp .env.example .env
```
Ensure your database configuration matches:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ai_builds_my_website
DB_USERNAME=root
DB_PASSWORD=
```
Set your Google Gemini API key:
```env
GEMINI_API_KEY=your_actual_api_key_here
GEMINI_MODEL=gemini-3.1-flash-lite
GEMINI_VISION_MODEL=gemini-3.1-flash-lite
```

### 5. Generate Application Key & Link Storage
```bash
php artisan key:generate
php artisan storage:link
```

### 6. Run Database Migrations
Create the database in MySQL if it doesn't already exist:
```sql
CREATE DATABASE IF NOT EXISTS ai_builds_my_website;
```
Then run migrations:
```bash
php artisan migrate
```

### 7. Verify Gemini API Connection
Test your Gemini API integration anytime:
```bash
php artisan gemini:ping
```
Or check available models:
```bash
php artisan gemini:ping --models
```

### 8. Start the Development Server
```bash
php artisan serve
```
Open your browser at:
```
http://127.0.0.1:8000
```

### 9. Share Published Websites on the Live Public Internet (Cloudflare Quick Tunnel)
To make your published websites instantly accessible to anyone across the world without local network restrictions or account setup:

```bash
php artisan site:tunnel
```
Or directly using the included native Cloudflare binary:
```bash
.\cloudflared.exe tunnel --url http://127.0.0.1:8000
```
This generates an official `https://*.trycloudflare.com` URL accessible globally without login or visitor interstitial warnings, e.g.:
```
https://ski-mailman-wto-reached.trycloudflare.com/sites/the-taj-mahal-palace
```
*(Or configure `PUBLIC_URL=https://your-custom-domain.com` in `.env` for production domain publishing.)*

### 10. How to Run the Project (Unified Fullstack)
This project is a complete, unified Laravel 12 fullstack application (Backend + Blade Frontend in one single directory—there is no separate frontend folder required):

1. **Start MySQL Database**:
   Ensure MySQL is running (e.g. from XAMPP or `mysqld`).
2. **Start Backend & Frontend**:
   ```bash
   php artisan serve --port=8000
   ```
3. **Open the Application**:
   Open **`http://127.0.0.1:8000`** in your browser.
   *(Note: Do **not** open `localhost:5173`. Port 5173 is only Vite's internal hot-module asset bundle watcher. The actual application runs on `http://127.0.0.1:8000` or your public tunnel URL).*

### 11. Production Cloud Deployment (Fly.io, Railway, Render, Docker)
A production-ready `Dockerfile` and `docker/nginx.conf` are included in the repository.

- **Fly.io**: Run `fly launch` and `fly deploy`.
- **Railway / Render**: Connect your Git repository; the included `Dockerfile` will automatically build and deploy.

---

## Running the Automated Test Suite

Run PHPUnit to test the complete workflow:
```bash
php vendor/phpunit/phpunit/phpunit
```
All 17 unit and feature tests cover:
- Business input validation (flexible combination requirement)
- Pre-generation file uploads and visual analysis
- End-to-end collection, generation, editing, and publishing workflow
- Clean vanity slug generation (`/sites/taj-hotel`) without forced random hashes
- Hotel generation with luxury rooms, suite prices (`₹18,500 / night`), and amenities
- Restaurant generation with verified dishes, prices, and food gallery
- Gemini fallback and timeout handling
- PDF extraction with local parser backup
- SSRF and private URL blocking
- Add and remove sections in the editor
- Independent section regeneration
- Draft vs. published snapshot isolation

---

## Edge Case Handling

1. **Multiple Businesses with Same Name**: Slugs are generated with unique random suffixes (`/sites/royal-spice-x8k2p1`).
2. **Conflicting Sources**: Identified by Gemini, presented to the user as targeted confirmation questions before generation.
3. **Blocked Social Scraping**: Caught gracefully by `LinkFetcher`, logged under collection errors without stopping generation.
4. **Scanned or Corrupted PDFs**: Read via Gemini multimodal document understanding; if unreadable, handled gracefully with clear feedback.
5. **Gemini API Overload / Rate Limits**: Automatic failover across models (`gemini-3.1-flash-lite`, `gemini-flash-lite-latest`, `gemini-3.5-flash-lite`, `gemini-3.8-flash`) with connection timeout protection. Existing website data is never lost.
6. **Isolated Drafts**: Draft edits in the editor do not alter the live public URL until the user explicitly republishes.

---

## License
Open-source software licensed under the MIT license.
