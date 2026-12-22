AutoCost Plugin 1.0.1 (2026-12-22)
=================================================================
Running-cost calculator for websites: compares two cars (petrol, diesel, hybrid, plug-in hybrid,
LPG, CNG or electric) with official consumption data for ~57,000 vehicle variants.
Author: Ivaylo Petrov – https://ipetrov.eu/  ·  Licence: MIT (code); data: see LICENSE.

-----------------------------------------------------------------
БЪЛГАРСКИ
-----------------------------------------------------------------
ИЗИСКВАНИЯ
  PHP с разширението pdo_sqlite (има го на почти всеки хостинг). Работи от PHP 8.0, но ползвайте версия, която
  още получава поправки за сигурност – PHP 8.3 или по-нова. Нищо друго.

ИНСТАЛАЦИЯ
  1. Качете папката "autocost" в сайта си, например в корена:  public_html/autocost/
  2. В страницата, където искате калкулатора (между менюто и долната част), поставете:

       <div id="autocost" data-lang="bg" data-theme="dark"></div>
       <script src="/autocost/widget.js" defer></script>

     Ако папката е другаде, сменете пътя в src (напр. /plugins/autocost/widget.js).
  3. Проверка: отворете страницата, в която сте сложили калкулатора. Самата папка /autocost/ нарочно
     показва "Not found" – калкулаторът работи само вътре във вашите страници. За тест може временно да
     включите прегледа с AUTOCOST_PREVIEW = true в autocost/config.php.

НАСТРОЙКИ (атрибути на <div id="autocost">, всички са по желание)
  data-lang       bg | en                       език на калкулатора
  data-theme      dark | light                  тъмна или светла тема
  ЦВЕТОВЕ – 19 порта (картинки: docs/ports-1-bg.png и docs/ports-2-bg.png)
  Всеки порт се задава с атрибут data-… на <div id="autocost"> ИЛИ с CSS променлива --ac-…
  в CSS на вашия сайт, напр.  #autocost{--ac-bg:#ffffff;--ac-primary:#c8102e}
  Незададените портове взимат цвета от темата (data-theme).
     1 data-bg             Фон на калкулатора
     2 data-panel          Фон на панелите
     3 data-panel-border   Рамка на панелите
     4 data-line           Линии в таблиците
     5 data-grid           Мрежа на графиката
     6 data-track          Празна част на лентите
     7 data-text           Основен текст
     8 data-muted          Етикети и пояснения
     9 data-heading        Заглавия
    10 data-primary        Акцент: връзки, плъзгач, разгъване
    11 data-input-bg       Фон на полетата
    12 data-input-text     Текст в полетата
    13 data-input-border   Рамка на полетата
    14 data-button-bg      Фон на бутоните
    15 data-button-text    Текст на бутоните
    16 data-button-border  Рамка на бутоните
    17 data-car-a          Първа кола (лява колона): ленти, линия в графиката, точки
    18 data-car-b          Втора кола (дясна колона); data-accent също работи
    19 data-result         Големите суми (икономия)
  ДРУГИ НАСТРОЙКИ
  data-font       inherit | име на шрифт        шрифт (inherit = шрифтът на вашия сайт)
  data-radius     число (px)                    заобляне на ъглите, напр. 8
  data-width      число (px) | 100%             максимална ширина (по подразбиране 1440)
  data-title      0                             скрива заглавието и въведението
  data-controls   1                             показва бутоните за език и тема в калкулатора
  data-market     EU | NA | ALL                 пазар по подразбиране в каталога
  Цени (числа, €):
  data-petrol-price   бензин, €/л (и за бензинови хибриди и PHEV)
  data-diesel-price   дизел, €/л (и за дизелови хибриди)
  data-lpg-price      LPG / автогаз, €/л
  data-cng-price      CNG / метан, €/kg
  data-e85-price      E85, €/л
  data-day-tariff     ток у дома, дневна тарифа, €/kWh
  data-night-tariff   ток у дома, нощна тарифа, €/kWh
  data-public-price   обществена / бърза зарядна станция, €/kWh
  Цената на горивото в калкулатора следва горивото на избраната кола (дизел → цена на дизел и т.н.).
  data-km, data-years, data-home-share, data-night-share, data-loss, data-service-ice, data-service-ev,
  data-phev-share, data-city-share, data-depreciation   други стойности по подразбиране (числа)
  Стойностите по подразбиране за целия сайт може да смените и в autocost/config.php.
  Посетителят може да променя всичко; браузърът му помни неговите стойности. Когато смените цена
  (тук или в config.php), новата цена стига и до посетителите, които вече са идвали.

  Пример:
    <div id="autocost" data-lang="bg" data-theme="light" data-primary="#c8102e"
         data-button-bg="#c8102e" data-button-text="#ffffff" data-car-a="#1d4ed8" data-car-b="#c8102e"
         data-font="inherit" data-radius="8" data-title="0" data-petrol-price="1.45"></div>

