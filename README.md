# Selfgift

Aaj ka acha kaam, kal ke aap ka tohfa. Har entry ek band tohfa hai jo `for_date` par khulta hai.

## Chalana

1. Laragon mein **Start All** dabayein (MySQL ke liye).
2. Is folder mein: `php artisan serve`
3. Browser mein: http://localhost:8000

CSS ya Blade classes badlein to `npm run build` chalayein (ya kaam ke dauran `npm run dev`).

Nayi machine par: `selfgift` naam ka MySQL database banayein, phir `composer setup`.

## Kya kya hai

Aaj (entry, tohfa kholna, dobara, badalna, hatana), Khaas din, Goals, Reports, Timeline, Dost ke liye, calendar ki yaad dehani, data download, share card, PWA install.

## Code kahan hai

- `app/Actions/`: likhne ke tamam qawaid (tohfe, khaas din, goals, dost ke tohfe). API bhi inhein istemal kar sakti hai
- `app/Livewire/GiftForm.php`: tohfe ke khane, jo naya banane aur badalne wale dono form istemal karte hain
- `app/Support/GoalPace.php`: pace ke teen formule. `app/Support/GiftReport.php`: reports
- `resources/views/pages/`: Livewire screens
- `resources/js/`: report chart aur share card. `public/sw.js`: offline safha
- `lang/ur_Latn.json`: Roman Urdu. English ke liye `.env` mein `APP_LOCALE=en`

"Aaj" `APP_TIMEZONE` (Asia/Karachi) se tay hota hai.

## Faisle

- Band tohfon ki list mein note chhupa rehta hai, taake kholne ka maza rahe. "Dobara" ki list mein bhi sirf khule hue tohfe aate hain.
- Tohfa badla ya hataya ja sakta hai. Jo tohfa aa chuka ho us ka din nahi badalta.
- Login 30 din yaad rehta hai (`SESSION_LIFETIME`), kyun ke app rozana kholi jati hai.
- Streak ya miss kiye hue din kahin nahi dikhaye jate. Na khula tohfa intezar karta rehta hai.
- Goal mein type zaroori hai, taake rupay aur points kabhi jama na hon. Treat kisi goal mein nahi ginta.
- Khaas din ki tareekh badle to us ke tohfe bhi sath jate hain. Din hatane se tohfe nahi mitte.
- Dost ka note us waqt tak page mein nahi aata jab tak wo khole nahi. Link se kholne ke liye account nahi chahiye.
- Service worker sirf build files rakhta hai, zaati safhe kabhi nahi.

## Launch se pehle

Hosting aur HTTPS (phone par install aur dost ke link ke liye zaroori), domain, email bhejne ki setting (password reset), `APP_DEBUG=false`.

## Checks

`php artisan test`, `vendor/bin/phpstan analyse`, `vendor/bin/pint --test`
