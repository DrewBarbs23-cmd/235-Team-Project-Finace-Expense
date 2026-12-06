# Simple Finance — CSC 235

A PHP and MariaDB classroom app for recording income and expenses, tracking monthly budgets, and managing bills and savings goals. This version builds on the team project at [raeann-mclean/SimpleFinance](https://github.com/raeann-mclean/SimpleFinance). The September Node/SQLite prototype is a separate earlier implementation. Existing SQLite database files stay ignored and are not deleted or imported into MariaDB by this update. Use the earlier prototype to read them, or plan a separate data import if needed.

## Run with XAMPP

Requirements: PHP 8.1 or newer with MySQLi, mbstring, fileinfo, and GD, plus MariaDB. Current XAMPP installations include these components. The app bundles Bootstrap 5.3.8 and Bootstrap Icons 1.13.1, including their licenses, so the interface works without a CDN connection.

1. Put the project in `C:\xampp\htdocs\SimpleFinance`.
2. Start Apache and MySQL in the XAMPP Control Panel.
3. Open a terminal in the project folder. For a **new, disposable demo database**, run:

```powershell
C:\xampp\php\php.exe bin/setup.php --demo
```

4. Visit [http://localhost/SimpleFinance](http://localhost/SimpleFinance).

On systems with PHP on PATH, use `php` instead of the full executable path. No npm install is needed to run the application.

### Upgrade an existing team database

Back up the database, pull the changes, then run:

```powershell
C:\xampp\php\php.exe bin/migrate.php
```

The migration adds bill payment status and the password recovery table. It does **not** drop tables, import fake data, or change existing transactions. Do not import `schema.sql` or `seeds.sql` over your saved records: those are fresh-demo scripts.

The setup command refuses a database that already contains tables. Only `php bin/setup.php --reset --demo` explicitly erases and rebuilds a demo database. Setup and migration scripts cannot run through a web request.

### Database and path configuration

The defaults match XAMPP: `localhost:3306`, user `root`, empty password, and database `login_db`. Optional environment variables are:

| Variable | Purpose |
| --- | --- |
| `SF_DB_HOST`, `SF_DB_PORT` | MariaDB address |
| `SF_DB_USER`, `SF_DB_PASSWORD`, `SF_DB_NAME` | Database credentials and name |
| `SF_BASE_PATH` | Browser path, default `/SimpleFinance`; set to an empty string when serving the repository as the document root |
| `SF_APP_URL` | Trusted complete application URL for recovery links, default `http://localhost/SimpleFinance` |
| `SF_STORAGE_DIR` | Private, persistent storage directory outside the web document root |
| `SF_MAIL_TRANSPORT` | `file` for the local classroom outbox, or `mail` for a configured PHP mail server |
| `SF_MAIL_FROM` | Valid sender address when using the `mail` transport |

Set these variables in the environment used by PHP/Apache and restart Apache after changes. Keep credentials and private storage out of Git. Avoid changing the storage directory after uploading images unless you also move the saved files.

## Sample accounts

The optional demo uses invented information and September/October 2026 transactions.

| Username | Password | Access |
| --- | --- | --- |
| `johndoe` | `SCSU2024` | Administrator and own finance records |
| `janesmith` | `SCSU2025` | Own finance records and profile |
| `charliebrown` | `SCSU2026` | Guest welcome screen, without personal-finance access |

Public registration always creates an ordinary user. New passwords must have 8–72 characters and use `password_hash()` / `password_verify()`. The original seeded hashes remain supported for the classroom accounts.

## Completed features

| Screen | Behavior |
| --- | --- |
| Dashboard | Monthly or all-time income, expenses, balance, spending by category, and budget comparisons |
| Accounts | Add, view, edit, and delete financial accounts; calculate balances from starting balances and transactions |
| Transactions | Add, view, edit, delete, and search descriptions, categories, or account names; combine search with month/category filters |
| Reports | Monthly history and category totals from the database |
| Budgets | Add, edit, and delete category limits for a month; compare with actual spending |
| Bills | Add, edit, delete, and mark bills paid or unpaid; show overdue dates |
| Savings Goals | Add, edit, delete, and track saved amounts against targets |
| Receipt | Save an expense with an optional image, view owned images, and remove an image while keeping the expense |
| Settings | Update the signed-in user's contact information |
| Recovery | Request a private reset link, set a new password, and invalidate older sessions |
| Display preferences | Persistent dark/light mode and larger text, keyboard focus, skip links, labeled controls, and responsive navigation |

Bill payment status and savings goal updates do not create transactions or move money. Record actual spending in Transactions. The Dashboard totals use the whole selected period. The Transactions totals reflect the filtered search results.

### Search demo

Sign in as Jane, open Transactions, search `Pet Care`, and show the dog-food and vet-visit records. Search `Trader` to find the grocery records. Reset clears the search and filters. Search uses prepared parameters, checks account ownership, escapes output, and treats `%`, `_`, and `!` as literal characters.

### Password recovery demo

1. Open **Forgot Password** and enter an account's username and email.
2. The browser always shows the same acknowledgement, whether the details match or not.
3. The default local transport writes the message outside the web folder. On the computer running the app, read a test account's latest message with:

```powershell
C:\xampp\php\php.exe bin/read-outbox.php janesmith
```

4. Open that message's link, enter matching new passwords, and sign in again.

Links expire after 30 minutes, work once, and have hashed tokens in the database. Recovery throttles repeat requests. Resetting the password invalidates all older sessions. For actual email delivery, configure PHP's mail service, `SF_MAIL_TRANSPORT=mail`, `SF_MAIL_FROM`, and `SF_APP_URL`. The classroom file transport sends no email.

### Receipt images

Choose a PNG, JPEG, or WebP up to 5 MB and 12 million pixels. The app decodes and saves a new PNG under a random name. It keeps files outside the web folder and serves them through an authenticated ownership check. Deleting an expense or financial account also cleans up its receipt files. The default storage location is a private `.simplefinance-*` folder under the server user's profile, with a temporary-directory fallback if no profile exists. Use `SF_STORAGE_DIR` for a durable deployment location. Set PHP's `upload_max_filesize` to at least `6M` and `post_max_size` to at least `8M` to support the full upload limit.

## Database

Authentication uses Roles, Contacts, Users, and Credentials. Finance uses eight tables: Transaction_Types, Accounts, Categories, Transactions, Budgets, Receipts, Bills, and Savings_Goals. Password_Resets supports the recovery flow. See [the ERDs and schema changes](docs/database.md).

Account registration wraps the Contacts, Users, and Credentials inserts in a MySQLi transaction. A failed insert rolls back the preceding inserts. Every protected finance route verifies the session and user role. Every state-changing form checks a CSRF token. Changing a password or reaching the eight-hour session limit requires a fresh login.

## Verification

Run the database service checks after setup and migration. They create uniquely named fixtures, clean them up, and preserve existing accounts:

```powershell
C:\xampp\php\php.exe tests/registration_transaction.php
C:\xampp\php\php.exe tests/feature_services.php
```

The recovery service test uses the default **file** mail transport and private test messages. It checks unknown recovery details, hashed tokens, throttling, password changes, expired links, and single use.

For browser checks, create a **disposable database whose name starts with `sf_test_`**, run `bin/setup.php --demo` against it, and point a separate local app server at that same database. Browser checks change seeded demo records. Never point them at your regular database.

```powershell
$env:SF_DB_NAME = "sf_test_finance"
$env:SF_BASE_PATH = ""
$env:SF_APP_URL = "http://127.0.0.1:8123"
C:\xampp\php\php.exe bin/setup.php --demo
C:\xampp\php\php.exe -S 127.0.0.1:8123
```

In another terminal, set the same database and URL variables, then run:

```powershell
npm ci
npx playwright install chromium
npm run test:browser
```

Set `SF_PHP_BINARY` to the PHP executable if `php` is not on PATH. Browser checks cover finance screens, search, persistent display controls, planning records, account editing, image upload restrictions, ownership boundaries, token checks, and mobile page width. Screenshots go to the ignored `test-results/` folder.

## Presentation and submission

- [Final presentation content and speaking cues](docs/final-presentation.md)
- [Database diagrams](docs/database.md)
- [Demo and submission guide](docs/submission.md)
- [Dashboard screenshot](docs/screenshots/dashboard.png)
- [Search screenshot](docs/screenshots/transaction-search.png)

Contributions in the presentation follow repository evidence. Confirm the complete team roster and any contributions made outside Git before presenting. This is a local classroom app with manual entries and invented demo data. It has no bank connection or automatic money transfers. Public hosting and a production email service are separate deployment work.
