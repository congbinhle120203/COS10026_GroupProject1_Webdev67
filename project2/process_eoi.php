<?php
/*
  Acknowledgements:
  Author: Pham Duc Duy (COS10026 Group G03 / Webdev67)
  Jira Task: RWP-155, RWP-156, RWP-157, RWP-158
  Target: process_eoi.php - Server-side EOI validation and MySQL insertion for Solstice Community Energy
  Enhancements:
  - Sticky form: saves validation errors and submitted values into $_SESSION before redirecting back to apply.php.
  - Duplicate check: prevents submitting multiple applications with the same email for the same job reference.
  References: PHP Manual (mysqli prepared statements, filter_var), Swinburne COS10026 Project Guidelines.

  GenAI Usage Disclosure:
  - Tool Used: Gemini
  - Prompt Used: "Prepared statement INSERT into the eoi table, duplicate email and job_ref check, and sticky form session handling in process_eoi.php."
  - Tool Used: Claude (Anthropic), for the required-skill check and the eoi_skills / DATE change. Prompt: "Move skills into eoi_skills and store date_of_birth as DATE"
*/
session_start();
// i. Block direct access if not POST or required field is missing
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: apply.php");
    exit();
}

$required_fields = [
    'job_reference', 'first_name', 'last_name', 'date_of_birth',
    'street_address', 'suburb_town', 'postcode', 'email', 'phone_numbers'
];
foreach ($required_fields as $field) {
    if (!isset($_POST[$field]) || !is_string($_POST[$field])) {
        header("Location: apply.php");
        exit();
    }
}
// optional fields must also be plain text (an array would cause a fatal error)
foreach (['gender', 'state', 'other_skills'] as $field) {
    if (isset($_POST[$field]) && !is_string($_POST[$field])) {
        header("Location: apply.php");
        exit();
    }
}

// ii. Use shared clean_input() and db_connect() from functions.inc
require_once "settings.php";
require_once "functions.inc";

$job_ref        = strtoupper(clean_input($_POST['job_reference']));
$first_name     = clean_input($_POST['first_name']);
$last_name      = clean_input($_POST['last_name']);
$date_of_birth  = clean_input($_POST['date_of_birth']);
$gender         = isset($_POST['gender']) ? clean_input($_POST['gender']) : "";
$street_address = clean_input($_POST['street_address']);
$suburb_town    = clean_input($_POST['suburb_town']);
$state          = isset($_POST['state']) ? clean_input($_POST['state']) : "";
$postcode       = clean_input($_POST['postcode']);
$email          = trim(stripslashes($_POST['email']));   // raw value: escaped only when printed
$phone          = clean_input($_POST['phone_numbers']);
$other_skills   = isset($_POST['other_skills']) ? trim(stripslashes($_POST['other_skills'])) : "";   // raw value: escaped only when printed

$skills_list = [];
if (isset($_POST['skills']) && is_array($_POST['skills'])) {
    foreach ($_POST['skills'] as $s) {
        if (is_string($s)) {
            $skills_list[] = clean_input($s);
        }
    }
}
// keep only the skills offered on the form, once each
$skills_list = array_values(array_unique(array_intersect($skills_list, ['html', 'css', 'js'])));

// iii. Check every Part 1 rule on the server
$errors = [];

// at least one skill must be ticked
if (empty($skills_list)) {
    $errors[] = "Please select at least one skill.";
}

$job_ref_valid_format = true;
if (!preg_match("/^[A-Za-z0-9]{5}$/", $job_ref)) {
    $errors[] = "Job Reference must be exactly 5 alphanumeric characters.";
    $job_ref_valid_format = false;
}

if (!preg_match("/^[A-Za-z]{1,20}$/", $first_name)) {
    $errors[] = "First Name must be 1 to 20 alphabetical characters.";
}

if (!preg_match("/^[A-Za-z]{1,20}$/", $last_name)) {
    $errors[] = "Last Name must be 1 to 20 alphabetical characters.";
}

