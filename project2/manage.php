<?php
/*
- File: manage.php
- Author: Bach Gia Huy & Duy (manage.php co-owners)
- Jira Task: RWP-161 (Huy), RWP-162(Duy), RWP-163(Huy)
- COS10026 Applied Web Project Part 2 - Group Webdev67, industry G03 Sustainable Energy Solutions
 *
- GenAI Usage Disclosure:
- Tool Used: Gemini
- Prompt Used: "Add case-insensitive job_ref filtering, status filter, ASC/DESC allow-list sorting, status KPI summary bar, and <details> applicant drawer to manage.php."
- Tool Used: Claude (Anthropic), for reading skills from eoi_skills, showing the date as dd/mm/yyyy and keeping EOI numbers after a delete. Prompt: "Move skills into eoi_skills and store date_of_birth as DATE"
 */

session_start();

// 1. SESSION CHECK (Security matching An's login.php)
if (!isset($_SESSION["username"])) {
    header("Location: login.php");
    exit();
}

$page_title = "Manage EOIs";
$page_description = "Manage Expressions of Interest";
$page_author = "Bach Gia Huy & Duy - Group 03 (Webdev67)";
$body_class = "page-manage";
$page_css = "";

require_once "settings.php";
require_once "functions.inc";
$conn = db_connect($host, $user, $pwd, $sql_db);

if (!function_exists('e')) {
    function e($string) {
        return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
    }
}

// --- MANAGER ACTIONS: DELETE + CHANGE STATUS (RWP-162, Duy) ---
$msg = "";
$error = "";
$confirm_ref = "";
$confirm_count = 0;
$allowed_status = ["New", "Current", "Final"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";

    if (!$conn) {
        $error = "Database connection failed. Nothing was changed.";

    // ACTION 1: Delete Step 1 - Count matching EOIs before confirming
    } elseif ($action === "delete_check") {
        $del_ref = strtoupper(trim($_POST["delete_job_ref"] ?? ""));

        if (!preg_match("/^[A-Z0-9]{5}$/", $del_ref)) {
            $error = "Job Reference must be 5 letters or numbers (e.g. SCE01).";
        } else {
            $stmt = mysqli_prepare($conn, "SELECT COUNT(*) FROM eoi WHERE job_ref = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "s", $del_ref);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_bind_result($stmt, $count);
                mysqli_stmt_fetch($stmt);
                mysqli_stmt_close($stmt);

                if ($count > 0) {
                    $confirm_ref = $del_ref;
                    $confirm_count = $count;
                } else {
                    $error = "No EOIs found for job $del_ref.";
                }
            } else {
                $error = "Could not read the eoi table.";
            }
        }

    // ACTION 2: Delete Step 2 - Permanently delete after confirmation
    } elseif ($action === "delete_confirm") {
        $del_ref = strtoupper(trim($_POST["delete_job_ref"] ?? ""));

        if (!preg_match("/^[A-Z0-9]{5}$/", $del_ref)) {
            $error = "Invalid Job Reference.";
        } else {
            $stmt = mysqli_prepare($conn, "DELETE FROM eoi WHERE job_ref = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "s", $del_ref);
                if (mysqli_stmt_execute($stmt)) {
                    $deleted = mysqli_stmt_affected_rows($stmt);
                    mysqli_stmt_close($stmt);
                    // next EOI number = highest remaining EOInumber + 1
                    mysqli_query($conn, "ALTER TABLE eoi AUTO_INCREMENT = 1");
                    $msg = "Deleted $deleted EOI(s) for job $del_ref.";
                } else {
                    mysqli_stmt_close($stmt);
                    $error = "Could not delete EOIs.";
                }
            } else {
                $error = "Could not delete EOIs.";
            }
        }

    // ACTION 3: Change status of a single EOI
    } elseif ($action === "change_status") {
        $eoi_id = filter_var($_POST["eoi_number"] ?? "", FILTER_VALIDATE_INT);
        $new_status = $_POST["new_status"] ?? "";

        if ($eoi_id === false || $eoi_id < 1) {
            $error = "EOI number must be a whole number greater than 0.";
        } elseif (!in_array($new_status, $allowed_status, true)) {
            $error = "Status must be New, Current, or Final.";
        } else {
            // Check current status first
            $stmt = mysqli_prepare($conn, "SELECT status FROM eoi WHERE EOInumber = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "i", $eoi_id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_bind_result($stmt, $old_status);
                $found = mysqli_stmt_fetch($stmt);
                mysqli_stmt_close($stmt);

                if (!$found) {
                    $error = "EOI #$eoi_id does not exist.";
                } elseif ($old_status === $new_status) {
                    $msg = "EOI #$eoi_id is already $new_status. Nothing changed.";
                } else {
                    $stmt = mysqli_prepare($conn, "UPDATE eoi SET status = ? WHERE EOInumber = ?");
                    mysqli_stmt_bind_param($stmt, "si", $new_status, $eoi_id);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                    $msg = "Updated EOI #$eoi_id status from $old_status to $new_status.";
                }
            } else {
                $error = "Could not read the eoi table.";
            }
        }
    }
}
// --- END OF MANAGER ACTIONS LOGIC (RWP-162) ---

