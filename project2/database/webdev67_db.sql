-- ==========================================================================
-- webdev67_db.sql - group database for COS10026 Project Part 2 (Webdev67)
--
-- HOW TO IMPORT: XAMPP -> start Apache and MySQL -> http://localhost/phpmyadmin
-- -> tab "Import" -> choose this file -> Go. (Or paste it into the SQL tab.)
-- Running it again resets only the tables in this file.
--
-- SECTIONS (each member adds their own tables in their section)
--   1. Database                                   (Binh)
--   2. Home page tables: company_stats, facilities, faqs   (Binh)
--   3. jobs, job_responsibilities, job_requirements      (Binh core, Huy lists)
--   4. eoi table          -> Duy  (process_eoi.php also creates it in code)
--   5. users table        -> manage.php / login owner
--   6. members, quotes, member_tasks tables  -> An
--
-- HOW TO ADD YOUR TABLE: git pull, then edit THIS file by hand in your
-- section (DROP TABLE IF EXISTS, CREATE TABLE, INSERT). Import it to test,
-- then commit only this file. Do not paste a phpMyAdmin export over it:
-- that would remove other members' tables or add test rows.
-- This hand-written file is the one we submit (tested on an empty database).
--
-- GenAI: Claude (Anthropic) wrote guide comments and reviewed my SQL; I wrote the tables and data. Prompt: "Guide me through the home page and jobs tables, then review my SQL"
-- ==========================================================================


-- 1. DATABASE ---------------------------------------------------------------
-- Read this file as UTF-8 so Vietnamese text (about table) is stored correctly
-- even when it is imported from the MySQL command line, not only phpMyAdmin.
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS webdev67_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE webdev67_db;


-- 2. HOME PAGE TABLES (index.php) -------------------------------------------

-- Figures shown in the "About Our Mission" stat boxes
DROP TABLE IF EXISTS company_stats;
CREATE TABLE company_stats (
  stat_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  stat_value VARCHAR(20)  NOT NULL,          -- text, e.g. "2,400+" or "24.8 MW"
  stat_label VARCHAR(50)  NOT NULL,
  sort_order TINYINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (stat_id)
) ENGINE=InnoDB;

INSERT INTO company_stats (stat_value, stat_label, sort_order) VALUES
  ('2,400+',  'Member-Owners',      1),
  ('5,900+',  'Homes Powered',      3),
  ('2035',    'Net Zero Target',    4);
-- "Installed Capacity" is not stored here: index.php works it out with
-- SUM(capacity_mw) from the facilities table, so it can never be out of date.

-- Facilities table on the home page. capacity_mw is a number so SQL can add it up.
DROP TABLE IF EXISTS facilities;
CREATE TABLE facilities (
  facility_id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  state         VARCHAR(30)  NOT NULL,
  facility_name VARCHAR(60)  NOT NULL,
  technology    VARCHAR(40)  NOT NULL,
  capacity_mw   DECIMAL(6,1) NOT NULL,       -- power, e.g. 12.5
  storage_mwh   DECIMAL(6,1) NULL,           -- energy stored, batteries only
  PRIMARY KEY (facility_id)
) ENGINE=InnoDB;

INSERT INTO facilities (state, facility_name, technology, capacity_mw, storage_mwh) VALUES
  ('Victoria',        'Riverside Solar Farm',      'Solar PV',        12.5, NULL),
  ('Victoria',        'Hilltop Community Battery', 'Battery Storage',  5.0, 10.0),
  ('New South Wales', 'Valley Rooftop Program',    'Rooftop Solar',    4.2, NULL),
  ('New South Wales', 'Coastal Microgrid',         'Solar & Battery',  3.1, NULL);

-- Frequently asked questions on the home page
DROP TABLE IF EXISTS faqs;
CREATE TABLE faqs (
  faq_id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  question   VARCHAR(150) NOT NULL,
  answer     TEXT         NOT NULL,
  sort_order TINYINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (faq_id)
) ENGINE=InnoDB;

INSERT INTO faqs (question, answer, sort_order) VALUES
  ('What experience do I need?',
   'Each role on the Jobs page lists essential and preferable requirements, including years of experience. If you meet the essentials, we encourage you to apply.', 1),
  ('Where will I work?',
   'Our teams are based in Hawthorn (Melbourne) and Bendigo, with hybrid options so you can split your week between the office and home.', 2),
  ('Can I apply for more than one role?',
   'You can. Submit one application form for each job reference number.', 3),
  ('What happens after I apply?',
   'You receive an EOI number straight away. Our HR team reviews every application and moves it from New to Current when you are shortlisted.', 4),
  ('How is my application data stored?',
   'Your application is saved in our database and can only be viewed by HR staff after they log in. Staff passwords are stored as secure hashes, and we only use your details to assess your application.', 5);


