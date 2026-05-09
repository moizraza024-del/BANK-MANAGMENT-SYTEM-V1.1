

USE moiz_bank;


-- Loan Types Table
CREATE TABLE loan_types (
    id INT IDENTITY(1,1) PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    interest_rate DECIMAL(5,2) NOT NULL, -- annual interest rate percentage
    max_amount DECIMAL(15,2) NOT NULL,
    min_amount DECIMAL(15,2) DEFAULT 0,
    max_duration_months INT NOT NULL, -- maximum loan duration in months
    min_duration_months INT DEFAULT 1,
    is_active BIT DEFAULT 1,
    created_by INT NOT NULL,
    created_at DATETIME DEFAULT GETDATE(),
    updated_at DATETIME DEFAULT GETDATE(),
    FOREIGN KEY (created_by) REFERENCES admins(id)
);

CREATE TABLE loans (
    id INT IDENTITY(1,1) PRIMARY KEY,
    user_id INT NOT NULL,
    loan_type_id INT NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    duration_months INT NOT NULL,
    interest_rate DECIMAL(5,2) NOT NULL, -- snapshot at time of application
    total_payable DECIMAL(15,2) NOT NULL, -- amount + interest
    monthly_installment DECIMAL(15,2) NOT NULL,
    purpose TEXT,
    status VARCHAR(20) CHECK (status IN ('pending', 'approved', 'rejected', 'active', 'paid', 'default', 'cancelled')) DEFAULT 'pending',
    approved_by INT,
    approved_at DATETIME,
    disbursed_at DATETIME, -- when loan amount was transferred to user account
    due_date DATE, -- final repayment date
    created_at DATETIME DEFAULT GETDATE(),
    updated_at DATETIME DEFAULT GETDATE(),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (loan_type_id) REFERENCES loan_types(id),
    FOREIGN KEY (approved_by) REFERENCES admins(id)
);


-- Loan Repayments Table (Installments)
CREATE TABLE loan_repayments (
    id INT IDENTITY(1,1) PRIMARY KEY,
    loan_id INT NOT NULL,
    installment_number INT NOT NULL, -- 1,2,3...
    due_date DATE NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    paid_amount DECIMAL(15,2) DEFAULT 0,
    paid_at DATETIME,
    payment_method VARCHAR(50), -- 'balance', 'bank_transfer', etc.
    status VARCHAR(20) CHECK (status IN ('pending', 'paid', 'overdue', 'partial')) DEFAULT 'pending',
    remarks TEXT,
    created_at DATETIME DEFAULT GETDATE(),
    updated_at DATETIME DEFAULT GETDATE(),
    FOREIGN KEY (loan_id) REFERENCES loans(id) ON DELETE CASCADE
);


-- Loan Suspensions Table (Track user suspensions due to overdue loans)
CREATE TABLE loan_suspensions (
    id INT IDENTITY(1,1) PRIMARY KEY,
    user_id INT NOT NULL,
    loan_id INT NOT NULL,
    reason TEXT,
    suspended_by INT NOT NULL,
    suspended_at DATETIME DEFAULT GETDATE(),
    lifted_at DATETIME,
    is_active BIT DEFAULT 1,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (loan_id) REFERENCES loans(id),
    FOREIGN KEY (suspended_by) REFERENCES admins(id)
);


-- Insert default loan types (using admin ID 1)
INSERT INTO loan_types (name, description, interest_rate, max_amount, min_amount, max_duration_months, min_duration_months, created_by) VALUES
('Personal Loan', 'Loan for personal expenses', 12.5, 500000.00, 10000.00, 60, 6, 1),
('Business Loan', 'Loan for business expansion', 10.0, 2000000.00, 50000.00, 120, 12, 1),
('Education Loan', 'Loan for education fees', 8.5, 1000000.00, 20000.00, 84, 6, 1),
('Home Loan', 'Loan for home purchase/renovation', 9.0, 5000000.00, 100000.00, 240, 12, 1);


