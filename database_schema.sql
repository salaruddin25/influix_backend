-- Influix Database Schema
-- Database: influix_db

CREATE DATABASE IF NOT EXISTS influix_db;
USE influix_db;

-- Users table (both brands and creators)
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    role ENUM('brand', 'creator') NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Brand profiles
CREATE TABLE brand_profiles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    company_name VARCHAR(255),
    contact_name VARCHAR(255),
    work_email VARCHAR(255),
    industry VARCHAR(100),
    website VARCHAR(255),
    instagram VARCHAR(255),
    goal VARCHAR(100),
    onboarding_completed BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Creator profiles
CREATE TABLE creator_profiles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    audience_type JSON, -- Array of audience types
    age_ranges JSON, -- Array of age ranges
    gender_split VARCHAR(50),
    country VARCHAR(100),
    state VARCHAR(100),
    city VARCHAR(100),
    languages JSON, -- Array of languages
    pricing_reel INT,
    pricing_story INT,
    pricing_static_post INT,
    pricing_long_form_video INT,
    profile_completed BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Campaigns
CREATE TABLE campaigns (
    id INT PRIMARY KEY AUTO_INCREMENT,
    brand_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    brand_name VARCHAR(255) NOT NULL,
    objective VARCHAR(50) NOT NULL,
    description TEXT,
    product_description TEXT,
    platform VARCHAR(50) NOT NULL, -- 'instagram' or 'youtube'
    deliverables JSON, -- Array of deliverable objects
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    application_close_date DATE NOT NULL,
    payout_per_creator INT NOT NULL,
    slots INT NOT NULL,
    total_budget INT NOT NULL,
    min_followers INT DEFAULT 0,
    max_followers INT DEFAULT 0,
    location_req VARCHAR(255),
    language_req VARCHAR(255),
    content_brief TEXT,
    talking_points JSON,
    hashtags JSON,
    mentions JSON,
    dos JSON,
    donts JSON,
    app_store_link VARCHAR(255),
    play_store_link VARCHAR(255),
    website_link VARCHAR(255),
    visibility ENUM('public', 'private') DEFAULT 'public',
    status ENUM('draft', 'active', 'closed', 'completed') DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (brand_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Campaign applications
CREATE TABLE campaign_applications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    campaign_id INT NOT NULL,
    creator_id INT NOT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE,
    FOREIGN KEY (creator_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_application (campaign_id, creator_id)
);

-- Campaign invitations
CREATE TABLE campaign_invitations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    campaign_id INT NOT NULL,
    creator_id INT NOT NULL,
    invited_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE,
    FOREIGN KEY (creator_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_invitation (campaign_id, creator_id)
);

-- Sessions table for authentication
CREATE TABLE sessions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    session_token VARCHAR(255) UNIQUE NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);