-- 3. JOBS TABLE (core fields) -----------------------------------------------
-- Used by index.php (featured roles) and search.php. Owner of jobs.php (Huy)
-- can add columns and the responsibilities / requirements tables.
-- GenAI: assisted by Gemini, reviewed and tested by me. Prompt: "Draft foreign-key SQL schemas for job_responsibilities and job_requirements referencing jobs(job_ref)."
DROP TABLE IF EXISTS job_responsibilities;
DROP TABLE IF EXISTS job_requirements;
DROP TABLE IF EXISTS jobs;
CREATE TABLE jobs (
  job_ref     CHAR(5)       NOT NULL,        -- 5-character reference, e.g. SCE01
  title       VARCHAR(100)  NOT NULL,
  location    VARCHAR(100)  NOT NULL,
  salary_min  INT UNSIGNED  NOT NULL,        -- yearly, AUD
  salary_max  INT UNSIGNED  NOT NULL,
  super_rate  DECIMAL(4,1)  NOT NULL DEFAULT 10.5,
  reports_to  VARCHAR(100)  NOT NULL,
  summary     VARCHAR(255)  NOT NULL,        -- one-line preview for cards
  overview    TEXT          NOT NULL,        -- "Role Overview" paragraph
  is_featured BOOLEAN       NOT NULL DEFAULT FALSE,
  posted_date DATE          NOT NULL,
  PRIMARY KEY (job_ref)
) ENGINE=InnoDB;

INSERT INTO jobs (job_ref, title, location, salary_min, salary_max, super_rate, reports_to, summary, overview, is_featured, posted_date) VALUES
  ('SCE01', 'Full-Stack Energy Data Developer', 'Melbourne, Bendigo, Vic (Hybrid)',
   84000, 106400, 10.5, 'Lead Software Architect',
   'Build accessible portals and live dashboards that help community members follow their solar power.',
   'Design and maintain web applications and real-time telemetry dashboards that empower local households and energy co-ops to monitor solar generation, battery state-of-charge, and wholesale tariff optimisation.',
   TRUE, '2026-10-20'),
  ('SCE02', 'Grid Integration & SCADA Systems Analyst', 'Melbourne, Vic (Hybrid)',
   92000, 115000, 10.5, 'Head of Grid & Digital Operations',
   'Connect and monitor community batteries so regional networks stay reliable and secure.',
   'Lead the digital integration, SCADA telemetry configuration, and cybersecurity compliance of 5MWh-20MWh community battery energy storage systems (BESS) across regional distribution networks.',
   TRUE, '2026-10-20'),
  ('SCE03', 'Junior Web Support Officer', 'Bendigo, Vic',
   62000, 72000, 10.5, 'Digital Services Team Lead',
   'Keep our member portal running smoothly and help members who have trouble logging in or reading their energy data.',
   'Support the day-to-day running of the member portal and careers website, fix content and layout issues, and answer technical questions from members and staff. This is an entry-level role with structured training and mentoring from senior developers.',
   FALSE, '2026-11-01'),
  ('SCE04', 'Energy Data Analyst', 'Hawthorn, Vic (Hybrid)',
   88000, 110000, 10.5, 'Head of Grid & Digital Operations',
   'Turn solar and battery data into clear reports that help the co-op plan new community projects.',
   'Analyse generation, storage and consumption data from our solar farms and community batteries, build dashboards for members and the board, and forecast demand to guide where the co-op invests next.',
   TRUE, '2026-11-15');



