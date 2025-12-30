-- =====================================================
-- Add Rwanda Districts Table
-- All 30 Districts of Rwanda
-- =====================================================

-- Create districts table
CREATE TABLE IF NOT EXISTS districts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) UNIQUE NOT NULL,
    province VARCHAR(50),
    code VARCHAR(10) UNIQUE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_name (name),
    INDEX idx_province (province)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert all 30 districts of Rwanda
INSERT INTO districts (name, province, code) VALUES
-- Kigali City (5 districts)
('Nyarugenge', 'Kigali', 'NYG'),
('Gasabo', 'Kigali', 'GSB'),
('Kicukiro', 'Kigali', 'KCK'),

-- Northern Province (5 districts)
('Musanze', 'Northern', 'MSZ'),
('Burera', 'Northern', 'BRR'),
('Gicumbi', 'Northern', 'GCM'),
('Rulindo', 'Northern', 'RLD'),
('Gakenke', 'Northern', 'GKN'),

-- Southern Province (8 districts)
('Nyanza', 'Southern', 'NYZ'),
('Muhanga', 'Southern', 'MHG'),
('Kamonyi', 'Southern', 'KMY'),
('Ruhango', 'Southern', 'RHG'),
('Huye', 'Southern', 'HYE'),
('Nyamagabe', 'Southern', 'NMG'),
('Nyaruguru', 'Southern', 'NYR'),
('Gisagara', 'Southern', 'GSG'),

-- Eastern Province (7 districts)
('Rwamagana', 'Eastern', 'RWG'),
('Nyagatare', 'Eastern', 'NYT'),
('Gatsibo', 'Eastern', 'GTB'),
('Kayonza', 'Eastern', 'KYZ'),
('Kirehe', 'Eastern', 'KRH'),
('Ngoma', 'Eastern', 'NGM'),
('Bugesera', 'Eastern', 'BGS'),

-- Western Province (7 districts)
('Rubavu', 'Western', 'RBV'),
('Rutsiro', 'Western', 'RTS'),
('Nyabihu', 'Western', 'NYB'),
('Ngororero', 'Western', 'NGR'),
('Karongi', 'Western', 'KRG'),
('Rusizi', 'Western', 'RSZ'),
('Nyamasheke', 'Western', 'NMS');

-- Update branches table to reference districts (if not already done)
-- Note: This is optional - you can keep district as VARCHAR or add district_id FK

-- Option 1: Add district_id column (recommended for better data integrity)
ALTER TABLE branches 
ADD COLUMN district_id INT NULL AFTER district,
ADD FOREIGN KEY (district_id) REFERENCES districts(id) ON DELETE SET NULL,
ADD INDEX idx_district_id (district_id);

-- Update existing branches to link to districts
UPDATE branches SET district_id = (SELECT id FROM districts WHERE districts.name = branches.district LIMIT 1);

