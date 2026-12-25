<?php
/**
 * new_opac/opac.php — Read-only OPAC search and display engine.
 *
 * Features:
 * - Search by title, author, or both
 * - Displays call number, author, title, thumbnail, available copies
 * - Pagination (25 results per page)
 * - No login, no member data, read-only
 * - All queries use PDO prepared statements
 */

declare(strict_types=1);

// Never leak PHP errors into JSON output
ini_set('display_errors', '0');
error_reporting(E_ALL);
ini_set('log_errors', '1');

require_once __DIR__ . '/db.php';

/**
 * Normalize search input.
 *
 * - Normalize repeated whitespace.
 * - Remove leading/trailing whitespace.
 *
 * Does not strip HTML tags: the query is a search value,
 * not HTML output. SQL parameters and output encoding
 * handle their respective security concerns.
 */
function sanitizeSearch(string $input): string
{
    $cleaned = preg_replace('/[\s\p{Z}]+/u', ' ', $input);

    if ($cleaned === null) {
        return '';
    }

    return trim($cleaned);
}

/**
 * Escape SQL LIKE wildcard characters.
 *
 * Using ! as the LIKE escape character means:
 * % becomes !%
 * _ becomes !_
 * ! becomes !!
 */
function escapeLike(string $input): string
{
    return str_replace(
        ['!', '%', '_'],
        ['!!', '!%', '!_'],
        $input
    );
}

/**
 * Get total count of matching biblios.
 */
function getResultCount(string $searchText, string $searchType): int
{
    $searchText = sanitizeSearch($searchText);

		if ($searchText === '') {
				throw new InvalidArgumentException('Empty search is not allowed.');
		}

		$likeWord = '%' . escapeLike($searchText) . '%';
    [$whereSql, $params] = buildSearchWhere($searchType, $likeWord);

    $sql = 'SELECT COUNT(DISTINCT b.bibid)
            FROM biblio b ' . $whereSql;

    return (int) OpacDB::fetchValue($sql, $params);
}

/**
 * Build search WHERE clause and params based on search type.
 * Returns [$joinAndWhere, $params].
 */
function buildSearchWhere(string $searchType, string $likeWord): array
{
    $params = ['search' => $likeWord];

    switch ($searchType) {
        case 'title':
            $where = "
                JOIN biblio_field bf_s
                    ON bf_s.bibid = b.bibid
                    AND bf_s.tag = '245'

                JOIN biblio_subfield bs_s
                    ON bs_s.fieldid = bf_s.fieldid

                WHERE b.opac_flg = 'Y'
                  AND bs_s.subfield_cd = 'a'
                  AND bs_s.subfield_data LIKE :search ESCAPE '!'
            ";
            break;

        case 'author':
            $where = "
                JOIN biblio_field bf_s
                    ON bf_s.bibid = b.bibid
                    AND bf_s.tag = '100'

                JOIN biblio_subfield bs_s
                    ON bs_s.fieldid = bf_s.fieldid

                WHERE b.opac_flg = 'Y'
                  AND bs_s.subfield_cd = 'a'
                  AND bs_s.subfield_data LIKE :search ESCAPE '!'
            ";
            break;

        case 'all':
            $where = "
                JOIN biblio_field bf_s
                    ON bf_s.bibid = b.bibid

                JOIN biblio_subfield bs_s
                    ON bs_s.fieldid = bf_s.fieldid

                WHERE b.opac_flg = 'Y'
                  AND bs_s.subfield_data LIKE :search ESCAPE '!'
                  AND (
                      (bf_s.tag = '245' AND bs_s.subfield_cd = 'a')
                      OR
                      (bf_s.tag = '100' AND bs_s.subfield_cd = 'a')
                  )
            ";
            break;

        default:
            throw new InvalidArgumentException('Invalid search type.');
    }

    return [$where, $params];
}
/**
 * Get a page of search results.
 */
