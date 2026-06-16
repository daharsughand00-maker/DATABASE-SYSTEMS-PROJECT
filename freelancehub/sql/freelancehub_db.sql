-- FreelanceHub Database Setup (Complete Master Dump)
-- Import this file via phpMyAdmin or: mysql -u root < freelancehub_db.sql
-- Demo login password for seeded users: password
-- Admin login: admin@freelancehub.com / password123

DROP DATABASE IF EXISTS freelancehub_db;
CREATE DATABASE freelancehub_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE freelancehub_db;

-- ============================================================
-- TABLES
-- ============================================================

CREATE TABLE users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('client', 'freelancer', 'admin') NOT NULL,
    profile_pic VARCHAR(255) DEFAULT NULL,
    bio TEXT DEFAULT NULL,
    skills TEXT DEFAULT NULL,
    average_rating DECIMAL(3, 2) DEFAULT 0.00,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE jobs (
    job_id INT PRIMARY KEY AUTO_INCREMENT,
    client_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    budget DECIMAL(10, 2) NOT NULL,
    deadline DATE NOT NULL,
    category VARCHAR(100) DEFAULT NULL,
    status ENUM('open', 'in_progress', 'completed') DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES users(user_id) ON DELETE CASCADE
);

CREATE TABLE applications (
    application_id INT PRIMARY KEY AUTO_INCREMENT,
    job_id INT NOT NULL,
    freelancer_id INT NOT NULL,
    proposal TEXT NOT NULL,
    bid_amount DECIMAL(10, 2) NOT NULL,
    status ENUM('pending', 'accepted', 'rejected') DEFAULT 'pending',
    applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (job_id) REFERENCES jobs(job_id) ON DELETE CASCADE,
    FOREIGN KEY (freelancer_id) REFERENCES users(user_id) ON DELETE CASCADE,
    UNIQUE KEY unique_application (job_id, freelancer_id)
);

