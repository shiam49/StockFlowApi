-- Runs once, when MySQL initialises an empty data volume (as root).
-- The MySQL image has already created the development database and the
-- application user (MYSQL_DATABASE, MYSQL_USER); this adds a separate
-- database for the test suite, so tests never touch development data.

CREATE DATABASE IF NOT EXISTS `stockflow_test`;
GRANT ALL PRIVILEGES ON `stockflow_test`.* TO 'stockflow'@'%';
