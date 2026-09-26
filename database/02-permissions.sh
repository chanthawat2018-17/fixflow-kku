#!/bin/bash
set -e
case "$APP_DB_PASSWORD" in
  ''|*[!a-zA-Z0-9_]*) echo 'APP_DB_PASSWORD must be alphanumeric/underscore.' >&2; exit 1;;
esac
MYSQL_PWD="$MARIADB_ROOT_PASSWORD" mariadb --protocol=socket -uroot <<SQL
CREATE USER 'fixflow_app'@'%' IDENTIFIED BY '$APP_DB_PASSWORD';
GRANT SELECT, INSERT ON fixflow.users TO 'fixflow_app'@'%';
GRANT SELECT, INSERT, UPDATE ON fixflow.locations TO 'fixflow_app'@'%';
GRANT SELECT, INSERT, UPDATE ON fixflow.equipment TO 'fixflow_app'@'%';
GRANT SELECT, INSERT, UPDATE ON fixflow.repair_requests TO 'fixflow_app'@'%';
GRANT SELECT, INSERT, DELETE ON fixflow.attachments TO 'fixflow_app'@'%';
GRANT SELECT, INSERT ON fixflow.activity_logs TO 'fixflow_app'@'%';
SQL
