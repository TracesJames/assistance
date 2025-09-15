-- =====================================================
-- Financial Assistance Disbursement Tracker Database
-- The City Government of Valencia, Bukidnon
-- =====================================================

-- Create the database
CREATE DATABASE IF NOT EXISTS assistance_tracker CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Use the database
USE assistance_tracker;

-- =====================================================
-- FUNDING SOURCES TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS funding_sources (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    budget DECIMAL(15,2) DEFAULT 0.00,
    allocated DECIMAL(15,2) DEFAULT 0.00,
    remaining DECIMAL(15,2) DEFAULT 0.00,
    utilization DECIMAL(5,2) DEFAULT 0.00,
    status ENUM('Active', 'Inactive', 'Suspended') DEFAULT 'Active',
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =====================================================
-- ASSISTANCE CATEGORIES TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS assistance_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    max_amount DECIMAL(15,2) DEFAULT 0.00,
    icon VARCHAR(50),
    color_class VARCHAR(100),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =====================================================
-- DAILY CEILING SETTINGS TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS daily_ceiling_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ceiling_amount DECIMAL(15,2) DEFAULT 0.00,
    reset_frequency ENUM('daily', 'weekly', 'monthly') DEFAULT 'daily',
    last_reset_date DATE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =====================================================
-- BUDGETS TABLE (Entity #2 - Budget allocations)
-- =====================================================
CREATE TABLE IF NOT EXISTS budgets (
    budget_id INT AUTO_INCREMENT PRIMARY KEY,
    funding_source_id INT NOT NULL,
    total_amount DECIMAL(15,2) NOT NULL,
    used_amount DECIMAL(15,2) DEFAULT 0.00,
    remaining_amount DECIMAL(15,2) GENERATED ALWAYS AS (total_amount - used_amount) STORED,
    date_set DATE NOT NULL DEFAULT (CURDATE()),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (funding_source_id) REFERENCES funding_sources(id) ON DELETE CASCADE,
    UNIQUE KEY unique_funding_source_date (funding_source_id, date_set)
);

-- =====================================================
-- DAILY CEILING TABLE (Entity #3 - Per budget daily limits)
-- =====================================================
CREATE TABLE IF NOT EXISTS daily_ceilings (
    ceiling_id INT AUTO_INCREMENT PRIMARY KEY,
    budget_id INT NOT NULL,
    amount_limit DECIMAL(15,2) NOT NULL,
    date_set DATE NOT NULL DEFAULT (CURDATE()),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (budget_id) REFERENCES budgets(budget_id) ON DELETE CASCADE,
    UNIQUE KEY unique_budget_date (budget_id, date_set)
);

-- =====================================================
-- ASSISTANCE REQUESTS TABLE (Entity #5 - Requests/Disbursements)
-- =====================================================
CREATE TABLE IF NOT EXISTS assistance_requests (
    request_id INT AUTO_INCREMENT PRIMARY KEY,
    request_number VARCHAR(50) UNIQUE NOT NULL,
    beneficiary_name VARCHAR(255) NOT NULL,
    beneficiary_contact VARCHAR(100),
    beneficiary_address TEXT,
    assistance_type_id INT NOT NULL,
    budget_id INT NOT NULL,
    ceiling_id INT NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    status ENUM('Pending', 'Approved', 'Processed') DEFAULT 'Pending',
    date_requested DATE NOT NULL DEFAULT (CURDATE()),
    date_approved DATE,
    date_processed DATE,
    approved_by VARCHAR(100),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (assistance_type_id) REFERENCES assistance_categories(id),
    FOREIGN KEY (budget_id) REFERENCES budgets(budget_id),
    FOREIGN KEY (ceiling_id) REFERENCES daily_ceilings(ceiling_id)
);

-- =====================================================
-- DISBURSEMENTS TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS disbursements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL,
    disbursement_number VARCHAR(50) UNIQUE NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    disbursement_date DATE NOT NULL,
    disbursed_by VARCHAR(100),
    receipt_number VARCHAR(100),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (request_id) REFERENCES assistance_requests(request_id)
);

-- =====================================================
-- DAILY SUMMARIES TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS daily_summaries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    summary_date DATE UNIQUE NOT NULL,
    total_approved DECIMAL(15,2) DEFAULT 0.00,
    total_disbursed DECIMAL(15,2) DEFAULT 0.00,
    total_requests INT DEFAULT 0,
    total_approved_requests INT DEFAULT 0,
    ceiling_amount DECIMAL(15,2) DEFAULT 0.00,
    ceiling_utilization DECIMAL(5,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =====================================================
-- CATEGORY DAILY TOTALS TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS category_daily_totals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    summary_date DATE NOT NULL,
    category_id INT NOT NULL,
    total_amount DECIMAL(15,2) DEFAULT 0.00,
    request_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (category_id) REFERENCES assistance_categories(id),
    UNIQUE KEY unique_date_category (summary_date, category_id)
);

-- =====================================================
-- FUND DAILY TOTALS TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS fund_daily_totals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    summary_date DATE NOT NULL,
    fund_source_id INT NOT NULL,
    total_used DECIMAL(15,2) DEFAULT 0.00,
    remaining_budget DECIMAL(15,2) DEFAULT 0.00,
    utilization_rate DECIMAL(5,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (fund_source_id) REFERENCES funding_sources(id),
    UNIQUE KEY unique_date_fund (summary_date, fund_source_id)
);

-- =====================================================
-- SYSTEM SETTINGS TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS system_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =====================================================
-- AUDIT LOG TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS audit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(100),
    action VARCHAR(100) NOT NULL,
    table_name VARCHAR(100),
    record_id INT,
    old_values JSON,
    new_values JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


-- =====================================================
-- INSERT DEFAULT DATA
-- =====================================================

-- Insert default funding sources
INSERT INTO funding_sources (name, budget, status, description) VALUES
('GAD Fund', 500000.00, 'Active', 'Gender and Development Fund'),
('CMO Fund', 300000.00, 'Active', 'City Mayor\'s Office Fund');

-- Insert default assistance categories
INSERT INTO assistance_categories (name, description, max_amount, icon, color_class) VALUES
('Medicine', 'Medical assistance and prescription drugs', 10000.00, 'fas fa-pills', 'bg-blue-50 text-blue-700'),
('Hospitalization', 'Hospital bills and medical procedures', 50000.00, 'fas fa-hospital', 'bg-green-50 text-green-700'),
('Educational', 'School fees and educational expenses', 25000.00, 'fas fa-graduation-cap', 'bg-yellow-50 text-yellow-700'),
('Burial', 'Funeral and burial expenses', 30000.00, 'fas fa-cross', 'bg-gray-50 text-gray-700'),
('Subsistence', 'Basic living and subsistence needs', 15000.00, 'fas fa-home', 'bg-orange-50 text-orange-700');

-- Insert default daily ceiling setting
INSERT INTO daily_ceiling_settings (ceiling_amount, reset_frequency) VALUES
(50000.00, 'daily');

-- Insert default budgets for funding sources
INSERT INTO budgets (funding_source_id, total_amount, date_set) 
SELECT id, budget, CURDATE() FROM funding_sources WHERE status = 'Active';

-- Insert default daily ceilings for budgets
INSERT INTO daily_ceilings (budget_id, amount_limit, date_set)
SELECT b.budget_id, 50000.00, CURDATE() 
FROM budgets b 
WHERE b.date_set = CURDATE();

-- Insert default system settings
INSERT INTO system_settings (setting_key, setting_value, description) VALUES
('organization_name', 'The City Government of Valencia, Bukidnon', 'Name of the organization'),
('currency', 'PHP', 'Default currency for the system'),
('timezone', 'Asia/Manila', 'Default timezone'),
('date_format', 'Y-m-d', 'Default date format'),
('decimal_places', '2', 'Number of decimal places for amounts'),
('auto_reset_daily', 'true', 'Automatically reset daily totals'),
('notification_enabled', 'true', 'Enable system notifications'),
('max_file_size', '5242880', 'Maximum file upload size in bytes');

-- =====================================================
-- CREATE INDEXES FOR BETTER PERFORMANCE
-- =====================================================

-- Indexes for assistance_requests
CREATE INDEX idx_requests_date ON assistance_requests(date_requested);
CREATE INDEX idx_requests_status ON assistance_requests(status);
CREATE INDEX idx_requests_category ON assistance_requests(assistance_type_id);
CREATE INDEX idx_requests_fund ON assistance_requests(budget_id);

-- Indexes for disbursements
CREATE INDEX idx_disbursements_date ON disbursements(disbursement_date);
CREATE INDEX idx_disbursements_request ON disbursements(request_id);

-- Indexes for daily summaries
CREATE INDEX idx_summaries_date ON daily_summaries(summary_date);

-- Indexes for category daily totals
CREATE INDEX idx_category_totals_date ON category_daily_totals(summary_date);
CREATE INDEX idx_category_totals_category ON category_daily_totals(category_id);

-- Indexes for fund daily totals
CREATE INDEX idx_fund_totals_date ON fund_daily_totals(summary_date);
CREATE INDEX idx_fund_totals_fund ON fund_daily_totals(fund_source_id);

-- Indexes for audit log
CREATE INDEX idx_audit_user ON audit_log(user_id);
CREATE INDEX idx_audit_action ON audit_log(action);
CREATE INDEX idx_audit_date ON audit_log(created_at);

-- =====================================================
-- CREATE VIEWS FOR COMMON QUERIES
-- =====================================================

-- View for current fund status
CREATE VIEW v_fund_status AS
SELECT 
    fs.id,
    fs.name,
    fs.budget,
    fs.allocated as used_amount,
    (fs.budget - fs.allocated) as remaining_budget,
    CASE 
        WHEN fs.budget > 0 THEN ROUND((fs.allocated / fs.budget) * 100, 2)
        ELSE 0 
    END as utilization_rate
FROM funding_sources fs
WHERE fs.status = 'Active';

-- View for today's summary
CREATE VIEW v_today_summary AS
SELECT 
    CURDATE() as summary_date,
    COALESCE(SUM(ar.amount), 0) as total_approved,
    COALESCE(COUNT(ar.id), 0) as total_requests,
    COALESCE(SUM(CASE WHEN ar.status = 'approved' THEN 1 ELSE 0 END), 0) as approved_requests,
    COALESCE(SUM(CASE WHEN ar.status = 'disbursed' THEN 1 ELSE 0 END), 0) as disbursed_requests
FROM assistance_requests ar
WHERE ar.date_requested = CURDATE();

-- View for category totals today
CREATE VIEW v_category_totals_today AS
SELECT 
    ac.name as category_name,
    ac.max_amount,
    COALESCE(SUM(ar.amount), 0) as total_approved,
    COALESCE(COUNT(ar.id), 0) as request_count,
    ac.color_class,
    ac.icon
FROM assistance_categories ac
LEFT JOIN assistance_requests ar ON ac.id = ar.assistance_type_id 
    AND ar.date_requested = CURDATE() 
    AND ar.status IN ('approved', 'disbursed')
WHERE ac.is_active = TRUE
GROUP BY ac.id, ac.name, ac.max_amount, ac.color_class, ac.icon;

-- =====================================================
-- CREATE STORED PROCEDURES
-- =====================================================

DELIMITER //

-- Procedure to reset daily totals
CREATE PROCEDURE ResetDailyTotals()
BEGIN
    DECLARE done INT DEFAULT FALSE;
    DECLARE category_id INT;
    DECLARE fund_id INT;
    DECLARE category_cursor CURSOR FOR SELECT id FROM assistance_categories WHERE is_active = TRUE;
    DECLARE fund_cursor CURSOR FOR SELECT id FROM funding_sources WHERE status = 'Active';
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = TRUE;
    
    -- Reset daily ceiling if it's a new day
    UPDATE daily_ceiling_settings 
    SET last_reset_date = CURDATE() 
    WHERE DATE(last_reset_date) < CURDATE() OR last_reset_date IS NULL;
    
    -- Reset category daily totals
    OPEN category_cursor;
    read_category_loop: LOOP
        FETCH category_cursor INTO category_id;
        IF done THEN
            LEAVE read_category_loop;
        END IF;
        
        INSERT INTO category_daily_totals (summary_date, category_id, total_amount, request_count)
        VALUES (CURDATE(), category_id, 0.00, 0)
        ON DUPLICATE KEY UPDATE 
            total_amount = 0.00,
            request_count = 0;
    END LOOP;
    CLOSE category_cursor;
    
    -- Reset fund daily totals
    SET done = FALSE;
    OPEN fund_cursor;
    read_fund_loop: LOOP
        FETCH fund_cursor INTO fund_id;
        IF done THEN
            LEAVE read_fund_loop;
        END IF;
        
        INSERT INTO fund_daily_totals (summary_date, fund_source_id, total_used, remaining_budget, utilization_rate)
        VALUES (CURDATE(), fund_id, 0.00, 
                (SELECT budget FROM funding_sources WHERE id = fund_id), 0.00)
        ON DUPLICATE KEY UPDATE 
            total_used = 0.00,
            remaining_budget = (SELECT budget FROM funding_sources WHERE id = fund_id),
            utilization_rate = 0.00;
    END LOOP;
    CLOSE fund_cursor;
    
    -- Create or update daily summary
    INSERT INTO daily_summaries (summary_date, total_approved, total_disbursed, total_requests, total_approved_requests, ceiling_amount, ceiling_utilization)
    VALUES (CURDATE(), 0.00, 0.00, 0, 0, 
            (SELECT ceiling_amount FROM daily_ceiling_settings WHERE is_active = TRUE LIMIT 1), 0.00)
    ON DUPLICATE KEY UPDATE 
        total_approved = 0.00,
        total_disbursed = 0.00,
        total_requests = 0,
        total_approved_requests = 0,
        ceiling_utilization = 0.00;
END //

-- Procedure to approve assistance request
CREATE PROCEDURE ApproveAssistanceRequest(
    IN p_request_id INT,
    IN p_approved_amount DECIMAL(15,2),
    IN p_approved_by VARCHAR(100)
)
BEGIN
    DECLARE v_assistance_type_id INT;
    DECLARE v_budget_id INT;
    DECLARE v_ceiling_id INT;
    DECLARE v_current_status VARCHAR(20);
    DECLARE v_daily_ceiling DECIMAL(15,2);
    DECLARE v_today_total DECIMAL(15,2);
    
    -- Get request details
    SELECT assistance_type_id, budget_id, ceiling_id, status 
    INTO v_assistance_type_id, v_budget_id, v_ceiling_id, v_current_status
    FROM assistance_requests 
    WHERE request_id = p_request_id;
    
    -- Check if request exists and can be approved
    IF v_current_status IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Request not found';
    END IF;
    
    IF v_current_status != 'Pending' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Request cannot be approved';
    END IF;
    
    -- Get daily ceiling from the request's ceiling
    SELECT amount_limit INTO v_daily_ceiling 
    FROM daily_ceilings 
    WHERE ceiling_id = v_ceiling_id;
    
    -- Calculate today's total approved for this budget
    SELECT COALESCE(SUM(amount), 0) INTO v_today_total
    FROM assistance_requests 
    WHERE budget_id = v_budget_id
    AND date_requested = CURDATE() 
    AND status IN ('Approved', 'Processed');
    
    -- Check daily ceiling
    IF (v_today_total + p_approved_amount) > v_daily_ceiling THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Approval would exceed daily ceiling';
    END IF;
    
    -- Update request
    UPDATE assistance_requests 
    SET status = 'Approved',
        amount = p_approved_amount,
        date_approved = CURDATE(),
        approved_by = p_approved_by,
        updated_at = CURRENT_TIMESTAMP
    WHERE request_id = p_request_id;
    
    -- Update category daily total
    INSERT INTO category_daily_totals (summary_date, category_id, total_amount, request_count)
    VALUES (CURDATE(), v_assistance_type_id, p_approved_amount, 1)
    ON DUPLICATE KEY UPDATE 
        total_amount = total_amount + p_approved_amount,
        request_count = request_count + 1;
    
    -- Update budget used amount
    UPDATE budgets 
    SET used_amount = used_amount + p_approved_amount
    WHERE budget_id = v_budget_id;
    
    -- Update funding source allocated amount and remaining budget
    UPDATE funding_sources 
    SET allocated = allocated + p_approved_amount,
        remaining = budget - allocated,
        utilization = CASE 
            WHEN budget > 0 THEN (allocated / budget) * 100 
            ELSE 0 
        END,
        updated_at = CURRENT_TIMESTAMP
    WHERE id = (SELECT fund_source_id FROM assistance_requests WHERE request_id = p_request_id);
    
    -- Update daily summary
    UPDATE daily_summaries 
    SET total_approved = total_approved + p_approved_amount,
        total_approved_requests = total_approved_requests + 1,
        ceiling_utilization = ROUND(((total_approved + p_approved_amount) / ceiling_amount) * 100, 2)
    WHERE summary_date = CURDATE();
END //

DELIMITER ;

-- =====================================================
-- CREATE TRIGGERS
-- =====================================================

-- Trigger to update funding source used amount when disbursement is made
DELIMITER //
CREATE TRIGGER after_disbursement_insert
AFTER INSERT ON disbursements
FOR EACH ROW
BEGIN
    DECLARE v_fund_source_id INT;
    
    -- Get fund source ID from the request
    SELECT fund_source_id INTO v_fund_source_id
    FROM assistance_requests
    WHERE id = NEW.request_id;
    
    -- Update funding source allocated amount and remaining budget
    UPDATE funding_sources 
    SET allocated = allocated + NEW.amount,
        remaining = budget - allocated,
        utilization = CASE 
            WHEN budget > 0 THEN (allocated / budget) * 100 
            ELSE 0 
        END,
        updated_at = CURRENT_TIMESTAMP
    WHERE id = v_fund_source_id;
    
    -- Update fund daily total
    UPDATE fund_daily_totals 
    SET total_used = total_used + NEW.amount,
        remaining_budget = (SELECT budget - allocated FROM funding_sources WHERE id = v_fund_source_id),
        utilization_rate = (SELECT ROUND((allocated + NEW.amount) / budget * 100, 2) FROM funding_sources WHERE id = v_fund_source_id)
    WHERE summary_date = NEW.disbursement_date AND fund_source_id = v_fund_source_id;
    
    -- Update daily summary
    UPDATE daily_summaries 
    SET total_disbursed = total_disbursed + NEW.amount
    WHERE summary_date = NEW.disbursement_date;
END //
DELIMITER ;

-- =====================================================
-- SAMPLE DATA FOR TESTING
-- =====================================================

-- Insert sample assistance requests
INSERT INTO assistance_requests (request_number, beneficiary_name, beneficiary_contact, beneficiary_address, assistance_type_id, budget_id, ceiling_id, amount, status, date_requested, date_approved, approved_by) VALUES
('AR-2025-001', 'Juan Dela Cruz', '09123456789', 'Brgy. Poblacion, Valencia City', 1, 1, 1, 5000.00, 'Approved', CURDATE(), CURDATE(), 'Admin User'),
('AR-2025-002', 'Maria Santos', '09234567890', 'Brgy. Bagontaas, Valencia City', 2, 2, 2, 15000.00, 'Approved', CURDATE(), CURDATE(), 'Admin User'),
('AR-2025-003', 'Pedro Martinez', '09345678901', 'Brgy. Lumbayao, Valencia City', 3, 1, 1, 8000.00, 'Pending', CURDATE(), NULL, NULL);

-- Insert sample disbursements
INSERT INTO disbursements (request_id, disbursement_number, amount, disbursement_date, disbursed_by, receipt_number) VALUES
(1, 'DIS-2025-001', 5000.00, CURDATE(), 'Admin User', 'RCPT-001'),
(2, 'DIS-2025-002', 15000.00, CURDATE(), 'Admin User', 'RCPT-002');

-- Update request status for disbursed requests
UPDATE assistance_requests SET status = 'disbursed', disbursement_date = CURDATE() WHERE id IN (1, 2);

-- =====================================================
-- FINAL SETUP COMPLETION
-- =====================================================

-- Display completion message
SELECT 'Database setup completed successfully!' as status;

-- Show created tables
SHOW TABLES;

-- Show sample data
SELECT 'Funding Sources:' as info;
SELECT * FROM funding_sources;

SELECT 'Assistance Categories:' as info;
SELECT * FROM assistance_categories;

SELECT 'Today\'s Summary:' as info;
SELECT * FROM v_today_summary;

SELECT 'Category Totals Today:' as info;
SELECT * FROM v_category_totals_today;
