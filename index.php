<?php
/**
 * new_opac/index.php — Public OPAC frontend.
 *
 * Single-page read-only catalog search. No authentication required.
 * All data comes from opac.php via AJAX with PDO prepared statements.
 */

require_once __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta http-equiv="Content-Security-Policy" content="
        default-src 'self';
        script-src 'self' 'unsafe-inline';
        style-src 'self' 'unsafe-inline';
        img-src 'self' data:;
        connect-src 'self';
        frame-ancestors 'none';
    ">
    <title><?php echo h(OPAC_LIBRARY_NAME); ?></title>
    <style>
        /* ============================================================
           Minimal, clean OPAC stylesheet — no external dependencies.
           ============================================================ */
        :root {
            --bg: #f5a5a5;
            --card-bg: #ffffff;
            --text: #333333;
            --text-secondary: #222;
            --accent: #911;
            --accent-hover: #1a365d;
            --border: #e2e8f0;
            --badge-available: #38a169;
            --badge-unavailable: #e53e3e;
            --shadow: 0 1px 3px rgba(0,0,0,0.1);
            --radius: 6px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto,
                         'Helvetica Neue', Arial, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.6;
            min-height: 100vh;
        }

        /* Header */
        .header {
            background: var(--accent);
            color: #fff;
            padding: 1rem 2rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
						display: flex;
						gap: 10px;
        }
        .header h1 {
            font-size: 1.5rem;
            font-weight: 600;
            letter-spacing: -0.01em;
        }
        .header p {
            font-size: 0.85rem;
            opacity: 0.85;
            margin-top: 0.25rem;
        }
				.header img {
						height: 90px;
				}

        /* Search bar */
        .search-container {
            max-width: 960px;
            margin: 2rem auto 0;
            padding: 0 1rem;
        }
        .search-box {
            display: flex;
            gap: 0.5rem;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 0.5rem;
            box-shadow: var(--shadow);
        }
        .search-box input {
            flex: 1;
            border: none;
            outline: none;
            font-size: 1rem;
            padding: 0.75rem 1rem;
            background: transparent;
            color: var(--text);
        }
        .search-box input::placeholder {
            color: #aaa;
        }
        .search-box select {
            border: 1px solid var(--border);
            border-radius: calc(var(--radius) - 2px);
            padding: 0.5rem 0.75rem;
            font-size: 0.95rem;
            background: var(--card-bg);
            color: var(--text);
            cursor: pointer;
            outline: none;
        }
        .search-box select:focus {
            border-color: var(--accent);
        }
        .search-box button {
            background: var(--accent);
            color: #fff;
            border: none;
            padding: 0.75rem 1.5rem;
            font-size: 1rem;
            border-radius: calc(var(--radius) - 2px);
            cursor: pointer;
            font-weight: 500;
            transition: background 0.15s;
            white-space: nowrap;
        }
        .search-box button:hover {
            background: var(--accent-hover);
        }
        .search-box button:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        /* Results area */
        .results-container {
            max-width: 960px;
            margin: 2rem auto;
            padding: 0 1rem;
        }

        /* Stats bar */
        .stats-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            font-size: 0.9rem;
            color: var(--text-secondary);
        }

        /* Result card */
        .result-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 1.25rem;
            margin-bottom: 1rem;
            box-shadow: var(--shadow);
            display: flex;
            gap: 1.25rem;
            transition: box-shadow 0.15s;
        }
        .result-card:hover {
            box-shadow: 0 2px 8px rgba(0,0,0,0.12);
        }
        .result-thumb {
            flex-shrink: 0;
            width: 80px;
            height: 110px;
            background: #f0f0f0;
            border-radius: 4px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .result-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .result-thumb .no-cover {
            font-size: 0.7rem;
            color: #aaa;
            text-align: center;
            padding: 0.5rem;
            line-height: 1.3;
        }
        .result-info {
            flex: 1;
            min-width: 0;
        }
        .result-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--accent);
            margin-bottom: 0.35rem;
            line-height: 1.4;
        }
        .result-author {
            font-size: 0.9rem;
            color: var(--text-secondary);
            margin-bottom: 0.25rem;
        }
        .result-callno {
            font-size: 0.85rem;
            color: var(--text-secondary);
            margin-bottom: 0.5rem;
            font-family: 'SF Mono', 'Consolas', 'Monaco', monospace;
        }
        .result-meta {
            display: flex;
            gap: 1rem;
            align-items: center;
            flex-wrap: wrap;
        }
        .badge {
            display: inline-block;
            padding: 0.2rem 0.6rem;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        .badge-available {
            background: #c6f6d5;
            color: #22543d;
        }
        .badge-unavailable {
            background: #fed7d7;
            color: #822727;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 0.25rem;
            margin-top: 2rem;
            flex-wrap: wrap;
        }
        .pagination button,
        .pagination span.page-num {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 2.5rem;
            height: 2.5rem;
            padding: 0 0.5rem;
            border: 1px solid var(--border);
            background: var(--card-bg);
            color: var(--text);
            border-radius: var(--radius);
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.15s;
            text-decoration: none;
        }
        .pagination button:hover:not(:disabled) {
            background: var(--accent);
            color: #fff;
            border-color: var(--accent);
        }
        .pagination button:disabled {
            opacity: 0.4;
            cursor: not-allowed;
        }
        .pagination .active {
            background: var(--accent);
            color: #fff;
            border-color: var(--accent);
            font-weight: 600;
        }

        /* States */
        .loading {
            text-align: center;
            padding: 3rem 1rem;
            color: var(--text-secondary);
        }
        .empty-state {
            text-align: center;
            padding: 4rem 1rem;
            color: var(--text-secondary);
        }
        .empty-state .icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        .error-state {
            text-align: center;
            padding: 2rem 1rem;
            color: #e53e3e;
        }

        /* Footer */
        .footer {
            text-align: center;
            padding: 2rem 1rem;
            font-size: 1rem;
            color: #333;
        }

        /* Responsive */
        @media (max-width: 600px) {
            .header { padding: 1rem; }
            .header h1 { font-size: 1.25rem; }
            .search-box { flex-direction: column; }
            .search-box button { width: 100%; }
            .result-card { flex-direction: column; }
            .result-thumb { width: 60px; height: 85px; }
        }
    </style>
</head>
<body>

<!-- Header -->
<header class="header">
		<div>
			<img
					src="<?= h(OPAC_LOGO) ?>"
					alt="<?= h(OPAC_LIBRARY_NAME) ?> logo"
					loading="eager"
			>
		</div>
		<div>
			<h1><?php echo h(OPAC_LIBRARY_NAME); ?></h1>
			<p><?php echo h(OPAC_APP); ?></p>
			<p>Online Public Access Catalog — Search &amp; Browse</p>
		</div>
</header>

<!-- Search -->
<div class="search-container">
    <form id="searchForm" class="search-box" autocomplete="off">
        <select id="searchType" aria-label="Search type">
            <option value="all">All</option>
            <option value="title">Title</option>
            <option value="author">Author</option>
        </select>
        <input
            type="text"
            id="searchInput"
            name="q"
            placeholder="Search the catalog..."
            maxlength="150"
            aria-label="Search books" required
        >
        <button type="submit" id="searchBtn" aria-label="Search">🔍 Search</button>
    </form>
</div>

<!-- Results -->
<div class="results-container" id="resultsContainer">
    <div class="empty-state">
        <div class="icon">🐤</div>
        <p>Enter a title or author name above to search the catalog.</p>
    </div>
</div>

<!-- Footer -->
<footer class="footer">
    <?php echo h(OPAC_LIBRARY_NAME); ?><br>
		<?php echo h(OPAC_SCHOOL); ?><br>
		<p>© <?php echo date('Y') . ' · ' . h(OPAC_AUTHOR); ?></p>
</footer>

<script>
/**
 * new_opac/index.php — Client-side OPAC logic.
 * Vanilla JS, no frameworks, no external dependencies.
 */
(function () {
    'use strict';

    var RESULTS_PER_PAGE = <?php echo (int) OPAC_ITEMS_PER_PAGE; ?>;
		var PHOTOS_URL = <?= json_encode(
				OPAC_PHOTOS_URL,
				JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
		) ?>;
    var currentPage = 1;
    var currentQuery = '';
    var currentSearchType = 'all';
    var totalResults = 0;
    var totalPages = 0;

    var searchForm    = document.getElementById('searchForm');
    var searchInput   = document.getElementById('searchInput');
    var searchType    = document.getElementById('searchType');
    var searchBtn     = document.getElementById('searchBtn');
    var resultsContainer = document.getElementById('resultsContainer');

    // Focus the search input on load
    searchInput.focus();

    // Handle form submission
// Search input validation
var MIN_SEARCH_LENGTH = 4;
var MAX_SEARCH_LENGTH = 150;

searchForm.addEventListener('submit', function (e) {
    e.preventDefault();

    // Normalize whitespace:
    // "   financial    accounting   " becomes "financial accounting"
    var query = searchInput.value.replace(/\s+/g, ' ').trim();

    // Count actual characters, excluding whitespace.
    var meaningfulLength = Array.from(
        query.replace(/\s/g, '')
    ).length;

    if (meaningfulLength === 0) {
        showError('Please enter a search keyword.');
        searchInput.focus();
        return;
    }

    if (meaningfulLength < MIN_SEARCH_LENGTH) {
        showError('Please enter at least 4 non-space characters.');
        searchInput.focus();
        return;
    }

    if (Array.from(query).length > MAX_SEARCH_LENGTH) {
        showError('Your search is too long. Maximum is 150 characters.');
        searchInput.focus();
        return;
    }

    currentQuery = query;
    currentSearchType = searchType.value;
    currentPage = 1;

    doSearch();
});

    /**
     * Perform the AJAX search.
     */
    function doSearch() {
        showLoading();

        var params = new URLSearchParams({
            mode: 'search',
            q: currentQuery,
            type: currentSearchType,
            page: String(currentPage)
        });

        fetch('opac.php?' + params.toString(), {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(function (response) {
            if (!response.ok) {
                throw new Error('Server responded with ' + response.status);
            }
            return response.json();
        })
				.then(function (data) {
						searchBtn.disabled = false;

						if (data.error) {
								showError(data.error);
								return;
						}

						totalResults = data.total;
						totalPages   = data.pages;
						currentPage  = data.page;

						renderResults(data.results);
						renderPagination();
				})
        .catch(function (err) {
            console.error('Search error:', err);
            showError('Unable to load results. Please try again later.');
        });
    }

    /**
     * Render the result cards.
     */
    function renderResults(results) {
				searchBtn.disabled = false;
        if (!results || results.length === 0) {
            resultsContainer.innerHTML =
                '<div class="empty-state">' +
                '<div class="icon">🐤</div>' +
                '<p>No matching records found.</p>' +
                '<p style="font-size:0.85rem;margin-top:0.5rem;">Try different keywords or browse all records.</p>' +
                '</div>';
            return;
        }

        var statsBar =
            '<div class="stats-bar">' +
            '<span>Found <strong>' + totalResults + '</strong> record' +
            (totalResults !== 1 ? 's' : '') + '</span>' +
            '<span>Page ' + currentPage + ' of ' + totalPages + '</span>' +
            '</div>';

        var html = statsBar;

        results.forEach(function (book) {
            var title     = escapeHtml(book.title || 'Untitled');
            var author    = escapeHtml(book.author || '');
            var callNo    = escapeHtml(book.call_number || '');
            var copies    = parseInt(book.available_copies, 10) || 0;
            var imageUrl  = book.image_url ? (PHOTOS_URL + escapeAttr(book.image_url)) : '';

            var copiesBadge = copies > 0
                ? '<span class="badge badge-available">' + copies + ' available</span>'
                : '<span class="badge badge-unavailable">Unavailable</span>';

            var thumbHtml;
            if (imageUrl) {
                thumbHtml = '<img src="' + imageUrl + '" alt="Cover" loading="lazy">';
            } else {
                thumbHtml = '<div class="no-cover">No cover</div>';
            }

            html +=
                '<div class="result-card">' +
                '<div class="result-thumb">' + thumbHtml + '</div>' +
                '<div class="result-info">' +
                '<div class="result-title">' + title + '</div>' +
                (author ? '<div class="result-author">by ' + author + '</div>' : '') +
                (callNo ? '<div class="result-callno">Call #: ' + callNo + '</div>' : '') +
                '<div class="result-meta">' + copiesBadge + '</div>' +
                '</div>' +
                '</div>';
        });

        resultsContainer.innerHTML = html;
        // Scroll to top of results
        resultsContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    /**
     * Render pagination controls.
     */
    function renderPagination() {
        if (totalPages <= 1) {
            return;
        }

        var paginationDiv = document.createElement('div');
        paginationDiv.className = 'pagination';

        // Previous button
        var prevBtn = document.createElement('button');
        prevBtn.textContent = '← Prev';
        prevBtn.disabled = (currentPage <= 1);
        prevBtn.addEventListener('click', function () {
            if (currentPage > 1) {
                currentPage--;
                doSearch();
            }
        });
        paginationDiv.appendChild(prevBtn);

        // Page numbers — show max 7 with ellipsis
        var maxVisible = 7;
        var startPage = Math.max(1, currentPage - Math.floor(maxVisible / 2));
        var endPage   = Math.min(totalPages, startPage + maxVisible - 1);

        if (endPage - startPage < maxVisible - 1) {
            startPage = Math.max(1, endPage - maxVisible + 1);
        }

        if (startPage > 1) {
            var firstBtn = document.createElement('button');
            firstBtn.textContent = '1';
            firstBtn.addEventListener('click', function () { currentPage = 1; doSearch(); });
            paginationDiv.appendChild(firstBtn);

            if (startPage > 2) {
                var ellipsis1 = document.createElement('span');
                ellipsis1.className = 'page-num';
                ellipsis1.textContent = '…';
                ellipsis1.style.border = 'none';
                ellipsis1.style.cursor = 'default';
                paginationDiv.appendChild(ellipsis1);
            }
        }

        for (var p = startPage; p <= endPage; p++) {
            var pageBtn = document.createElement('button');
            pageBtn.textContent = String(p);
            if (p === currentPage) {
                pageBtn.className = 'active';
            }
            (function (pageNum) {
                pageBtn.addEventListener('click', function () {
                    currentPage = pageNum;
                    doSearch();
                });
            })(p);
            paginationDiv.appendChild(pageBtn);
        }

        if (endPage < totalPages) {
            if (endPage < totalPages - 1) {
                var ellipsis2 = document.createElement('span');
                ellipsis2.className = 'page-num';
                ellipsis2.textContent = '…';
                ellipsis2.style.border = 'none';
                ellipsis2.style.cursor = 'default';
                paginationDiv.appendChild(ellipsis2);
            }

            var lastBtn = document.createElement('button');
            lastBtn.textContent = String(totalPages);
            lastBtn.addEventListener('click', function () { currentPage = totalPages; doSearch(); });
            paginationDiv.appendChild(lastBtn);
        }

        // Next button
        var nextBtn = document.createElement('button');
        nextBtn.textContent = 'Next →';
        nextBtn.disabled = (currentPage >= totalPages);
        nextBtn.addEventListener('click', function () {
            if (currentPage < totalPages) {
                currentPage++;
                doSearch();
            }
        });
        paginationDiv.appendChild(nextBtn);

        resultsContainer.appendChild(paginationDiv);
    }

    /**
     * Show loading indicator.
     */
    function showLoading() {
        resultsContainer.innerHTML = '<div class="loading">⏳ Searching...</div>';
        searchBtn.disabled = true;
    }

    /**
     * Show error message.
     */
function showError(message) {
    resultsContainer.innerHTML =
        '<div class="error-state">⚠️ ' + escapeHtml(message) + '</div>';

    searchBtn.disabled = false;
}

    // Re-enable button after each search completes (handled in renderResults)
    // var origRender = renderResults;
    // renderResults = function (results) {
        // searchBtn.disabled = false;
        // origRender(results);
    // };

    /**
     * Escape HTML entities to prevent XSS.
     */
    function escapeHtml(str) {
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    }

    /**
     * Escape a string for use in HTML attributes.
     */
    function escapeAttr(str) {
        return str.replace(/&/g, '&amp;')
                  .replace(/"/g, '&quot;')
                  .replace(/'/g, '&#39;')
                  .replace(/</g, '&lt;')
                  .replace(/>/g, '&gt;');
    }

})();
</script>

</body>
</html>