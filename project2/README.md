# Solstice Community Energy Careers: Project Part 2

**COS10026 Applied Web Project, Part 2 (Server-Side & Dynamic Web Programming) | Group Webdev67 | Industry G03**

Part 2 turns the static Part 1 website into a dynamic PHP and MySQL website. Part 1 is kept unchanged in [`../project1/`](../project1/); Part 2 lives in this `project2/` folder, as the brief requires.

> The company, people, job listings and figures are **fictional** and were created for a university assessment.

---

## 1. Run it on your computer (XAMPP)

1. Copy the `project2` folder into `C:\xampp\htdocs\` (Windows) or `/Applications/XAMPP/htdocs/` (Mac).
2. Open the XAMPP Control Panel and **Start Apache and MySQL**.
3. Go to `http://localhost/phpmyadmin` → **Import** → choose `project2/database/webdev67_db.sql` → **Go**.
   This creates the database `webdev67_db` and its tables.
4. Open `http://localhost/project2/index.php`.

The connection details are in `settings.php` (`localhost`, user `root`, **no password**, database `webdev67_db`).

---

## 2. Folder structure

```
project2/
├── index.php        Home page: statistics, facilities, featured roles, FAQ from MySQL  (Binh)
├── search.php       Job search for the home page and jobs page search bars           (Binh)
├── jobs.php         Job descriptions from the jobs tables                             (Huy)
├── apply.php        Application form, posts to process_eoi.php                       (Duy)
├── process_eoi.php  Server-side validation, saves an EOI, shows the EOI number       (Duy)
├── manage.php       Manager page: list, filter and sort EOIs (Huy); delete and status (Duy)
├── about.php        Team members, quotes and contributions from MySQL (JOIN)         (An)
├── login.php        Staff login page to the manage page                              (An)
├── logout.php       Log out for the manage page that returns to the log in page      (An)
├── header.inc       <head> and opening <body>, set by page variables
├── nav.inc          Logo, company name and menu (current page marked automatically)
├── footer.inc       Footer with Jira and GitHub links
├── functions.inc    Shared helpers: db_connect, db_fetch_rows, clean_input, e
├── settings.php     Database connection settings
├── .htaccess        Blocks direct access to .inc, .sql and .md files; no folder listing
├── TODO.md          Task list and review notes used during Part 2 (all done)
├── database/
│   └── webdev67_db.sql   Creates the database, tables and starting data
├── images/          Images used in page content
└── styles/
    ├── style.css    One shared stylesheet, split into owned sections
    └── images/      Images used by the CSS
```



---

## 3. How a page is built

Every page sets a few variables, then includes the shared template:

```php
<?php
$page_title = "Home";            // used in <title>
$body_class = "page-home";       // scopes the page's CSS section
include "header.inc";            // <!DOCTYPE html> ... <body>
include "nav.inc";               // site header and menu
?>
  <main id="main"> ... page content ... </main>
<?php include "footer.inc"; ?>   // footer, </body></html>
```

Pages that use the database also add:

```php
require_once "settings.php";     // $host, $user, $pwd, $sql_db
require_once "functions.inc";
$conn = db_connect($host, $user, $pwd, $sql_db);   // false if MySQL is down
```

---

## 4. Database tables

| Table | Used by | Owner |
|---|---|---|
| `company_stats` | Home page statistics | Binh |
| `facilities` | Home page facilities table (total from `SUM(capacity_mw)`) | Binh |
| `faqs` | Home page FAQ | Binh |
| `jobs` | Home page featured roles, `search.php`, `jobs.php` | core fields Binh, page Huy |
| `job_responsibilities`, `job_requirements` | `jobs.php`, `search.php` (one job has many items, `job_ref` foreign key) | Huy |
| `eoi`, `eoi_skills` | `process_eoi.php` (creates them if missing), `manage.php` (one EOI has many skills, `EOInumber` foreign key) | Duy |
| `users` | Login for `manage.php` | An |
| `members`, `member_tasks`, `quotes` | `about.php` member contributions | An |

