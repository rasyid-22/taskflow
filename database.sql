CREATE DATABASE IF NOT EXISTS db_taskflow CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_taskflow;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','anggota') NOT NULL DEFAULT 'anggota',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS projects (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  nama_proyek VARCHAR(150) NOT NULL,
  deskripsi TEXT NULL,
  tanggal_mulai DATE NOT NULL,
  deadline DATE NULL,
  status ENUM('perencanaan','berjalan','selesai') NOT NULL DEFAULT 'perencanaan',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_projects_user FOREIGN KEY (user_id) REFERENCES users(id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tasks (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  judul VARCHAR(200) NOT NULL,
  deskripsi TEXT NULL,
  prioritas ENUM('rendah','sedang','tinggi') NOT NULL DEFAULT 'sedang',
  status ENUM('todo','in_progress','done') NOT NULL DEFAULT 'todo',
  deadline DATE NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_tasks_project (project_id),
  INDEX idx_tasks_user (user_id),
  INDEX idx_tasks_status (status),
  CONSTRAINT fk_tasks_project FOREIGN KEY (project_id) REFERENCES projects(id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_tasks_user FOREIGN KEY (user_id) REFERENCES users(id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS activity_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  aktivitas VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_activity_user (user_id),
  INDEX idx_activity_date (created_at),
  CONSTRAINT fk_activity_user FOREIGN KEY (user_id) REFERENCES users(id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;


-- Migration / Agile Additions
USE db_taskflow;
CREATE TABLE IF NOT EXISTS sprints (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 project_id INT UNSIGNED NOT NULL,
 nama VARCHAR(150) NOT NULL,
 tujuan TEXT NULL,
 tanggal_mulai DATE NOT NULL,
 tanggal_selesai DATE NOT NULL,
 status ENUM('planning','active','completed') NOT NULL DEFAULT 'planning',
 review TEXT NULL,
 retrospective TEXT NULL,
 created_by INT UNSIGNED NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_sprints_project(project_id), INDEX idx_sprints_dates(tanggal_mulai,tanggal_selesai),
 CONSTRAINT fk_sprints_project FOREIGN KEY(project_id) REFERENCES projects(id) ON UPDATE CASCADE ON DELETE CASCADE,
 CONSTRAINT fk_sprints_creator FOREIGN KEY(created_by) REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
DELIMITER //
CREATE PROCEDURE taskflow_add_sprint_id_if_missing()
BEGIN
 IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tasks' AND COLUMN_NAME='sprint_id') THEN
  ALTER TABLE tasks ADD COLUMN sprint_id INT UNSIGNED NULL AFTER project_id;
 END IF;
 IF NOT EXISTS (SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tasks' AND INDEX_NAME='idx_tasks_sprint') THEN
  ALTER TABLE tasks ADD INDEX idx_tasks_sprint(sprint_id);
 END IF;
 IF NOT EXISTS (SELECT 1 FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='tasks' AND CONSTRAINT_NAME='fk_tasks_sprint') THEN
  ALTER TABLE tasks ADD CONSTRAINT fk_tasks_sprint FOREIGN KEY(sprint_id) REFERENCES sprints(id) ON UPDATE CASCADE ON DELETE SET NULL;
 END IF;
END//
DELIMITER ;
CALL taskflow_add_sprint_id_if_missing();
DROP PROCEDURE taskflow_add_sprint_id_if_missing;
