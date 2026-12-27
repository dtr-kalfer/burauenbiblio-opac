# BurauenBiblio OPAC Lite Edition 📚🌴

**A lightweight, read-only Online Public Access Catalog (OPAC) for BurauenBiblio.**

BurauenBiblio OPAC Lite Edition is a standalone, public-facing catalog application derived from the [BurauenBiblio](https://github.com/dtr-kalfer/burauenbiblio) library management system, which is itself based on OpenBiblio.

![BurauenBiblio OPAC](./readme_assets/sample_burauenbiblio_opac.webp)

It provides library visitors with a simple way to discover bibliographic records and check the availability of library materials without exposing the administrative, circulation, and patron-related functionality of the underlying library management system.

The project is designed around three primary principles:

- **Privacy:** No exposure of patron profiles or personally identifiable information (PII).
- **Minimal data exposure:** Only selected bibliographic information is presented to the public.
- **Read-only access:** Database access is restricted to the operations required for public catalog functionality.

## Project Overview

BurauenBiblio OPAC Lite Edition operates independently from the main BurauenBiblio application while accessing its bibliographic database through a dedicated, read-only database account.

Unlike the full library management system, the OPAC intentionally limits the information and functionality available to public visitors.

### Public Catalog Information

Each catalog entry exposes only the following information:

| Information | Description |
|---|---|
| Title | Title of the library material |
| Author | Author or responsible creator |
| Call Number | Library classification and shelf reference |
| Available Copies | Aggregate number of currently available copies |
| Thumbnail | Book cover or bibliographic thumbnail image |

Example catalog entry:

```text
Financial accounting and reporting
by Ma. Elenita Balatbat Cabrera and Reynaldo Royo Ocampo

Call #: PROF 657 C11 2014

3 available
```

The OPAC displays selected bibliographic information rather than exposing complete MARC records.

### Catalog Visibility

Public catalog visibility is controlled through the `biblio.opac_flg` field.

Only bibliographic records with the following value are intended to appear in the public catalog:

```sql
b.opac_flg = 'Y'
```

This allows library administrators to control which bibliographic records are published through the OPAC independently of their presence in the underlying library database.

## Privacy and Security

Privacy is an important design consideration of this project.

BurauenBiblio OPAC Lite Edition is designed to provide public catalog access without exposing patron-related information or administrative functionality.

The following information and functionality are intentionally excluded:

- Member profiles and personally identifiable information (PII).
- Member identification numbers and contact details.
- Borrowing and returning histories.
- Patron account information.
- Administrative and staff interfaces.
- Cataloging and bibliographic record modification.
- Circulation and transaction management.
- Complete MARC record disclosure.

### Read-Only Database Access

The application is intended to connect using a dedicated MySQL/MariaDB database account with restricted `SELECT` privileges.

The database account should only have access to the tables and records required for public catalog functionality.

Database write privileges must never be granted to the OPAC account.

Where practical, database views or additional restrictions should be used to further limit access to unnecessary information.

**Important:** Read-only database access is an additional security boundary, not a substitute for application-level access controls, appropriate database permissions, and secure query design.

### Application-Level Security

The application incorporates security-oriented practices, including:

- PDO prepared statements for database queries.
- Server-side input validation.
- Restricted, read-only catalog operations.
- Limited public bibliographic data exposure.
- Environment-based database configuration.

These measures are intended to reduce unnecessary database exposure and help maintain a clear separation between public catalog functionality and administrative operations.

## Technology

BurauenBiblio OPAC is built around the existing BurauenBiblio database structure.

The deployment environment includes:

- PHP 8.3+
- MySQL / MariaDB
- PDO (PHP Data Objects)
- HTML5 and CSS
- JavaScript
- Apache or Nginx
- Environment-based database configuration

## Compatibility and Features

| Area | Description |
|---|---|
| PHP | PHP 8.3+ |
| Database | MySQL / MariaDB |
| Database access | Dedicated read-only account |
| Catalog visibility | `biblio.opac_flg = 'Y'` |
| Search | Title, author, or combined search |
| Pagination | Configurable, default 25 records per page |
| Query handling | PDO prepared statements |
| Patron information | Not exposed |
| Catalog modification | Not supported |

## Installation

For installation instructions, database configuration, and deployment considerations, see:

[INSTALL.md](INSTALL.md)

Please review the installation documentation before deploying the application, particularly the database permissions and environment configuration requirements.

## Configuration

The application uses environment variables for database credentials.

| Variable | Description |
|---|---|
| `OPAC_DB_HOST` | Database server hostname or IP address |
| `OPAC_DB_NAME` | BurauenBiblio database name |
| `OPAC_DB_USER` | Dedicated read-only database username |
| `OPAC_DB_PASS` | Read-only database password |

Do not commit production database credentials, `.env` files, or other sensitive configuration files to the repository.

Ensure that the environment configuration is properly protected and accessible only to the application.

## Project Relationship

BurauenBiblio OPAC is maintained as a separate project from the main BurauenBiblio repository.

Although both applications share the same underlying bibliographic database, they serve different purposes:

| Project | Primary Purpose |
|---|---|
| **BurauenBiblio** | Library management, cataloging, circulation, and administrative operations. |
| **BurauenBiblio OPAC** | Public bibliographic discovery and availability checking. |

This separation allows the public catalog to evolve independently while keeping administrative and patron-related functionality outside its scope.

The OPAC is not intended to replace the main BurauenBiblio library management system.

## Contributing and Supporting the Project

BurauenBiblio is an independent open-source modernization effort built upon the original OpenBiblio system.

Suggestions, bug reports, documentation improvements, and code contributions are welcome.

If you find the project useful, consider supporting its continued development by:

- Reporting reproducible bugs and technical issues.
- Suggesting improvements to public catalog functionality.
- Reviewing and improving documentation.
- Contributing code improvements and fixes.

For security-related concerns, please avoid disclosing potentially exploitable vulnerabilities through public issue discussions. Use the repository's designated private vulnerability reporting channel when available.

## Security

For reporting security vulnerabilities, please refer to [SECURITY.md](SECURITY.md).

We appreciate the individuals who take the time to review BurauenBiblio, responsibly disclose security vulnerabilities, and help make the project safer.

## License

BurauenBiblio OPAC is distributed under the **GNU General Public License v2.0 (GPL-2.0)**, consistent with the licensing of BurauenBiblio and its OpenBiblio-derived codebase.

See the [LICENSE](LICENSE) file for the complete license terms.

## Author

**Ferdinand Tumulak**  
Library IT Specialist / BurauenBiblio Author

GitHub: [dtr-kalfer](https://github.com/dtr-kalfer)

## Acknowledgments

BurauenBiblio OPAC builds upon the work and foundations of the OpenBiblio project and the subsequent development of BurauenBiblio.

Appreciation is extended to the open-source library technology community and everyone contributing to accessible, privacy-conscious library systems.

---

*BurauenBiblio OPAC — Making library resources discoverable while respecting patron privacy.*