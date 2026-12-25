# Selfgift

Aaj ka acha kaam, kal ke aap ka tohfa. Har entry ek band tohfa hai jo `for_date` par khulta hai.

## Chalana

1. Laragon mein **Start All** dabayein (MySQL ke liye).
2. Is folder mein: `php artisan serve`
3. Browser mein: http://localhost:8000

CSS ya Blade classes badlein to `npm run build` chalayein (ya kaam ke dauran `npm run dev`).

Nayi machine par: `selfgift` naam ka MySQL database banayein, phir `composer setup`.

## Code kahan hai

- `app/Actions/Gifts/`: tohfa banane, dobara dene aur kholne ke qawaid (API bhi inhein istemal kar sakti hai)
- `app/Models/Gift.php`: `note`, `given_on`, `for_date`, `opened_at`
- `resources/views/pages/today.blade.php`: "Aaj" ki screen (Livewire)
- `lang/ur_Latn.json`: Roman Urdu. English ke liye `.env` mein `APP_LOCALE=en`

"Aaj" `APP_TIMEZONE` (Asia/Karachi) se tay hota hai.

## Faisle

- Band tohfon ki list mein note chhupa rehta hai, taake kholne ka maza rahe.
- Streak ya miss kiye hue din kahin nahi dikhaye jate. Na khula tohfa intezar karta rehta hai.

## Checks

`php artisan test`, `vendor/bin/phpstan analyse`, `vendor/bin/pint --test`
