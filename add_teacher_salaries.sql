-- Add teacher_salaries table to existing database
USE ecole_gestion;

-- Teacher salaries (monthly payments)
CREATE TABLE IF NOT EXISTS teacher_salaries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT NOT NULL,
    month INT NOT NULL CHECK (month >= 1 AND month <= 12),
    year INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_date DATE DEFAULT CURRENT_DATE,
    status ENUM('paid', 'pending') DEFAULT 'pending',
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
    UNIQUE(teacher_id, month, year) -- One payment per teacher per month per year
);