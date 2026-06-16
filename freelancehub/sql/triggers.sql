-- FreelanceHub Triggers
-- Run after importing freelancehub_db.sql, or use the master dump which includes these.

USE freelancehub_db;

DELIMITER $$

DROP TRIGGER IF EXISTS after_payment_insert$$
CREATE TRIGGER after_payment_insert
AFTER INSERT ON payments
FOR EACH ROW
BEGIN
    UPDATE jobs SET status = 'completed' WHERE job_id = NEW.job_id;
END$$

DROP TRIGGER IF EXISTS after_application_accepted$$
CREATE TRIGGER after_application_accepted
AFTER UPDATE ON applications
FOR EACH ROW
BEGIN
    IF NEW.status = 'accepted' THEN
        UPDATE jobs SET status = 'in_progress' WHERE job_id = NEW.job_id;
    END IF;
END$$

DROP TRIGGER IF EXISTS prevent_duplicate_application$$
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

DROP TRIGGER IF EXISTS after_review_insert$$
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
