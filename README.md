# COMP1044 Coursework — Internship Result Management System

A web-based system for managing university internship assessment.

## Tech Stack

- **MySQL 8.0+** (required — earlier versions silently ignore CHECK constraints)
- PHP 8.x
- HTML / CSS / JavaScript (no framework)
- Apache (via MAMP / XAMPP)

## Project Layout

```
COMP1044_CW_G50/
├── sql/         Database schema and seed data
├── app/         Backend: config, db, auth, helpers
├── public/      Web root (point Apache here)
└── docs/        ER diagram source
```

## Setup (Windows + MAMP / XAMPP)

1. Start Apache + MySQL via MAMP / XAMPP control panel
2. Place project under the web root:
   - **MAMP**  : `C:\MAMP\htdocs\COMP1044_CW_G50\`
   - **XAMPP** : `C:\xampp\htdocs\COMP1044_CW_G50\`
3. Edit `app/config.php` with your local DB credentials
   - **MAMP**  defaults: user=`root`, pass=`root`, port=`8889`
   - **XAMPP** defaults: user=`root`, pass=``,    port=`3306`
4. Open phpMyAdmin and run files **in this order**:
   1. `COMP1044_database.sql` — creates DB, tables, view, criteria, seed users, sample data
5. Visit the app:
   - **MAMP**  : `http://localhost:8888/COMP1044_CW_G50/public/`
   - **XAMPP** : `http://localhost/COMP1044_CW_G50/public/`

## Default Accounts (after seeding)

| Role     | Username | Password   |
|----------|----------|------------|
| Admin    | admin    | admin123   |
| Assessor | lect01   | lect123    |
| Assessor | lect02   | lect123    |

## Assessment Criteria (fixed weights, total = 100%)

| Code | Aspect                                         | Weight |
|------|------------------------------------------------|--------|
| C1   | Undertaking Tasks/Projects                     | 10%    |
| C2   | Health and Safety Requirements at the Workplace| 10%    |
| C3   | Connectivity and Use of Theoretical Knowledge  | 10%    |
| C4   | Presentation of the Report as a Written Document| 15%   |
| C5   | Clarity of Language and Illustration           | 10%    |
| C6   | Lifelong Learning Activities                   | 15%    |
| C7   | Project Management                             | 15%    |
| C8   | Time Management                                | 15%    |

## Submission Files

- `COMP1044_ERD.pdf`        ER diagram (crow's foot notation)
- `COMP1044_database.sql`   Full database export (schema + data)
- `COMP1044_SRC.zip`        Source code archive
- `COMP1044_WBS.pdf`        Work breakdown structure
- `video.mp4`               5-minute demo video