if (!preg_match("/^(\d{2})\/(\d{2})\/(\d{4})$/", $date_of_birth, $m) || !checkdate((int)$m[2], (int)$m[1], (int)$m[3])) {
    $errors[] = "Date of Birth must be a valid date in dd/mm/yyyy format.";
} else {
    $dob = DateTime::createFromFormat('d/m/Y', $date_of_birth);
    if ($dob > new DateTime()) {
        $errors[] = "Date of Birth cannot be in the future.";
    } else {
        $age = $dob->diff(new DateTime())->y;
        if ($age < 15 || $age > 80) {
            $errors[] = "Age must be between 15 and 80.";
        }
    }
}

if (!in_array($gender, ['male', 'female', 'other'], true)) {
    $errors[] = "Gender is required.";
}

if (!preg_match("/^[A-Za-z0-9\s,\.\-\/]{1,40}$/", $street_address)) {
    $errors[] = "Street Address must be 1 to 40 valid characters.";
}

if (!preg_match("/^[A-Za-z0-9\s,\.\-\/]{1,40}$/", $suburb_town)) {
    $errors[] = "Suburb/Town must be 1 to 40 valid characters.";
}

$state_postcodes = [
    'vic' => ['3', '8'],
    'nsw' => ['1', '2'],
    'qld' => ['4', '9'],
    'nt'  => ['0'],
    'wa'  => ['6'],
    'sa'  => ['5'],
    'tas' => ['7'],
    'act' => ['0']
];

if (!isset($state_postcodes[$state])) {
    $errors[] = "State is required.";
} elseif (!preg_match("/^\d{4}$/", $postcode) || !in_array($postcode[0], $state_postcodes[$state], true)) {
    $errors[] = "Postcode must be 4 digits and match the selected state.";
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Email must be a valid email address.";
}

if (!preg_match("/^\d{8,12}$/", $phone)) {
    $errors[] = "Phone Numbers must be 8 to 12 digits.";
}

// Database operations (guarded against stopped MySQL to avoid Fatal errors)
$eoi_number = null;
$conn = db_connect($host, $user, $pwd, $sql_db);

