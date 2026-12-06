<?php
require_once "includes/auth.php";
require_once "config/database.php";

$type = (string) ($_GET["type"] ?? "");
if (!in_array($type, ["ipo", "news"], true)) {
    $type = "";
}
$holdings_only = (string) ($_GET["holdings"] ?? "") === "1";
$active_filter = $holdings_only ? "holdings" : ($type !== "" ? $type : "all");

function news_source_details(array $entry): array
{
    $url = (string) ($entry["source_url"] ?? "");
    if ($url === "") {
        $url = $entry["type"] === "ipo" ? "https://www.sebon.gov.np/" : "https://www.nepalstock.com.np/";
    }
    $host = strtolower((string) parse_url($url, PHP_URL_HOST));
    if (strpos($host, "nepalstock") !== false) {
        $label = "NEPSE";
    } elseif (strpos($host, "sebon") !== false) {
        $label = "SEBON Notice";
    } elseif (strpos($host, "nrb") !== false) {
        $label = "NRB";
    } else {
        $label = ucfirst(explode(".", str_replace("www.", "", $host))[0] ?? "");
        if ($label === "") {
            $label = "Source";
        }
    }
    return [$url, $label];
}

function news_entry_affects_holdings(array $entry, array $companies): bool
{
    $haystack = mb_strtolower($entry["title"] . " " . $entry["content"]);
    $upper_haystack = strtoupper($entry["title"] . " " . $entry["content"]);
    foreach ($companies as $company) {
        $name = mb_strtolower((string) $company["company_name"]);
        if ($name !== "" && strpos($haystack, $name) !== false) {
            return true;
        }
        $symbol = strtoupper((string) $company["symbol"]);
        if ($symbol !== "" && preg_match("/\b" . preg_quote($symbol, "/") . "\b/", $upper_haystack)) {
            return true;
        }
        $sector = mb_strtolower((string) $company["sector"]);
        if ($sector !== "" && (strpos($haystack, $sector) !== false || strpos($haystack, rtrim($sector, "s")) !== false)) {
            return true;
        }
    }
    return false;
}

$query = "SELECT *
          FROM ipo_news
          WHERE status = 'published'";
$params = [];
if ($type !== "") {
    $query .= " AND type = ?";
    $params[] = $type;
}
$query .= " ORDER BY publication_date DESC, id DESC";

$stmt = $conn->prepare($query);
if ($params) {
    $stmt->bind_param("s", $params[0]);
}
$stmt->execute();
$entries = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$companies_stmt = $conn->prepare(
    "SELECT DISTINCT c.symbol, c.company_name, c.sector
     FROM holdings AS h
     INNER JOIN demat_accounts AS d ON d.id = h.demat_id
     INNER JOIN companies AS c ON c.id = h.company_id
     WHERE d.user_id = ?"
);
$companies_stmt->bind_param("i", $current_user_id);
$companies_stmt->execute();
$holding_companies = $companies_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$companies_stmt->close();

foreach ($entries as &$entry) {
    $entry["in_holdings"] = news_entry_affects_holdings($entry, $holding_companies);
}
unset($entry);

if ($holdings_only) {
    $entries = array_values(array_filter($entries, static function (array $entry): bool {
        return !empty($entry["in_holdings"]);
    }));
}

$page_title = "IPO & News";
$page_category = "MARKET UPDATES";
$page_heading = "IPO & News";
$active_page = "ipo";

require_once "includes/header.php";
?>

<section class="news-feed" aria-label="IPO and news updates">
    <nav class="news-filter" aria-label="Filter updates">
        <a href="ipo-news.php"<?php if ($active_filter === "all"): ?> class="is-active" aria-current="page"<?php endif; ?>>All</a>
        <a href="ipo-news.php?type=ipo"<?php if ($active_filter === "ipo"): ?> class="is-active" aria-current="page"<?php endif; ?>>IPO &amp; Issues</a>
        <a href="ipo-news.php?type=news"<?php if ($active_filter === "news"): ?> class="is-active" aria-current="page"<?php endif; ?>>Market News</a>
        <a href="ipo-news.php?holdings=1"<?php if ($active_filter === "holdings"): ?> class="is-active" aria-current="page"<?php endif; ?>>My Holdings</a>
    </nav>

    <?php if (!$entries): ?>
        <div class="news-empty">
            <h2><?= $holdings_only ? "No updates for your holdings" : "No published updates" ?></h2>
            <p><?= $holdings_only ? "IPO and news affecting companies you hold will appear here." : "Published IPO and news items will appear here." ?></p>
        </div>
    <?php else: ?>
        <div class="news-list" data-page-size="4">
            <?php foreach ($entries as $entry): ?>
            <?php [$source_url, $source_label] = news_source_details($entry); ?>
            <?php $entry_year = date("Y", strtotime((string) $entry["publication_date"])); ?>
                <article class="news-entry">
                    <time class="news-date" datetime="<?= htmlspecialchars((string) $entry["publication_date"], ENT_QUOTES, "UTF-8") ?>">
                        <span class="news-day"><?= htmlspecialchars(date("d", strtotime((string) $entry["publication_date"])), ENT_QUOTES, "UTF-8") ?></span>
                        <span class="news-date-label"><?= htmlspecialchars(strtoupper(date("M", strtotime((string) $entry["publication_date"]))) . ($entry_year !== date("Y") ? " " . htmlspecialchars($entry_year, ENT_QUOTES, "UTF-8") : ""), ENT_QUOTES, "UTF-8") ?></span>
                        <?php if (!empty($entry["created_at"])): ?><span class="news-time"><?= htmlspecialchars(date("g:i A", strtotime((string) $entry["created_at"])), ENT_QUOTES, "UTF-8") ?></span><?php endif; ?>
                    </time>
                    <div class="news-entry-main">
                        <p class="news-entry-topline">
                            <span class="news-type<?= $entry["type"] === "ipo" ? " news-type-ipo" : "" ?>"><?= htmlspecialchars(strtoupper((string) $entry["type"]), ENT_QUOTES, "UTF-8") ?></span>
                            <?php if (!empty($entry["in_holdings"])): ?><span class="news-holding"><span class="news-holding-dot" aria-hidden="true"></span>In holdings</span><?php endif; ?>
                        </p>
                        <h2><?= htmlspecialchars((string) $entry["title"], ENT_QUOTES, "UTF-8") ?></h2>
                        <?php if (!empty($entry["meta"])): ?><p class="news-meta"><?= htmlspecialchars((string) $entry["meta"], ENT_QUOTES, "UTF-8") ?></p><?php endif; ?>
                        <p class="news-summary"><?= nl2br(htmlspecialchars((string) $entry["content"], ENT_QUOTES, "UTF-8")) ?></p>
                        <p class="news-source-row"><a class="news-source" href="<?= htmlspecialchars($source_url, ENT_QUOTES, "UTF-8") ?>" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars($source_label, ENT_QUOTES, "UTF-8") ?> <svg aria-hidden="true" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></svg></a></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require_once "includes/footer.php"; ?>
