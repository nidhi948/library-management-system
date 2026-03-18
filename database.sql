-- Library Management System Database Schema
-- Created for Library Management System

-- Create database
CREATE DATABASE IF NOT EXISTS library_management;
USE library_management;

-- Admins table
CREATE TABLE IF NOT EXISTS admins (
    id INT(11) NOT NULL AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
);

-- Books table
CREATE TABLE IF NOT EXISTS books (
    id INT(11) NOT NULL AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(255) NOT NULL,
    category VARCHAR(100) NOT NULL,
    isbn VARCHAR(20) NOT NULL UNIQUE,
    quantity INT(11) NOT NULL DEFAULT 1,
    available_copies INT(11) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_title (title),
    INDEX idx_author (author),
    INDEX idx_category (category),
    INDEX idx_isbn (isbn)
);

-- Members table
CREATE TABLE IF NOT EXISTS members (
    id INT(11) NOT NULL AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    membership_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_name (name),
    INDEX idx_email (email)
);

-- Issued books table
CREATE TABLE IF NOT EXISTS issued_books (
    id INT(11) NOT NULL AUTO_INCREMENT,
    book_id INT(11) NOT NULL,
    member_id INT(11) NOT NULL,
    issue_date DATE NOT NULL,
    due_date DATE NOT NULL,
    return_date DATE NULL,
    fine DECIMAL(10,2) DEFAULT 0.00,
    status ENUM('issued', 'returned', 'overdue') DEFAULT 'issued',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
    INDEX idx_book_id (book_id),
    INDEX idx_member_id (member_id),
    INDEX idx_status (status),
    INDEX idx_issue_date (issue_date)
);

-- Visitors table
CREATE TABLE IF NOT EXISTS visitors (
    id INT(11) NOT NULL AUTO_INCREMENT,
    visitor_name VARCHAR(255) NOT NULL,
    purpose_of_visit VARCHAR(255) NOT NULL,
    entry_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    exit_time TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_visitor_name (visitor_name),
    INDEX idx_entry_time (entry_time),
    INDEX idx_exit_time (exit_time)
);

-- Insert default admin user (password: admin123)
INSERT INTO admins (username, password, email) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@library.com')
ON DUPLICATE KEY UPDATE username=username;

-- Insert sample books
INSERT INTO books (title, author, category, isbn, quantity, available_copies) VALUES 
('The Great Gatsby', 'F. Scott Fitzgerald', 'Fiction', '978-0-7432-7356-5', 5, 5),
('To Kill a Mockingbird', 'Harper Lee', 'Fiction', '978-0-06-112008-4', 3, 3),
('1984', 'George Orwell', 'Science Fiction', '978-0-452-28423-4', 4, 4),
('Pride and Prejudice', 'Jane Austen', 'Romance', '978-0-14-143951-8', 2, 2),
('The Catcher in the Rye', 'J.D. Salinger', 'Fiction', '978-0-316-76948-0', 3, 3),
('Brave New World', 'Aldous Huxley', 'Science Fiction', '978-0-06-085052-4', 2, 2),
('The Hobbit', 'J.R.R. Tolkien', 'Fantasy', '978-0-547-92822-7', 6, 6),
('Harry Potter and the Sorcerer''s Stone', 'J.K. Rowling', 'Fantasy', '978-0-439-70818-8', 8, 8),
('The Da Vinci Code', 'Dan Brown', 'Mystery', '978-0-385-50420-5', 4, 4),
('The Alchemist', 'Paulo Coelho', 'Fiction', '978-0-06-250217-4', 5, 5)
ON DUPLICATE KEY UPDATE title=title;

-- Insert sample members
INSERT INTO members (name, email, phone, membership_date) VALUES 
('John Doe', 'john.doe@email.com', '123-456-7890', '2023-01-15'),
('Jane Smith', 'jane.smith@email.com', '234-567-8901', '2023-02-20'),
('Robert Johnson', 'robert.j@email.com', '345-678-9012', '2023-03-10'),
('Emily Davis', 'emily.davis@email.com', '456-789-0123', '2023-04-05'),
('Michael Wilson', 'michael.w@email.com', '567-890-1234', '2023-05-12')
ON DUPLICATE KEY UPDATE email=email;
