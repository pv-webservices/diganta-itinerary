# Diganta Itinerary

Laravel 13 + Filament 5 app that generates Diganta Travels' 8-page itinerary.

- Day-plan rules live in `app/Services/ItineraryBuilder.php`; the quote → template data mapping in `app/Services/BookingData.php`. Keep them in step with `tests/Feature/ItineraryTest.php`.
- The print layout in `resources/views/itinerary/` is a port of the approved template. Change its look only when Diganta asks.
- Content (hotels, day plans, inclusions, FAQs, company details) is data in the database, seeded by `database/seeders/LibrarySeeder.php`. Do not hard-code it in views.
- Target hosting is Hostinger shared hosting: no Node build step, no headless Chrome, no queue workers. PDF comes from the browser's print dialog.
- Run `php artisan test` before committing.
