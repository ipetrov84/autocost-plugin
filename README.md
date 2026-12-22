# AutoCost Plugin

**Running-cost calculator for your website.** It compares two cars – petrol, diesel, hybrid, plug-in hybrid,
LPG, CNG, E85 or electric – with official consumption data for about 57,000 vehicle variants, and shows the cost
per month, per year and over the whole period, the savings and the break-even point.

Made by [Ivaylo Petrov – ipetrov.eu](https://ipetrov.eu/) · Code under the [MIT licence](LICENSE) · Data from official open sources (see below)

🇧🇬 [Български – по-долу](#български)

---

## Download

**➜ [Releases](https://github.com/ipetrov84/autocost-plugin/releases)** – download `autocost-plugin-<version>.zip`.
It contains everything, including the vehicle database (`autocost/data/autocost_web.sqlite`, ~46 MB), which is kept
only in the releases and not in this repository. The SHA-256 checksums of the archives and of the database are in
[version.json](version.json) – compare them before uploading.

`autocost-plugin-<version>-testsite.zip` is a small two-page test website with a settings page that writes the
embed code for you (theme, language, 19 colour ports, fuel and charging prices).

## Requirements

PHP with the `pdo_sqlite` extension (available on almost every web host). It runs on PHP 8.0, but use a version that
still receives security fixes – PHP 8.3 or newer. Nothing else – no database server, no build step, no cookies, no tracking.

## Install

1. Upload the `autocost` folder to your website, e.g. `public_html/autocost/`.
2. Put this where the calculator should appear:

   ```html
   <div id="autocost" data-lang="en" data-theme="dark"></div>
   <script src="/autocost/widget.js" defer></script>
   ```

3. Open that page. The `/autocost/` folder itself deliberately answers "Not found" – the calculator runs only inside
   your pages.

## Settings

All settings are optional attributes of `<div id="autocost">`; site-wide defaults are in `autocost/config.php`.
The full list is in [readme.txt](readme.txt).

| Attribute | |
|---|---|
| `data-lang` | `bg` or `en` |
| `data-theme` | `dark` or `light` |
| `data-petrol-price`, `data-diesel-price`, `data-lpg-price`, `data-e85-price` | fuel prices, €/l |
| `data-cng-price` | CNG price, €/kg |
| `data-day-tariff`, `data-night-tariff` | home electricity, €/kWh |
| `data-public-price` | public / fast charging, €/kWh |
| `data-bg`, `data-panel`, `data-primary`, … | 19 colour ports – see [docs/ports-1-en.png](docs/ports-1-en.png) and [docs/ports-2-en.png](docs/ports-2-en.png) |

The fuel price follows the fuel of the selected car. Visitors can change every value; their own values are
remembered in their browser.

## Updating

Open `https://your-site/autocost/ver.php` – it shows your installed plug-in and database version and the newest
ones published here, with the SHA-256 checksums of the release. If only the database is new, replace just
`autocost/data/autocost_web.sqlite`; otherwise upload the whole folder **except `config.php`**, so your settings are
kept (the version number lives in `version.php`, which is replaced with every update).

## Data sources

Consumption, power, battery and years come only from official registers and open datasets – nothing is made up;
where there is no official value, the field is left empty:

RDW Open Data (Netherlands, CC0) · European Environment Agency CO2 monitoring (CC BY 4.0) · U.S. EPA / DOE
fueleconomy.gov (public domain) · Natural Resources Canada (Open Government Licence – Canada) · ADEME Car Labelling
(Licence Ouverte 2.0) · UK Vehicle Certification Agency (Open Government Licence v3.0) · Open EV Data.

The MIT licence covers the code only; the data keeps the licences of its sources. Several of them require
attribution, so keep the "Sources & licences" link (`autocost/sources.php`) reachable from the calculator.

## Security

- `api.php` is a public, read-only catalogue – no secrets and no visitor data. It answers pages of the same website;
  requests from other websites and opening it directly in the browser are refused. Another domain of yours can be
  allowed in `AUTOCOST_ALLOW_ORIGINS` (`config.php`).
- Non-browser clients cannot be stopped completely, so every visitor has a request limit:
  `AUTOCOST_RATE_LIMIT = [120, 25, 3000]` (per visitor per minute / per visitor per 5 seconds / all visitors per minute);
  above it the API answers `429`.
- The database is opened read-only and protected from download by `.htaccess` (Apache / LiteSpeed) and `web.config`
  (IIS). Safest: keep it outside the public folder and set `AUTOCOST_DB`. On **nginx** add
  `location ~ /autocost/(data/|common\.php|config\.php|guard\.php|version\.php|\.) { deny all; }` and check that
  `https://your-site/autocost/data/autocost_web.sqlite` returns 403 or 404.
- `ver.php` reads only `version.json` of this repository, checks every field and builds the download link itself;
  it never installs anything.
- Found a security problem? Please open an issue without exploit details, or write via [ipetrov.eu](https://ipetrov.eu/).

---

## Български

**Калкулатор за разходите на автомобил за вашия сайт.** Сравнява две коли – бензин, дизел, хибрид, plug-in хибрид,
LPG, CNG, E85 или електромобил – с официални данни за разхода на около 57 000 модификации. Показва разходите на
месец, на година и за целия период, икономията и момента на изплащане.

**Изтегляне:** [изданията](https://github.com/ipetrov84/autocost-plugin/releases) – `autocost-plugin-<версия>.zip`
съдържа всичко, включително базата с автомобилите (~46 MB). Базата се държи само в изданията, не в това хранилище.
Контролните суми SHA-256 са във [version.json](version.json).

**Изисквания:** PHP с `pdo_sqlite`. Работи от PHP 8.0, но ползвайте поддържана версия – 8.3 или по-нова.

**Инсталация:** качете папката `autocost` в сайта (напр. `public_html/autocost/`) и поставете в страницата:

```html
<div id="autocost" data-lang="bg" data-theme="dark"></div>
<script src="/autocost/widget.js" defer></script>
```

**Настройки:** атрибути на `<div id="autocost">` (език, тема, 19 цветови порта, цени на горивата и тока) или
`autocost/config.php`. Пълният списък е в [readme.txt](readme.txt), а картинките на портовете – в
[docs/ports-1-bg.png](docs/ports-1-bg.png) и [docs/ports-2-bg.png](docs/ports-2-bg.png).

**Обновяване:** `https://вашият-сайт/autocost/ver.php` показва инсталираната и най-новата версия. Ако е нова само
базата, сменете само `autocost/data/autocost_web.sqlite`; иначе качете цялата папка **без `config.php`**.

**Данни:** само от официални регистри и отворени бази (RDW, EEA, EPA, NRCan, ADEME, VCA, Open EV Data). Нищо не е
измислено: където няма официална стойност, полето остава празно. Лицензът MIT важи само за кода; данните запазват
лицензите на източниците си – оставете връзката „Източници и лицензи“ (`autocost/sources.php`) достъпна.

Автор: [Ивайло Петров – ipetrov.eu](https://ipetrov.eu/)
