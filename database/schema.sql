-- Knowledge Hub Database Schema
-- Phase 1: Foundation & Database Design
-- 
-- This file contains the complete database structure for the Knowledge Hub platform
-- Run this script to create all necessary tables with proper relationships and constraints

-- Create database (uncomment if needed)
-- CREATE DATABASE IF NOT EXISTS knowledge_hub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE knowledge_hub;

-- Set SQL mode for better data integrity
SET SQL_MODE = 'STRICT_TRANS_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO';

-- ================================================
-- 1. USERS TABLE
-- ================================================
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    user_type ENUM('student', 'admin') DEFAULT 'student',
    specialization VARCHAR(100) DEFAULT NULL,
    profile_picture VARCHAR(255) DEFAULT NULL,
    bio TEXT DEFAULT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    email_verified BOOLEAN DEFAULT FALSE,
    last_login TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Indexes for performance
    INDEX idx_username (username),
    INDEX idx_email (email),
    INDEX idx_user_type (user_type),
    INDEX idx_is_active (is_active),
    INDEX idx_created_at (created_at)
);

-- ================================================
-- 2. RESOURCES TABLE
-- ================================================
CREATE TABLE resources (
    resource_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size BIGINT NOT NULL,
    file_type VARCHAR(50) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    category VARCHAR(100) NOT NULL,
    specialization VARCHAR(100) DEFAULT NULL,
    tags VARCHAR(500) DEFAULT NULL,
    uploader_id INT NOT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    is_featured BOOLEAN DEFAULT FALSE,
    download_count INT DEFAULT 0,
    average_rating DECIMAL(3,2) DEFAULT 0.00,
    total_ratings INT DEFAULT 0,
    approved_by INT DEFAULT NULL,
    approved_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Foreign key constraints
    FOREIGN KEY (uploader_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(user_id) ON DELETE SET NULL,
    
    -- Indexes for performance
    INDEX idx_title (title),
    INDEX idx_category (category),
    INDEX idx_specialization (specialization),
    INDEX idx_uploader_id (uploader_id),
    INDEX idx_status (status),
    INDEX idx_average_rating (average_rating),
    INDEX idx_download_count (download_count),
    INDEX idx_created_at (created_at),
    
    -- Full-text search indexes
    FULLTEXT(title, description, tags)
);

-- ================================================
-- 3. RATINGS TABLE
-- ================================================
CREATE TABLE ratings (
    rating_id INT AUTO_INCREMENT PRIMARY KEY,
    resource_id INT NOT NULL,
    user_id INT NOT NULL,
    rating TINYINT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Foreign key constraints
    FOREIGN KEY (resource_id) REFERENCES resources(resource_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    
    -- Unique constraint to prevent multiple ratings from same user
    UNIQUE KEY unique_user_resource_rating (user_id, resource_id),
    
    -- Indexes
    INDEX idx_resource_id (resource_id),
    INDEX idx_user_id (user_id),
    INDEX idx_rating (rating)
);

-- ================================================
-- 4. COMMENTS TABLE
-- ================================================
CREATE TABLE comments (
    comment_id INT AUTO_INCREMENT PRIMARY KEY,
    resource_id INT NOT NULL,
    user_id INT NOT NULL,
    comment_text TEXT NOT NULL,
    parent_comment_id INT DEFAULT NULL,
    status ENUM('active', 'hidden', 'deleted') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Foreign key constraints
    FOREIGN KEY (resource_id) REFERENCES resources(resource_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (parent_comment_id) REFERENCES comments(comment_id) ON DELETE CASCADE,
    
    -- Indexes
    INDEX idx_resource_id (resource_id),
    INDEX idx_user_id (user_id),
    INDEX idx_parent_comment_id (parent_comment_id),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
);

-- ================================================
-- 5. FORUM CATEGORIES TABLE
-- ================================================
CREATE TABLE forum_categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT DEFAULT NULL,
    icon VARCHAR(50) DEFAULT NULL,
    sort_order INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Indexes
    INDEX idx_category_name (category_name),
    INDEX idx_sort_order (sort_order),
    INDEX idx_is_active (is_active)
);

-- ================================================
-- 6. FORUM TOPICS TABLE
-- ================================================
CREATE TABLE forum_topics (
    topic_id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    author_id INT NOT NULL,
    is_pinned BOOLEAN DEFAULT FALSE,
    is_locked BOOLEAN DEFAULT FALSE,
    view_count INT DEFAULT 0,
    reply_count INT DEFAULT 0,
    last_reply_at TIMESTAMP NULL DEFAULT NULL,
    last_reply_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Foreign key constraints
    FOREIGN KEY (category_id) REFERENCES forum_categories(category_id) ON DELETE CASCADE,
    FOREIGN KEY (author_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (last_reply_by) REFERENCES users(user_id) ON DELETE SET NULL,
    
    -- Indexes
    INDEX idx_category_id (category_id),
    INDEX idx_author_id (author_id),
    INDEX idx_title (title),
    INDEX idx_is_pinned (is_pinned),
    INDEX idx_last_reply_at (last_reply_at),
    INDEX idx_created_at (created_at),
    
    -- Full-text search
    FULLTEXT(title, content)
);

-- ================================================
-- 7. FORUM REPLIES TABLE
-- ================================================
CREATE TABLE forum_replies (
    reply_id INT AUTO_INCREMENT PRIMARY KEY,
    topic_id INT NOT NULL,
    author_id INT NOT NULL,
    content TEXT NOT NULL,
    parent_reply_id INT DEFAULT NULL,
    is_deleted BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Foreign key constraints
    FOREIGN KEY (topic_id) REFERENCES forum_topics(topic_id) ON DELETE CASCADE,
    FOREIGN KEY (author_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (parent_reply_id) REFERENCES forum_replies(reply_id) ON DELETE CASCADE,
    
    -- Indexes
    INDEX idx_topic_id (topic_id),
    INDEX idx_author_id (author_id),
    INDEX idx_parent_reply_id (parent_reply_id),
    INDEX idx_created_at (created_at),
    
    -- Full-text search
    FULLTEXT(content)
);

-- ================================================
-- 8. DOWNLOADS TABLE (for tracking download history)
-- ================================================
CREATE TABLE downloads (
    download_id INT AUTO_INCREMENT PRIMARY KEY,
    resource_id INT NOT NULL,
    user_id INT DEFAULT NULL,
    ip_address VARCHAR(45) NOT NULL,
    user_agent TEXT DEFAULT NULL,
    downloaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Foreign key constraints
    FOREIGN KEY (resource_id) REFERENCES resources(resource_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL,
    
    -- Indexes
    INDEX idx_resource_id (resource_id),
    INDEX idx_user_id (user_id),
    INDEX idx_ip_address (ip_address),
    INDEX idx_downloaded_at (downloaded_at)
);

-- ================================================
-- 9. USER SESSIONS TABLE (for session management)
-- ================================================
CREATE TABLE user_sessions (
    session_id VARCHAR(128) PRIMARY KEY,
    user_id INT NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    user_agent TEXT DEFAULT NULL,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Foreign key constraints
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    
    -- Indexes
    INDEX idx_user_id (user_id),
    INDEX idx_last_activity (last_activity)
);

-- ================================================
-- 10. SYSTEM SETTINGS TABLE (for configuration)
-- ================================================
CREATE TABLE system_settings (
    setting_id INT AUTO_INCREMENT PRIMARY KEY,
    setting_name VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT DEFAULT NULL,
    setting_type ENUM('string', 'integer', 'boolean', 'json') DEFAULT 'string',
    description TEXT DEFAULT NULL,
    is_public BOOLEAN DEFAULT FALSE,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Indexes
    INDEX idx_setting_name (setting_name),
    INDEX idx_is_public (is_public)
);

-- ================================================
-- TRIGGERS FOR MAINTAINING DATA INTEGRITY
-- ================================================

-- Trigger to update resource average rating when a new rating is added
DELIMITER $$

CREATE TRIGGER update_resource_rating_after_insert
    AFTER INSERT ON ratings
    FOR EACH ROW
BEGIN
    UPDATE resources 
    SET 
        average_rating = (
            SELECT AVG(rating) 
            FROM ratings 
            WHERE resource_id = NEW.resource_id
        ),
        total_ratings = (
            SELECT COUNT(*) 
            FROM ratings 
            WHERE resource_id = NEW.resource_id
        )
    WHERE resource_id = NEW.resource_id;
END$$

-- Trigger to update resource average rating when a rating is updated
CREATE TRIGGER update_resource_rating_after_update
    AFTER UPDATE ON ratings
    FOR EACH ROW
BEGIN
    UPDATE resources 
    SET 
        average_rating = (
            SELECT AVG(rating) 
            FROM ratings 
            WHERE resource_id = NEW.resource_id
        ),
        total_ratings = (
            SELECT COUNT(*) 
            FROM ratings 
            WHERE resource_id = NEW.resource_id
        )
    WHERE resource_id = NEW.resource_id;
END$$

-- Trigger to update resource average rating when a rating is deleted
CREATE TRIGGER update_resource_rating_after_delete
    AFTER DELETE ON ratings
    FOR EACH ROW
BEGIN
    UPDATE resources 
    SET 
        average_rating = COALESCE((
            SELECT AVG(rating) 
            FROM ratings 
            WHERE resource_id = OLD.resource_id
        ), 0),
        total_ratings = (
            SELECT COUNT(*) 
            FROM ratings 
            WHERE resource_id = OLD.resource_id
        )
    WHERE resource_id = OLD.resource_id;
END$$

-- Trigger to update forum topic reply count and last reply info
CREATE TRIGGER update_topic_reply_count_after_insert
    AFTER INSERT ON forum_replies
    FOR EACH ROW
BEGIN
    UPDATE forum_topics 
    SET 
        reply_count = (
            SELECT COUNT(*) 
            FROM forum_replies 
            WHERE topic_id = NEW.topic_id AND is_deleted = FALSE
        ),
        last_reply_at = NEW.created_at,
        last_reply_by = NEW.author_id
    WHERE topic_id = NEW.topic_id;
END$$

CREATE TRIGGER update_topic_reply_count_after_delete
    AFTER UPDATE ON forum_replies
    FOR EACH ROW
BEGIN
    IF NEW.is_deleted != OLD.is_deleted THEN
        UPDATE forum_topics 
        SET 
            reply_count = (
                SELECT COUNT(*) 
                FROM forum_replies 
                WHERE topic_id = NEW.topic_id AND is_deleted = FALSE
            ),
            last_reply_at = (
                SELECT MAX(created_at) 
                FROM forum_replies 
                WHERE topic_id = NEW.topic_id AND is_deleted = FALSE
            ),
            last_reply_by = (
                SELECT author_id 
                FROM forum_replies 
                WHERE topic_id = NEW.topic_id AND is_deleted = FALSE 
                ORDER BY created_at DESC 
                LIMIT 1
            )
        WHERE topic_id = NEW.topic_id;
    END IF;
END$$

DELIMITER ;

-- ================================================
-- CREATE VIEWS FOR COMMON QUERIES
-- ================================================

-- View for resource statistics
CREATE VIEW resource_stats AS
SELECT 
    r.resource_id,
    r.title,
    r.category,
    r.specialization,
    r.uploader_id,
    u.username as uploader_name,
    r.download_count,
    r.average_rating,
    r.total_ratings,
    r.created_at,
    r.status
FROM resources r
JOIN users u ON r.uploader_id = u.user_id;

-- View for forum topic statistics
CREATE VIEW forum_topic_stats AS
SELECT 
    t.topic_id,
    t.title,
    c.category_name,
    u.username as author_name,
    t.reply_count,
    t.view_count,
    t.last_reply_at,
    lr.username as last_reply_by_name,
    t.created_at,
    t.is_pinned,
    t.is_locked
FROM forum_topics t
JOIN forum_categories c ON t.category_id = c.category_id
JOIN users u ON t.author_id = u.user_id
LEFT JOIN users lr ON t.last_reply_by = lr.user_id;

-- View for user activity summary
CREATE VIEW user_activity_summary AS
SELECT 
    u.user_id,
    u.username,
    u.user_type,
    COUNT(DISTINCT r.resource_id) as resources_uploaded,
    COUNT(DISTINCT rt.rating_id) as ratings_given,
    COUNT(DISTINCT c.comment_id) as comments_made,
    COUNT(DISTINCT ft.topic_id) as forum_topics_created,
    COUNT(DISTINCT fr.reply_id) as forum_replies_made,
    u.last_login,
    u.created_at
FROM users u
LEFT JOIN resources r ON u.user_id = r.uploader_id
LEFT JOIN ratings rt ON u.user_id = rt.user_id
LEFT JOIN comments c ON u.user_id = c.user_id
LEFT JOIN forum_topics ft ON u.user_id = ft.author_id
LEFT JOIN forum_replies fr ON u.user_id = fr.author_id
GROUP BY u.user_id, u.username, u.user_type, u.last_login, u.created_at;

-- ================================================
-- INSERT DEFAULT SYSTEM SETTINGS
-- ================================================
INSERT INTO system_settings (setting_name, setting_value, setting_type, description, is_public) VALUES
('site_name', 'Knowledge Hub', 'string', 'Name of the site', TRUE),
('site_description', 'Academic Resource Sharing Platform', 'string', 'Site description', TRUE),
('max_file_size', '52428800', 'integer', 'Maximum file size in bytes (50MB)', FALSE),
('allowed_file_types', 'pdf,doc,docx,ppt,pptx,txt,jpg,jpeg,png,gif', 'string', 'Allowed file extensions', FALSE),
('require_admin_approval', 'true', 'boolean', 'Require admin approval for resource uploads', FALSE),
('items_per_page', '20', 'integer', 'Number of items to display per page', FALSE),
('registration_enabled', 'true', 'boolean', 'Allow new user registration', FALSE),
('forum_enabled', 'true', 'boolean', 'Enable forum functionality', TRUE);

-- ================================================
-- Database schema creation completed successfully!
-- ================================================