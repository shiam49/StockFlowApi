#!/bin/sh
# Runs once, when MySQL initialises an empty data volume.
# The MySQL image has already created MYSQL_DATABASE and MYSQL_USER; this
# adds a separate database for the test suite (named by DB_TEST_NAME in
# .env, passed in as MYSQL_TEST_DATABASE), so tests never touch development data.
set -eu

mysql --user=root --password="$MYSQL_ROOT_PASSWORD" <<SQL
CREATE DATABASE IF NOT EXISTS \`$MYSQL_TEST_DATABASE\`;
GRANT ALL PRIVILEGES ON \`$MYSQL_TEST_DATABASE\`.* TO '$MYSQL_USER'@'%';
SQL