include "header.inc";
include "nav.inc";

// --- FILTER & SORT LOGIC (RWP-163) ---
$job_ref_filter = isset($_GET['job_ref']) ? strtoupper(trim($_GET['job_ref'])) : "";
$first_name_filter = isset($_GET['first_name']) ? trim($_GET['first_name']) : "";
$last_name_filter = isset($_GET['last_name']) ? trim($_GET['last_name']) : "";

$safe_statuses = ["New", "Current", "Final"];
$raw_status_filter = isset($_GET['status']) ? trim($_GET['status']) : "";
$status_filter = in_array($raw_status_filter, $safe_statuses, true) ? $raw_status_filter : "";

$user_sort = isset($_GET['sort_by']) ? $_GET['sort_by'] : "EOInumber";
$user_dir = isset($_GET['sort_dir']) ? strtoupper(trim($_GET['sort_dir'])) : "ASC";

// Allow-lists for secure sorting (column and direction)
$safe_sort_columns = ["EOInumber", "job_ref", "first_name", "last_name", "status"];
$order_column = in_array($user_sort, $safe_sort_columns, true) ? $user_sort : "EOInumber";
$order_dir = ($user_dir === "DESC") ? "DESC" : "ASC";
?>

<main id="main">
  <div class="container page-section">

    <header class="manage-header">
      <div>
        <h1>Manage Expressions of Interest</h1>
        <p>Review, filter, and manage incoming applications.</p>
      </div>
      <a href="logout.php" class="button" style="background-color: #dc3545; border-color: #dc3545; color: white;">Log Out</a>
    </header>

    <!-- Filter Form (RWP-163) -->
    <div class="manage-filters">
        <form action="manage.php" method="GET">
            <div class="filter-group">
                <div class="filter-item">
                    <label for="job_ref">Job Ref:</label>
                    <input type="text" name="job_ref" id="job_ref" maxlength="5" value="<?php echo e($job_ref_filter); ?>" placeholder="e.g. SCE01">
                </div>
                <div class="filter-item">
                    <label for="first_name">First Name:</label>
                    <input type="text" name="first_name" id="first_name" value="<?php echo e($first_name_filter); ?>">
                </div>
                <div class="filter-item">
                    <label for="last_name">Last Name:</label>
                    <input type="text" name="last_name" id="last_name" value="<?php echo e($last_name_filter); ?>">
                </div>
                <div class="filter-item">
                    <label for="status_filter">Status:</label>
                    <select name="status" id="status_filter">
                        <option value="">All Statuses</option>
                        <?php foreach ($safe_statuses as $st): ?>
                            <option value="<?php echo e($st); ?>" <?php if($status_filter === $st) echo 'selected'; ?>><?php echo e($st); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-item">
                    <label for="sort_by">Sort By:</label>
                    <select name="sort_by" id="sort_by">
                        <option value="EOInumber" <?php if($order_column == 'EOInumber') echo 'selected'; ?>>EOI Number</option>
                        <option value="job_ref" <?php if($order_column == 'job_ref') echo 'selected'; ?>>Job Reference</option>
                        <option value="first_name" <?php if($order_column == 'first_name') echo 'selected'; ?>>First Name</option>
                        <option value="last_name" <?php if($order_column == 'last_name') echo 'selected'; ?>>Last Name</option>
                        <option value="status" <?php if($order_column == 'status') echo 'selected'; ?>>Status</option>
                    </select>
                </div>
                <div class="filter-item">
                    <label for="sort_dir">Order:</label>
                    <select name="sort_dir" id="sort_dir">
                        <option value="ASC" <?php if($order_dir == 'ASC') echo 'selected'; ?>>Ascending</option>
                        <option value="DESC" <?php if($order_dir == 'DESC') echo 'selected'; ?>>Descending</option>
                    </select>
                </div>
                <div class="filter-item">
                    <button type="submit" class="button">Search</button>
                    <a href="manage.php" class="button btn-clear">Clear</a>
                </div>
            </div>
        </form>
    </div>

    <!-- Data Table (RWP-161 & RWP-163) -->
    <div class="manage-results">
        <?php
        if (!$conn) {
            echo "<p class='db-notice'>Database connection failed.</p>";
        } else {
            // Dynamic SQL Query using Prepared Statements (RWP-163)
            $sql = "SELECT eoi.*, (SELECT GROUP_CONCAT(skill ORDER BY skill SEPARATOR ', ') FROM eoi_skills s WHERE s.EOInumber = eoi.EOInumber) AS skills FROM eoi WHERE 1=1";
            $params = [];
            $types = "";

            if ($job_ref_filter !== "") {
                $sql .= " AND job_ref = ?";
                $params[] = $job_ref_filter;
                $types .= "s";
            }
            if ($first_name_filter !== "") {
                $sql .= " AND first_name LIKE ?";
                $params[] = "%" . $first_name_filter . "%";
                $types .= "s";
            }
            if ($last_name_filter !== "") {
                $sql .= " AND last_name LIKE ?";
                $params[] = "%" . $last_name_filter . "%";
                $types .= "s";
            }
            if ($status_filter !== "") {
                $sql .= " AND status = ?";
                $params[] = $status_filter;
                $types .= "s";
            }

            $sql .= " ORDER BY " . $order_column . " " . $order_dir;
            $stmt = mysqli_prepare($conn, $sql);

            if ($stmt) {
                if (!empty($params)) {
                    mysqli_stmt_bind_param($stmt, $types, ...$params);
                }

                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);

                if (mysqli_num_rows($result) > 0) {
                    $eoi_rows = [];
                    $status_counts = ["New" => 0, "Current" => 0, "Final" => 0];

                    while ($row = mysqli_fetch_assoc($result)) {
                        $eoi_rows[] = $row;
                        $st = $row['status'] ?? '';
                        if (isset($status_counts[$st])) {
                            $status_counts[$st]++;
                        }
                    }

                    $summary_columns = ['EOInumber', 'job_ref', 'first_name', 'last_name', 'email', 'status'];

                    // Result & status summary bar (RWP-161)
                    echo "<p class='form-message' role='status'>"
                       . "Showing <strong>" . count($eoi_rows) . "</strong> matching EOI(s) &mdash; "
                       . "New: <strong>" . $status_counts['New'] . "</strong> | "
                       . "Current: <strong>" . $status_counts['Current'] . "</strong> | "
                       . "Final: <strong>" . $status_counts['Final'] . "</strong>"
                       . "</p>";

                    echo "<div class='table-wrap'>";
                    echo "<table class='data-table'>";
                    echo "<thead>
                            <tr>
                                <th>EOI #</th>
                                <th>Job Ref</th>
                                <th>First Name</th>
                                <th>Last Name</th>
                                <th>Email</th>
                                <th>Status</th>
                                <th>Full Application</th>
                            </tr>
                          </thead><tbody>";

                    foreach ($eoi_rows as $row) {
                        echo "<tr>";
                        echo "<td>" . e($row['EOInumber']) . "</td>";
                        echo "<td>" . e($row['job_ref']) . "</td>";
                        echo "<td>" . e($row['first_name']) . "</td>";
                        echo "<td>" . e($row['last_name']) . "</td>";
                        echo "<td>" . e($row['email']) . "</td>";
                        echo "<td><strong>" . e($row['status']) . "</strong></td>";
                        echo "<td><details><summary>View details</summary><ul>";

                        $has_extra = false;
                        foreach ($row as $col_name => $col_val) {
                            if (!in_array($col_name, $summary_columns, true) && $col_val !== null && trim((string)$col_val) !== '') {
                                $has_extra = true;
                                $label = ucwords(str_replace('_', ' ', $col_name));
                                if ($col_name === 'date_of_birth') {
                                    $col_val = date('d/m/Y', strtotime($col_val));   // show as dd/mm/yyyy
                                }
                                echo "<li><strong>" . e($label) . ":</strong> " . e((string)$col_val) . "</li>";
                            }
                        }
                        if (!$has_extra) {
                            echo "<li><em>No additional details provided.</em></li>";
                        }

                        echo "</ul></details></td>";
                        echo "</tr>";
                    }
                    echo "</tbody></table>";
                    echo "</div>";
                } else {
                    echo "<p>No Expressions of Interest found matching your criteria.</p>";
                }
                mysqli_stmt_close($stmt);
            } else {
                echo "<p>Error preparing database query.</p>";
            }
        }
        ?>
    </div>

    <!-- DUY'S SECTION (RWP-162) -->
    <section class="manage-actions" style="margin-top: 3rem; padding-top: 2rem; border-top: 2px solid var(--line);">
        <h2>Manager Actions</h2>

        <?php if ($msg !== ""): ?>
          <p class="form-message" role="status"><?php echo e($msg); ?></p>
        <?php endif; ?>

        <?php if ($error !== ""): ?>
          <p class="form-message" role="alert"><strong>Error:</strong> <?php echo e($error); ?></p>
        <?php endif; ?>

        <?php if ($confirm_count > 0): ?>
          <!-- Step 2 of delete: Confirmation box -->
          <div class="form-message" role="alert">
            <p>Are you sure you want to delete <strong><?php echo e($confirm_count); ?> EOI(s)</strong> for job <strong><?php echo e($confirm_ref); ?></strong>?</p>
            <form action="manage.php" method="POST">
              <input type="hidden" name="action" value="delete_confirm">
              <input type="hidden" name="delete_job_ref" value="<?php echo e($confirm_ref); ?>">
              <button type="submit" class="button">Yes, Delete</button>
              <a href="manage.php" class="button btn-clear">Cancel</a>
            </form>
          </div>
        <?php endif; ?>

        <!-- Form 1: Delete all EOIs for a job reference -->
        <form action="manage.php" method="POST" class="manage-action-form">
          <fieldset>
            <legend>Delete all EOIs for a job reference</legend>
            <input type="hidden" name="action" value="delete_check">
            <label for="delete_job_ref">Job Reference:</label>
            <input type="text" id="delete_job_ref" name="delete_job_ref" maxlength="5" placeholder="e.g. SCE01" required>
            <button type="submit" class="button">Delete EOIs</button>
          </fieldset>
        </form>

        <!-- Form 2: Change status of one EOI -->
        <form action="manage.php" method="POST" class="manage-action-form">
          <fieldset>
            <legend>Change the status of an EOI</legend>
            <input type="hidden" name="action" value="change_status">
            <label for="eoi_number">EOI Number:</label>
            <input type="number" id="eoi_number" name="eoi_number" min="1" placeholder="e.g. 3" required>
            <label for="new_status">New Status:</label>
            <select id="new_status" name="new_status" required>
              <option value="">-- Select status --</option>
              <?php foreach ($allowed_status as $s): ?>
                <option value="<?php echo e($s); ?>"><?php echo e($s); ?></option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="button">Update Status</button>
          </fieldset>
        </form>
    </section>
  </div>
</main>

<?php
if ($conn) mysqli_close($conn);
include "footer.inc";
?>