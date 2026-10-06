#!/bin/sh
FLAG="${CTF_FLAG:-CyberPaw{replace_me_set_CTF_FLAG_env}"

mysql -u root -p"${MYSQL_ROOT_PASSWORD}" ctf <<SQL
INSERT INTO app_config (cfg_key, cfg_value) VALUES ('secret_v2', '${FLAG}');
SQL

echo "[03_flag.sh] flag row inserted into app_config.secret_v2"
