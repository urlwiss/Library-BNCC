-- ============================================
-- ระบบยืม-คืนหนังสือ Library Management System
-- ============================================

CREATE DATABASE IF NOT EXISTS library_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE library_db;

-- ตาราง users (สมาชิก + แอดมิน)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(20) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','member') DEFAULT 'member',
    phone VARCHAR(20),
    avatar VARCHAR(255),
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ตาราง categories (หมวดหมู่หนังสือ)
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    color VARCHAR(7) DEFAULT '#4F46E5',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ตาราง books (หนังสือ)
CREATE TABLE IF NOT EXISTS books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    isbn VARCHAR(20) UNIQUE,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(255) NOT NULL,
    publisher VARCHAR(255),
    year INT,
    category_id INT,
    total_copies INT DEFAULT 1,
    available_copies INT DEFAULT 1,
    description TEXT,
    cover_image VARCHAR(255),
    location VARCHAR(100) COMMENT 'ชั้นวาง/ตำแหน่ง',
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- ตาราง borrows (การยืม-คืน)
CREATE TABLE IF NOT EXISTS borrows (
    id INT AUTO_INCREMENT PRIMARY KEY,
    borrow_code VARCHAR(20) UNIQUE NOT NULL,
    user_id INT NOT NULL,
    book_id INT NOT NULL,
    borrow_date DATE NOT NULL,
    due_date DATE NOT NULL,
    return_date DATE NULL,
    status ENUM('borrowed','returned','overdue','lost') DEFAULT 'borrowed',
    fine_amount DECIMAL(10,2) DEFAULT 0.00,
    fine_paid TINYINT(1) DEFAULT 0,
    note TEXT,
    approved_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
);

-- ตาราง reservations (จองหนังสือ)
CREATE TABLE IF NOT EXISTS reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    book_id INT NOT NULL,
    reservation_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expiry_date TIMESTAMP,
    status ENUM('pending','ready','cancelled','expired') DEFAULT 'pending',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
);

-- ตาราง notifications (การแจ้งเตือน)
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info','warning','overdue','return') DEFAULT 'info',
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =========================================
-- ข้อมูลตัวอย่าง (Sample Data)
-- =========================================