function getSearchResults(string $searchText, string $searchType, int $offset, int $limit): array
{
    $searchText = sanitizeSearch($searchText);

		if ($searchText === '') {
				throw new InvalidArgumentException('Empty search is not allowed.');
		}

    // Search query
    $likeWord = '%' . escapeLike($searchText) . '%';
    [$whereSql, $params] = buildSearchWhere($searchType, $likeWord);

    $sql = 'SELECT
                b.bibid,
                MAX(CASE WHEN (bf099.tag = \'099\' AND bs099.subfield_cd = \'a\')
                    THEN bs099.subfield_data END) AS call_number,
                MAX(CASE WHEN (bf100.tag = \'100\' AND bs100.subfield_cd = \'a\')
                    THEN bs100.subfield_data END) AS author,
                MAX(CASE WHEN (bf245.tag = \'245\' AND bs245.subfield_cd = \'a\')
                    THEN bs245.subfield_data END) AS title,
                COALESCE(
                    (SELECT img.url FROM images img
                     WHERE img.bibid = b.bibid
                     ORDER BY img.position ASC LIMIT 1),
                    \'\'
                ) AS image_url,
                COALESCE(
                    (SELECT COUNT(*) FROM biblio_copy bc
                     JOIN biblio_status_hist h ON h.histid = bc.histid
                     WHERE bc.bibid = b.bibid AND h.status_cd = :status_in),
                    0
                ) AS available_copies
            FROM biblio b
            LEFT JOIN biblio_field bf099 ON bf099.bibid = b.bibid AND bf099.tag = \'099\'
            LEFT JOIN biblio_subfield bs099 ON bs099.fieldid = bf099.fieldid AND bs099.subfield_cd = \'a\'
            LEFT JOIN biblio_field bf100 ON bf100.bibid = b.bibid AND bf100.tag = \'100\'
            LEFT JOIN biblio_subfield bs100 ON bs100.fieldid = bf100.fieldid AND bs100.subfield_cd = \'a\'
            LEFT JOIN biblio_field bf245 ON bf245.bibid = b.bibid AND bf245.tag = \'245\'
            LEFT JOIN biblio_subfield bs245 ON bs245.fieldid = bf245.fieldid AND bs245.subfield_cd = \'a\'
            ' . $whereSql . '
            GROUP BY b.bibid
            ORDER BY title ASC
            LIMIT :limit_val OFFSET :offset_val';

    $params['status_in']  = OBIB_STATUS_IN;
    $params['limit_val']  = $limit;
    $params['offset_val'] = $offset;

    return OpacDB::fetchAll($sql, $params);
}

// =========================================================================
// Request handling
// =========================================================================

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function jsonError(int $status, string $message): never
{
    http_response_code($status);

    echo json_encode([
        'error' => $message
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

// Only allow GET requests.
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    jsonError(405, 'Method not allowed.');
}

// Validate mode.
$mode = $_GET['mode'] ?? '';

if (!is_string($mode) || $mode !== 'search') {
    jsonError(400, 'Invalid mode.');
}

// Validate query input.
$rawQuery = $_GET['q'] ?? '';

if (!is_string($rawQuery)) {
    jsonError(400, 'Invalid search query.');
}

// Reject excessively large raw input before processing.
if (strlen($rawQuery) > 2000) {
    jsonError(400, 'Search query is too long.');
}

$searchText = sanitizeSearch($rawQuery);

// Reject empty or whitespace-only searches.
if ($searchText === '') {
    jsonError(400, 'Please enter a search keyword.');
}

// Count meaningful characters, excluding whitespace.
$meaningfulText = preg_replace('/[\s\p{Z}]+/u', '', $searchText);

if ($meaningfulText === null) {
    jsonError(400, 'Invalid search query.');
}

$meaningfulLength = mb_strlen($meaningfulText, 'UTF-8');

if ($meaningfulLength < 4) {
    jsonError(400, 'Please enter at least 4 non-space characters.');
}

// Enforce maximum normalized query length.
if (mb_strlen($searchText, 'UTF-8') > 150) {
    jsonError(400, 'Search query is too long.');
}

// Validate search type.
$searchType = $_GET['type'] ?? 'all';

$allowedTypes = ['all', 'title', 'author'];

if (
    !is_string($searchType) ||
    !in_array($searchType, $allowedTypes, true)
) {
    jsonError(400, 'Invalid search type.');
}

// Validate page number.
$rawPage = $_GET['page'] ?? '1';

if (
    !is_string($rawPage) ||
    !preg_match('/^[0-9]{1,9}$/D', $rawPage)
) {
    jsonError(400, 'Invalid page number.');
}

$page = (int) $rawPage;

if ($page < 1) {
    jsonError(400, 'Invalid page number.');
}

// Enforce a reasonable page-size configuration.
$limit = max(1, min(100, (int) OPAC_ITEMS_PER_PAGE));

try {
    // Search results count.
    $total = getResultCount($searchText, $searchType);

    $pages = $total > 0
        ? (int) ceil($total / $limit)
        : 0;

    // Prevent requests for pages beyond the result set.
    if ($pages > 0 && $page > $pages) {
        $page = $pages;
    }

    if ($pages === 0) {
        $page = 1;
    }

    // Calculate offset only after validating and bounding the page.
    $offset = ($page - 1) * $limit;

    $results = getSearchResults(
        $searchText,
        $searchType,
        $offset,
        $limit
    );

		echo json_encode(
				[
						'results' => $results,
						'total'   => $total,
						'page'    => $page,
						'pages'   => $pages,
						'query'   => $searchText,
						'type'    => $searchType,
				],
				JSON_UNESCAPED_UNICODE |
				JSON_UNESCAPED_SLASHES |
				JSON_INVALID_UTF8_SUBSTITUTE
		);

} catch (\Throwable $e) {
    error_log('OPAC search error: ' . $e->getMessage());

    jsonError(500, 'Search failed. Please try again.');
}