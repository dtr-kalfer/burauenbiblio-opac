<?php
/**
 * config.php — Database configuration for read-only OPAC.
 *
 * IMPORTANT: Use a dedicated read-only MySQL user for internet-facing deployment.
 * This file should be outside the web root or protected by .htaccess.
 *
 * Copy this file to config.php and fill in your actual database credentials.
 * Now updated to use environment variables --F.Tumulak
 */

// Database credentials — EDIT THESE
define('OPAC_DB_HOST', getenv('BIB_HOST'));
define('OPAC_DB_NAME', getenv('BIB_DATABASE'));       // your burauenbiblio database name
define('OPAC_DB_USER', getenv('BIB_USERNAME'));    // read-only MySQL user
define('OPAC_DB_PASS', getenv('BIB_PWD'));         // read-only user password
define('OPAC_DB_CHARSET', 'utf8mb4');

// OPAC display settings
define('OPAC_ITEMS_PER_PAGE', 25);
define('OPAC_LIBRARY_NAME', 'BurauenBiblio OPAC');
define('OPAC_SCHOOL', 'John Wick University (JWU)');
define('OPAC_APP', 'BurauenBiblio v5.0.8');
define('OPAC_PHOTOS_URL', 'photos/');       // relative URL path to book cover images
define('OPAC_AUTHOR', 'Ferdinand Tumulak');
define('OPAC_LOGO', './images/burauenbiblio2.webp');

// Status codes matching burauenbiblio constants
define('OBIB_STATUS_IN', 'in');
define('OBIB_STATUS_OUT', 'out');
define('OBIB_STATUS_ON_HOLD', 'hld');
define('OBIB_STATUS_SHELVING_CART', 'crt');

// Timezone
date_default_timezone_set('UTC');

/**
 * Escape a string for safe HTML output.
 */
function h(string $str): string
{
    return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
