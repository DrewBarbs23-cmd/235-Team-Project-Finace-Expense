# Simple Finance final presentation content

Presentation: [Simple Finance — Final Project](https://chatgpt.com/space/page_f1df741907e48191b44de4c9792fd653).

These notes use verified repository work and the December 6 completion branch. Confirm the team number, Anas's full name/contribution, and whether Alex belongs on the roster. No contribution has been assigned to a person without evidence.

## 1. Simple Finance

A personal finance web application for CSC 235. PHP, MariaDB, and Bootstrap.

Verified names: James Montgomery, Raeann Mclean, Drew Barbierri. Anas appears in the supplied roster. Other membership and work outside Git require group confirmation.

Speaking cue: We built Simple Finance to keep everyday income and expenses together. The app calculates monthly totals from saved records. We will show how the database, user interface, and login system work together.

## 2. What Simple Finance does

Record income and expenses, group transactions by category, and review monthly spending. Each user sees their own accounts. The dashboard screenshot uses invented Jane Smith demo data.

Speaking cue: A user can add a purchase, choose its account and category, and immediately see the effect on their balance. Filters help find a purchase later. The database keeps it after the page closes.

## 3. Project update

Cover database changes, completed work, added features, CRUD, team contributions, lessons, and the live demo.

## 4. Changes from the original ERD

Use the earlier and final diagrams in `docs/database.md`. The earlier schema is the October 19 SQL snapshot, commit 773c469. It contains four finance tables. The final schema contains eight finance tables, with a separate transaction type and receipt, bill, and goal records. Password_Resets belongs to authentication.

Speaking cue: We moved income and expense type into its own table and referenced it from Transactions. Budgets became monthly records. New receipt, bill, and savings goal tables support the completed screens. The diagram follows the actual foreign keys.

## 5. Milestones verified in the repository

These are evidence dates, not invented planned deadlines.

| Checkpoint | Evidence date | Status | Evidence |
| --- | --- | --- | --- |
| Initial finance schema and fake data | Oct 19 | In main | 773c469 |
| Profile and role routing | Nov 16 | In main | 5523dba, 933d41c |
| Search, display controls, rollback | Nov 26 | In main | 340f38b |
| Finance screens connected and merged | Dec 2 | In main | c3ba0ad, fdd5664 |
| Completion pass and verification | Dec 6 | Review branch | Bills, goals, budgets, recovery, images, validation |

Speaking cue: Four development checkpoints are already in the team's main branch. The completion pass adds the remaining screens and tests on a review branch. The original planned due dates were not available, so these dates come from the repository history.

## 6. Features added during development

Drew's commit 340f38b contains transaction search, persistent dark/light mode, larger text/accessibility controls, and registration rollback. Search checks descriptions, categories, and account names using prepared queries. Display preferences survive a reload. Registration rolls back partial inserts if a later insert fails.

Speaking cue: My search feature helps a user find a saved purchase without scrolling through every record. The display controls make the same pages easier to read. The rollback feature protects database consistency during account registration.

## 7. CRUD requirement

| Operation | Entity | Screen / action | Backend |
| --- | --- | --- | --- |
| Create | Transactions | Add Transaction, then Save | POST php/transaction_submit.php, SQL INSERT |
| Read | Transactions, Accounts, Categories | Open Transactions or search | mockups/transactions.php, SQL SELECT with JOINs |
| Update | Transactions | Select a row, Edit Transaction, Save | POST php/transaction_submit.php, SQL UPDATE |
| Delete | Transactions | Select a row, Delete Transaction, Confirm | POST php/transaction_delete_submit.php, owned SQL DELETE |

Speaking cue: We demonstrate all four operations on one transaction. The ID identifies the record, and the account relationship identifies its owner. Updating or deleting requires both the record ID and the signed-in user's ownership.

## 8. Who did what

| Member | Verified area | Evidence |
| --- | --- | --- |
| James Montgomery | Finance interface, schema expansion, account/transaction/report connections | 49633b8, c4bc68a, c3ba0ad |
| Raeann Mclean | Folder structure, login/session routing, profile forms, merges and setup documentation | 83206a1, 5523dba, fdd5664 |
| Drew Barbierri | Search, persistent display preferences, accessibility, registration rollback | 340f38b |
| Anas / other roster members | Awaiting confirmation of work outside the visible commit history | Ask the group before presenting |

Credit the original classroom login starter to Joshua Connor. The completion pass uses AI assistance and should not be attributed to teammates as historical work.

## 9. What we would do differently

Agree on entity fields before building the forms. Merge working branches earlier to find conflicts sooner. Test forms using the same PHP/MariaDB stack as the live demo. Keep one current repository URL in the slides and README.

## 10. Two future features

**CSV import:** let a user review and import bank-exported transactions. It would reduce manual entry while keeping the user in control of what gets saved.

**Recurring bill reminders:** generate upcoming occurrences and send optional reminders. It would help users notice deadlines without repeatedly entering the same bill.

These are proposals, not implemented features.

## 11. Live demo

Show the running PHP application and sample data. Use the completed review branch or its merged version, with `bin/migrate.php` already applied.

## 12. Demo run of show

1. Sign in as Jane.
2. Add a $25.50 expense to an owned account.
3. View the list, search by description, and show the monthly totals.
4. Change the expense to $30.00.
5. Delete the expense using the confirmation screen.

Then show Pet Care search, persistent dark mode/larger text, a bill's paid status, and one savings goal. Keep the terminal open and a screenshot backup available.

## 13. James's verified work

Finance screens and database connections. Demonstrate adding and editing a transaction. Explain the account/category foreign keys and the positive amount plus transaction type design. Key evidence: 49633b8.

## 14. Raeann's verified work

Authentication routing, session checks, profile forms, and integration. Demonstrate logging in and opening Settings. Explain why role checks stop execution after a redirect. Key evidence: 5523dba and fdd5664.

## 15. Drew's verified work

Search, persistent display preferences, accessibility, and registration rollback. Demonstrate Pet Care search, dark mode, larger text, and the rollback test output. Key evidence: 340f38b.

Speaking cue: I added search so the user can find transactions by description, category, or account. I also added display preferences that remain after reloading. For registration, all related database inserts run inside a transaction. If the username insert fails, the earlier contact and user inserts are rolled back too.

## 16. Questions

Keep the team repository and review branch link visible. Use `docs/submission.md` for the setup and demo checklist.
