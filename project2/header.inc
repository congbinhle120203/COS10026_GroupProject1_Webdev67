<?php
/*
  header.inc - shared <head> and start of <body>
  Author: Le Cong Binh (106419738)
  Set $page_title, $page_description, $page_author, $body_class (and $page_css) before including.
  GenAI: Claude (Anthropic) wrote guide comments and reviewed my code; I wrote the code and fixed the issues found. Prompt: "Guide me through a shared page template with includes, then review my code"
*/

// defaults if a page did not set them
$page_title       = $page_title ?? "Home";
$page_description = $page_description ?? "Careers at Solstice Community Energy, a fictional renewable energy company.";
$page_author      = $page_author ?? "Group Webdev67";
$body_class       = $body_class ?? "";
$page_css         = $page_css ?? "";
?>
<!DOCTYPE html>
<html lang="en-AU">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo htmlspecialchars($page_title); ?> | Solstice Community Energy Careers</title>
  <meta name="description" content="<?php echo htmlspecialchars($page_description); ?>">
  <meta name="author" content="<?php echo htmlspecialchars($page_author); ?>">
  <meta name="theme-color" content="#2c5e4f">
  <link rel="icon" type="image/svg+xml" href="images/logo.svg">
  <link rel="stylesheet" href="styles/style.css">
<?php if ($page_css !== "") { ?>
  <!-- Embedded CSS for this page only -->
  <style>
<?php echo $page_css . "\n"; ?>
  </style>
<?php } ?>
</head>

<body class="<?php echo htmlspecialchars($body_class); ?>">

  <!-- Skip link for keyboard and screen reader users -->
  <a class="skip-link" href="#main">Skip to main content</a>
