# Simple Finance — CSC235

A small finance app that helps a user record income and expenses and view a monthly balance.

## Run the app

1. Install Node.js 22.13 or newer (Node.js 24 is a suitable option).
2. Open a terminal in this folder.
3. Run `npm start`.
4. Open http://localhost:3000 in your browser.
5. Choose **Create an account**, register, and then sign in.

There are no npm packages to install. Node may display an experimental SQLite warning on some versions. Keep the terminal running while using the app. Press Ctrl+C to stop it.

The app needs its Node server. Opening index.html directly or publishing only the HTML to GitHub Pages will not run the database or login features.

## Features

- Register, sign in, and sign out.
- Add, edit, and delete income and expenses.
- Record a description, amount, category, and date.
- View income, expense, and balance totals for a selected month.
- Filter the transaction list by category.
- View spending totals by category.
- Save records in SQLite so they remain after restarting the server.
- Keep each user's transactions separate.
- Let administrators view registered accounts and transaction counts.
- Use the app on desktop and mobile screens.

## Files to understand

| File | Purpose |
| --- | --- |
| `public/index.html` | Page sections, labels, forms, and tables |
| `public/style.css` | Colors, spacing, and responsive layout |
| `public/app.js` | Button events, server requests, totals, and displayed rows |
| `server.js` | HTTP routes, authentication, validation, and SQL queries |
| `tests/app.test.js` | Tests with a separate temporary database |
| `docs/presentation.md` | Content for the eight-slide class template |
| `docs/code-guide.md` | Plain-language explanation and demo steps |

## Administrator demo

Register an account first. In another terminal in this folder, run:

```bash
node server.js --make-admin your-email@example.com
```

Replace the email with the account you registered, then refresh the browser. The account overview appears below the expense summary. Public registration always creates an ordinary user. The administrator cannot view another person's individual expense descriptions.

## Data and passwords

The app creates `data/finance.db` on first launch. It contains account records and transactions. Passwords are stored as salted scrypt hashes. Sessions are kept in server memory and expire after eight hours. A server restart signs everyone out without deleting saved records. Money is stored as integer cents to avoid floating-point rounding in totals.

This is a local classroom project with manual entries. It has no bank connection, password recovery, email verification, login rate limiting, or public hosting configuration. Use sample information. Public deployment would require HTTPS, secure cookies, persistent session handling, and additional abuse protections. The server listens only on your own computer by default.

## Tests

```bash
npm test
```

Tests cover registration, login, validation, editing, deletion, account isolation, administrator permissions, and logout. They do not change the regular database.

## GitHub upload

Create an empty repository named `CSC235-Finance-App`, then upload the contents of this folder. Do not upload `data/`, passwords, or real financial records. Add your team members' full names to the presentation content before submitting it. The attached course files did not include a grading rubric, required programming language, team roster, or due dates, so the proposed timeline and team name must be confirmed by the group.
