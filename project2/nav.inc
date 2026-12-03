<?php
/*
  nav.inc - shared header and main menu
  Author: Le Cong Binh (106419738)
  GenAI: Claude (Anthropic) wrote guide comments and reviewed my code; I wrote the code and fixed the issues found. Prompt: "Guide me through a menu built from an array, then review my code"
*/

// menu: file => link text
$nav_items = [
    "index.php" => "Home",
    "jobs.php"  => "Jobs",
    "apply.php" => "Apply",
    "about.php" => "About",
];

// current page gets aria-current="page"
$current_page = basename($_SERVER["SCRIPT_NAME"]);
?>
  <!-- Header and navigation bar -->
  <header class="site-header">
    <div class="container header-inner">

      <!-- Logo and company name -->
      <a class="brand" href="index.php">
        <img src="images/logo.svg" width="44" height="44" alt="">
        <span>Solstice Community Energy</span>
      </a>

      <nav class="main-nav" aria-label="Main">
        <ul>
<?php
foreach ($nav_items as $file => $label) {
    $current = ($file === $current_page) ? ' aria-current="page"' : "";
    echo "          <li><a href=\"$file\"$current>$label</a></li>\n";
}
?>
        </ul>
      </nav>

    </div>
  </header>
