# Technische uitleg: wachtwoorden veilig delen

[Terug naar de readme](../README.md)

## Overzicht en frameworks

De applicatie deelt een wachtwoord via een tijdelijke link, volledig op eigen server. Het is één Laravel-project met serverside pagina's.

| Keuze | Waarom | Niet gekozen |
| --- | --- | --- |
| Laravel 13 (PHP 8.3+) | Eis van de opdracht; routing, validatie, CSRF en encryptie zitten erin | n.v.t. |
| Blade-templates | Een paar eenvoudige schermen | Een SPA: extra API en build zonder voordeel |
| Tailwind CSS 4 via Vite | CSS-framework uit de opdracht, lokaal gebouwd | Een CDN: dat is een externe partij |
| SQLite | Eén bestand, geen databaseserver nodig | MySQL: kan later via `.env` |
| Pest | Korte, leesbare tests | PHPUnit direct: Pest draait erbovenop |
| Eigen JavaScript | Alleen kopieerknop en formuliergedrag | Vue of React |

De gelaagdheid is bewust klein: de controller regelt het verzoek, de request controleert de invoer, de service bevat de regels en het model praat met de database.

## Hoe het delen van een link werkt

```mermaid
flowchart TD
    L["De link: https://server/s/TOKEN<br/>43 willekeurige tekens, niet opgeslagen in de database"]
    H["SHA-256 van het token<br/>om het record te vinden"]
    K["Sleutel uit token en APP_KEY<br/>om te versleutelen en ontsleutelen"]
    D[("Database<br/>token_hash, ciphertext,<br/>teller en vervaldatum")]
    L --> H --> D
    L --> K --> D
```

Een link ziet er zo uit: `http://localhost:8000/s/` gevolgd door het token. Er staat dus geen wachtwoord, record-id of vervaldatum in.

1. De maker verstuurt het formulier. De server maakt 32 willekeurige bytes en zet die om naar 43 URL-veilige tekens.
2. Het wachtwoord wordt versleuteld opgeslagen, samen met de hash van het token.
3. De link wordt één keer aan de maker getoond. Die stuurt hem zelf door.
4. De ontvanger opent de link (GET). De server controleert alleen of hij nog geldig is.
5. Na een klik op "Toon wachtwoord" (POST) wordt de teller verlaagd en het wachtwoord ontsleuteld.
6. Staat de teller op 0, dan wordt het record direct gewist.

De losse klik voorkomt dat virusscanners of chatprogramma's die links alvast openen, het wachtwoord verbruiken. Een willekeurig token is niet te raden, anders dan een oplopend id.

## SQL-structuur

Eén tabel is genoeg, omdat er geen gebruikers of relaties zijn. De migratie levert in SQLite ongeveer dit op:

```sql
CREATE TABLE secrets (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    token_hash      VARCHAR  NOT NULL,
    ciphertext      TEXT     NOT NULL,
    remaining_views INTEGER,
    expires_at      DATETIME,
    created_at      DATETIME,
    updated_at      DATETIME
);
CREATE UNIQUE INDEX secrets_token_hash_unique ON secrets (token_hash);
CREATE INDEX secrets_expires_at_index ON secrets (expires_at);
```

| Onderdeel | Functie en reden |
| --- | --- |
| `token_hash` | Hash in plaats van token: wie de database leest, kan geen links nabouwen. Uniek en geïndexeerd voor snel zoeken |
| `ciphertext` | Versleuteld wachtwoord met IV en controletag. `TEXT`, omdat het langer is dan de invoer |
| `remaining_views` | Aftellen tot 0. `NULL` betekent onbeperkt, en `NULL - 1` blijft `NULL` |
| `expires_at` | `NULL` betekent nooit. De index maakt het opruimen snel. Tijden staan in UTC |
| `created_at`, `updated_at` | Standaard van Laravel |

Wissen is een echte `DELETE`, geen "soft delete", zodat er geen versleuteld wachtwoord als record achterblijft. Laravel maakt daarnaast eigen tabellen aan, onder meer voor sessies en cache.

## De code per klasse

### SecretService (`app/Services`)

Hier zitten de regels, zodat de controller dun blijft en de logica op één plek staat.

