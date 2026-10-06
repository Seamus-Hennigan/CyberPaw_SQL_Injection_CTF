-- init/01_schema.sql
-- Runs automatically on first container start (alphabetical order in /docker-entrypoint-initdb.d).
-- Schema matches schema_sketch.md. Passwords are hashed; plaintext would make the login point trivial.

USE ctf;

-- the haystack + decoys
CREATE TABLE users (
  id INT PRIMARY KEY AUTO_INCREMENT,
  username VARCHAR(64),
  password VARCHAR(255),   -- bcrypt hashes; dumping this table is a dead end
  role VARCHAR(16),        -- 'user' for ~all, 'admin' for one
  bio TEXT                 -- some rows carry FAKE CTF{...} decoys
);

-- the log haystack: the authed Audit Log Viewer searches this  ← NEW, goes here
CREATE TABLE logs (
  id INT PRIMARY KEY AUTO_INCREMENT,
  ts DATETIME,
  level VARCHAR(8),        -- INFO / WARN / ERROR
  source VARCHAR(32),      -- auth, api, worker, cron, ...
  message VARCHAR(255)
);

-- the real flag lives here -- non-obvious name, NOT called "flag".
-- The value is inserted by init/03_flag.sh from the CTF_FLAG env var,
-- so the real flag is never committed to source.
CREATE TABLE app_config (
  cfg_key VARCHAR(64),
  cfg_value VARCHAR(128)
);
