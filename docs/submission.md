# Submission and live demo

The complete application uses PHP, MariaDB, and Bootstrap. Keep the repository URL consistent with the code you demonstrate. The earlier Node/SQLite app is a separate prototype.

## Prepare the current version

1. Review and merge the completion pull request into the version your group will submit.
2. Pull that branch on the XAMPP computer.
3. Back up existing data and run `php bin/migrate.php`. For a new demo database, run `php bin/setup.php --demo` instead.
4. Start Apache and MySQL and sign in with a sample account.
5. Confirm the sample rows use September/October 2026. Select a month that contains them.

## Demonstrate

- Create, read, edit, and delete one sample transaction.
- Search `Pet Care` as Jane and show two results.
- Toggle dark mode and larger text, then reload.
- Add or edit a monthly budget and show its Dashboard comparison.
- Add a bill, mark it paid, and show a savings goal's progress.
- Save a receipt image, open it, then remove the attachment while keeping the expense.
- Show `php tests/registration_transaction.php` and `php tests/feature_services.php` results.
- Demonstrate recovery using a disposable account and the private local outbox. Resetting a password signs older sessions out.

## Presentation

Use [the completed presentation](https://chatgpt.com/space/page_f1df741907e48191b44de4c9792fd653) and [its speaking cues](final-presentation.md). It follows the supplied final-presentation structure and contains real app screenshots. The earlier ERD follows the October 19 SQL snapshot. Checkpoints use actual commit dates because planned deadlines were not supplied.

Confirm the full team roster and work outside Git. Anas's surname/contribution, Alex's membership, and the team number have not been established from the repository. Do not invent these details or claim the AI completion pass as another teammate's historical work.

There is no instructor grading rubric in this repository. Compare the final submission with any separate assignment instructions, especially required entity counts, presentation length, and required deliverable files.
