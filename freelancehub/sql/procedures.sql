-- FreelanceHub Stored Procedures
-- Run after importing freelancehub_db.sql, or use the master dump which includes these.

USE freelancehub_db;

DELIMITER $$

DROP PROCEDURE IF EXISTS AcceptApplication$$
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

DROP PROCEDURE IF EXISTS ProcessPayment$$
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

DROP PROCEDURE IF EXISTS GetFreelancerStats$$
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

DROP PROCEDURE IF EXISTS GetClientStats$$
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
