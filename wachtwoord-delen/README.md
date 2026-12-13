# Wachtwoorden veilig delen (Avionics International B.V.)

Deel een wachtwoord via een tijdelijke link, zonder diensten van derden.

## Installeren

Nodig: PHP 8.3 of hoger (met `pdo_sqlite`), Composer en Node 22 of hoger.

    bash setup.sh ../wachtwoord-delen
    cd ../wachtwoord-delen
    php artisan serve

Open daarna http://localhost:8000. Op Windows voer je het script uit in Git Bash of WSL.

## Gebruik

1. Vul een wachtwoord in, kies de geldigheid (1 uur, 1 dag, 1 week, 1 maand of nooit)
   en het aantal keer (1 tot 99 of onbeperkt).
2. Kopieer de link en deel hem. Hij wordt maar een keer getoond.
3. De ontvanger opent de link en klikt op **Toon wachtwoord**.

## Werking en keuzes

- Laravel 13, Blade, Tailwind CSS (lokaal gebouwd), SQLite en Pest.
- Wachtwoorden zijn versleuteld met AES-256-GCM. De sleutel wordt afgeleid uit het
  token in de link en de `APP_KEY`. In de database staat alleen de SHA-256-hash van het token.
- Alleen de knop (een POST) verbruikt een gebruik, zodat linkscanners niets verbruiken.
- Na het laatste gebruik wordt het record direct gewist.
- Verlopen records wist `php artisan secrets:prune`, elke vijf minuten gepland.
  Zet daarvoor in cron: `* * * * * cd /pad/naar/project && php artisan schedule:run`.
- Met "nooit" en "onbeperkt" samen blijft een wachtwoord bestaan. Het formulier waarschuwt daarvoor.

## Testen

    php artisan test

De feature tests in `tests/Feature/SecretTest.php` dekken aanmaken, versleuteling, gebruikslimieten,
verlopen, opruimen, validatie en beveiligingsheaders.

## Voor productie

Gebruik HTTPS, zet `APP_ENV=production`, `APP_DEBUG=false` en `SESSION_SECURE_COOKIE=true`, bewaar de
`APP_KEY` veilig en houd paden onder `/s/` uit de webserverlogs.
