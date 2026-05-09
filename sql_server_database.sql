

-- Create database
CREATE DATABASE moiz_bank;


USE moiz_bank;


CREATE TABLE admins (
    id INT IDENTITY(1,1) PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    created_at DATETIME DEFAULT GETDATE()
);



CREATE TABLE users (
    id INT IDENTITY(1,1) PRIMARY KEY,
    account_no VARCHAR(20) UNIQUE NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    main_balance DECIMAL(15,2) DEFAULT 0.00,
    saving_balance DECIMAL(15,2) DEFAULT 0.00,
    is_active BIT DEFAULT 1,
    created_by INT,
    created_at DATETIME DEFAULT GETDATE(),
    FOREIGN KEY (created_by) REFERENCES admins(id)
);



CREATE TABLE transactions (
    id INT IDENTITY(1,1) PRIMARY KEY,
    user_id INT NOT NULL,
    type VARCHAR(20) CHECK (type IN ('deposit', 'withdrawal')) NOT NULL,
    account_type VARCHAR(10) CHECK (account_type IN ('main', 'saving')) NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    status VARCHAR(20) CHECK (status IN ('pending', 'approved', 'rejected')) DEFAULT 'pending',
    proof_image VARCHAR(255),
    bank_details TEXT,
    remarks TEXT,
    approved_by INT,
    created_at DATETIME DEFAULT GETDATE(),
    updated_at DATETIME DEFAULT GETDATE(),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES admins(id)
);



CREATE TABLE announcements (
    id INT IDENTITY(1,1) PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    created_by INT NOT NULL,
    is_active BIT DEFAULT 1,
    created_at DATETIME DEFAULT GETDATE(),
    FOREIGN KEY (created_by) REFERENCES admins(id)
);



INSERT INTO admins (username, password, full_name) VALUES 
('admin', '0192023a7bbd73250516f069df18b500', 'Super Administrator');


-
INSERT INTO users (account_no, full_name, username, password, main_balance, saving_balance, created_by) VALUES 
('MB20240001', 'Ali Ahmed', 'aliahmed', '482c811da5d5b4bc6d497ffa98491e38', 15000.00, 5000.00, 1),
('MB20240002', 'Sara Khan', 'sarakhan', '482c811da5d5b4bc6d497ffa98491e38', 25000.00, 10000.00, 1),
('MB20240003', 'Mohammad Bilal', 'mbilal', '482c811da5d5b4bc6d497ffa98491e38', 5000.00, 2000.00, 1);



INSERT INTO transactions (user_id, type, account_type, amount, status, remarks, approved_by) VALUES 
(1, 'deposit', 'main', 5000.00, 'approved', 'Initial deposit', 1),
(1, 'deposit', 'saving', 3000.00, 'approved', 'Saving deposit', 1),
(1, 'withdrawal', 'main', 2000.00, 'approved', 'Cash withdrawal', 1),
(2, 'deposit', 'main', 10000.00, 'approved', 'Business deposit', 1),
(2, 'deposit', 'saving', 5000.00, 'approved', 'Saving account', 1),
(3, 'deposit', 'main', 3000.00, 'pending', 'Pending approval', NULL),
(3, 'withdrawal', 'main', 1000.00, 'rejected', 'Insufficient documents', 1);



INSERT INTO announcements (title, message, created_by) VALUES 
('Welcome to Moiz Bank', 'We are pleased to announce the launch of Moiz Bank - your trusted banking partner.', 1),
('Holiday Schedule', 'Bank will remain closed on Friday for weekly holiday.', 1),
('New Services Available', 'Now avail online transaction services through our web portal.', 1);


CREATE INDEX idx_users_account ON users(account_no);
CREATE INDEX idx_transactions_user ON transactions(user_id);
CREATE INDEX idx_transactions_status ON transactions(status);
CREATE INDEX idx_transactions_date ON transactions(created_at);

