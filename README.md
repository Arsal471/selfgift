# Selfgift

The good you do today is a gift your future self gets to open. Every entry is a sealed gift that opens on its `for_date`.

## Running it

1. Press **Start All** in Laragon (for MySQL).
2. In this folder: `composer start` (about ten times faster than `php artisan serve`, because PHP keeps the compiled code)
3. In the browser: http://localhost:8000

After `git pull`: `composer install`, `php artisan migrate`, `php artisan view:clear` and `npm run build`.

After changing CSS or Blade classes, run `npm run build` (or `npm run dev` while working).

On a new machine: create a MySQL database named `selfgift`, then run `composer setup`.

## What it does

Today (write, open, repeat, edit and remove gifts), Special days, Goals, Reports, Timeline, For a friend, a cartoon avatar for everyone, daily calendar reminder, data download, share card, PWA install.

## Where the code is

- `app/Actions/`: every rule for writing data (gifts, special days, goals, gifts for friends). An API can use them too
- `app/Livewire/GiftForm.php`: the gift fields shared by the new gift and edit gift forms
- `app/Support/GoalPace.php`: the three pace formulas. `app/Support/GiftReport.php`: reports
- `app/Support/Cartoon.php`: the avatar's choices. `app/Support/CartoonArt.php`: draws it
- `resources/views/pages/`: Livewire screens
- `resources/js/`: report chart and share card. `public/sw.js`: offline page

"Today" follows each person's own time zone (`users.timezone`, set at sign-up, changed in Profile). Guests and people without one use `APP_TIMEZONE`.

## Decisions

- The list of sealed gifts hides their notes, so opening them stays a surprise. The "Again" list shows only opened gifts.
- A gift can be edited or removed. Once its day has come, that day cannot change.
- Login is remembered for 30 days (`SESSION_LIFETIME`), because the app is opened daily.
- Streaks and missed days are never shown. An unopened gift keeps waiting.
- A goal must have a type, so rupees and points are never added together. A treat counts towards no goal.
- When the date of a special day changes, its gifts move with it. Removing the day does not delete its gifts.
- A friend's note is not in the page until they open it. No account is needed to open it by link.
- The service worker keeps only build files, never personal pages.
- Laravel 13.50.0 is skipped in `composer.json`: with Blaze 1.0.21 the first visit to a page fails after a deploy.

## Before launch

Set `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, and `TRUSTED_PROXIES` if a proxy handles HTTPS. Never run `db:seed` there.

Hosting and HTTPS (needed for installing on a phone and for friend links), a domain, email settings (sign-up and password reset send links).


## Checks

`php artisan test`, the same on MySQL with `php artisan test -c phpunit.mysql.xml` (needs a `selfgift_test` database), `vendor/bin/phpstan analyse`, `vendor/bin/pint --test`
