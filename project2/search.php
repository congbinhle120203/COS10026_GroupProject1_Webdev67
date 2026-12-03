<?php
/*
  search.php - Job search results (search bars on the home and jobs pages)
  Author: Le Cong Binh (106419738)
  Each word must match the job or one of its responsibilities/requirements.
  GenAI: Claude (Anthropic) wrote guide comments and reviewed my code; I wrote the code and fixed the issues found. Prompt: "Guide me through a multi-word job search with a prepared statement, then review my code"
*/

$page_title       = "Search roles";
$page_description = "Search open roles at Solstice Community Energy, a fictional renewable energy company.";
$page_author      = "Le Cong Binh";
$body_class       = "page-search";

require_once "settings.php";
require_once "functions.inc";

// 1. Read and check the input
const MIN_LENGTH = 2;
const MAX_LENGTH = 50;
const MAX_WORDS  = 5;

// Allow-list for sorting (ORDER BY can't use a ? placeholder)
$sort_options = [
    "ref"    => ["label" => "Reference",          "sql" => "job_ref ASC"],
    "title"  => ["label" => "Job title (A to Z)", "sql" => "title ASC"],
    "salary" => ["label" => "Highest salary",     "sql" => "salary_max DESC"],
    "newest" => ["label" => "Newest first",       "sql" => "posted_date DESC, job_ref ASC"],
];

$term   = "";      // the cleaned search term
$words  = [];      // the term split into words
$errors = [];      // validation messages
$sort   = "ref";

if (isset($_GET["sort"]) && array_key_exists($_GET["sort"], $sort_options)) {
    $sort = $_GET["sort"];
}

$searched = isset($_GET["q"]);   // false when someone opens search.php directly

if ($searched) {
    // escape later when printing, not here
    $term = stripslashes(trim($_GET["q"]));
    $term = preg_replace('/\s+/', " ", $term);     // many spaces -> one space

    $length = mb_strlen($term);
    if ($term === "") {
        $errors[] = "Please type a word to search for, for example developer or SCE01.";
    } elseif ($length < MIN_LENGTH) {
        $errors[] = "Your search must be at least " . MIN_LENGTH . " characters long.";
    } elseif ($length > MAX_LENGTH) {
        $errors[] = "Your search must be " . MAX_LENGTH . " characters or fewer.";
    } elseif (!preg_match("/^[\p{L}\p{N} &.,'\-]+$/u", $term)) {
        // letters (incl. Vietnamese), digits, space and & . , ' -
        $errors[] = "Please use only letters, numbers, spaces and these symbols: & . , ' -";
    } else {
        // ignore 1-character words
        $words = array_filter(explode(" ", $term), fn($w) => mb_strlen($w) >= MIN_LENGTH);
        $words = array_slice(array_values($words), 0, MAX_WORDS);
        if (empty($words)) {
            $errors[] = "Please include at least one word of " . MIN_LENGTH . " or more characters.";
        }
    }
}

// 2. Search with a prepared statement
$results  = [];
$db_error = false;

if ($searched && empty($errors)) {
    $conn = db_connect($host, $user, $pwd, $sql_db);

    if (!$conn) {
        $db_error = true;
    } else {
        // per word: a job column, or a responsibility/requirement (subquery)
        $columns   = ["job_ref", "title", "location", "summary", "overview"];
        $one_group = "(" . implode(" LIKE ? OR ", $columns) . " LIKE ?"
                   . " OR job_ref IN (SELECT job_ref FROM job_responsibilities WHERE item_text LIKE ?)"
                   . " OR job_ref IN (SELECT job_ref FROM job_requirements WHERE item_text LIKE ?))";
        $marks_per_word = count($columns) + 2;   // 5 columns + 2 subqueries = 7 "?"
        $where     = implode(" AND ", array_fill(0, count($words), $one_group));

        $sql = "SELECT job_ref, title, location, salary_min, salary_max, super_rate, summary
                FROM jobs
                WHERE $where
                ORDER BY " . $sort_options[$sort]["sql"];

        $params = [];
        foreach ($words as $word) {
            // escape % and _ (LIKE wildcards)
            $like = "%" . addcslashes($word, "%_\\") . "%";
            for ($i = 0; $i < $marks_per_word; $i++) {
                $params[] = $like;
            }
        }

        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) {
            $db_error = true;
        } else {
            mysqli_stmt_bind_param($stmt, str_repeat("s", count($params)), ...$params);

            if (mysqli_stmt_execute($stmt)) {
                $result = mysqli_stmt_get_result($stmt);
                while ($row = mysqli_fetch_assoc($result)) {
                    $results[] = $row;
                }
                mysqli_free_result($result);
            } else {
                $db_error = true;
            }
            mysqli_stmt_close($stmt);
        }
        mysqli_close($conn);
    }
}

