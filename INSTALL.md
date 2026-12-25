# BurauenBiblio OPAC — Installation Guide

This document provides instructions for installing and configuring BurauenBiblio OPAC.

BurauenBiblio OPAC is designed as a read-only public catalog application (Scope limited) that connects to an existing BurauenBiblio database.

It is strongly recommended to deploy the OPAC separately from the main BurauenBiblio application as the OPAC is exposed on the public facing side of the internet.

## 1. Requirements

Before installation, ensure that the following components are available:

| Component | Requirement |
|---|---|
| PHP | PHP 8.3 or later |
| Database | MySQL / MariaDB |
| PHP extensions | PDO, PDO MySQL, mbstring |
| Web server | Apache or Nginx |
| Database access | Dedicated read-only database account |

Additional PHP extensions may be required depending on the functionality included in the release.

## 2. Download the Repository

Clone the repository:

```bash
git clone https://github.com/dtr-kalfer/burauenbiblio-opac.git
```

Navigate into the project directory:

```bash
cd burauenbiblio-opac
```

Alternatively, download the repository ZIP archive from GitHub and extract it into your web application directory.

## 3. Database Preparation

BurauenBiblio OPAC uses the existing BurauenBiblio database.

It does not require a separate database containing duplicated bibliographic records.

However, for security reasons, do not use the database credentials of the main BurauenBiblio application.

Create a dedicated database account for the OPAC.

### Create a Read-Only Database User

Example for MySQL/MariaDB:

```sql
CREATE USER 'opac_readonly'@'localhost' IDENTIFIED BY '#Your_very_strong_password_here';
```

*Reminder: Replace "#Your_very_strong_password_here" with your very own strong password.

Grant SELECT privileges only to the specific tables required by the OPAC (Do not grant tables containing PII).

## Deployment using the existing burauenbib database, match the given Non-PII tables.

1. **Create a read-only MySQL user with limited scope** (important for security):

```sql
GRANT SELECT ON `burauenbib`.`biblio` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`biblio_copy` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`biblio_copy_fields` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`biblio_copy_fields_dm` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`biblio_field` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`biblio_status_dm` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`biblio_status_hist` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`biblio_stock` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`biblio_subfield` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`calendar` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`calendar_dm` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`collection_circ` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`collection_dist` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`collection_dm` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`cutter` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`extract_ddc` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`images` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`lookup_hosts` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`lookup_settings` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`material_fields` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`material_type_dm` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`mbr_classify_dm` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`obib_book_activity` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`open_hours` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`report_displays` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`schema_migrations` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`settings` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`site` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`state_dm` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`tbl_courses` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`theme` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`todos` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`transaction_type_dm` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`transentries` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`transkeys` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`translinksectionlocale` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`translocales` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`transsections` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`usmarc_block_dm` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`usmarc_indicator_dm` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`usmarc_subfield_dm` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`usmarc_tag_dm` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`validation_dm` TO 'opac_readonly'@'localhost';
GRANT SELECT ON `burauenbib`.`view_fields` TO 'opac_readonly'@'localhost';
FLUSH PRIVILEGES;
```

Only grant access to the tables necessary for public catalog searching, bibliographic display, availability calculation, and thumbnail references.

Verify the resulting privileges:

```sql
SHOW GRANTS FOR 'opac_readonly'@'localhost';
```

## 4. Configure Environment Variables *IMPORTANT

BurauenBiblio OPAC uses environment variables for database credentials.

The following variables must be configured:

```ini
OPAC_DB_HOST=localhost
OPAC_DB_NAME=burauenbib
OPAC_DB_USER=opac_readonly
OPAC_DB_PASS=#Your_very_strong_password_here
```

Do not store production credentials in a publicly accessible configuration file.

### Windows / WAMP

On Windows, configure the environment variables through Windows Environment Variables or the Apache service configuration.

After changing environment variables, restart the Apache service so PHP can receive the updated values.

Verify that PHP can access the variables:

```php
<?php

var_dump(getenv('OPAC_DB_HOST'));
var_dump(getenv('OPAC_DB_NAME'));
var_dump(getenv('OPAC_DB_USER'));
```

Remove this temporary diagnostic script after testing.

Adjust the service name according to the installed PHP version.

## 5. Configure config.php

Locate the OPAC configuration file.

If the repository provides a configuration template, copy it to the required configuration location.

The configuration should define:

- Database connection settings.
- OPAC pagination.
- Library name and institution.
- Application identification.
- Thumbnail image location.
- Application author.
- Library logo.
- Circulation status constants.
- Timezone.

Example:

```php
define('OPAC_ITEMS_PER_PAGE', 25);
define('OPAC_LIBRARY_NAME', 'Sample Library OPAC');
define('OPAC_SCHOOL', 'Sample Community College');
define('OPAC_APP', 'BurauenBiblio v5.0.8');
define('OPAC_PHOTOS_URL', 'photos/');
define('OPAC_AUTHOR', 'Ferdinand Tumulak');
define('OPAC_LOGO', './images/burauenbiblio_logo.webp');
```

The database credentials should be retrieved from the environment rather than hardcoded into the application.

This prevents the application from silently attempting database connections with missing credentials.

## 6. Thumbnail Images

The OPAC may display book cover images stored by the main BurauenBiblio application.

Configure the image URL through:

```php
define('OPAC_PHOTOS_URL', 'photos/');
```

Ensure that the configured image path corresponds to the actual public image location.

For production deployment, consider the following:

- Allow public access only to intended thumbnail images.
- Do not expose the entire application upload directory.
- Prevent PHP execution within image directories.
- Validate image filenames and file types.
- Do not expose member photographs or other non-bibliographic uploads.
- Avoid directory listing.

If thumbnails are hosted outside the OPAC document root, configure an appropriate Nginx alias or equivalent web-server mapping.

## 7. Web Server Deployment

### Apache

For Apache deployments, ensure that sensitive configuration files are not accessible through HTTP.

Prefer storing database configuration outside the document root.

If this is not possible, protect the configuration file using appropriate Apache access restrictions.

Also ensure that the web server does not expose:

- Database backups.
- SQL dumps.
- Environment files.
- Git repository metadata.
- Internal application configuration.
- Development and debugging files.

For thumbnail directories, disable PHP execution and directory listing.

Verify:

- The configured `OPAC_PHOTOS_URL`.
- The actual image storage location.
- Web-server permissions.
- Image file existence.
- Nginx or Apache access restrictions.

## Catalog Visibility

Public catalog visibility is controlled through the biblio.opac_flg field.

Only bibliographic records with the following value are intended to appear in the public catalog:

```sql
b.opac_flg = 'Y'
```

This allows library administrators to control which bibliographic records are published through the OPAC independently of their presence in the underlying library database.

## License

BurauenBiblio OPAC is distributed under the GNU General Public License v2.0 (GPL-2.0).

See the LICENSE file for additional information.

---

**BurauenBiblio OPAC**  
Developed by Ferdinand Tumulak

A privacy-conscious, read-only public catalog for library discovery.