# ten50/filament-insights

Bezoekersstatistieken zonder cookies, uit Umami, als Nederlandse widgets op het dashboard van een Filament-beheer (Filament 4 en 5, Laravel 12 en 13).

De klant ziet in zijn eigen beheer:
- bezoekers, paginaweergaven, gemiddelde bezoektijd en acties, vergeleken met de vorige periode
- bezoekers per dag
- de populairste pagina's
- hoe bezoekers de site vinden (zoekmachines, direct, social media, andere websites)
- de acties die voor dit project tellen, zoals "Route plannen" of "Bestelling geplaatst"

## Hoe het werkt

- Umami draait één keer op ten50-web (`server/install.sh`), met het dashboard op https://stats.ten50.nl.
- Elke site meet via zijn eigen domein: Apache stuurt `/_insights/script.js` en `/_insights/api/send` door naar Umami. Er komt dus geen extern script op de site, en er wordt geen cookie gezet. Zoektermen en `#`-ankers gaan niet mee (`data-exclude-search`, `data-exclude-hash`).
- Het beheer haalt de cijfers op de server op via de API van Umami, met een cache van 15 minuten en een time-out van 5 seconden. Is Umami even weg, dan zegt de widget dat en werkt de rest van het beheer gewoon door.
- Elke klant heeft een eigen Umami-gebruiker die alleen mag kijken, en alleen naar zijn eigen website.

## Een site toevoegen

1. Op de server: `python3 /root/umami-src/accounts.py <sleutel> "<Naam>" <domein>`. Dit maakt de website, een team en de alleen-lezen gebruiker, en geeft de regels voor `.env`.
2. Op de server: `/root/umami-src/install.sh include /etc/apache2/sites-available/<site>.conf` voor elke vhost van de site (alleen het 443-blok krijgt de regel).
3. In het project:

```
composer config repositories.insights vcs https://github.com/ten50nl/filament-insights
composer require ten50/filament-insights
```

4. Het meetscript in de publieke layout, vlak voor `</body>`. Nooit in het beheer:

```blade
<x-insights-tracker />
```

5. De plugin in het panel:

```php
->plugin(
    InsightsPlugin::make()->events([
        'route' => 'Route plannen',
        'bestelling' => 'Bestelling geplaatst',
    ])
)
```

6. Acties meten met een attribuut op een link of knop: `<a href="…" data-umami-event="route">`.
7. `.env`:

```
INSIGHTS_ENABLED=true
INSIGHTS_WEBSITE_ID=
INSIGHTS_USERNAME=
INSIGHTS_PASSWORD=
```

Zet `INSIGHTS_ENABLED` alleen aan waar echte bezoekers komen. Lokaal en in tests blijft het uit.

## Opties van de plugin

| Methode | Wat |
|---|---|
| `events([naam => label])` | De acties die tellen, met een Nederlandse naam. Zonder events geen widget "Acties" |
| `website(fn () => ...)` | Een ander website-id dan `INSIGHTS_WEBSITE_ID`, bijvoorbeeld per merk of tenant |
| `days(30)` | De periode in dagen |
| `visible(fn () => ...)` | Wie de widgets ziet, bijvoorbeeld alleen beheerders |
| `widgets([...])` | Een eigen selectie of volgorde van de widgets |

## Privacy

Umami zet geen cookies en bewaart geen IP-adressen. Een bezoek krijgt een id die gemaakt wordt uit een hash van onder meer het IP-adres en de browser, met een zout dat periodiek wisselt. Daardoor is er geen toestemming nodig. Noem de statistieken wel in de privacyverklaring van de site, bijvoorbeeld:

> We houden bij hoe vaak pagina's bekeken worden, met Umami op onze eigen server in Duitsland. Daarvoor gebruiken we geen cookies en bewaren we geen IP-adressen. De cijfers zijn niet naar jou te herleiden.

## Testen

```
composer install
vendor/bin/pest
```
