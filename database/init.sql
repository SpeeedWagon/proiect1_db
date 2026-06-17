CREATE TABLE `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_name` VARCHAR(50) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `profile_image_path` VARCHAR(255) DEFAULT NULL,
    `balance` DECIMAL(10, 2) DEFAULT 0.0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `persistent_logins` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `selector` VARCHAR(255) NOT NULL UNIQUE,
    `validator_hash` VARCHAR(255) NOT NULL,
    `expires` DATETIME NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_persistent_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `comments` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `content` TEXT NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_comments_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX `idx_user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `archived_comments` (
  `id` INT UNSIGNED PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `content` TEXT COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_created_at` TIMESTAMP,
  `deleted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 1. Pay for comment
DROP TRIGGER IF EXISTS `tr_pay_for_comment`;
DELIMITER //
CREATE TRIGGER `tr_pay_for_comment`
BEFORE INSERT ON `comments`
FOR EACH ROW
BEGIN
    IF (SELECT `balance` FROM `users` WHERE `id` = NEW.user_id) < 1.00 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Insufficient balance.';
    ELSE
        UPDATE `users` SET `balance` = `balance` - 1.00 WHERE `id` = NEW.user_id;
    END IF;
END //
DELIMITER ;

-- 2. Archive on delete
DROP TRIGGER IF EXISTS `tr_archive_comment`;
DELIMITER //
CREATE TRIGGER `tr_archive_comment`
BEFORE DELETE ON `comments`
FOR EACH ROW
BEGIN
    INSERT INTO `archived_comments` (`id`, `user_id`, `content`, `original_created_at`)
    VALUES (OLD.id, OLD.user_id, OLD.content, OLD.created_at);
END //
DELIMITER ;

-- 3. Deposit Procedure
DROP PROCEDURE IF EXISTS `sp_deposit_money`;
DELIMITER //
CREATE PROCEDURE `sp_deposit_money`(IN p_user_id INT UNSIGNED, IN p_amount DECIMAL(10, 2))
BEGIN
    UPDATE `users` SET `balance` = `balance` + p_amount WHERE `id` = p_user_id;
END //
DELIMITER ;

-- 4. Welcome Bonus (The fixed version)
DROP TRIGGER IF EXISTS `tr_welcome_bonus`;
DELIMITER //
CREATE TRIGGER `tr_welcome_bonus`
BEFORE INSERT ON `users`
FOR EACH ROW
BEGIN
    SET NEW.balance = 100.00;
END //
DELIMITER ;

DROP TRIGGER IF EXISTS `wellfare`;

DELIMITER //

CREATE TRIGGER `wellfare`
BEFORE INSERT on `comments`
FOR EACH ROW
    BEGIN
        CALL give_me_money(NEW.user_id, 15);
    END //
DELIMITER ;

DROP PROCEDURE IF EXISTS `give_me_money`;
DELIMITER //
CREATE PROCEDURE `give_me_money`(IN user_id INT UNSIGNED,IN amount DECIMAL(10,2))
BEGIN
    DECLARE user_balance DECIMAL(10,2);
    SELECT `balance` INTO user_balance FROM `users` WHERE `id` = user_id;
    IF user_balance <=0 THEN
        UPDATE `users` SET `balance` = `balance` + amount WHERE `id` = user_id;
    END IF;
END //

DELIMITER ;
-- 5. Transfer Procedure (Robust Version)
-- DROP PROCEDURE IF EXISTS `sp_transfer_balance`;
-- DELIMITER //
-- CREATE PROCEDURE `sp_transfer_balance`(
--     IN p_sender_id INT UNSIGNED,
--     IN p_receiver_id INT UNSIGNED,
--     IN p_amount DECIMAL(10, 2)
-- )
-- BEGIN
--     DECLARE sender_bal DECIMAL(10, 2);
    
--     -- Basic validation
--     IF p_amount <= 0 THEN
--         SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Transfer amount must be positive.';
--     END IF;

--     START TRANSACTION;
--         -- Check sender balance
--         SELECT `balance` INTO sender_bal FROM `users` WHERE `id` = p_sender_id FOR UPDATE;

--         IF sender_bal < p_amount THEN
--             ROLLBACK;
--             SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Insufficient funds for transfer.';
--         ELSE
--             -- Deduct from sender
--             UPDATE `users` SET `balance` = `balance` - p_amount WHERE `id` = p_sender_id;
--             -- Add to receiver
--             UPDATE `users` SET `balance` = `balance` + p_amount WHERE `id` = p_receiver_id;
--             COMMIT;
--         END IF;
-- END //
-- DELIMITER ;

-- 6. Deactivate User Procedure
DROP PROCEDURE IF EXISTS `sp_deactivate_user`;
DELIMITER //
CREATE PROCEDURE `sp_deactivate_user`(
    IN p_user_id INT UNSIGNED
)
BEGIN
    -- 1. Check if the user exists
    IF NOT EXISTS (SELECT 1 FROM `users` WHERE `id` = p_user_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'User ID not found.';
    ELSE
        START TRANSACTION;
            -- 2. Move all their comments to the archive
            -- Note: Our 'tr_archive_comment' trigger will handle this automatically 
            -- when we run the delete command below.
            DELETE FROM `comments` WHERE `user_id` = p_user_id;

            -- 3. Remove persistent login sessions (Logout everywhere)
            DELETE FROM `persistent_logins` WHERE `user_id` = p_user_id;

            -- 4. Anonymize the user profile
            UPDATE `users` 
            SET 
                `user_name` = CONCAT('deleted_user_', p_user_id),
                `password_hash` = 'DEACTIVATED',
                `balance` = 0.00,
                `profile_image_path` = NULL
            WHERE `id` = p_user_id;
            
        COMMIT;
    END IF;
END //
DELIMITER ;

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE `persistent_logins`;
TRUNCATE TABLE `comments`;
TRUNCATE TABLE `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- --------------------------------------------------------
-- 1. POPULATE USERS
-- Note: tr_welcome_bonus will automatically set balance to 100.00
-- --------------------------------------------------------
INSERT INTO `users` (`id`, `user_name`, `password_hash`, `profile_image_path`) VALUES
(1, 'alice', '$2y$10$cC9T.9oDggcAaSz/K1jOIuD7xDoq/vvkPUbICHFzQ8Prrv.QOgioS', 'uploads/avatars/alice.jpg'),
(2, 'bob', '$2y$10$hijklmnopqrstuvwxyzABCDEFGHIJKL1234567890./', NULL),
(3, 'charlie', '$2y$10$opqrstuvwxyzABCDEFGHIJKLMNOPQRS1234567890./', 'uploads/avatars/charlie.png'),
(4, 'diana', '$2y$10$6fuFk6LSL6KiqMy1BN6ZeeSlxq4rgF55M.XCjpB8Dk8fCEC894h', NULL);

-- --------------------------------------------------------
-- 2. POPULATE COMMENTS
-- Note: tr_pay_for_comment will deduct $1.00 per row inserted
-- --------------------------------------------------------
INSERT INTO `comments` (`user_id`, `content`) VALUES
(1, 'Alice here! Testing the $1.00 per comment charge.'),
(1, 'My balance should be $98.00 after this second comment.'),
(2, 'Bob checking in. I still have $99.00 left.'),
(3, 'Charlie posting a resource link: [link].'),
(4, 'Diana testing the system complexity.');

-- --------------------------------------------------------
-- 3. INITIAL SESSIONS & SYSTEM STATE
-- --------------------------------------------------------
INSERT INTO `persistent_logins` (`user_id`, `selector`, `validator_hash`, `expires`) VALUES
(1, '8ee9a974cc850b9681728366a435e31f', '971a058ac6efddbe2fbfd9d00ee264eb8508602ca74b5928d46d90c7c4a277f1', '2026-12-31 23:59:59');

-- Simulate a deposit for Alice so she has extra funds
CALL sp_deposit_money(1, 50.00);