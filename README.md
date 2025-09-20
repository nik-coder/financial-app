# Financial Dashboard Test - Laravel

Overview
- Laravel app that imports a provided JSON dataset and exposes API endpoints + a small Vue 3 frontend with Chart.js to visualize revenue, maintenance impact, reviews, and booking lead time.

Quick setup (SQLite, native)
1. git clone <repo>
2. composer install
3. cp .env.example .env
4. mkdir -p database && touch database/database.sqlite
5. php artisan key:generate
6. php artisan migrate
7. Place your dataset JSON at storage/app/dataset.json (or set DATASET_PATH in .env)
8. php artisan dataset:import --file=storage/app/dataset.json
9. npm install
10. npm run dev
11. php artisan serve
12. Open http://127.0.0.1:8000/dashboard

Docker
- Not included in files below. You can add a simple docker-compose with PHP-FPM, MySQL/Postgres and Node builder.

Time zone and assumptions
- App uses APP_TIMEZONE (default Europe/Belgrade). Dates in dataset are assumed in that local timezone and parsed as such.
- Revenue allocation: nightly prorating (reservation_revenue / nights) and allocate to each night starting from check_in.
- Maintenance lost income: expected_rev_per_day computed from historical nightly rates (prior 365 days) with fallbacks to property or portfolio averages.

API Endpoints
- GET /api/dashboard/overview
- GET /api/dashboard/revenue-over-time
- GET /api/dashboard/revenue-by-property
- GET /api/dashboard/lost-income
- GET /api/dashboard/reviews-over-time
- GET /api/dashboard/lead-time