To add or change a table, edit `database/webdev67_db.sql` by hand in your own section, import it to test, and commit only that file. Do not paste a phpMyAdmin export over it. The submitted file is this hand-written script, tested by importing it into an empty database.

---

## 5. Security in Binh's pages

| Risk | What we do |
|---|---|
| SQL injection | `search.php` uses a prepared statement (`mysqli_prepare` with `?`); sort order comes from an allow-list |
| HTML/JavaScript injection | Every database value and user input is printed through `e()` (`htmlspecialchars`) |
| Bad input | The search term is checked on the server only: trimmed, slashes removed, length 2 to 50, allowed characters |
| Fatal errors showing file paths | `db_connect()` turns off mysqli exceptions so pages show a friendly message when MySQL is down |
| Template source code | `.htaccess` refuses direct requests for `.inc`, `.sql` and `.md` files and turns off folder listing (tested on Apache: 403) |
| Broken Vietnamese text | The SQL file starts with `SET NAMES utf8mb4` so it imports correctly from phpMyAdmin or the command line |

---

## 6. Enhancements (beyond the brief)

| Enhancement | Where | Owner |
|---|---|---|
| Multi-word job search that also searches responsibilities and requirements (subqueries), with sorting and highlighted matches | `search.php` | Binh |
| Home page values calculated in SQL (`SUM`, `COUNT`); page still loads with a notice if MySQL is down | `index.php`, `functions.inc` | Binh |
| `.htaccess` blocks direct access to `.inc`, `.sql` and `.md` files | `.htaccess` | Binh |
| Number of applications shown on each job; search bar on the Jobs page | `jobs.php` | Huy |
| Status filter, sort direction, results summary by status, details view for each EOI | `manage.php` | Huy |
| Sticky form after an error, duplicate application check, postcode must match the state | `apply.php`, `process_eoi.php` | Duy |
| Skills stored in `eoi_skills` (one row per skill) and date of birth stored as `DATE`, so the database is in 3NF | `process_eoi.php`, `manage.php`, SQL | Duy |
| Account locks for 2 minutes after 3 wrong passwords; session ID regenerated after login | `login.php` | An |
| About table normalised into `members`, `quotes` and `member_tasks` (1NF) | `about.php`, SQL | An |

---

## 7. Feedback addressed

Feedback from our tutor at the Week 11 interview, and what we changed:

| Feedback | What we did |
|---|---|
| Jira looked like it was filled in after the work | Held a kickoff meeting on 26/11 and planned the remaining Part 2 tasks before starting (RWP-159 to RWP-164), each with an owner and a due date |
| Pull requests were merged by their own author | Review pairs (Binh with Huy, Duy with An); most pull requests after 26/11 were reviewed and merged by the partner |
| `manage.php` was missing | Built by Huy (listing, filters, sorting) and Duy (delete, status), behind An's login |
| Too much of the work was done by one person | Each member owns pages and at least one enhancement (section 6) |
| The about table could be normalised | An split it into three tables so every cell holds one value |

---

## 8. Team

| Member | Student ID | Part 2 work |
|---|---|---|
| **Le Cong Binh** (Team Leader) | 106419738 | Folder structure, shared includes, `settings.php`, `functions.inc`, database script, `index.php`, `search.php` |
| **Bach Gia Huy** | 106395993 | `jobs.php` (with search bar), `job_responsibilities` and `job_requirements` tables, `manage.php` listing, filters, sorting, status summary and details view |
| **Pham Duc Duy** | 106684662 | `apply.php`, `process_eoi.php`, `eoi` and `eoi_skills` tables, `manage.php` delete and status change |
| **Vu Duc Thai An** | 106909446 | `users` table, `login.php`, `logout.php`, `about.php` and its normalised tables (`members`, `quotes`, `member_tasks`) |

Project board (Jira, key `RWP`, label `part2`): https://defesttosiro.atlassian.net/jira/software/projects/RWP/boards/2/backlog

---

## 9. Acknowledgements

- GenAI: some Part 2 code was assisted by Claude (Anthropic) or Gemini (Google), then reviewed and tested by the team. Each of those files names the tool and the prompt in its top comment.
- Company concept inspired by public solar and energy company websites. No text or images were copied.