| Methode | Wat die doet |
| --- | --- |
| `create()` | Maakt het token, versleutelt, slaat op en geeft het token terug |
| `isAvailable()` | Kijkt of de link nog werkt, zonder iets te veranderen |
| `reveal()` | Verbruikt een keer, ontsleutelt en wist zo nodig |
| `hash()` | SHA-256 van het token |
| `encrypter()` | AES-256-GCM met een sleutel die via HKDF uit token en `APP_KEY` komt |
| `expiresAt()` | Zet de keuze (`1h`, `1d`, `1w`, `1m`, `never`) om naar een datum |

Het belangrijkste stuk staat in `reveal()`, binnen een transactie:

```php
$claimed = Secret::available()
    ->where('token_hash', $hash)
    ->update(['remaining_views' => DB::raw('remaining_views - 1')]);

if ($claimed === 0) {
    return null;
}
```

Eerst schrijven en dan pas lezen vergrendelt het record. Twee mensen die tegelijk klikken, kunnen zo niet allebei het laatste gebruik krijgen.

### Secret (`app/Models`)

Het model van de tabel. `$fillable` bepaalt wat ingevuld mag worden en `$hidden` houdt hash en versleutelde tekst uit uitvoer. De scope `available()` selecteert niet-verlopen records met gebruik over; `expired()` selecteert wat opgeruimd mag worden.

### SecretController (`app/Http/Controllers`)

| Methode | Route | Resultaat |
| --- | --- | --- |
| `create` | `GET /` | Het formulier, met eventueel de nieuwe link |
| `store` | `POST /secrets` | Maakt de link en stuurt door naar `/` |
| `show` | `GET /s/{token}` | Pagina met de knop |
| `reveal` | `POST /s/{token}` | Het wachtwoord |
| `gone` | intern | Pagina "Niet meer beschikbaar" met status 404 |

Na het aanmaken volgt een redirect, zodat verversen niet nog een link maakt.

### StoreSecretRequest (`app/Http/Requests`)

Controleert de invoer vóór de controller: wachtwoord verplicht en maximaal 1000 tekens, geldigheid uit de vaste lijst, aantal 1 tot 99. Bij `unlimited` wordt het aantal overgeslagen. De meldingen zijn Nederlands.

### SecurityHeaders (`app/Http/Middleware`)

Zet headers op de pagina's van de applicatie: niet cachen, geen verwijzer meesturen (anders lekt het token), niet indexeren en niet in een frame tonen.

### Overige bestanden

| Bestand | Functie |
| --- | --- |
| `routes/web.php` | De vier routes, met headers en maximaal 60 verzoeken per minuut |
| `routes/console.php` | Commando `secrets:prune`, elke vijf minuten gepland |
| `bootstrap/app.php` | Een verlopen formulier geeft een melding in plaats van een foutpagina |
| `database/migrations` | Maakt de tabel `secrets` |
| `resources/views` | Eén layout en vier pagina's: formulier, knop, wachtwoord, niet beschikbaar |
| `resources/js/app.js` | Kopieerknoppen, aantal uitschakelen bij onbeperkt, waarschuwing |
| `resources/css/app.css` | Laadt Tailwind |
| `vite.config.js` | Bouwt CSS en JavaScript |
| `tests/` | `Pest.php` en `Feature/SecretTest.php` |

## Beveiliging, tests en beperkingen

De bescherming rust op versleutelde opslag, een onraadbaar token en zo kort mogelijk bewaren. Laravel voegt CSRF-bescherming toe, en sessies horen versleuteld te zijn (`SESSION_ENCRYPT=true`), omdat de nieuwe link daar kort in staat.

De tests in `tests/Feature/SecretTest.php` controleren:

- aanmaken, en dat wachtwoord en token niet leesbaar in de database staan
- dat openen niets verbruikt
- het aantal keer (1, 3, 99 en onbeperkt) en het wissen daarna
- elke geldigheidsduur, en de opruimtaak
- ongeldige invoer, onbekende links en de beveiligingsheaders

Bekende beperkingen:

- De server ziet het wachtwoord onversleuteld; het is geen end-to-end-encryptie.
- Wie de link onderschept, kan het wachtwoord bekijken.
- Iedereen die de site bereikt, kan links maken; er is geen login.
- Met "nooit" en "onbeperkt" samen wordt een wachtwoord niet gewist, wat botst met user story 3 en 4.
- Het token staat in de URL, dus ook in browsergeschiedenis en mogelijk in serverlogs.
- Automatisch opruimen werkt alleen als de planner draait (`php artisan schedule:work`, of cron op de server).