-- Create indexes for performance
CREATE INDEX idx_loans_user ON loans(user_id);
CREATE INDEX idx_loans_status ON loans(status);
CREATE INDEX idx_loans_due_date ON loans(due_date);
CREATE INDEX idx_loan_repayments_loan ON loan_repayments(loan_id);
CREATE INDEX idx_loan_repayments_status ON loan_repayments(status);
CREATE INDEX idx_loan_repayments_due_date ON loan_repayments(due_date);
CREATE INDEX idx_loan_suspensions_user ON loan_suspensions(user_id);
CREATE INDEX idx_loan_suspensions_active ON loan_suspensions(is_active);


-- Stored procedure to calculate loan details
CREATE PROCEDURE sp_calculate_loan
    @amount DECIMAL(15,2),
    @interest_rate DECIMAL(5,2),
    @duration_months INT
AS
BEGIN
    DECLARE @monthly_interest_rate DECIMAL(10,6) = @interest_rate / 12 / 100;
    DECLARE @total_payable DECIMAL(15,2) = @amount * POWER(1 + @monthly_interest_rate, @duration_months);
    DECLARE @monthly_installment DECIMAL(15,2) = @total_payable / @duration_months;
    
    SELECT 
        @amount AS principal,
        @interest_rate AS annual_interest_rate,
        @duration_months AS duration_months,
        @total_payable AS total_payable,
        @monthly_installment AS monthly_installment;
END


-- Stored procedure to create loan application
CREATE PROCEDURE sp_create_loan_application
    @user_id INT,
    @loan_type_id INT,
    @amount DECIMAL(15,2),
    @duration_months INT,
    @purpose TEXT = NULL
AS
BEGIN
    DECLARE @interest_rate DECIMAL(5,2);
    DECLARE @total_payable DECIMAL(15,2);
    DECLARE @monthly_installment DECIMAL(15,2);
    
    -- Get interest rate from loan type
    SELECT @interest_rate = interest_rate 
    FROM loan_types 
    WHERE id = @loan_type_id AND is_active = 1;
    
    IF @interest_rate IS NULL
    BEGIN
        RAISERROR('Invalid loan type or inactive', 16, 1);
        RETURN;
    END
    
    -- Calculate total payable and monthly installment (simple interest for simplicity)
    SET @total_payable = @amount * (1 + (@interest_rate / 100) * (@duration_months / 12.0));
    SET @monthly_installment = @total_payable / @duration_months;
    
    INSERT INTO loans (user_id, loan_type_id, amount, duration_months, interest_rate, total_payable, monthly_installment, purpose, status)
    VALUES (@user_id, @loan_type_id, @amount, @duration_months, @interest_rate, @total_payable, @monthly_installment, @purpose, 'pending');
    
    SELECT SCOPE_IDENTITY() AS loan_id;
END


-- Stored procedure to approve loan
CREATE PROCEDURE sp_approve_loan
    @loan_id INT,
    @admin_id INT
AS
BEGIN
    DECLARE @user_id INT;
    DECLARE @amount DECIMAL(15,2);
    DECLARE @due_date DATE;
    
    SELECT @user_id = user_id, @amount = amount
    FROM loans 
    WHERE id = @loan_id AND status = 'pending';
    
    IF @@ROWCOUNT = 0
    BEGIN
        RAISERROR('Loan not found or not pending', 16, 1);
        RETURN;
    END
    
    -- Calculate due date (today + duration months)
    SET @due_date = DATEADD(MONTH, (SELECT duration_months FROM loans WHERE id = @loan_id), GETDATE());
    
    -- Update loan status
    UPDATE loans 
    SET status = 'approved', 
        approved_by = @admin_id, 
        approved_at = GETDATE(),
        due_date = @due_date
    WHERE id = @loan_id;
    
    -- Create repayment schedule (simplified: one installment per month)
    DECLARE @installment_number INT = 1;
    DECLARE @monthly_installment DECIMAL(15,2);
    DECLARE @due_date_installment DATE;
    
    SELECT @monthly_installment = monthly_installment 
    FROM loans 
    WHERE id = @loan_id;
    
    WHILE @installment_number <= (SELECT duration_months FROM loans WHERE id = @loan_id)
    BEGIN
        SET @due_date_installment = DATEADD(MONTH, @installment_number, GETDATE());
        
        INSERT INTO loan_repayments (loan_id, installment_number, due_date, amount, status)
        VALUES (@loan_id, @installment_number, @due_date_installment, @monthly_installment, 'pending');
        
        SET @installment_number = @installment_number + 1;
    END
    
    -- Optionally disburse loan amount to user's main balance (uncomment if needed)
    -- UPDATE users SET main_balance = main_balance + @amount WHERE id = @user_id;
    
    SELECT 'Loan approved successfully' AS message;