if (!$conn) {
    $errors[] = "Database connection unavailable. Please try again later.";
} else {
    // Verify job reference exists in jobs table
    if ($job_ref_valid_format) {
        $stmt_job = mysqli_prepare($conn, "SELECT job_ref FROM jobs WHERE job_ref = ?");
        if ($stmt_job) {
            mysqli_stmt_bind_param($stmt_job, "s", $job_ref);
            mysqli_stmt_execute($stmt_job);
            mysqli_stmt_store_result($stmt_job);
            if (mysqli_stmt_num_rows($stmt_job) === 0) {
                $errors[] = "Job Reference does not exist in jobs.";
            }
            mysqli_stmt_close($stmt_job);
        } else {
            $errors[] = "Unable to verify Job Reference in the database.";
        }
    }

    // iv. Create eoi table if not exists
    if (empty($errors)) {
        $create_sql = "CREATE TABLE IF NOT EXISTS eoi (
            EOInumber INT AUTO_INCREMENT PRIMARY KEY,
            job_ref VARCHAR(5) NOT NULL,
            first_name VARCHAR(20) NOT NULL,
            last_name VARCHAR(20) NOT NULL,
            date_of_birth DATE NOT NULL,
            gender VARCHAR(10) NOT NULL,
            street_address VARCHAR(40) NOT NULL,
            suburb_town VARCHAR(40) NOT NULL,
            state VARCHAR(3) NOT NULL,
            postcode VARCHAR(4) NOT NULL,
            email VARCHAR(100) NOT NULL,
            phone VARCHAR(12) NOT NULL,
            other_skills TEXT,
            status ENUM('New','Current','Final') DEFAULT 'New'
        ) ENGINE=InnoDB";
        mysqli_query($conn, $create_sql);
        mysqli_query($conn, "CREATE TABLE IF NOT EXISTS eoi_skills (
            EOInumber INT NOT NULL,
            skill VARCHAR(20) NOT NULL,
            PRIMARY KEY (EOInumber, skill),
            FOREIGN KEY (EOInumber) REFERENCES eoi(EOInumber) ON DELETE CASCADE
        ) ENGINE=InnoDB");

    // Enhancement: block duplicate applications (same email + same job)
        $stmt_dup = mysqli_prepare($conn, "SELECT EOInumber FROM eoi WHERE email = ? AND job_ref = ?");
        if ($stmt_dup) {
            mysqli_stmt_bind_param($stmt_dup, "ss", $email, $job_ref);
            mysqli_stmt_execute($stmt_dup);
            mysqli_stmt_store_result($stmt_dup);
            if (mysqli_stmt_num_rows($stmt_dup) > 0) {
                $errors[] = "You have already applied for job $job_ref with this email.";
            }
            mysqli_stmt_close($stmt_dup);
        }
    }

    // v. INSERT with prepared statement only if no errors (including duplicate check)
    if (empty($errors)) {
        // dd/mm/yyyy from the form -> yyyy-mm-dd for the DATE column
        $dob_sql = DateTime::createFromFormat('d/m/Y', $date_of_birth)->format('Y-m-d');
        $stmt = mysqli_prepare($conn, "INSERT INTO eoi (job_ref, first_name, last_name, date_of_birth, gender, street_address, suburb_town, state, postcode, email, phone, other_skills) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        if ($stmt) {
            // one transaction: the EOI and its skills are saved together or not at all
            mysqli_begin_transaction($conn);
            mysqli_stmt_bind_param($stmt, "ssssssssssss", $job_ref, $first_name, $last_name, $dob_sql, $gender, $street_address, $suburb_town, $state, $postcode, $email, $phone, $other_skills);
            if (mysqli_stmt_execute($stmt)) {
                $new_id = mysqli_insert_id($conn);
                // one row per skill in eoi_skills
                $skills_ok = false;
                $stmt_skill = mysqli_prepare($conn, "INSERT INTO eoi_skills (EOInumber, skill) VALUES (?, ?)");
                if ($stmt_skill) {
                    $skills_ok = true;
                    foreach ($skills_list as $skill) {
                        mysqli_stmt_bind_param($stmt_skill, "is", $new_id, $skill);
                        if (!mysqli_stmt_execute($stmt_skill)) {
                            $skills_ok = false;
                            break;
                        }
                    }
                    mysqli_stmt_close($stmt_skill);
                }
                if ($skills_ok) {
                    mysqli_commit($conn);
                    $eoi_number = $new_id;
                } else {
                    mysqli_rollback($conn);
                    $errors[] = "Failed to save your skills. Please try again.";
                }
            } else {
                mysqli_rollback($conn);
                $errors[] = "Failed to save your application. Please try again.";
            }
            mysqli_stmt_close($stmt);
        } else {
            $errors[] = "Failed to prepare database statement.";
        }
    }

    mysqli_close($conn);
}

// Enhancement: sticky form - send errors and old input back to apply.php
if (!empty($errors)) {
    $_SESSION['eoi_errors'] = $errors;
    $_SESSION['eoi_old']    = $_POST;
    header("Location: apply.php");
    exit();
}

$page_title       = "EOI Confirmation";
$page_description = "Expression of Interest submission status.";
$page_author      = "Pham Duc Duy";
$body_class       = "page-apply";

include "header.inc";
include "nav.inc";
?>

  <main id="main">
    <div class="container page-section">
      <?php if (empty($errors) && $eoi_number !== null): ?>
        <h1 class="page-intro">Application Submitted</h1>
        <div class="form-message2">
          <p>Application submitted. Your EOI number is: <strong><?php echo $eoi_number; ?></strong></p>
        </div>
        <p><a class="button" href="jobs.php">Back to Jobs</a></p>
      <?php else: ?>
        <h1 class="page-intro">Submission Failed</h1>
        <div class="form-message">
          <ul>
            <?php foreach ($errors as $error): ?>
              <li><?php echo htmlspecialchars($error); ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <p><a class="button" href="apply.php">Back to Apply</a></p>
      <?php endif; ?>
    </div>
  </main>

<?php include "footer.inc"; ?>