// Highlight the search words with <mark>
function highlight($text, $words)
{
    if (empty($words)) {
        return e($text);
    }
    $quoted  = array_map(fn($w) => preg_quote($w, "/"), $words);
    $pattern = "/(" . implode("|", $quoted) . ")/iu";
    $parts   = preg_split($pattern, $text, -1, PREG_SPLIT_DELIM_CAPTURE);

    $html = "";
    foreach ($parts as $position => $part) {
        $html .= ($position % 2 === 1) ? "<mark>" . e($part) . "</mark>" : e($part);
    }
    return $html;
}

// True if all words show on the result card
function shows_all_words($job, $words)
{
    $card_text = $job["job_ref"] . " " . $job["title"] . " " . $job["summary"] . " " . $job["location"];
    foreach ($words as $word) {
        if (mb_stripos($card_text, $word) === false) {
            return false;
        }
    }
    return true;
}

include "header.inc";
include "nav.inc";
?>

  <main id="main">

    <!-- Search form (keeps the last search) -->
    <section class="home-search" aria-label="Search">
      <div class="container">
        <form class="search-form" action="search.php" method="get" role="search">
          <label for="site-search">Search our roles</label>
          <input type="search" id="site-search" name="q" value="<?php echo e($term); ?>" placeholder="e.g. developer, SCE01, Melbourne" autocomplete="off">
          <label for="sort">Sort by</label>
          <select id="sort" name="sort">
<?php foreach ($sort_options as $key => $option) {
          $selected = ($key === $sort) ? " selected" : ""; ?>
            <option value="<?php echo $key; ?>"<?php echo $selected; ?>><?php echo e($option["label"]); ?></option>
<?php } ?>
          </select>
          <button type="submit">Search</button>
        </form>
      </div>
    </section>

    <div class="container">
      <section class="section" aria-labelledby="results-title">
        <h1 id="results-title">Search results</h1>

<?php if (!$searched) { ?>
        <!-- search.php opened directly, without a search term -->
        <p class="search-summary">Type a job title, a reference number or a place in the search box above.</p>

<?php } elseif (!empty($errors)) { ?>
        <!-- The term failed the server-side checks -->
        <div class="form-message" role="alert">
<?php   foreach ($errors as $error) { ?>
          <p><?php echo e($error); ?></p>
<?php   } ?>
        </div>

<?php } elseif ($db_error) { ?>
        <p class="db-notice" role="status">Search is not available right now. Please try again later, or <a href="jobs.php">browse all roles</a>.</p>

<?php } elseif (empty($results)) { ?>
        <p class="search-summary" role="status">No roles match <strong><?php echo e($term); ?></strong>.</p>
        <p>Search tips:</p>
        <ul class="search-tips">
          <li>Check the spelling, or try fewer words.</li>
          <li>Try a broader word such as <a href="search.php?q=developer">developer</a> or <a href="search.php?q=Melbourne">Melbourne</a>.</li>
          <li>Search by reference number, for example <a href="search.php?q=SCE02">SCE02</a>.</li>
        </ul>
        <p><a class="button" href="jobs.php">Browse all roles</a></p>

<?php } else {
        $count = count($results); ?>
        <p class="search-summary" role="status">
          <?php echo $count; ?> <?php echo ($count === 1) ? "role matches" : "roles match"; ?>
          <strong><?php echo e($term); ?></strong>, sorted by <?php echo e(strtolower($sort_options[$sort]["label"])); ?>.
        </p>

        <ul class="featured">
<?php   foreach ($results as $job) {
            $ref    = e($job["job_ref"]);
            $salary = "A$" . number_format($job["salary_min"]) . " - " . number_format($job["salary_max"])
                    . " + " . format_number($job["super_rate"]) . "% super"; ?>
          <li>
            <p class="featured-ref"><?php echo highlight($job["job_ref"], $words); ?></p>
            <h2 class="h3"><?php echo highlight($job["title"], $words); ?></h2>
            <p><?php echo highlight($job["summary"], $words); ?></p>
            <p class="featured-meta"><?php echo highlight($job["location"], $words); ?></p>
            <p class="result-salary"><?php echo e($salary); ?></p>
<?php       if (!shows_all_words($job, $words)) { ?>
            <p class="result-note">Matches words in the full job description.</p>
<?php       } ?>
            <p class="result-actions">
              <a class="button" href="jobs.php#job-<?php echo $ref; ?>">View role <?php echo $ref; ?></a>
              <a class="button button-secondary" href="apply.php?ref=<?php echo urlencode($job["job_ref"]); ?>">Apply for <?php echo $ref; ?></a>
            </p>
          </li>
<?php   } ?>
        </ul>
<?php } ?>
      </section>
    </div>

  </main>

<?php include "footer.inc"; ?>
