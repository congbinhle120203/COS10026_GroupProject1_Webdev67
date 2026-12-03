<?php
/*
  functions.inc - shared helper functions
  Author: Le Cong Binh (106419738)
  GenAI: Claude (Anthropic) wrote guide comments and reviewed my code; I wrote the code and fixed the issues found. Prompt: "Guide me through shared database and escaping helpers, then review my code"
*/

// Connect to MySQL; returns false instead of a fatal error if MySQL is down
function db_connect($host, $user, $pwd, $sql_db)
{
    mysqli_report(MYSQLI_REPORT_OFF);
    $conn = @mysqli_connect($host, $user, $pwd, $sql_db);
    if ($conn) {
        mysqli_set_charset($conn, "utf8mb4");
    }
    return $conn;
}

// SELECT with no user input -> array of rows (null on error)
function db_fetch_rows($conn, $sql)
{
    if (!$conn) {
        return null;
    }
    $result = mysqli_query($conn, $sql);
    if (!$result) {
        return null;
    }
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    mysqli_free_result($result);
    return $rows;
}

// Clean user input (trim, stripslashes, htmlspecialchars)
function clean_input($data)
{
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Escape output (XSS)
function e($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES, "UTF-8");
}

// 5.0 -> "5", 12.5 -> "12.5"
function format_number($number)
{
    return rtrim(rtrim(number_format((float) $number, 1), "0"), ".");
}
?>
