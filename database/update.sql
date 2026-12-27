-- Brings safarnydb up to what the PHP code needs. Import it after safarnydb.sql.
-- It is safe to run more than once, and it keeps existing rows. Needs MariaDB, which XAMPP includes.
--
-- If the last statement stops with "Duplicate entry", two accounts share that username. Rename one and run it again.

SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO'; -- keeps the existing country with id 0
SET FOREIGN_KEY_CHECKS = 0;

-- The database now picks each new id. Before, every new row got id 0, so the second one always failed.
ALTER TABLE `account` MODIFY `account_id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `appointment` MODIFY `appointment_id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `appointment_service` MODIFY `appointmentservice_id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `country` MODIFY `country_id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `issuing_office` MODIFY `office_id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `travel_agency` MODIFY `agency_id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `user` MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `visa` MODIFY `visa_id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `visa_types` MODIFY `visatype_id` int(11) NOT NULL AUTO_INCREMENT;

-- Sign-up saves these, but the table had no place for them.
ALTER TABLE `user`
  ADD COLUMN IF NOT EXISTS `name` varchar(255) NOT NULL DEFAULT '' AFTER `user_id`,
  ADD COLUMN IF NOT EXISTS `passport` varchar(255) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS `subscription` varchar(255) NOT NULL DEFAULT '';
ALTER TABLE `user` MODIFY COLUMN IF EXISTS `username` int(11) NULL; -- unused, the username is in account
ALTER TABLE `account`
  MODIFY COLUMN IF EXISTS `passport` varchar(255) NOT NULL DEFAULT '',
  MODIFY COLUMN IF EXISTS `subscription` varchar(255) NOT NULL DEFAULT '';

-- A phone number is text. As a number it lost its first 0, and most Egyptian mobiles were too large to fit.
ALTER TABLE `travel_agency` MODIFY `phone_number` varchar(255) NOT NULL;

-- The code always called it expiration_date.
ALTER TABLE `visa` CHANGE COLUMN IF EXISTS `expiration_data` `expiration_date` varchar(255) NOT NULL;

CREATE TABLE IF NOT EXISTS `feedback` (
  `feedback_id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `email` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `comment` text NOT NULL,
  `date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Admins are separate from customers, so no sign-up form can ever create one. See admin/create_admin.php.
CREATE TABLE IF NOT EXISTS `admin` (
  `admin_id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `username` varchar(255) NOT NULL UNIQUE,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Wrong passwords of the last 15 minutes. who is a hash of the username and address.
CREATE TABLE IF NOT EXISTS `login_attempt` (
  `attempt_id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `who` char(64) NOT NULL,
  `tried_at` timestamp NOT NULL DEFAULT current_timestamp(),
  KEY `who` (`who`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Customers who come through Google only give a name and an email, so the rest can be empty.
ALTER TABLE `user` MODIFY `user_gender` tinyint(1) NULL;

-- Which Google account belongs to which customer. Deleting the account deletes this too.
CREATE TABLE IF NOT EXISTS `social_login` (
  `social_id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `provider` varchar(20) NOT NULL,
  `provider_id` varchar(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `account_id` int(11) NOT NULL,
  UNIQUE KEY `person` (`provider`, `provider_id`),
  UNIQUE KEY `one_each` (`provider`, `account_id`),
  FOREIGN KEY (`account_id`) REFERENCES `account` (`account_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- One row per payment that was started. Card details are never here: only Paymob sees them.
CREATE TABLE IF NOT EXISTS `payment` (
  `payment_id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `account_id` int(11) NOT NULL,
  `reference` char(32) NOT NULL UNIQUE,
  `paymob_order_id` varchar(64) NULL UNIQUE,
  `transaction_id` varchar(64) NULL,
  `amount_cents` int(11) NOT NULL,
  `currency` char(3) NOT NULL,
  `status` enum('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `paid_at` datetime NULL,
  KEY `account_id` (`account_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- What a customer ticked and answered for one country, as JSON.
CREATE TABLE IF NOT EXISTS `checklist` (
  `account_id` int(11) NOT NULL,
  `country` varchar(50) NOT NULL,
  `state` text NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`account_id`, `country`),
  FOREIGN KEY (`account_id`) REFERENCES `account` (`account_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

ALTER TABLE `account` ADD UNIQUE INDEX IF NOT EXISTS `username` (`username`);
