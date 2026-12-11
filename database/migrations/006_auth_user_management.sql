-- GraphTick authentication & user management (additive).
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS user_sessions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  session_id VARCHAR(128) NOT NULL,
  ip_address VARCHAR(45) NULL,
  user_agent VARCHAR(255) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  last_active_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_user_sessions_session (session_id),
  INDEX idx_user_sessions_user (user_id, is_active),
  CONSTRAINT fk_user_sessions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_throttle (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  identifier VARCHAR(190) NOT NULL,
  attempted_at DATETIME NOT NULL,
  INDEX idx_login_throttle_identifier (identifier, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_departments (
  user_id INT UNSIGNED NOT NULL,
  department_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (user_id, department_id),
  CONSTRAINT fk_user_departments_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_user_departments_department FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO roles (name, slug) VALUES
('Manager','manager'),
('Team Member','team-member'),
('Client','client');

INSERT IGNORE INTO permissions (name, group_name, description) VALUES
('workspace.view','workspace','View workspaces'),
('workspace.manage','workspace','Manage workspaces'),
('department.view','department','View departments'),
('department.manage','department','Manage departments'),
('team.view','team','View team members'),
('team.manage','team','Manage team members'),
('client.portal','client','Access the client portal');

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.name IN (
  'workspace.view','department.view','department.manage','team.view',
  'projects.view','projects.manage','tasks.view','tasks.manage','clients.view',
  'reports.view','reports.export','attendance.view','attendance.scan'
) WHERE r.slug = 'manager';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.name IN (
  'workspace.view','team.view','projects.view','tasks.view','tasks.manage','attendance.scan'
) WHERE r.slug = 'team-member';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.name IN ('client.portal')
WHERE r.slug = 'client';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.name IN (
  'workspace.view','workspace.manage','department.view','department.manage','team.view','team.manage','client.portal'
) WHERE r.slug = 'administrator';
