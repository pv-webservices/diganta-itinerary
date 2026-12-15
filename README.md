# Diganta Itinerary

Itinerary generator for Diganta Travels Pvt. Ltd. Staff fill one form (guest, dates, route, hotel category, meal plan, price) and get the approved 8-page itinerary, ready to save as PDF.

Built with Laravel 13, Filament 5 and MySQL. Runs on Hostinger shared hosting (PHP 8.3).

## How it works

| Part | Where |
| --- | --- |
| Content library: hotels, day plans, routes, inclusions, FAQs, company details | Admin panel, "Content library" and "Settings" (admins only) |
| Automatic day plan from nights per island + add-ons | `app/Services/ItineraryBuilder.php` |
| Quote → data for the template (dates, meals, prices, inclusions) | `app/Services/BookingData.php` |
| The approved 8-page layout | `resources/views/itinerary/` |
| Print view with the "Download PDF" button | `/quotes/{id}/print` |

**PDF:** the print view uses the browser's own Chrome engine. Staff press **Download PDF** and choose **Save as PDF**. Page size, margins and background colours are set by the page.

**Day plan rules** (match Diganta's past itineraries):

1. Day 1 is always arrival + Port Blair city tour; the last day is departure.
2. Extra Port Blair nights before the islands get Ross & North Bay (if ticked).
3. First Havelock day: ferry + Radhanagar (+ Kalapathar when Havelock is 1 night). Extra Havelock nights: Elephant Beach + Kalapathar (if ticked), then leisure.
4. First Neil day: Bharatpur + Laxmanpur. Extra Neil nights: Natural Bridge, then leisure.
5. Return day: Natural Bridge (if not done yet) + Sagarika shopping.
6. Extra Port Blair nights after the islands get Baratang (if ticked), then leisure.
7. Neil with 0 nights = Havelock → Neil day visit → Port Blair.

Routes to other places (Long Island, Diglipur…) can be added as a route with a fixed day plan in the admin panel.

## Local setup

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
ADMIN_EMAIL=you@example.com ADMIN_PASSWORD=change-me php artisan migrate --seed
php artisan serve
```

Open http://localhost:8000/admin.

## Tests

```sh
php artisan test
```

## Deploying to Hostinger

See [DEPLOY.md](DEPLOY.md).
