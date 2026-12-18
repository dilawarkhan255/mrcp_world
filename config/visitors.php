<?php

return [
    // Visitor statistics in the admin panel (Users and billing → Visitors). No IP address is stored.
    'enabled' => (bool) env('VISITOR_TRACKING', true),

    // MaxMind databases read on our own server to turn an IP address into a country; the first
    // readable one is used. Hostinger keeps these up to date in /usr/share/GeoIP. Locally there
    // is usually none, and visits are counted without a country ("Unknown").
    'geoip_databases' => array_values(array_filter([
        env('GEOIP_DATABASE'),
        '/usr/share/GeoIP/GeoIP2-City.mmdb',
        '/usr/share/GeoIP/GeoIP2-Country.mmdb',
    ])),
];
