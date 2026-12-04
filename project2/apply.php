<?php
/*
  Acknowledgements:
  Author: Pham Duc Duy (COS10026 Group G03 / Webdev67)
  Jira Task: RWP-155, RWP-156
  Target: apply.php - Job Application Form for Solstice Community Energy
  Enhancement: sticky form - when process_eoi.php finds errors, it stores the
  errors and the typed values in $_SESSION and sends the user back here.
  References: W3C HTML5 Specification, MDN Web Docs, Swinburne COS10026 Project Guidelines.

  GenAI Usage Disclosure:
  - Tool Used: Gemini
  - Prompt Used: "Guide to convert apply.html to apply.php with sticky form helpers using $_SESSION to repopulate text inputs, radio buttons, checkboxes, and select options after validation errors."
*/

$page_title       = "Apply";
$page_description = "Apply for a role at Solstice Community Energy, a fictional renewable energy company.";
$page_author      = "Pham Duc Duy";
$body_class       = "page-apply";

// Enhancement: sticky form. Read errors and old input once, then clear them
session_start();
$form_errors = $_SESSION['eoi_errors'] ?? [];
$old         = $_SESSION['eoi_old'] ?? [];
unset($_SESSION['eoi_errors'], $_SESSION['eoi_old']);

// Old value of a text field, escaped for HTML
function old($key, $default = '') {
    global $old;
    $value = $old[$key] ?? $default;
    return is_string($value) ? htmlspecialchars($value) : '';
}

// Print "checked" for a radio button if it was chosen before
function checked_if($key, $value) {
    global $old;
    if (($old[$key] ?? '') === $value) {
        echo 'checked';
    }
}

// Print "checked" for a skills[] checkbox if it was ticked before
function skill_checked($value) {
    global $old;
    $skills = (isset($old['skills']) && is_array($old['skills'])) ? $old['skills'] : [];
    if (in_array($value, $skills, true)) {
        echo 'checked';
    }
}

$states    = ['vic', 'nsw', 'qld', 'nt', 'wa', 'sa', 'tas', 'act'];
$old_state = $old['state'] ?? '';

include "header.inc";
include "nav.inc";
?>

  <main id="main">
    <div class="container page-section">
      <div class="header_card">
        <h1>Apply now</h1>
        <p class="subtitle">Apply for a position at Solstice Community Energy. Complete our easy online application form to join our team in delivering sustainable renewable energy solutions across Australia.</p>
      </div>
      <?php if (!empty($form_errors)): ?>
        <div class="form-message">
          <ul>
            <?php foreach ($form_errors as $err): ?>
              <li><?php echo htmlspecialchars($err); ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>
      <form action="process_eoi.php" method="post" class="apply_form" novalidate>
        <fieldset class="information">
          <legend id="title_form">Personal Information</legend>

          <p class="full-width">
            <label for="job_reference">Job Reference <span class="required">*</span></label>
            <input type="text" id="job_reference" name="job_reference" value="<?php echo old('job_reference', $_GET['ref'] ?? ''); ?>" placeholder="Ex: 'SCE01' or 'SCE02'...">
          </p>

          <p>
            <label for="first_name">First Name <span class="required">*</span></label>
            <input type="text" id="first_name" name="first_name" value="<?php echo old('first_name'); ?>">
          </p>

          <p>
            <label for="last_name">Last Name <span class="required">*</span></label>
            <input type="text" id="last_name" name="last_name" value="<?php echo old('last_name'); ?>">
          </p>

          <p>
            <label for="date_of_birth">Date of Birth <span class="required">*</span></label>
            <input type="text" id="date_of_birth" name="date_of_birth" value="<?php echo old('date_of_birth'); ?>" placeholder="dd/mm/yyyy">
          </p>

          <fieldset class="gender_form">
            <legend>Gender <span class="required">*</span></legend>
            <label for="male"><input type="radio" id="male" name="gender" value="male" <?php checked_if('gender', 'male'); ?>>Male</label>
            <label for="female"><input type="radio" id="female" name="gender" value="female" <?php checked_if('gender', 'female'); ?>>Female</label>
            <label for="other"><input type="radio" id="other" name="gender" value="other" <?php checked_if('gender', 'other'); ?>>Other</label>
          </fieldset>

          <p class="full-width">
            <label for="street_address">Street Address <span class="required">*</span></label>
            <input type="text" id="street_address" name="street_address" value="<?php echo old('street_address'); ?>">
          </p>

          <p>
            <label for="suburb_town">Suburb/Town <span class="required">*</span></label>
            <input type="text" id="suburb_town" name="suburb_town" value="<?php echo old('suburb_town'); ?>">
          </p>

          <p>
            <label for="state">State <span class="required">*</span></label>
            <select id="state" name="state">
              <option value="" disabled <?php if (!in_array($old_state, $states, true)) echo 'selected'; ?>>Select a state</option>
              <?php foreach ($states as $s): ?>
                <option value="<?php echo $s; ?>" <?php if ($old_state === $s) echo 'selected'; ?>><?php echo strtoupper($s); ?></option>
              <?php endforeach; ?>
            </select>
          </p>

          <p>
            <label for="postcode">Postcode <span class="required">*</span></label>
            <input type="text" id="postcode" name="postcode" value="<?php echo old('postcode'); ?>">
          </p>

          <p>
            <label for="email">Email <span class="required">*</span></label>
            <input type="text" id="email" name="email" value="<?php echo old('email'); ?>" placeholder="name@example.com">
          </p>

          <p>
            <label for="phone_numbers">Phone Numbers <span class="required">*</span></label>
            <input type="text" id="phone_numbers" name="phone_numbers" value="<?php echo old('phone_numbers'); ?>" placeholder="Ex: 0123456789">
          </p>

          <fieldset class="skills_form">
            <legend>Skills</legend>
            <label for="html"><input type="checkbox" id="html" name="skills[]" value="html" <?php skill_checked('html'); ?>>HTML</label>
            <label for="css"><input type="checkbox" id="css" name="skills[]" value="css" <?php skill_checked('css'); ?>>CSS</label>
            <label for="js"><input type="checkbox" id="js" name="skills[]" value="js" <?php skill_checked('js'); ?>>Javascript</label>
            <label for="python"><input type="checkbox" id="python" name="skills[]" value="python" <?php skill_checked('python'); ?>>Python</label>
            <label for="sql"><input type="checkbox" id="sql" name="skills[]" value="sql" <?php skill_checked('sql'); ?>>SQL</label>

            <p class="full-width">
              <label for="other_skills">Other Skills</label>
              <textarea id="other_skills" name="other_skills" placeholder="Write any other skills here..."><?php echo old('other_skills'); ?></textarea>
            </p>
          </fieldset>

        </fieldset>

        <input type="submit" name="submit" id="submit" value="Apply">
        <input type="reset" name="reset" id="reset" value="Reset">
      </form>
    </div>
  </main>

<?php include "footer.inc"; ?>