ОБНОВЯВАНЕ
  Коя версия имате и има ли по-нова: отворете https://вашият-сайт/autocost/ver.php
  Изтеглете изданието от GitHub и сравнете SHA-256 сумата на архива с показаната в ver.php.
  - Нова е само базата: сменете само autocost/data/autocost_web.sqlite.
  - Нов е и кодът: качете всички файлове от папката autocost БЕЗ config.php (там са вашите настройки).
    Номерът на версията е във version.php, който се сменя с всяко обновяване.

СИГУРНОСТ
  Базата е само за четене и е защитена от директно изтегляне (data/.htaccess за Apache/LiteSpeed,
  data/web.config за IIS). Най-сигурно: преместете базата извън публичната папка и задайте пътя ѝ
  в AUTOCOST_DB (config.php или променлива на средата).
  На nginx .htaccess не работи – добавете:
      location ~ /autocost/(data/|common\.php|config\.php|guard\.php|version\.php|\.) { deny all; }
  Plug-in версията няма администрация, пароли, бисквитки и не събира статистика.
  API-то (api.php) е публичен каталог само за четене. Отговаря на страници от същия сайт: заявки от други
  сайтове и директно отваряне в браузъра се отказват. Друг ваш домейн се разрешава в AUTOCOST_ALLOW_ORIGINS.
  Програми (не браузъри) не могат да бъдат спрени напълно – затова има лимит на заявките на посетител:
  AUTOCOST_RATE_LIMIT = [120, 25, 3000] (на посетител на минута / на посетител за 5 секунди / общо на минута)
  в config.php; над него API-то отговаря 429. [0, 0, 0] = без лимит.
  Лимитът и проверката за версии пазят малки служебни файлове в autocost/data/runtime/ (ако PHP може да пише
  там), иначе в отделна папка на тази инсталация във временната папка на сървъра.
  Проверка: https://вашият-сайт/autocost/data/autocost_web.sqlite трябва да дава 403 или 404.

МОЛБА
  Безплатно е. Ако ви е полезно, оставете логото "AutoCost – Power by ipetrov.eu" с линка към ipetrov.eu.
  Връзката "Sources / Licenses" трябва да остане – някои източници на данни изискват посочване.

-----------------------------------------------------------------
ENGLISH
-----------------------------------------------------------------
REQUIREMENTS
  PHP with the pdo_sqlite extension (available on almost every host). It runs on PHP 8.0, but use a version that
  still gets security fixes – PHP 8.3 or newer. Nothing else.

INSTALLATION
  1. Upload the "autocost" folder to your website, e.g. to the root:  public_html/autocost/
  2. In the page where you want the calculator (between your menu and your footer), add:

       <div id="autocost" data-lang="en" data-theme="dark"></div>
       <script src="/autocost/widget.js" defer></script>

     If the folder is elsewhere, change the path in src (e.g. /plugins/autocost/widget.js).
  3. Check: open the page where you placed the calculator. The /autocost/ folder itself deliberately shows
     "Not found" – the calculator works only inside your pages. For testing you can switch the preview on
     for a while with AUTOCOST_PREVIEW = true in autocost/config.php.

