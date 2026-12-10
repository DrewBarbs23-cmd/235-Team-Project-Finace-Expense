-- ======================================================================
-- Simple Finance - fake data for the 3 sample users from php/start.php
-- user_id 1 johndoe (admin), 2 janesmith (user), 3 charliebrown (guest)
--
-- Import AFTER schema.sql. Re-importing is safe: every finance table is
-- emptied first, so you won't get duplicates.
--
-- mysql -u root login_db < src/db/seeds.sql
-- ======================================================================

USE login_db;


DELETE FROM Receipts;
DELETE FROM Transactions;
DELETE FROM Budgets;
DELETE FROM Bills;
DELETE FROM Savings_Goals;
DELETE FROM Accounts;
DELETE FROM Categories;
DELETE FROM Transaction_Types;


/* Transaction types */
INSERT INTO Transaction_Types (type_id, type_name) VALUES
    (1, 'Income'),
    (2, 'Expense');

/* Default categories (user_id NULL) plus one custom category for Jane */
INSERT INTO Categories (category_id, user_id, category_name) VALUES
    (1, NULL, 'Salary'),
    (2, NULL, 'Side Income'),
    (3, NULL, 'Rent'),
    (4, NULL, 'Groceries'),
    (5, NULL, 'Utilities'),
    (6, NULL, 'Dining Out'),
    (7, NULL, 'Transportation'),
    (8, NULL, 'Entertainment'),
    (9, NULL, 'Shopping'),
    (10, NULL, 'School'),
    (11, 2, 'Pet Care');

/* Accounts */
INSERT INTO Accounts (account_id, user_id, account_name, account_type, starting_balance) VALUES
    (1, 1, 'Everyday Checking', 'checking', 2450.00),
    (2, 1, 'Emergency Savings', 'savings', 8000.00),
    (3, 1, 'Rewards Visa', 'credit', 0.00),
    (4, 2, 'Main Checking', 'checking', 1320.50),
    (5, 2, 'High-Yield Savings', 'savings', 3500.00),
    (6, 3, 'Student Checking', 'checking', 410.25),
    (7, 3, 'Wallet', 'cash', 60.00);

/* Transactions - September and October 2026
   columns: account_id, category_id, type_id (1 income / 2 expense), description, amount, date */
INSERT INTO Transactions (account_id, category_id, type_id, description, amount, transaction_date) VALUES
    -- John
    (1, 1, 1, 'Paycheck', 3200.00, '2026-09-01'),
    (1, 3, 2, 'September rent', 1450.00, '2026-09-02'),
    (1, 5, 2, 'Electric bill', 132.40, '2026-09-08'),
    (3, 4, 2, 'Stop & Shop', 86.17, '2026-09-10'),
    (3, 6, 2, 'Pizza night', 42.50, '2026-09-13'),
    (3, 7, 2, 'Gas', 55.00, '2026-09-15'),
    (1, 1, 1, 'Paycheck', 3200.00, '2026-09-15'),
    (3, 8, 2, 'Streaming subscription', 15.99, '2026-09-20'),
    (3, 4, 2, 'Costco', 112.63, '2026-09-24'),
    (1, 1, 1, 'Paycheck', 3200.00, '2026-10-01'),
    (1, 3, 2, 'October rent', 1450.00, '2026-10-02'),
    (3, 4, 2, 'Stop & Shop', 94.28, '2026-10-05'),
    (1, 5, 2, 'Electric bill', 118.75, '2026-10-08'),
    (3, 6, 2, 'Dinner with friends', 68.20, '2026-10-11'),
    (3, 9, 2, 'Running shoes', 149.99, '2026-10-14'),
    (1, 1, 1, 'Paycheck', 3200.00, '2026-10-15'),
    (3, 7, 2, 'Gas', 48.30, '2026-10-16'),
    -- Jane
    (4, 1, 1, 'Paycheck', 2100.00, '2026-09-05'),
    (4, 3, 2, 'September rent', 975.00, '2026-09-05'),
    (4, 4, 2, 'Trader Joe''s', 64.12, '2026-09-09'),
    (4, 11, 2, 'Dog food', 48.99, '2026-09-12'),
    (4, 2, 1, 'Tutoring', 250.00, '2026-09-18'),
    (4, 6, 2, 'Brunch', 23.75, '2026-09-21'),
    (4, 7, 2, 'Monthly train pass', 90.00, '2026-09-28'),
    (4, 1, 1, 'Paycheck', 2100.00, '2026-10-05'),
    (4, 3, 2, 'October rent', 975.00, '2026-10-05'),
    (4, 4, 2, 'Trader Joe''s', 71.48, '2026-10-07'),
    (4, 11, 2, 'Vet visit', 120.00, '2026-10-10'),
    (4, 8, 2, 'Movie tickets', 32.00, '2026-10-12'),
    (4, 5, 2, 'Internet', 65.30, '2026-10-14'),
    -- Charlie
    (6, 2, 1, 'Campus job', 480.00, '2026-09-06'),
    (6, 4, 2, 'Groceries', 38.40, '2026-09-08'),
    (7, 6, 2, 'Coffee and bagel', 12.50, '2026-09-11'),
    (6, 8, 2, 'Concert ticket', 20.00, '2026-09-19'),
    (6, 2, 1, 'Campus job', 480.00, '2026-10-04'),
    (6, 4, 2, 'Groceries', 41.15, '2026-10-06'),
    (7, 6, 2, 'Food truck', 9.75, '2026-10-09'),
    (6, 10, 2, 'Textbook', 35.60, '2026-10-13');

/* Budgets - October 2026 (budget_month is always the 1st) */
INSERT INTO Budgets (user_id, category_id, amount_limit, budget_month) VALUES
    (1, 4, 400.00, '2026-10-01'),
    (1, 6, 150.00, '2026-10-01'),
    (1, 9, 100.00, '2026-10-01'),
    (2, 4, 250.00, '2026-10-01'),
    (2, 11, 100.00, '2026-10-01'),
    (2, 8, 60.00, '2026-10-01'),
    (3, 4, 120.00, '2026-10-01'),
    (3, 6, 40.00, '2026-10-01');

/* Savings goals */
INSERT INTO Savings_Goals (user_id, goal_name, target_amount, current_amount) VALUES
    (1, 'New RAM', 1000000.00, 0.00),
    (1, 'Vacation to Tahiti', 32500.00, 11000.00),
    (2, 'Car Payment', 5000.00, 1500.00);

/* Upcoming bills */
INSERT INTO Bills (user_id, bill_name, amount, due_date) VALUES
    (1, 'Rent', 1450.00, '2026-11-01'),
    (1, 'Utilities', 130.00, '2026-11-02'),
    (1, 'XBox Gamepass', 30.00, '2026-11-10'),
    (2, 'Rent', 6000.00, '2026-11-05'),
    (2, 'Verizon', 35.00, '2026-11-23');

