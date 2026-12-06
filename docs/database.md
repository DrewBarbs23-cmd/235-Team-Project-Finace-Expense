# Database design and changes

The earlier schema below comes from team commit [`773c469`](https://github.com/raeann-mclean/SimpleFinance/blob/773c46979ed7eb50c232932e49b933b79262f636/src/db/schema.sql), dated October 19, 2026. It is reconstructed from SQL, rather than an unavailable original diagram image. The final design follows `src/db/schema.sql`, `php/start.php`, and the December 6 feature migration.

## Earlier finance relationships

```mermaid
erDiagram
    Users ||--o{ Accounts : owns
    Users ||--o{ Categories : defines
    Users ||--o{ Budgets : sets
    Accounts ||--o{ Transactions : contains
    Categories ||--o{ Transactions : classifies
    Categories ||--o{ Budgets : limits
```

The earlier schema had four finance tables. Categories stored an income/expense `category_type`. Budgets stored `start_date` and `end_date`. Transactions had no separate transaction type or update timestamp.

## Final finance relationships

```mermaid
erDiagram
    Users ||--o{ Accounts : owns
    Users ||--o{ Categories : defines
    Users ||--o{ Budgets : sets
    Users ||--o{ Bills : tracks
    Users ||--o{ Savings_Goals : sets
    Accounts ||--o{ Transactions : contains
    Categories ||--o{ Transactions : classifies
    Categories ||--o{ Budgets : limits
    Transaction_Types ||--o{ Transactions : identifies
    Transactions ||--o{ Receipts : has
```

| Finance table | Primary key | Foreign keys / useful fields |
| --- | --- | --- |
| Accounts | account_id | user_id, account_name, account_type, starting_balance |
| Categories | category_id | optional user_id, category_name |
| Transaction_Types | type_id | type_name: Income or Expense |
| Transactions | transaction_id | account_id, category_id, type_id, positive amount, transaction_date, description, updated |
| Budgets | budget_id | user_id, category_id, amount_limit, budget_month |
| Receipts | receipt_id | transaction_id, generated file_name |
| Bills | bill_id | user_id, bill_name, amount, due_date, optional paid_on |
| Savings_Goals | goal_id | user_id, goal_name, target_amount, current_amount |

A category with `user_id IS NULL` is shared. A transaction's owner comes from its financial account. Each request checks that account against the signed-in user. Amount columns use DECIMAL. Unique constraints prevent duplicate account names for one user and duplicate budgets for the same user/category/month.

## Authentication relationships

```mermaid
erDiagram
    Roles ||--o{ Users : assigns
    Contacts ||--o{ Users : describes
    Users ||--o{ Credentials : authenticates
    Users ||--o{ Password_Resets : requests
```

The database contains four original login tables plus Password_Resets. The credential table's primary key is username. The application registration service inserts one credential for each new user. Sessions live in PHP's session storage, outside the SQL schema. A session keeps a fingerprint of the current credential hash, so resetting a password ends earlier sessions on their next protected request.

## Changes from the earlier schema

- Added Transaction_Types, Receipts, Bills, and Savings_Goals to the finance model.
- Moved income/expense classification from Categories.category_type to Transactions.type_id.
- Replaced budget start/end dates with budget_month, stored as the first day of the month.
- Required transaction descriptions and added an update timestamp.
- Added Bills.paid_on and Password_Resets during the completion pass.
- Kept the existing finance tables and their records when applying the feature migration.

`bin/migrate.php` is the upgrade path. `bin/setup.php --demo` is for a fresh database. `--reset` is the explicit destructive demo reset option.