OPTIONS (attributes of <div id="autocost">, all optional)
  data-lang       bg | en                       language
  data-theme      dark | light                  dark or light theme
  COLOURS – 19 ports (pictures: docs/ports-1-en.png and docs/ports-2-en.png)
  Set each port with a data-… attribute on <div id="autocost"> OR with the --ac-… CSS variable
  in your site's CSS, e.g.  #autocost{--ac-bg:#ffffff;--ac-primary:#c8102e}
  Ports you do not set take the theme colour (data-theme).
     1 data-bg             Calculator background
     2 data-panel          Panel background
     3 data-panel-border   Panel border
     4 data-line           Table lines
     5 data-grid           Chart grid
     6 data-track          Bar track
     7 data-text           Main text
     8 data-muted          Labels and notes
     9 data-heading        Headings
    10 data-primary        Accent: links, slider, expanders
    11 data-input-bg       Field background
    12 data-input-text     Field text
    13 data-input-border   Field border
    14 data-button-bg      Button background
    15 data-button-text    Button text
    16 data-button-border  Button border
    17 data-car-a          First car (left column): bars, chart line, dots
    18 data-car-b          Second car (right column); data-accent also works
    19 data-result         Large totals (savings)
  OTHER OPTIONS
  data-font       inherit | font name           font (inherit = your site's font)
  data-radius     number (px)                   corner radius, e.g. 8
  data-width      number (px) | 100%            maximum width (default 1440)
  data-title      0                             hides the title and introduction
  data-controls   1                             shows the language and theme buttons inside the calculator
  data-market     EU | NA | ALL                 default market of the catalogue
  Prices (numbers, €):
  data-petrol-price   petrol, €/l (also petrol hybrids and plug-in hybrids)
  data-diesel-price   diesel, €/l (also diesel hybrids)
  data-lpg-price      LPG, €/l
  data-cng-price      CNG, €/kg
  data-e85-price      E85, €/l
  data-day-tariff     home electricity, day tariff, €/kWh
  data-night-tariff   home electricity, night tariff, €/kWh
  data-public-price   public / fast charging, €/kWh
  The fuel price in the calculator follows the fuel of the selected car (diesel → diesel price, etc.).
  data-km, data-years, data-home-share, data-night-share, data-loss, data-service-ice, data-service-ev,
  data-phev-share, data-city-share, data-depreciation   other default values (numbers)
  Site-wide defaults can also be changed in autocost/config.php.
  Visitors can change everything; their own values are remembered in their browser. When you change a
  price (here or in config.php), the new price also reaches visitors who have been here before.

UPDATING
  Which version you have and whether a newer one exists: open https://your-site/autocost/ver.php
  Download the release from GitHub and compare the archive's SHA-256 checksum with the one ver.php shows.
  - Only the database is new: replace just autocost/data/autocost_web.sqlite.
  - The code is new too: upload all files of the autocost folder EXCEPT config.php (it holds your settings).
    The version number is in version.php, which is replaced with every update.

SECURITY
  The database is read-only and protected from direct download (data/.htaccess for Apache/LiteSpeed,
  data/web.config for IIS). Safest: move the database outside the public folder and set its path in
  AUTOCOST_DB (config.php or an environment variable).
  On nginx .htaccess does not work – add:
      location ~ /autocost/(data/|common\.php|config\.php|guard\.php|version\.php|\.) { deny all; }
  The plug-in has no admin area, no passwords, no cookies and collects no statistics.
  The API (api.php) is a public read-only catalogue. It answers pages of the same website: requests from other
  websites and opening it directly in the browser are refused. Another domain of yours can be allowed in
  AUTOCOST_ALLOW_ORIGINS. Programs (not browsers) cannot be stopped completely – so there is a per-visitor limit:
  AUTOCOST_RATE_LIMIT = [120, 25, 3000] (per visitor per minute / per visitor per 5 seconds / all visitors per minute)
  in config.php; above it the API answers 429. [0, 0, 0] = no limit.
  The limit and the version check keep small runtime files in autocost/data/runtime/ (when PHP may write there),
  otherwise in a folder of this installation in the server's temp folder.
  Check: https://your-site/autocost/data/autocost_web.sqlite must give 403 or 404.

A REQUEST
  It is free. If it is useful to you, please keep the "AutoCost – Power by ipetrov.eu" logo linking to ipetrov.eu.
  Keep the "Sources / Licenses" link – some data sources require attribution.
