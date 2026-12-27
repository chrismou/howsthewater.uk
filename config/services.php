<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'user_agent' => env('HTTP_USER_AGENT', 'howsthewater.uk ('.env('CONTACT_EMAIL', 'howsthewater@mou.me').')'),

    // Google Analytics only loads in production, and only once a visitor accepts analytics cookies.
    'google_analytics' => [
        'measurement_id' => env('GOOGLE_ANALYTICS_ID', 'G-Q41SRJTMLE'),
    ],

    // Storm overflow feeds, one per water company. Stream publishes an ArcGIS feature service for each English company,
    // all with the same fields; Scottish Water publishes its own API. The driver picks the reader, and regions list the
    // keys they need in `overflow_feeds`; only those feeds are polled.

    // Water companies whose overflow data is not read yet, by region slug ('wales' => ['name' => ..., 'url' => ...]).
    // Places there name the company and link its own live map, so "not available" still points somewhere. Every region
    // reads its feed at present, so it is empty.
    'unread_overflow_maps' => [],

    // Each year's event duration monitoring annual returns for England and Wales, as the Rivers Trust republishes them
    // (OGL). 2020 carries no ids or coordinates, so it is left out.
    'overflow_annual_returns' => [
        2025 => 'https://services3.arcgis.com/Bb8lfThdhugyc4G3/arcgis/rest/services/Event_Duration_Monitoring_Storm_Overflows_2025/FeatureServer/0',
        2024 => 'https://services3.arcgis.com/Bb8lfThdhugyc4G3/arcgis/rest/services/Storm_Overflow_EDM_Annual_Returns_2024/FeatureServer/0',
        2023 => 'https://services3.arcgis.com/Bb8lfThdhugyc4G3/arcgis/rest/services/edm_2023_tidy_final/FeatureServer/0',
        2022 => 'https://services3.arcgis.com/Bb8lfThdhugyc4G3/arcgis/rest/services/Event_Duration_Monitoring_Storm_Overflows_2022_England_and_Wales/FeatureServer/0',
        2021 => 'https://services3.arcgis.com/Bb8lfThdhugyc4G3/arcgis/rest/services/Storm_Overflow_EDM_Annual_Returns_2021/FeatureServer/11',
    ],

    // Every spill's start and stop as the companies published them after the fact, to fill the time before we started
    // reading each overflow's live feed: the Environment Agency's start/stop files (OGL) and the companies' logs on
    // Stream (CC BY 4.0). Spills before 'from' are left out (the glossary and /about name it, so change them too).
    // Only Stream services on 'stream_hosts' are read, as the catalogue decides which URLs are fetched. Companies in
    // 'unpublished' publish no past spills, which the pages say; other companies without a log say nothing about it.
    'overflow_spill_logs' => [
        'from' => '2024-01-01',
        'stream_hosts' => ['arcgis.com'],
        'unpublished' => ['Scottish Water', 'Dŵr Cymru Welsh Water'],
        'environment_agency' => [
            'dataset_url' => 'https://environment.data.gov.uk/dataset/e9677ac1-fd32-4ceb-88a0-2735be5f27c7',
            'download_url' => 'https://environment.data.gov.uk/api/file/download?fileDataSetId=c95ecc47-fa70-4a24-b8cc-098232987526',
        ],
        'stream_catalogue_url' => 'https://www.streamwaterdata.co.uk/api/search/v1/collections/all/items',
    ],

    'overflow_feeds' => [
        'yorkshire_water' => [
            'name' => 'Yorkshire Water',
            'driver' => 'stream',
            'url' => env('STREAM_YORKSHIRE_WATER_URL', 'https://services-eu1.arcgis.com/1WqkK5cDKUbF0CkH/arcgis/rest/services/Yorkshire_Water_Storm_Overflow_Activity/FeatureServer/0'),
        ],
        'northumbrian_water' => [
            'name' => 'Northumbrian Water',
            'driver' => 'stream',
            'url' => env('STREAM_NORTHUMBRIAN_WATER_URL', 'https://services-eu1.arcgis.com/MSNNjkZ51iVh8yBj/arcgis/rest/services/Northumbrian_Water_Storm_Overflow_Activity_2_view/FeatureServer/0'),
            // LastUpdated only moves when a monitor's status changes, so each read confirms the feed (SyncOverflowMonitors).
            'updated_on_change' => true,
        ],
        'united_utilities' => [
            'name' => 'United Utilities',
            'driver' => 'stream',
            'url' => env('STREAM_UNITED_UTILITIES_URL', 'https://services5.arcgis.com/5eoLvR0f8HKb7HWP/arcgis/rest/services/United_Utilities_Storm_Overflow_Activity/FeatureServer/0'),
        ],
        'severn_trent' => [
            'name' => 'Severn Trent Water',
            'driver' => 'stream',
            'url' => env('STREAM_SEVERN_TRENT_URL', 'https://services1.arcgis.com/NO7lTIlnxRMMG9Gw/arcgis/rest/services/Severn_Trent_Water_Storm_Overflow_Activity/FeatureServer/0'),
        ],
        'thames_water' => [
            'name' => 'Thames Water',
            'driver' => 'stream',
            'url' => env('STREAM_THAMES_WATER_URL', 'https://services2.arcgis.com/g6o32ZDQ33GpCIu3/arcgis/rest/services/Thames_Water_Storm_Overflow_Activity_(Production)_view/FeatureServer/0'),
        ],
        'anglian_water' => [
            'name' => 'Anglian Water',
            'driver' => 'stream',
            'url' => env('STREAM_ANGLIAN_WATER_URL', 'https://services3.arcgis.com/VCOY1atHWVcDlvlJ/arcgis/rest/services/stream_service_outfall_locations_view/FeatureServer/0'),
        ],
        'wessex_water' => [
            'name' => 'Wessex Water',
            'driver' => 'stream',
            'url' => env('STREAM_WESSEX_WATER_URL', 'https://services.arcgis.com/3SZ6e0uCvPROr4mS/arcgis/rest/services/Wessex_Water_Storm_Overflow_Activity/FeatureServer/0'),
        ],
        'southern_water' => [
            'name' => 'Southern Water',
            'driver' => 'stream',
            'url' => env('STREAM_SOUTHERN_WATER_URL', 'https://services-eu1.arcgis.com/6qJmARkS2dt2IjVA/arcgis/rest/services/SouthernWater_StormOverflowActivity_PROD_view/FeatureServer/0'),
            // Like Northumbrian Water, LastUpdated only moves when a monitor's status changes.
            'updated_on_change' => true,
        ],
        'south_west_water' => [
            'name' => 'South West Water',
            'driver' => 'stream',
            'url' => env('STREAM_SOUTH_WEST_WATER_URL', 'https://services-eu1.arcgis.com/OMdMOtfhATJPcHe3/arcgis/rest/services/NEH_outlets_PROD/FeatureServer/0'),
        ],
        'welsh_water' => [
            'name' => 'Dŵr Cymru Welsh Water',
            'driver' => 'welsh_water',
            'url' => env('WELSH_WATER_OVERFLOWS_URL', 'https://services3.arcgis.com/KLNF7YxtENPLYVey/arcgis/rest/services/Spill_Prod__External/FeatureServer/0'),
            // EditDate only moves when an overflow's record changes.
            'updated_on_change' => true,
        ],
        'scottish_water' => [
            'name' => 'Scottish Water',
            'driver' => 'scottish_water',
            'url' => env('SCOTTISH_WATER_OVERFLOWS_URL', 'https://api.scottishwater.co.uk/overflow-event-monitoring/v1/near-real-time'),
        ],
    ],

    'environment_agency' => [
        'flood_monitoring_url' => env('EA_FLOOD_MONITORING_URL', 'https://environment.data.gov.uk/flood-monitoring'),
        'bathing_water_url' => env('EA_BATHING_WATER_URL', 'https://environment.data.gov.uk'),
    ],

    // SEPA's time series API (Scottish river levels and rainfall; anonymous use is capped at 5,000 credits a day) and
    // its open map service for Scottish bathing waters. Samples are read from each site's results page only while
    // switched on, one site at a time at an even pace that reads every site once per interval_days.
    'sepa' => [
        'timeseries_url' => env('SEPA_TIMESERIES_URL', 'https://timeseries.sepa.org.uk/KiWIS/KiWIS'),
        'bathing_waters_url' => env('SEPA_BATHING_WATERS_URL', 'https://map.sepa.org.uk/server/rest/services/Open/Environmental_Monitoring/MapServer'),
        'bathing_samples' => [
            'enabled' => (bool) env('SEPA_BATHING_SAMPLES', false),
            'interval_days' => (float) env('SEPA_BATHING_SAMPLES_INTERVAL_DAYS', 7),
        ],
        // Scottish flood alerts and warnings, read from the public ArcGIS Online layers behind SEPA's Floodline map
        // (no key; SEPA states no licence for them, and its documented Floodline API needs a key from ffw@sepa.org.uk).
        // The layers carry each area's live status joined onto its outline. Off until switched on.
        'flood_warnings' => [
            'enabled' => (bool) env('SEPA_FLOOD_WARNINGS', false),
            'alert_areas_url' => env('SEPA_FLOOD_ALERT_AREAS_URL', 'https://services-eu1.arcgis.com/jj6fR2HO7enbrICO/arcgis/rest/services/Join_Features_to_Flood_Alert_Areas_2_view/FeatureServer/0'),
            'warning_areas_url' => env('SEPA_FLOOD_WARNING_AREAS_URL', 'https://services-eu1.arcgis.com/jj6fR2HO7enbrICO/arcgis/rest/services/Flood_Warning_Areas_(public)_view/FeatureServer/0'),
        ],
    ],

    // Natural Resources Wales's API (Welsh river levels, rainfall and flood warnings): each product has its own free
    // subscription key, capped at 10 calls a minute and 2,880 a day. NRW asks that its data is not kept over a year.
    // Flood warning and alert area outlines come from DataMapWales, which needs no key.
    'nrw' => [
        'api_url' => env('NRW_API_URL', 'https://api.naturalresources.wales'),
        'levels_key' => env('NRW_LEVELS_API_KEY'),
        'flood_warnings_key' => env('NRW_FLOOD_WARNINGS_API_KEY'),
        'flood_risk_key' => env('NRW_FLOOD_RISK_API_KEY'),
        'flood_areas_url' => env('NRW_FLOOD_AREAS_URL', 'https://datamap.gov.wales/geoserver/ows'),
    ],

    // Open-Meteo's forecast API: free and keyless for non-commercial use (a paid plan is needed once the site makes
    // money through subscriptions or ads), CC BY 4.0. It draws on the Met Office's UK model for Britain.
    'open_meteo' => [
        'url' => env('OPEN_METEO_URL', 'https://api.open-meteo.com/v1/forecast'),
    ],

    'ordnance_survey' => [
        'open_rivers_path' => env('OS_OPEN_RIVERS_PATH', storage_path('app/private/oprvrs_gb.gpkg')),
    ],

    'overpass' => [
        'url' => env('OVERPASS_URL', 'https://overpass-api.de/api/interpreter'),
    ],

    // Cloudflare Turnstile, the robot check on the contact form. Without both keys the check is skipped.
    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
        // Where a token may have been solved, comma-separated; the host of APP_URL when blank.
        'hostnames' => env('TURNSTILE_HOSTNAMES'),
    ],

    // UptimeBovine, told of each scheduled task's runs (`reportToUptimeBovine()` in routes/console.php). The key is set
    // in production only; nothing is reported while it is blank.
    'uptimebovine' => [
        'url' => env('UPTIMEBOVINE_URL', 'https://uptimebovine.com/api/v1/app'),
        'key' => env('UPTIMEBOVINE_KEY'),
    ],

];
