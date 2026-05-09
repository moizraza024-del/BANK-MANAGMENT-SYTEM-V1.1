-- ==================== BANK SETTINGS TABLE ====================
-- Add bank settings table for deposit instructions
CREATE TABLE bank_settings (
    id INT IDENTITY(1,1) PRIMARY KEY,
    bank_name VARCHAR(100) NOT NULL,
    account_number VARCHAR(50) NOT NULL,
    account_holder_name VARCHAR(100) NOT NULL,
    is_active BIT DEFAULT 1,
    created_by INT NOT NULL,
    created_at DATETIME DEFAULT GETDATE(),
    updated_at DATETIME DEFAULT GETDATE(),
    FOREIGN KEY (created_by) REFERENCES admins(id)
);


-- Insert default bank settings (using admin ID 1)
INSERT INTO bank_settings (bank_name, account_number, account_holder_name, created_by) 
VALUES ('Moiz Bank', '1234567890', 'Moiz Bank Admin', 1);


-- Create index for active settings
CREATE INDEX idx_bank_settings_active ON bank_settings(is_active);


-- Stored procedure to get active bank settings
CREATE PROCEDURE sp_get_active_bank_settings
AS
BEGIN
    SELECT TOP 1 bank_name, account_number, account_holder_name
    FROM bank_settings
    WHERE is_active = 1
    ORDER BY updated_at DESC;
END