-- 1. Key Responsibilities Table
CREATE TABLE job_responsibilities (
  item_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  job_ref    CHAR(5)      NOT NULL,
  sort_order TINYINT UNSIGNED NOT NULL DEFAULT 1,
  item_text  TEXT         NOT NULL,
  PRIMARY KEY (item_id),
  FOREIGN KEY (job_ref) REFERENCES jobs(job_ref) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO job_responsibilities (job_ref, sort_order, item_text) VALUES
  ('SCE01', 1, 'Build responsive, WCAG-accessible customer portals for community microgrid members.'),
  ('SCE01', 2, 'Ingest smart-meter and inverter MQTT telemetry streams into cloud time-series databases.'),
  ('SCE01', 3, 'Collaborate with grid engineers to visualise community battery dispatch schedules.'),
  ('SCE01', 4, 'Maintain automated CI/CD pipelines, API documentation, and unit test coverage.'),

  ('SCE02', 1, 'Configure and test DNP3, Modbus, and IEC 61850 communications between site controllers and control room SCADA.'),
  ('SCE02', 2, 'Monitor real-time inverter and battery management system (BMS) diagnostics to maximise system uptime.'),
  ('SCE02', 3, 'Automate regulatory reporting and grid performance validation using Python scripts.'),
  ('SCE02', 4, 'Coordinate secure remote-access protocols and network segmentation with the cloud infrastructure team.'),

  ('SCE03', 1, 'Update pages and fix layout or accessibility issues on the member portal and careers website.'),
  ('SCE03', 2, 'Answer support requests from members about logging in and reading their energy data.'),
  ('SCE03', 3, 'Test new features on desktop and mobile before release and report bugs clearly.'),
  ('SCE03', 4, 'Keep help pages and internal how-to guides up to date.'),

  ('SCE04', 1, 'Clean and combine data from solar farms, community batteries and smart meters.'),
  ('SCE04', 2, 'Build dashboards and monthly reports for members and the board.'),
  ('SCE04', 3, 'Forecast energy demand to help plan new solar and battery projects.'),
  ('SCE04', 4, 'Work with grid engineers to check data quality and explain unusual results.');





  -- 2. Essential & Preferable Requirements Table
CREATE TABLE job_requirements (
  item_id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  job_ref   CHAR(5)      NOT NULL,
  req_type  ENUM('Essential', 'Preferable') NOT NULL,
  item_text TEXT         NOT NULL,
  PRIMARY KEY (item_id),
  FOREIGN KEY (job_ref) REFERENCES jobs(job_ref) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO job_requirements (job_ref, req_type, item_text) VALUES
  ('SCE01', 'Essential',  'Bachelor\'s degree in Computer Science, Software Engineering, or equivalent industry experience.'),
  ('SCE01', 'Essential',  '2+ years of experience with semantic HTML5, modern CSS, TypeScript/JavaScript, and Python or Node.js.'),
  ('SCE01', 'Essential',  'Demonstrated experience building accessible web interfaces (WCAG 2.1 AA).'),
  ('SCE01', 'Preferable', 'Familiarity with Australian National Electricity Market (NEM) data or AEMO APIs.'),
  ('SCE01', 'Preferable', 'Experience with time-series databases (InfluxDB, TimescaleDB) or Docker.'),

  ('SCE02', 'Essential',  'Degree in Information Technology, Electrical Engineering, or Mechatronics.'),
  ('SCE02', 'Essential',  '3+ years of experience with industrial telemetry protocols, SCADA systems, or IoT edge gateways.'),
  ('SCE02', 'Essential',  'Strong proficiency in Linux networking, firewalls, and Python data scripting.'),
  ('SCE02', 'Preferable', 'Prior experience commissioning solar farms or utility/community battery storage (BESS).'),
  ('SCE02', 'Preferable', 'Working knowledge of the Australian Energy Sector Cyber Security Framework (AESCSF).'),

  ('SCE03', 'Essential',  'Diploma or degree in IT, or currently completing one.'),
  ('SCE03', 'Essential',  'Working knowledge of HTML, CSS and basic PHP or JavaScript.'),
  ('SCE03', 'Essential',  'Clear written communication and patience when helping non-technical users.'),
  ('SCE03', 'Preferable', 'Experience with a content management system or help-desk software.'),

  ('SCE04', 'Essential',  'Degree in Data Science, Statistics, Engineering or a related field.'),
  ('SCE04', 'Essential',  '2+ years of experience with SQL and Python or R for data analysis.'),
  ('SCE04', 'Essential',  'Experience building dashboards in Power BI, Tableau or a similar tool.'),
  ('SCE04', 'Preferable', 'Interest in renewable energy, or experience with energy or utility data.'),
  ('SCE04', 'Preferable', 'Familiarity with forecasting or time-series methods.');


-- 4. EOI TABLE      -> Duy (apply.php / process_eoi.php)
-- Applications sent from apply.php. process_eoi.php creates the same table
-- in code, so keep both definitions identical if you change a column.
-- status is changed by HR in manage.php (New -> Current -> Final).
-- Skills are stored in eoi_skills, one row per skill (1NF); date_of_birth is a DATE.
-- GenAI: Claude (Anthropic) wrote the eoi_skills / DATE change. Prompt: "Move skills into eoi_skills and store date_of_birth as DATE"

DROP TABLE IF EXISTS eoi_skills;
DROP TABLE IF EXISTS eoi;

CREATE TABLE eoi (
  EOInumber      INT AUTO_INCREMENT PRIMARY KEY,
  job_ref        VARCHAR(5)   NOT NULL,
  first_name     VARCHAR(20)  NOT NULL,
  last_name      VARCHAR(20)  NOT NULL,
  date_of_birth  DATE         NOT NULL,
  gender         VARCHAR(10)  NOT NULL,
  street_address VARCHAR(40)  NOT NULL,
  suburb_town    VARCHAR(40)  NOT NULL,
  state          VARCHAR(3)   NOT NULL,
  postcode       VARCHAR(4)   NOT NULL,
  email          VARCHAR(100) NOT NULL,
  phone          VARCHAR(12)  NOT NULL,
  other_skills   TEXT,
  status         ENUM('New','Current','Final') DEFAULT 'New'
) ENGINE=InnoDB;

CREATE TABLE eoi_skills (
  EOInumber INT         NOT NULL,
  skill     VARCHAR(20) NOT NULL,
  PRIMARY KEY (EOInumber, skill),
  FOREIGN KEY (EOInumber) REFERENCES eoi(EOInumber) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. USERS TABLE    -> manage.php and login owner (store password_hash() values, never plain text)

-- GenAI: assisted by Claude (Anthropic), reviewed and tested by me. Prompt: "users table with a hashed admin account"

DROP TABLE IF EXISTS users;
CREATE TABLE users (
  user_id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username        VARCHAR(30)  NOT NULL,
  password_hash   VARCHAR(255) NOT NULL,   -- password_hash() output, never plain text
  failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  locked_until    DATETIME NULL,           -- set after 3 wrong tries
  PRIMARY KEY (user_id),
  UNIQUE KEY uq_username (username)
) ENGINE=InnoDB;

INSERT INTO users (username, password_hash)
VALUES ('admin', '$2y$12$/D1lmq06FS9VWsaysgN53.VLQVUEoKagnvl2vmZvIrQT6.tmalki.');





--   6. members, quotes, member_tasks tables  -> An

-- RWP-164: the old single about table was split into 3 normalised tables.
--   members  -    one row per person (name, student id, role, short name)
--   quotes   -    one row per quote (a member can have more than one)
--   member_tasks - one row per task, so nothing is stored as "a|b|c" lists
-- The structure was normalised by hand by me, Claude (Anthropic) was used to make changes to the SQL code
-- to match the new normalised tables structure. I also commented on some bits of the code where I don't understand so that
-- the code is clear and understandable.
-- GenAI: assisted by Claude (Anthropic), reviewed and tested by me.
-- Prompt: "Normalise the about table to match the normalised table. members, quotes and member_tasks."

-- Drop Children first, parent last.
-- FOREIGN KEY is a pointer, MySQL won't drop the parent while children still point at it.
-- Quotes.member_id and member_tasks.member_id point to members.member_id
DROP TABLE IF EXISTS member_tasks;
DROP TABLE IF EXISTS quotes;
DROP TABLE IF EXISTS members;
DROP TABLE IF EXISTS about;   -- old table from Part 2 first version

CREATE TABLE members (
    member_id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name   VARCHAR(60)  NOT NULL,
    student_id  VARCHAR(12)  NOT NULL,
    role        VARCHAR(40)  NOT NULL,
    short_name  VARCHAR(40)  NOT NULL,       -- name printed under the quote
    PRIMARY KEY (member_id),
    UNIQUE KEY uq_student_id (student_id)    -- one student id = one person
) ENGINE=InnoDB;


-- ON DELETE CASCADE: deletes the rows that depend on a row (Ex: Row A) when that row (Row A) is deleted.

CREATE TABLE quotes (
    quote_id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    member_id         INT UNSIGNED NOT NULL,
    quote             TEXT         NOT NULL,
    quote_language    VARCHAR(5)   NOT NULL DEFAULT 'vi',
    quote_translation TEXT         NOT NULL,
    PRIMARY KEY (quote_id),
    FOREIGN KEY (member_id) REFERENCES members(member_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE member_tasks (
    task_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    member_id  INT UNSIGNED NOT NULL,
    part       TINYINT UNSIGNED NOT NULL,    -- 1 = Part 1, 2 = Part 2
    task_text  VARCHAR(255) NOT NULL,
    sort_order TINYINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (task_id),
    FOREIGN KEY (member_id) REFERENCES members(member_id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO members (member_id, full_name, student_id, role, short_name) VALUES
(1, 'Le Cong Binh',    '106419738', 'Team Leader', 'Cong Binh'),
(2, 'Vu Duc Thai An',  '106909446', 'Team Member', 'Thai An'),
(3, 'Bach Gia Huy',    '106395993', 'Team Member', 'Gia Huy'),
(4, 'Pham Duc Duy',    '106684662', 'Team Member', 'Duc Duy');

INSERT INTO quotes (member_id, quote, quote_language, quote_translation) VALUES
(1, 'Quá khứ dạy mình bài học, hiện tại cho mình cơ hội thứ hai, còn tương lai là thứ mình tự viết.', 'vi',
    'The past taught me the lesson, the present gave me a second chance, and the future is mine to write.'),
(2, 'Có công mài sắt, có ngày nên kim', 'vi',
    'Practice makes perfect.'),
(3, 'Đời ngắn lắm. Hãy cười lên khi bạn vẫn còn đủ răng.', 'vi',
    'Life is short. Smile while you still have teeth.'),
(4, 'Nếu bạn không thể bay, hãy chạy. Nếu không thể chạy, hãy đi. Nếu không thể đi, hãy bò. Nhất định phải tiếp tục tiến về phía trước.', 'vi',
    'If you can’t fly, then run. If you can’t run, then walk. If you can’t walk, then crawl. But whatever you do, you have to keep moving forward.');

INSERT INTO member_tasks (member_id, part, task_text, sort_order) VALUES
-- Binh
(1, 1, 'Owns index.html', 1),
(1, 1, 'Writes the shared base of styles.css', 2),
(1, 1, 'Sets up and manages the Jira board', 3),
(1, 1, 'Responsible for the final check and the ZIP submission on Canvas', 4),
(1, 2, 'Owns index.php: home page loaded from MySQL (stats, facilities, featured jobs, FAQ)', 1),
(1, 2, 'Builds the job search (search.php): multi-word, prepared statement, sort allow-list', 2),
(1, 2, 'Writes the shared includes, settings.php, functions.inc and the .htaccess rules', 3),
(1, 2, 'Writes the database script and leads the team: Jira sprints, reviewed pull requests, final integration', 4),
-- An
(2, 1, 'Owns about.html', 1),
(2, 1, 'Collects each member first-language quote with its English translation', 2),
(2, 2, 'Owns about.php: loads members, quotes and contributions from MySQL with a JOIN', 1),
(2, 2, 'Normalised the old about table into members, quotes and member_tasks (1NF)', 2),
(2, 2, 'Builds the staff login and logout: users table, hashed password, prepared statement, 3-attempt lock, new session ID after login', 3),
(2, 2, 'Documentation lead: meeting minutes, README and slides', 4),  
-- Huy
(3, 1, 'Owns jobs.html', 1),
(3, 1, 'Writes the Aboriginal and Torres Strait Islander inclusion statement and places it on the site', 2),
(3, 1, 'Posts group questions on the Canvas discussion board', 3),
(3, 2, 'Owns jobs.php: job listings from three tables, a search bar and the number of applications for each job', 1),
(3, 2, 'Builds the job_responsibilities and job_requirements tables', 2),
(3, 2, 'manage.php: lists EOIs by job reference, applicant name and status, with a status summary and a details view (RWP-161)', 3),
(3, 2, 'manage.php: manager chooses the sort field and direction, using an allow-list (RWP-163)', 4),
-- Duy
(4, 1, 'Owns apply.html', 1),
(4, 1, 'Tests every validation rule', 2),
(4, 2, 'Owns apply.php and process_eoi.php: server-side validation, postcode and state check, prepared INSERT', 1),
(4, 2, 'Builds the eoi and eoi_skills tables (1NF, date of birth as DATE), with a sticky form and a duplicate application check', 2),
(4, 2, 'manage.php: delete all EOIs by job reference (with confirm step) and change EOI status (RWP-162)', 3),
(4, 2, 'QA and Database lead: reviews pull requests and keeps one clean SQL file', 4);