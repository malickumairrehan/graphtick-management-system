-- GraphTick multi-tenant RBAC + scoped settings (additive).
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS permissions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  group_name VARCHAR(60) NOT NULL DEFAULT 'general',
  description VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_permissions_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS role_permissions (
  role_id INT UNSIGNED NOT NULL,
  permission_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  CONSTRAINT fk_role_permission_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
  CONSTRAINT fk_role_permission_permission FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS organization_settings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  organization_id INT UNSIGNED NOT NULL,
  `key` VARCHAR(120) NOT NULL,
  `value` LONGTEXT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_organization_settings (organization_id, `key`),
  CONSTRAINT fk_org_settings_org FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO permissions (name, group_name, description) VALUES
('payroll.view','payroll','View payroll dashboard and records'),
('payroll.manage_settings','payroll','Manage payroll configuration'),
('payroll.manage_salaries','payroll','Manage salary structures and leave types'),
('payroll.generate','payroll','Generate payroll periods'),
('payroll.approve','payroll','Approve payroll items'),
('payroll.pay','payroll','Record and manage salary payments'),
('payroll.manage_deductions','payroll','Manage deductions'),
('payroll.manage_loans_advances','payroll','Manage loans and advances'),
('payroll.manage_holidays','payroll','Manage holidays'),
('payroll.manage_schedules','payroll','Manage payroll schedules'),
('payroll.reports','payroll','Run payroll reports'),
('payroll.view_self','payroll','View own payroll'),
('people.view','people','View people'),
('people.manage','people','Create and manage people'),
('attendance.view','attendance','View attendance'),
('attendance.manage','attendance','Manage attendance records'),
('attendance.scan','attendance','Use the attendance scanner'),
('schedules.view','schedules','View schedules'),
('schedules.manage','schedules','Manage schedules'),
('reports.view','reports','View reports'),
('reports.export','reports','Export reports'),
('management.view','management','View categories, departments, holidays, announcements'),
('management.manage','management','Manage categories, departments, holidays, announcements'),
('users.view','users','View system users'),
('users.manage','users','Manage system users'),
('settings.view','settings','View settings'),
('settings.manage','settings','Manage system settings'),
('activity.view','activity','View activity logs'),
('clients.view','clients','View clients'),
('clients.manage','clients','Manage clients'),
('projects.view','projects','View projects'),
('projects.manage','projects','Manage projects'),
('tasks.view','tasks','View tasks'),
('tasks.manage','tasks','Manage tasks');

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.name IN (
  'payroll.view','payroll.manage_salaries','payroll.generate','payroll.approve','payroll.pay',
  'payroll.manage_deductions','payroll.manage_loans_advances','payroll.manage_holidays','payroll.manage_schedules','payroll.reports',
  'people.view','people.manage','attendance.view','attendance.manage','attendance.scan',
  'schedules.view','schedules.manage','reports.view','reports.export',
  'management.view','management.manage','users.view','users.manage','settings.view','activity.view',
  'clients.view','clients.manage','projects.view','projects.manage','tasks.view','tasks.manage'
) WHERE r.slug = 'administrator';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.name IN (
  'payroll.view','payroll.manage_salaries','payroll.generate','payroll.approve','payroll.pay','payroll.reports',
  'people.view','people.manage','attendance.view','attendance.manage','attendance.scan',
  'schedules.view','schedules.manage','reports.view','reports.export',
  'management.view','management.manage','users.view','activity.view',
  'clients.view','clients.manage','projects.view','projects.manage','tasks.view','tasks.manage'
) WHERE r.slug = 'organization-admin';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.name IN (
  'payroll.view','payroll.manage_salaries','payroll.manage_holidays','payroll.manage_schedules',
  'people.view','people.manage','attendance.view','attendance.manage','attendance.scan',
  'schedules.view','schedules.manage','reports.view','reports.export',
  'management.view','management.manage','users.view','activity.view'
) WHERE r.slug = 'hr-manager';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.name IN (
  'payroll.view','payroll.pay','payroll.manage_deductions','payroll.manage_loans_advances','payroll.reports',
  'reports.view','reports.export'
) WHERE r.slug = 'accountant';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.name IN ('payroll.view_self')
WHERE r.slug = 'employee';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.name IN (
  'people.view','attendance.view','attendance.scan','schedules.view','reports.view','management.view'
) WHERE r.slug = 'staff-operator';
