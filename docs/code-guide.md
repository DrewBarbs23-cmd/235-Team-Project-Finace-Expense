# How the code works

## Follow one transaction

1. `index.html` provides the transaction form. Each input has an ID.
2. The submit listener in `app.js` reads those inputs into a JavaScript object.
3. `api()` sends that object to `/api/transactions` as JSON.
4. `server.js` checks the session cookie to find the signed-in user.
5. `validateTransaction()` checks the description, amount, type, category, and date.
6. An SQL INSERT saves the transaction with that user's ID.
7. The browser reloads the transaction list and recalculates the displayed totals.

## Main ideas

- A **route** is a URL the server responds to, such as `/api/login`.
- A **session** remembers that a user signed in. The browser holds a random session cookie, not the password.
- A **primary key** identifies one row. Both database tables use `id`.
- A **foreign key** connects two tables. `transactions.user_id` points to `users.id`.
- `?` marks an SQL parameter. User input is passed separately from the SQL command.
- A **hash** is a one-way representation used to check a password without storing it in readable form.
- `textContent` displays a description as plain text rather than executable HTML.

## Totals

`renderTransactions()` first selects the transactions for the chosen month. It adds the income amounts and the expense amounts separately.

```text
Balance = income - expenses
```

Amounts stay in cents during calculations. `money()` divides by 100 only when displaying currency. A category filter changes the rows in the table, while the summary cards continue to show the whole month.

## Main routes

| Method | Route | What it does |
| --- | --- | --- |
| POST | /api/register | Create an ordinary account |
| POST | /api/login | Verify the password and create a session |
| POST | /api/logout | Delete the session |
| GET | /api/me | Return the current user's profile |
| GET | /api/transactions | Return only the user's transactions |
| POST | /api/transactions | Add a transaction |
| PUT | /api/transactions/:id | Edit an owned transaction |
| DELETE | /api/transactions/:id | Delete an owned transaction |
| GET | /api/admin | Return an account overview for an administrator |

## Suggested classroom demo

1. Register a sample account and sign in.
2. Add $500 of income in the Paycheck category.
3. Add $25.50 for groceries in Food, using the same month.
4. Point out income of $500, expenses of $25.50, and a balance of $474.50.
5. Change groceries to $30 and show the new $470 balance.
6. Filter by Food and change the month to show how filtering works.
7. Refresh to show that the transaction is saved.
8. Delete the expense, then sign out.
9. Sign in as another user to show that accounts have separate records.
10. If an admin account has been prepared, show the account overview.

## What each team member should be able to explain

Choose roles together rather than claiming work for someone else. Everyone should understand how a form reaches the server, why transactions store a user ID, and how the balance is calculated. Possible areas to present are HTML/CSS, browser JavaScript, server/database, and testing.