CREATE VIEW vw_user_transaction_summary AS
SELECT 
    u.id,
    u.account_no,
    u.full_name,
    u.main_balance,
    u.saving_balance,
    COUNT(t.id) AS total_transactions,
    SUM(CASE WHEN t.type = 'deposit' AND t.status = 'approved' THEN t.amount ELSE 0 END) AS total_deposits,
    SUM(CASE WHEN t.type = 'withdrawal' AND t.status = 'approved' THEN t.amount ELSE 0 END) AS total_withdrawals
FROM users u
LEFT JOIN transactions t ON u.id = t.user_id
GROUP BY u.id, u.account_no, u.full_name, u.main_balance, u.saving_balance;


CREATE VIEW vw_admin_dashboard_stats AS
SELECT 
    (SELECT COUNT(*) FROM users WHERE is_active = 1) AS total_active_users,
    (SELECT COUNT(*) FROM transactions WHERE status = 'pending') AS pending_transactions,
    (SELECT SUM(amount) FROM transactions WHERE type = 'deposit' AND status = 'approved') AS total_deposits,
    (SELECT SUM(amount) FROM transactions WHERE type = 'withdrawal' AND status = 'approved') AS total_withdrawals,
    (SELECT SUM(main_balance + saving_balance) FROM users WHERE is_active = 1) AS total_balance;


CREATE PROCEDURE sp_create_user
    @account_no VARCHAR(20),
    @full_name VARCHAR(100),
    @username VARCHAR(50),
    @password VARCHAR(255),
    @created_by INT
AS
BEGIN
    INSERT INTO users (account_no, full_name, username, password, created_by)
    VALUES (@account_no, @full_name, @username, @password, @created_by);
    
    SELECT SCOPE_IDENTITY() AS new_user_id;
END



CREATE PROCEDURE sp_process_transaction
    @user_id INT,
    @type VARCHAR(20),
    @account_type VARCHAR(10),
    @amount DECIMAL(15,2),
    @remarks TEXT = NULL,
    @approved_by INT = NULL
AS
BEGIN
    DECLARE @status VARCHAR(20) = 'pending';
    
    IF @approved_by IS NOT NULL
        SET @status = 'approved';
    
    INSERT INTO transactions (user_id, type, account_type, amount, status, remarks, approved_by)
    VALUES (@user_id, @type, @account_type, @amount, @status, @remarks, @approved_by);
    
    SELECT SCOPE_IDENTITY() AS transaction_id;
END

CREATE PROCEDURE sp_approve_transaction
    @transaction_id INT,
    @admin_id INT
AS
BEGIN
    DECLARE @user_id INT;
    DECLARE @type VARCHAR(20);
    DECLARE @account_type VARCHAR(10);
    DECLARE @amount DECIMAL(15,2);
    
    -- Get transaction details
    SELECT @user_id = user_id, @type = type, @account_type = account_type, @amount = amount
    FROM transactions 
    WHERE id = @transaction_id AND status = 'pending';
    
    IF @@ROWCOUNT = 0
    BEGIN
        RAISERROR('Transaction not found or already processed', 16, 1);
        RETURN;
    END
    
    -- Update transaction status
    UPDATE transactions 
    SET status = 'approved', approved_by = @admin_id, updated_at = GETDATE()
    WHERE id = @transaction_id;
    
    -- Update user balance
    IF @type = 'deposit'
    BEGIN
        IF @account_type = 'main'
            UPDATE users SET main_balance = main_balance + @amount WHERE id = @user_id;
        ELSE
            UPDATE users SET saving_balance = saving_balance + @amount WHERE id = @user_id;
    END
    ELSE IF @type = 'withdrawal'
    BEGIN
        IF @account_type = 'main'
            UPDATE users SET main_balance = main_balance - @amount WHERE id = @user_id;
        ELSE
            UPDATE users SET saving_balance = saving_balance - @amount WHERE id = @user_id;
    END
    
    SELECT 'Transaction approved successfully' AS message;
END


CREATE FUNCTION fn_generate_account_no()
RETURNS VARCHAR(20)
AS
BEGIN
    DECLARE @prefix VARCHAR(10) = 'MB' + CONVERT(VARCHAR(4), YEAR(GETDATE()));
    DECLARE @count INT;
    
    SELECT @count = COUNT(*) + 1 
    FROM users 
    WHERE account_no LIKE @prefix + '%';
    
    RETURN @prefix + RIGHT('0000' + CAST(@count AS VARCHAR(4)), 4);
