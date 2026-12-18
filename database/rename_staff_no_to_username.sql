-- Rename the legacy users.username column from staff_no to username
ALTER TABLE `users`
  CHANGE COLUMN `staff_no` `username` VARCHAR(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  DROP INDEX `staff_no`,
  ADD UNIQUE INDEX `username` (`username`);
