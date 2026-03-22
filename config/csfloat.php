<?php

define('CSFLOAT_API_KEY', env('CSFLOAT_API_KEY'));
define('CSFLOAT_API_BASE', 'https://csfloat.com/api/v1');

// Seuils de deal (en pourcentage sous le prix moyen)
define('DEAL_THRESHOLD_GOOD', 10);    // -10% = bon deal
define('DEAL_THRESHOLD_GREAT', 20);   // -20% = très bon deal
define('DEAL_THRESHOLD_INSANE', 30);  // -30% = deal incroyable

// Scan interval (en secondes)
define('SCAN_INTERVAL', 60);
