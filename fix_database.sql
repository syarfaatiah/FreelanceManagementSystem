-- ============================================================================
-- Do4Me database fixes
-- Run this ONCE on your existing database (phpMyAdmin > SQL tab).
-- Safe to run more than once.
-- ============================================================================

-- 1. Remove the ID triggers.
--    The PHP code already generates every ID (generateId in includes/config.php).
--    The triggers used UPPERCASE table names (FROM CLIENT, FROM `ORDER`, ...),
--    which do not exist on Linux hosting such as InfinityFree, so any INSERT
--    could fail with "Table ... doesn't exist".
DROP TRIGGER IF EXISTS `before_insert_client`;
DROP TRIGGER IF EXISTS `before_insert_freelancer`;
DROP TRIGGER IF EXISTS `before_insert_message`;
DROP TRIGGER IF EXISTS `before_insert_order`;
DROP TRIGGER IF EXISTS `before_insert_report`;
DROP TRIGGER IF EXISTS `before_insert_review`;
DROP TRIGGER IF EXISTS `before_insert_service`;
DROP TRIGGER IF EXISTS `before_insert_user`;

-- 2. Old orders were saved with an empty payment_method (not a valid ENUM value).
UPDATE `order` SET payment_method = 'Online Banking (FPX)'
 WHERE payment_method = '' AND bank_name IS NOT NULL AND bank_name <> '';
UPDATE `order` SET payment_method = 'Credit/Debit Card'
 WHERE payment_method = '';

-- 3. Mark orders that already have a review, so the RATING button turns into RATED.
UPDATE `order` SET review_submitted = 1
 WHERE order_id IN (SELECT order_id FROM review);

-- 4. Undo text that was HTML-escaped more than once (e.g. "&amp;amp;" in bios).
UPDATE freelancer SET freelancer_bio = REPLACE(freelancer_bio, '&amp;amp;', '&amp;');
UPDATE freelancer SET freelancer_bio = REPLACE(freelancer_bio, '&amp;amp;', '&amp;');
UPDATE freelancer SET freelancer_bio = REPLACE(freelancer_bio, '&amp;#039;', '&#039;');
UPDATE service SET service_description = REPLACE(service_description, '&amp;amp;', '&amp;');
UPDATE service SET service_title = REPLACE(service_title, '&amp;amp;', '&amp;');

-- 5. Table used by admin/admin_withdrawal_management.php (it did not exist).
CREATE TABLE IF NOT EXISTS `withdrawal` (
  `withdrawal_id` char(5) NOT NULL,
  `freelancer_id` char(5) NOT NULL,
  `withdrawal_amount` decimal(10,2) NOT NULL,
  `bank_name` varchar(50) DEFAULT NULL,
  `account_number` varchar(20) DEFAULT NULL,
  `withdrawal_status` enum('Pending','Paid','Rejected') NOT NULL DEFAULT 'Pending',
  `withdrawal_date` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`withdrawal_id`),
  KEY `freelancer_id` (`freelancer_id`),
  CONSTRAINT `withdrawal_ibfk_1` FOREIGN KEY (`freelancer_id`) REFERENCES `freelancer` (`freelancer_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