END



CREATE FUNCTION fn_get_user_balance(@user_id INT)
RETURNS TABLE
AS
RETURN
    SELECT 
        main_balance,
        saving_balance,
        main_balance + saving_balance AS total_balance
    FROM users 
    WHERE id = @user_id;



CREATE TRIGGER tr_transactions_update_timestamp
ON transactions
AFTER UPDATE
AS
BEGIN
    UPDATE transactions
    SET updated_at = GETDATE()
    WHERE id IN (SELECT id FROM inserted);
END


-- Trigger to validate withdrawal amount
CREATE TRIGGER tr_validate_withdrawal
ON transactions
INSTEAD OF INSERT
AS
BEGIN
    DECLARE @user_id INT, @type VARCHAR(20), @account_type VARCHAR(10), @amount DECIMAL(15,2);
    
    SELECT @user_id = user_id, @type = type, @account_type = account_type, @amount = amount
    FROM inserted;
    
    IF @type = 'withdrawal'
    BEGIN
        DECLARE @available_balance DECIMAL(15,2);
        
        IF @account_type = 'main'
            SELECT @available_balance = main_balance FROM users WHERE id = @user_id;
        ELSE
            SELECT @available_balance = saving_balance FROM users WHERE id = @user_id;
        
        IF @available_balance < @amount
        BEGIN
            RAISERROR('Insufficient balance for withdrawal', 16, 1);
            RETURN;
        END
    END
    
    -- Insert the transaction
    INSERT INTO transactions (user_id, type, account_type, amount, status, proof_image, bank_details, remarks, approved_by, created_at, updated_at)
    SELECT user_id, type, account_type, amount, status, proof_image, bank_details, remarks, approved_by, created_at, updated_at
    FROM inserted;
END



SELECT 
    t.id AS transaction_id,
    u.account_no,
    u.full_name,
    t.type,
    t.account_type,
    t.amount,
    t.status,
    a.full_name AS approved_by_admin,
    t.created_at
FROM transactions t
JOIN users u ON t.user_id = u.id
LEFT JOIN admins a ON t.approved_by = a.id
ORDER BY t.created_at DESC;


SELECT 
    u.account_no,
    u.full_name,
    COUNT(t.id) AS transaction_count,
    SUM(CASE WHEN t.status = 'approved' THEN t.amount ELSE 0 END) AS approved_amount,
    SUM(CASE WHEN t.status = 'pending' THEN t.amount ELSE 0 END) AS pending_amount
FROM users u
LEFT JOIN transactions t ON u.id = t.user_id
GROUP BY u.account_no, u.full_name
ORDER BY transaction_count DESC;


SELECT 
    account_no,
    full_name,
    main_balance,
    saving_balance,
    main_balance + saving_balance AS total_balance
FROM users
ORDER BY total_balance DESC;


SELECT dbo.fn_generate_account_no() AS new_account_no;

-
SELECT * FROM vw_user_transaction_summary;


EXEC sp_create_user 'MB20240004', 'Test User', 'testuser', 'password123', 1;


PRINT ' Moiz Bank SQL Server Database Setup Completed Successfully!';
PRINT ' Database Summary:';
SELECT 
    (SELECT COUNT(*) FROM admins) AS 'Admins',
    (SELECT COUNT(*) FROM users) AS 'Users', 
    (SELECT COUNT(*) FROM transactions) AS 'Transactions',
    (SELECT COUNT(*) FROM announcements) AS 'Announcements';

   
USE moiz_bank;


-- Update admin password
UPDATE admins 
SET password = '0192023a7bbd73250516f069df18b500'
WHERE username = 'admin';


-- Update user passwords (hash of 'password123')
UPDATE users 
SET password = '482c811da5d5b4bc6d497ffa98491e38'
WHERE username IN ('aliahmed', 'sarakhan', 'mbilal');


SELECT 'Passwords updated successfully' AS Status;

