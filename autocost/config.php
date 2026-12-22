<?php
// AutoCost Plugin 1.0.1 – configuration (optional; the defaults work as they are).
// Catalogue database. Keep it in data/ (protected by data/.htaccess on Apache/LiteSpeed and data/web.config on IIS)
// or move it outside the public folder and set the path here or in the AUTOCOST_DB environment variable.
define('AUTOCOST_DB', getenv('AUTOCOST_DB') ?: __DIR__ . '/data/autocost_web.sqlite');

// Preview page autocost/index.php. Off: opening /autocost/ in the browser shows "Not found", so the calculator
// can be used only inside your own pages. Switch it on (true) only while testing.
const AUTOCOST_PREVIEW = false;

// The catalogue API answers only pages of the same website. If the widget must run on another of your domains,
// list it here with its scheme, e.g. ['https://www.example.com']. Requests from any other website are refused.
const AUTOCOST_ALLOW_ORIGINS = [];

// Requests to the catalogue: [per visitor per minute, per visitor per 5 seconds, all visitors together per minute].
// A normal visit needs far less; above the limit the
// API answers 429 for a moment. [0, 0, 0] switches the limit off (e.g. when your server or CDN already limits requests).
const AUTOCOST_RATE_LIMIT = [120, 25, 3000];

// Default values of the calculator for every visitor. Each one can also be set per page with a data-* attribute
// (see readme.txt); a visitor's own changes are remembered in their browser.
const AUTOCOST_DEFAULTS = [
    'km'           => 15000,   // annual distance, km
    'years'        => 5,       // comparison period, years
    'petrol_price' => 1.30,    // € per litre, petrol (also petrol hybrids and plug-in hybrids)
    'diesel_price' => 1.30,    // € per litre, diesel
    'lpg_price'    => 0.65,    // € per litre, LPG
    'cng_price'    => 1.15,    // € per kg, CNG
    'e85_price'    => 1.10,    // € per litre, E85
    'day_tariff'   => 0.15,    // € per kWh at home, day
    'night_tariff' => 0.09,    // € per kWh at home, night
    'public_price' => 0.45,    // € per kWh, public / fast charging
    'home_share'   => 90,      // % of charging done at home
    'night_share'  => 50,      // % of home charging at the night tariff
    'loss'         => 10,      // % charging losses (used only when the official figure excludes them)
    'service_ice'  => 300,     // € per year, combustion car
    'service_ev'   => 100,     // € per year, electric car
    'phev_share'   => 60,      // % of plug-in hybrid driving on electricity
    'city_share'   => 40,      // % city driving in "city / extra-urban" mode
    'depreciation' => 15,      // % per year loss of the car's value (approximate; used with "Depreciation" mode)
];