CREATE TABLE payments (
    payment_id INT PRIMARY KEY AUTO_INCREMENT,
    job_id INT NOT NULL,
    client_id INT NOT NULL,
    freelancer_id INT NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    status ENUM('pending', 'paid') DEFAULT 'pending',
    paid_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (job_id) REFERENCES jobs(job_id) ON DELETE CASCADE,
    FOREIGN KEY (client_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (freelancer_id) REFERENCES users(user_id) ON DELETE CASCADE
);

CREATE TABLE reviews (
    review_id INT PRIMARY KEY AUTO_INCREMENT,
    job_id INT NOT NULL,
    reviewer_id INT NOT NULL,
    reviewee_id INT NOT NULL,
    rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (job_id) REFERENCES jobs(job_id) ON DELETE CASCADE,
    FOREIGN KEY (reviewer_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (reviewee_id) REFERENCES users(user_id) ON DELETE CASCADE
);

CREATE TABLE notifications (
    notification_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    message VARCHAR(255) NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    type ENUM('application', 'accepted', 'rejected', 'payment', 'review') NOT NULL,
    related_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- ============================================================
-- INDEXES
-- ============================================================

CREATE INDEX idx_jobs_status ON jobs(status);
CREATE INDEX idx_jobs_client ON jobs(client_id);
CREATE INDEX idx_applications_job ON applications(job_id);
CREATE INDEX idx_applications_freelancer ON applications(freelancer_id);
CREATE INDEX idx_payments_freelancer ON payments(freelancer_id);
CREATE INDEX idx_reviews_reviewee ON reviews(reviewee_id);

-- ============================================================
-- VIEWS
-- ============================================================

CREATE VIEW view_job_stats AS
SELECT
    j.job_id,
    j.title,
    COUNT(a.application_id) AS total_applications,
    AVG(a.bid_amount) AS average_bid
FROM jobs j
LEFT JOIN applications a ON j.job_id = a.job_id
GROUP BY j.job_id, j.title;

CREATE VIEW view_freelancer_earnings AS
SELECT
    u.user_id AS freelancer_id,
    u.full_name,
    COALESCE(SUM(CASE WHEN p.status = 'paid' THEN p.amount ELSE 0 END), 0) AS total_earned
FROM users u
LEFT JOIN payments p ON u.user_id = p.freelancer_id
WHERE u.role = 'freelancer'
GROUP BY u.user_id, u.full_name;

CREATE VIEW view_top_rated_freelancers AS
SELECT
    u.user_id AS freelancer_id,
    u.full_name,
    AVG(r.rating) AS average_rating,
    COUNT(r.review_id) AS total_reviews
FROM users u
INNER JOIN reviews r ON u.user_id = r.reviewee_id
WHERE u.role = 'freelancer'
GROUP BY u.user_id, u.full_name
HAVING COUNT(r.review_id) > 0
ORDER BY average_rating DESC, total_reviews DESC;

CREATE VIEW view_monthly_payments AS
SELECT
    MONTH(paid_at) AS month,
    YEAR(paid_at) AS year,
    COUNT(*) AS total_transactions,
    SUM(amount) AS total_amount
FROM payments
WHERE status = 'paid'
GROUP BY YEAR(paid_at), MONTH(paid_at)
ORDER BY year DESC, month DESC;

-- ============================================================
-- STORED PROCEDURES
-- ============================================================

DELIMITER $$

CREATE PROCEDURE AcceptApplication(IN app_id INT)
BEGIN
    DECLARE v_job_id INT;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT job_id INTO v_job_id FROM applications WHERE application_id = app_id LIMIT 1;

    UPDATE applications SET status = 'accepted' WHERE application_id = app_id;

    UPDATE applications SET status = 'rejected'
    WHERE job_id = v_job_id AND application_id != app_id;

    UPDATE jobs SET status = 'in_progress' WHERE job_id = v_job_id;

    COMMIT;
END$$

CREATE PROCEDURE ProcessPayment(IN job_id INT)
BEGIN
    DECLARE v_job_id INT;
    DECLARE v_client_id INT;
    DECLARE v_freelancer_id INT;
    DECLARE v_amount DECIMAL(10, 2);
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SET v_job_id = job_id;

    START TRANSACTION;

    SELECT j.client_id, a.freelancer_id, a.bid_amount
    INTO v_client_id, v_freelancer_id, v_amount
    FROM jobs j
    JOIN applications a ON j.job_id = a.job_id AND a.status = 'accepted'
    WHERE j.job_id = v_job_id
    LIMIT 1;

    INSERT INTO payments (job_id, client_id, freelancer_id, amount, status, paid_at)
    VALUES (v_job_id, v_client_id, v_freelancer_id, v_amount, 'paid', NOW());

    UPDATE jobs SET status = 'completed' WHERE jobs.job_id = v_job_id;

    COMMIT;
END$$

CREATE PROCEDURE GetFreelancerStats(IN f_id INT)
BEGIN
    SELECT
        (SELECT COUNT(*) FROM applications WHERE freelancer_id = f_id) AS total_applications,
        (SELECT COUNT(*) FROM applications WHERE freelancer_id = f_id AND status = 'accepted') AS total_accepted,
        (SELECT COUNT(DISTINCT a.job_id)
         FROM applications a
         JOIN jobs j ON a.job_id = j.job_id
         WHERE a.freelancer_id = f_id AND a.status = 'accepted' AND j.status = 'completed') AS total_completed,
        (SELECT COALESCE(SUM(p.amount), 0)
         FROM payments p
         WHERE p.freelancer_id = f_id AND p.status = 'paid') AS total_earned;
END$$

CREATE PROCEDURE GetClientStats(IN c_id INT)
BEGIN
    SELECT
        COUNT(*) AS total_jobs_posted,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) AS active_jobs,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed_jobs,
        (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE client_id = c_id AND status = 'paid') AS total_spent
    FROM jobs
    WHERE client_id = c_id;
END$$

DELIMITER ;

-- ============================================================
-- TRIGGERS
-- ============================================================

DELIMITER $$

CREATE TRIGGER after_payment_insert
AFTER INSERT ON payments
FOR EACH ROW
BEGIN
    UPDATE jobs SET status = 'completed' WHERE job_id = NEW.job_id;
END$$

CREATE TRIGGER after_application_accepted
AFTER UPDATE ON applications
FOR EACH ROW
BEGIN
    IF NEW.status = 'accepted' THEN
        UPDATE jobs SET status = 'in_progress' WHERE job_id = NEW.job_id;
    END IF;
END$$

CREATE TRIGGER prevent_duplicate_application
BEFORE INSERT ON applications
FOR EACH ROW
BEGIN
    DECLARE dup_count INT;

    SELECT COUNT(*) INTO dup_count
    FROM applications
    WHERE job_id = NEW.job_id AND freelancer_id = NEW.freelancer_id;

    IF dup_count > 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'You have already applied to this job.';
    END IF;
END$$

CREATE TRIGGER after_review_insert
AFTER INSERT ON reviews
FOR EACH ROW
BEGIN
    UPDATE users
    SET average_rating = (
        SELECT ROUND(AVG(rating), 2) FROM reviews WHERE reviewee_id = NEW.reviewee_id
    )
    WHERE user_id = NEW.reviewee_id;
END$$

DELIMITER ;

-- ============================================================
-- SEED DATA
-- Password for client/freelancer accounts: password
-- Admin password: password123
-- ============================================================

SET @pwd = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
SET @admin_pwd = '$2y$10$37Icpv7Cd/xQwW1oj9Q9iO3JdoYXi7tbU0H.DwBhoecdvcaxawyjG';

INSERT INTO users (user_id, full_name, email, password, role, bio, skills) VALUES
(1, 'Sarah Mitchell', 'sarah.client@email.com', @pwd, 'client', NULL, NULL),
(2, 'James Rodriguez', 'james.client@email.com', @pwd, 'client', NULL, NULL),
(3, 'Alex Chen', 'alex.freelancer@email.com', @pwd, 'freelancer', 'Full-stack developer with 5 years of experience building web applications.', 'PHP, JavaScript, MySQL, React, Node.js'),
(4, 'Maria Santos', 'maria.freelancer@email.com', @pwd, 'freelancer', 'Creative UI/UX designer passionate about clean, user-centered design.', 'UI Design, Figma, Adobe XD, CSS, Prototyping'),
(5, 'David Kim', 'david.freelancer@email.com', @pwd, 'freelancer', 'Content writer and SEO specialist helping brands grow their online presence.', 'Copywriting, SEO, Blog Writing, Technical Writing'),
(6, 'Admin', 'admin@freelancehub.com', @admin_pwd, 'admin', NULL, NULL);

INSERT INTO jobs (job_id, client_id, title, description, budget, deadline, category, status) VALUES
(1, 1, 'E-Commerce Website Development', 'Need a full-featured e-commerce website with product catalog, shopping cart, and payment integration. Must be responsive and SEO-friendly.', 3500.00, '2026-08-15', 'Web Development', 'open'),
(2, 1, 'Mobile App UI Redesign', 'Redesign the UI for our fitness tracking mobile app. Looking for modern, clean design with improved user flow.', 1200.00, '2026-07-01', 'Design', 'in_progress'),
(3, 2, 'Company Blog Content Series', 'Write a 10-part blog series about digital marketing trends for our company website. Each article 1500-2000 words.', 800.00, '2026-06-30', 'Writing', 'in_progress'),
(4, 2, 'Database Optimization Project', 'Optimize our existing MySQL database for better performance. Includes query analysis, indexing, and documentation.', 2000.00, '2026-09-01', 'Web Development', 'open'),
(5, 1, 'Landing Page Design', 'Design a high-converting landing page for our new product launch. Include desktop and mobile mockups.', 950.00, '2026-05-20', 'Design', 'completed'),
(6, 2, 'API Integration for CRM', 'Integrate third-party APIs into our custom CRM system. Experience with REST APIs required.', 2800.00, '2026-10-15', 'Web Development', 'open');

INSERT INTO applications (application_id, job_id, freelancer_id, proposal, bid_amount, status) VALUES
(1, 1, 3, 'I have built 12+ e-commerce sites using PHP and MySQL. I can deliver a secure, scalable solution within your timeline with full documentation.', 3400.00, 'pending'),
(2, 1, 4, 'While my primary focus is design, I have partnered on e-commerce projects and can deliver pixel-perfect storefronts with great UX.', 3600.00, 'pending'),
(3, 2, 4, 'I specialize in mobile UI redesigns. I will provide Figma prototypes, design system updates, and developer-ready assets.', 1150.00, 'accepted'),
(4, 2, 3, 'I can implement the redesigned UI in code after design approval, ensuring smooth handoff between design and development.', 1300.00, 'rejected'),
(5, 3, 5, 'I have written 200+ SEO-optimized articles for tech and marketing companies. I will deliver engaging, research-backed content on schedule.', 750.00, 'accepted'),
(6, 3, 3, 'I can write technical blog posts with code examples if needed, though my strength is development over content.', 850.00, 'rejected'),
(7, 4, 3, 'Database optimization is one of my core skills. I will audit queries, add proper indexes, and provide a performance report.', 1900.00, 'pending'),
(8, 4, 5, 'I have worked with developers on database-backed content systems and understand performance bottlenecks from a content perspective.', 2100.00, 'pending'),
(9, 5, 4, 'I will create a stunning landing page design with A/B test variants and mobile-first responsive layouts.', 900.00, 'accepted'),
(10, 6, 3, 'I have extensive REST API integration experience including OAuth, webhooks, and error handling for CRM systems.', 2700.00, 'pending'),
(11, 6, 5, 'I can assist with API documentation and testing workflows alongside the technical integration work.', 2900.00, 'pending');

INSERT INTO payments (payment_id, job_id, client_id, freelancer_id, amount, status, paid_at) VALUES
(1, 5, 1, 4, 900.00, 'paid', '2026-05-18 14:30:00');

INSERT INTO reviews (review_id, job_id, reviewer_id, reviewee_id, rating, comment) VALUES
(1, 5, 1, 4, 5, 'Maria delivered an exceptional landing page design. Communication was excellent and revisions were handled quickly.'),
(2, 5, 4, 1, 5, 'Sarah provided clear requirements and timely feedback throughout the project. A pleasure to work with!');

-- Update cached average ratings from seed reviews
UPDATE users SET average_rating = 5.00 WHERE user_id IN (1, 4);