-- Admin default: admin@library.com / admin123
INSERT INTO users (student_id, name, email, password, role) VALUES
('ADMIN001', 'ผู้ดูแลระบบ', 'admin@library.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Member default: student001@library.com / password
INSERT INTO users (student_id, name, email, password, role, phone) VALUES
('STD001', 'สมชาย ใจดี', 'student001@library.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'member', '0812345678'),
('STD002', 'สมหญิง รักเรียน', 'student002@library.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'member', '0898765432'),
('STD003', 'วิชาญ เก่งมาก', 'student003@library.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'member', '0923456789');

INSERT INTO categories (name, description, color) VALUES
('วิทยาศาสตร์และเทคโนโลยี', 'หนังสือด้านวิทยาศาสตร์ คณิตศาสตร์ และเทคโนโลยี', '#3B82F6'),
('ภาษาและวรรณกรรม', 'หนังสือภาษาไทย ภาษาอังกฤษ และวรรณกรรม', '#10B981'),
('ประวัติศาสตร์และสังคม', 'หนังสือประวัติศาสตร์ สังคมศาสตร์ และการเมือง', '#F59E0B'),
('ธุรกิจและการจัดการ', 'หนังสือบริหารธุรกิจ การตลาด และการเงิน', '#8B5CF6'),
('ศิลปะและการออกแบบ', 'หนังสือศิลปะ ดนตรี และการออกแบบ', '#EF4444'),
('สุขภาพและการแพทย์', 'หนังสือสุขภาพ การแพทย์ และโภชนาการ', '#14B8A6');

INSERT INTO books (isbn, title, author, publisher, year, category_id, total_copies, available_copies, description, location) VALUES
('9789740336921', 'ศิลปะการเขียนโปรแกรม Python', 'Eric Matthes', 'สำนักพิมพ์ซีเอ็ด', 2023, 1, 3, 3, 'หนังสือสอน Python สำหรับผู้เริ่มต้น ครอบคลุมตั้งแต่พื้นฐานจนถึงขั้นสูง', 'A1-001'),
('9789740337850', 'คณิตศาสตร์ขั้นสูง', 'นิธิพัฒน์ มีสุข', 'ศูนย์หนังสือจุฬา', 2022, 1, 2, 2, 'ครอบคลุมแคลคูลัส พีชคณิต และสถิติ', 'A1-005'),
('9789740338123', 'นวนิยายไทยร่วมสมัย', 'กนกวลี พจนปกรณ์', 'มติชน', 2023, 2, 4, 4, 'รวมเรื่องสั้นและนวนิยายยอดเยี่ยม', 'B2-010'),
('9789740335632', 'ประวัติศาสตร์ไทย', 'ธิดา สาระยา', 'สำนักพิมพ์มหาวิทยาลัย', 2021, 3, 2, 2, 'ประวัติศาสตร์ไทยตั้งแต่สมัยสุโขทัยถึงปัจจุบัน', 'C3-002'),
('9789740336043', 'Marketing in Digital Age', 'Philip Kotler', 'Pearson', 2023, 4, 3, 3, 'การตลาดในยุคดิจิทัล กลยุทธ์และแนวทางใหม่', 'D4-008'),
('9789740337234', 'การออกแบบ UI/UX', 'Steve Krug', 'บริษัทซัคเซส', 2022, 5, 2, 2, 'หลักการออกแบบ UI/UX สำหรับนักออกแบบมือใหม่', 'E5-001'),
('9789740338456', 'โภชนาการและสุขภาพ', 'แพทย์หญิงสุภาพร', 'อมรินทร์', 2023, 6, 3, 3, 'คู่มือโภชนาการสมดุลเพื่อสุขภาพที่ดี', 'F6-003'),
('9789740335987', 'Artificial Intelligence', 'Stuart Russell', 'MIT Press', 2022, 1, 2, 2, 'ปัญญาประดิษฐ์ ทฤษฎีและการประยุกต์ใช้', 'A1-010'),
('9789740336789', 'เรื่องเล่าจากประวัติศาสตร์โลก', 'Yuval Noah Harari', 'ยิปซี', 2023, 3, 5, 5, 'Sapiens ฉบับภาษาไทย', 'C3-005'),
('9789740337567', 'การเงินส่วนบุคคล', 'Robert Kiyosaki', 'ซีเอ็ดยูเคชั่น', 2022, 4, 4, 4, 'Rich Dad Poor Dad ฉบับปรับปรุง', 'D4-001');

-- ============================================
-- Stored Procedures & Views ที่มีประโยชน์
-- ============================================

-- View: รายการยืมพร้อมข้อมูลครบ
CREATE OR REPLACE VIEW borrow_details AS
SELECT 
    b.id,
    b.borrow_code,
    b.borrow_date,
    b.due_date,
    b.return_date,
    b.status,
    b.fine_amount,
    b.fine_paid,
    u.name AS user_name,
    u.student_id,
    u.email AS user_email,
    bk.title AS book_title,
    bk.author AS book_author,
    bk.isbn,
    DATEDIFF(CURDATE(), b.due_date) AS days_overdue
FROM borrows b
JOIN users u ON b.user_id = u.id
JOIN books bk ON b.book_id = bk.id;

-- Trigger: อัพเดทจำนวนหนังสือเมื่อยืม
DELIMITER //
CREATE TRIGGER IF NOT EXISTS after_borrow_insert
AFTER INSERT ON borrows
FOR EACH ROW
BEGIN
    IF NEW.status = 'borrowed' THEN
        UPDATE books SET available_copies = available_copies - 1 WHERE id = NEW.book_id;
    END IF;
END//

-- Trigger: อัพเดทจำนวนหนังสือเมื่อคืน
CREATE TRIGGER IF NOT EXISTS after_borrow_update
AFTER UPDATE ON borrows
FOR EACH ROW
BEGIN
    IF OLD.status = 'borrowed' AND NEW.status = 'returned' THEN
        UPDATE books SET available_copies = available_copies + 1 WHERE id = NEW.book_id;
    END IF;
END//
DELIMITER ;
