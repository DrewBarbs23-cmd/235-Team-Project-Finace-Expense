-- ======================================================================
-- Simple Finance - finance tables
--
-- Run AFTER php/start.php (it creates login_db and the Users table these
-- tables reference). Note: start.php drops every table in login_db, so
-- re-run this file and seeds.sql after running start.php again.
--
--   mysql -u root login_db < src/db/schema.sql
-- updated by James Montgomery
-- ======================================================================

USE login_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS Transaction_Types; /*done*/
DROP TABLE IF EXISTS Accounts; /*done*/
DROP TABLE IF EXISTS Categories; /*done*/
DROP TABLE IF EXISTS Transactions; /*done*/
DROP TABLE IF EXISTS Budgets;  /*done*/
DROP TABLE IF EXISTS Receipts; /*done*/
DROP TABLE IF EXISTS Bills; /*done*/
DROP TABLE IF EXISTS Savings_Goals;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE Transaction_Types(
    type_id int NOT NULL AUTO_INCREMENT,
    type_name varchar(255) NOT NULL,
    PRIMARY KEY(type_id));

CREATE TABLE Accounts(
    account_id int NOT NULL AUTO_INCREMENT,
    user_id int NOT NULL,
    account_name varchar(255) NOT NULL,
    account_type ENUM('checking','savings','credit','cash') NOT NULL,
    starting_balance decimal(12,2) NOT NULL DEFAULT 0.00,
    created timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY(account_id),
    UNIQUE(user_id, account_name),
    FOREIGN KEY(user_id) REFERENCES Users(user_id) ON DELETE CASCADE);

CREATE TABLE Categories(
    category_id int NOT NULL AUTO_INCREMENT,
    user_id int NULL,
    category_name varchar(255) NOT NULL,
    PRIMARY KEY(category_id),
    FOREIGN KEY(user_id) REFERENCES Users(user_id) ON DELETE CASCADE);


CREATE TABLE Transactions(
    transaction_id int NOT NULL AUTO_INCREMENT,
    account_id int NOT NULL,
    category_id int NOT NULL,
    type_id int NOT NULL,
    amount decimal(12,2) NOT NULL CHECK (amount > 0),
    transaction_date date NOT NULL,
    description varchar(255) NOT NULL,
    created timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY(transaction_id),
    FOREIGN KEY(account_id) REFERENCES Accounts(account_id) ON DELETE CASCADE,
    FOREIGN KEY(category_id) REFERENCES Categories(category_id),
    FOREIGN KEY(type_id) REFERENCES Transaction_Types(type_id),
    INDEX(transaction_date));


CREATE TABLE Budgets(
    budget_id int NOT NULL AUTO_INCREMENT,
    user_id int NOT NULL,
    category_id int NOT NULL,
    amount_limit decimal(12,2) NOT NULL CHECK (amount_limit > 0),
    budget_month date NOT NULL,  
    PRIMARY KEY(budget_id),
    UNIQUE(user_id, category_id, budget_month),
    FOREIGN KEY(user_id) REFERENCES Users(user_id) ON DELETE CASCADE,
    FOREIGN KEY(category_id) REFERENCES Categories(category_id));

CREATE TABLE Receipts(
    receipt_id int NOT NULL AUTO_INCREMENT,
    transaction_id int NOT NULL,
    file_name varchar(255) NOT NULL,
    uploaded timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY(receipt_id),
    UNIQUE(file_name),
    FOREIGN KEY(transaction_id) REFERENCES Transactions(transaction_id) ON DELETE CASCADE); 


CREATE TABLE Bills(
    bill_id int NOT NULL AUTO_INCREMENT,
    user_id int NOT NULL,
    bill_name varchar(255) NOT NULL,
    amount decimal(10,2) NOT NULL CHECK (amount > 0),
    due_date date NOT NULL,
    paid_on date NULL,
    PRIMARY KEY(bill_id),
    FOREIGN KEY(user_id) REFERENCES Users(user_id) ON DELETE CASCADE,
    INDEX(user_id, due_date));

CREATE TABLE Savings_Goals(
    goal_id int NOT NULL AUTO_INCREMENT,
    user_id int NOT NULL,
    goal_name varchar(255)  NOT NULL,
    target_amount  decimal(10,2) NOT NULL CHECK (target_amount > 0),
    current_amount decimal(10,2) NOT NULL DEFAULT 0.00 CHECK (current_amount >= 0),
    PRIMARY KEY(goal_id),
    FOREIGN KEY(user_id) REFERENCES Users(user_id) ON DELETE CASCADE);
-- Add features without dropping or replacing existing records.
ALTER TABLE Bills ADD COLUMN IF NOT EXISTS paid_on DATE NULL;
CREATE TABLE IF NOT EXISTS Password_Resets (
    token_hash CHAR(64) NOT NULL PRIMARY KEY,
    user_id INT NOT NULL,
    created_at DATETIME NOT NULL,
    expires_at DATETIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE,
    INDEX (user_id), INDEX (expires_at)
) ENGINE=InnoDB;

-- Basic choices are available even without the optional demo data.
INSERT INTO Transaction_Types (type_id, type_name) VALUES (1, 'Income'), (2, 'Expense');
INSERT INTO Categories (category_id, user_id, category_name) VALUES
(1, NULL, 'Salary'), (2, NULL, 'Side Income'), (3, NULL, 'Rent'),
(4, NULL, 'Groceries'), (5, NULL, 'Utilities'), (6, NULL, 'Dining Out'),
(7, NULL, 'Transportation'), (8, NULL, 'Entertainment'), (9, NULL, 'Shopping'), (10, NULL, 'School');
