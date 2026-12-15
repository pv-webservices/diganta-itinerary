# Deploying to Hostinger (shared hosting)

Target: a subdomain such as `quote.digantatravels.com` on the Hostinger Unlimited plan, PHP 8.3, MySQL.

## One-time setup

1. **Database.** hPanel → Databases → MySQL Databases: create a database and user. Note the names and password.
2. **Subdomain.** hPanel → Domains → Subdomains: create `quote.digantatravels.com`.
3. **PHP version.** hPanel → Advanced → PHP Configuration: PHP 8.3 for the subdomain, with `intl`, `zip`, `pdo_mysql` enabled.
4. **SSH.** hPanel → Advanced → SSH Access: enable SSH and connect.
5. **Get the code** (outside the web root):

   ```sh
   cd ~
   git clone https://github.com/pv-webservices/diganta-itinerary.git itinerary-app
   cd itinerary-app
   composer install --no-dev --optimize-autoloader
   cp .env.example .env
   php artisan key:generate
   ```

6. **Edit `.env`** (never commit it):

   ```
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://quote.digantatravels.com
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=<database>
   DB_USERNAME=<user>
   DB_PASSWORD=<password>
   ADMIN_NAME="Your name"
   ADMIN_EMAIL=<your email>
   ADMIN_PASSWORD=<a strong password>
   ```

7. **Create tables, content and the first admin:**

   ```sh
   php artisan migrate --force --seed
   php artisan storage:link
   php artisan optimize
   ```

   After this, remove `ADMIN_PASSWORD` from `.env`.

8. **Point the subdomain at `public/`.** Replace the subdomain's folder with a link to the app's `public` folder (path shown in hPanel → Subdomains):

   ```sh
   rm -rf ~/domains/digantatravels.com/public_html/quote
   ln -s ~/itinerary-app/public ~/domains/digantatravels.com/public_html/quote
   ```

9. Open https://quote.digantatravels.com/admin and sign in.

## Updating

```sh
cd ~/itinerary-app
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
```

`db:seed` is only for the first install: running it again resets the seeded library text to the defaults (it does not delete quotes or new items).
