# Plan van aanpak: wachtwoorden veilig delen

[Terug naar de readme](../README.md)

## Doel en stack

Avionics International B.V. krijgt een eigen webtool waarmee een wachtwoord via een tijdelijke link wordt gedeeld, zonder externe diensten.

| Onderdeel | Keuze | Waarom |
| --- | --- | --- |
| Framework | [Laravel 13](https://laravel.com/docs/releases) met PHP 8.3 of hoger | Actuele hoofdversie |
| UI | Blade met Tailwind CSS, lokaal gebouwd via Vite | Simpel, geen CDN en geen SPA nodig |
| Database | SQLite | Geen aparte server, later te wisselen voor MySQL |
| Tests | Pest | Kort en leesbaar |

| User story | Oplossing |
| --- | --- |
| 1. Link aanmaken | Formulier op de startpagina met kopieerknop voor de link |
| 2. Wachtwoord bekijken | Linkpagina met de knop "Toon wachtwoord" |
| 3. Verwijderen na openen | Record wordt verwijderd na het laatste toegestane gebruik |
| 4. Geldigheidsduur | Keuze uit 1 uur, 1 dag (standaard), 1 week, 1 maand of nooit |
| 5. Aantal keer gebruiken | Getal van 1 tot 99 (standaard 1) of onbeperkt |

Let op: met "nooit" en "onbeperkt" samen blijft een wachtwoord voor altijd bestaan, wat botst met story 3 en 4. De app waarschuwt daarom bij die keuzes. Verwijderen alleen maakt de tool ook nog niet volledig AVG-compliant, het dekt vooral dataminimalisatie en opslagbeperking.

## Hoe het werkt

```mermaid
flowchart TD
    A["1. Gebruiker maakt een link<br/>wachtwoord, geldigheid, aantal keer"] --> B["2. Gebruiker deelt de link"]
    B --> C["3. Ontvanger opent de link<br/>er wordt nog niets verbruikt"]
    C --> D["4. Klik op Toon wachtwoord"]
    D --> E{"Link nog geldig?"}
    E -- nee --> F["Niet meer beschikbaar"]
    E -- ja --> G["Toon wachtwoord, teller min 1"]
    G -- teller is 0 --> H["Record wissen"]
    G -- teller boven 0 of onbeperkt --> I["Link blijft bestaan"]
```

Verlopen links die niemand opent, worden door een geplande taak automatisch gewist.

## Datamodel, routes en beveiliging

De database bevat geen leesbaar wachtwoord en ook niet de sleutel uit de link. Eén tabel `secrets` is genoeg.

| Kolom | Inhoud |
| --- | --- |
| `id` | Primaire sleutel |
| `token_hash` | SHA-256 van het token uit de link, uniek |
| `ciphertext` | Wachtwoord, versleuteld met AES-256-GCM |
| `remaining_views` | Aantal resterende keren; leeg betekent onbeperkt |
| `expires_at` | Moment waarop de link verloopt, geïndexeerd; leeg betekent nooit |
| `created_at`, `updated_at` | Standaard Laravel-tijdstempels |

Het token is 32 willekeurige bytes en staat alleen in de link. De versleutelsleutel wordt afgeleid uit dat token en de `APP_KEY`, dus een gestolen database alleen is niet genoeg.

| Route | Doet |
| --- | --- |
| `GET /` | Formulier tonen, en na het aanmaken de link |
| `POST /secrets` | Invoer controleren en link aanmaken |
| `GET /s/{token}` | Pagina met de knop, verbruikt niets |
| `POST /s/{token}` | Wachtwoord tonen en teller verlagen |

Overige maatregelen:

- HTTPS in productie
- CSRF-bescherming en een limiet op het aantal verzoeken
- Headers `Cache-Control: no-store`, `Referrer-Policy: no-referrer` en `noindex`
- Versleutelde sessies, omdat de nieuwe link kort in de sessie staat
- Geen wachtwoorden in logs; het token in de URL ook uit de webserverlogs houden

## Als dit een echt product wordt

De opdrachtversie is een goede basis, maar voor echte gevoelige informatie zijn minstens deze onderdelen nodig.

| Onderdeel | Wat er nodig is | Waarom |
| --- | --- | --- |
| Inloggen | Alleen medewerkers maken links, via SSO met MFA | Nu kan iedereen die de site bereikt links maken |
| Versleuteling in de browser | Sleutel achter `#` in de link, die niet naar de server gaat | De server en de beheerder zien nooit het wachtwoord |
| Sleutelbeheer | `APP_KEY` in een kluis, met een plan voor rotatie | Een gelekte sleutel maakt een gestolen database gevaarlijker |
| Transport en netwerk | HTTPS met HSTS, strenge CSP, firewall, eventueel alleen via VPN | Minder kans op afluisteren en misbruik |
| Intrekken | De maker kan een link zelf verwijderen | Nodig als een link verkeerd is verstuurd |
| Extra wachtwoordzin | Optioneel, via een ander kanaal gedeeld | Een onderschepte link is dan niet genoeg |
| Limieten op bewaren | Geen "nooit" en "onbeperkt", maar een hard maximum | Opslagbeperking onder de AVG |
| Logging en monitoring | Wie maakte en opende wat, zonder geheimen of tokens | Datalekken opmerken en kunnen melden |
| Back-ups | Korte bewaartermijn en versleuteld | Gewiste wachtwoorden leven anders voort in back-ups |
| Onderhoud en controle | Updates, scan van afhankelijkheden, pentest tegen OWASP ASVS | Kwetsbaarheden op tijd vinden |
| Organisatie | Verwerkingsregister, privacyverklaring, proces voor datalekken | Verplichtingen die code niet oplost |

## Tests

De kernfunctionaliteit wordt met feature tests in Pest gecontroleerd:

- Een link aanmaken slaat het wachtwoord versleuteld op
- De linkpagina openen verlaagt de teller niet
- Na het laatste gebruik is het record gewist
- Bij meerdere keren werkt de link precies zo vaak als ingesteld
- Een verlopen of onbekende link toont "Niet meer beschikbaar"
- De opruimtaak wist verlopen records
- Ongeldige invoer geeft een nette melding bij het formulier