END


-- Stored procedure to record loan repayment
CREATE PROCEDURE sp_record_loan_repayment
    @loan_id INT,
    @installment_number INT,
    @paid_amount DECIMAL(15,2),
    @payment_method VARCHAR(50) = 'balance'
AS
BEGIN
    DECLARE @due_amount DECIMAL(15,2);
    DECLARE @user_id INT;
    
    SELECT @due_amount = lr.amount, @user_id = l.user_id
    FROM loan_repayments lr
    INNER JOIN loans l ON lr.loan_id = l.id
    WHERE lr.loan_id = @loan_id AND lr.installment_number = @installment_number AND lr.status IN ('pending', 'partial');
    
    IF @due_amount IS NULL
    BEGIN
        RAISERROR('Installment not found or already paid', 16, 1);
        RETURN;
    END
    
    -- Update repayment record
    UPDATE loan_repayments 
    SET paid_amount = @paid_amount,
        paid_at = GETDATE(),
        payment_method = @payment_method,
        status = CASE 
                    WHEN @paid_amount >= @due_amount THEN 'paid'
                    ELSE 'partial'
                 END
    WHERE loan_id = @loan_id AND installment_number = @installment_number;
    
    -- Deduct from user's main balance (if payment method is balance)
    IF @payment_method = 'balance'
    BEGIN
        UPDATE users 
        SET main_balance = main_balance - @paid_amount 
        WHERE id = @user_id;
    END
    
    -- Check if all installments are paid to mark loan as paid
    IF NOT EXISTS (SELECT 1 FROM loan_repayments WHERE loan_id = @loan_id AND status IN ('pending', 'partial'))
    BEGIN
        UPDATE loans SET status = 'paid', updated_at = GETDATE() WHERE id = @loan_id;
    END
    
    SELECT 'Repayment recorded successfully' AS message;
END


-- View for user loan summary
CREATE VIEW vw_user_loan_summary AS
SELECT 
    u.id AS user_id,
    u.account_no,
    u.full_name,
    COUNT(l.id) AS total_loans,
    SUM(CASE WHEN l.status = 'active' THEN 1 ELSE 0 END) AS active_loans,
    SUM(CASE WHEN l.status = 'pending' THEN 1 ELSE 0 END) AS pending_loans,
    SUM(CASE WHEN l.status IN ('approved', 'active') THEN l.amount ELSE 0 END) AS total_borrowed,
    SUM(CASE WHEN l.status = 'paid' THEN l.amount ELSE 0 END) AS total_repaid,
    MAX(CASE WHEN lr.status = 'overdue' THEN 1 ELSE 0 END) AS has_overdue
FROM users u
LEFT JOIN loans l ON u.id = l.user_id
LEFT JOIN loan_repayments lr ON l.id = lr.loan_id AND lr.status = 'overdue'
GROUP BY u.id, u.account_no, u.full_name;


-- View for admin loan dashboard
CREATE VIEW vw_admin_loan_dashboard AS
SELECT 
    (SELECT COUNT(*) FROM loans WHERE status = 'pending') AS pending_applications,
    (SELECT COUNT(*) FROM loans WHERE status = 'active') AS active_loans,
    (SELECT COUNT(*) FROM loan_repayments WHERE status = 'overdue') AS overdue_installments,
    (SELECT SUM(amount) FROM loans WHERE status IN ('approved', 'active')) AS total_disbursed,
    (SELECT SUM(paid_amount) FROM loan_repayments WHERE status = 'paid') AS total_repaid,
    (SELECT COUNT(*) FROM loan_suspensions WHERE is_active = 1) AS suspended_users;
