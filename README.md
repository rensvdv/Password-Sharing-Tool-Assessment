# Wachtwoorden veilig delen

Webapplicatie voor de fictieve klant Avionics International B.V. om een wachtwoord via een tijdelijke link te delen, zonder diensten van derden. Gebouwd met Laravel en Tailwind CSS.

- [Technische uitleg](docs/technische-uitleg.md): frameworks, werking van de link, database en code
- [Plan van aanpak](docs/plan-van-aanpak.md): ontwerp vooraf, met diagrammen

## Indeling

| Map | Inhoud |
| --- | --- |
| [`wachtwoord-delen/`](wachtwoord-delen) | De Laravel-applicatie, inclusief tests |
| [`docs/`](docs) | Plan van aanpak en technische uitleg |

Bestandspaden in de documentatie, zoals `app/Services`, zijn relatief aan `wachtwoord-delen/`.

## Functionaliteit

- Een link aanmaken voor een wachtwoord
- Geldigheid kiezen: 1 uur, 1 dag, 1 week, 1 maand of nooit
- Aantal keer bekijken: 1 tot 99 of onbeperkt
- Na het laatste gebruik wordt het wachtwoord direct gewist

## Installeren

Nodig: PHP 8.3 of hoger (met `pdo_sqlite`), Composer en Node 22 of hoger. Op Windows levert [Laravel Herd](https://herd.laravel.com) deze mee.

```bash
cd wachtwoord-delen
composer install
cp .env.example .env
php artisan key:generate
```

Controleer dat in `.env` de regel `SESSION_ENCRYPT=true` staat. Voer daarna uit:

```bash
php artisan migrate
npm install
npm run build
php artisan serve
```

Open http://localhost:8000. Vraagt `migrate` of het databasebestand gemaakt mag worden, antwoord dan met ja.

## Gebruik

1. Vul een wachtwoord in, kies de geldigheid en het aantal keer.
2. Kopieer de link en deel hem. Hij wordt maar een keer getoond.
3. De ontvanger opent de link en klikt op **Toon wachtwoord**.

## Testen

Voer uit in de map `wachtwoord-delen`:

```bash
php artisan test
```

De tests staan in `wachtwoord-delen/tests/Feature/SecretTest.php`.

## Opruimen van verlopen links

Voer deze commando's uit in de map `wachtwoord-delen`. `php artisan secrets:prune` wist verlopen links. Laat lokaal `php artisan schedule:work` draaien om dit elke vijf minuten te doen, of gebruik op een server cron:

```
* * * * * cd /pad/naar/repository/wachtwoord-delen && php artisan schedule:run
```

## Voor productie

Gebruik HTTPS, zet `APP_ENV=production`, `APP_DEBUG=false` en `SESSION_SECURE_COOKIE=true`, bewaar de `APP_KEY` veilig en houd paden onder `/s/` uit de webserverlogs.
