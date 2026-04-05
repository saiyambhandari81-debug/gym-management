-- FitLife Gym Management System — MySQL 8+
-- Database: fitlife_gym (avoids clashing with other apps named gym_management)
-- Import: mysql -u root -p < schema.sql
-- Demo admin: admin@fitlifegym.com / password

CREATE DATABASE IF NOT EXISTS fitlife_gym CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE fitlife_gym;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE trainers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  specialty VARCHAR(255) NOT NULL,
  photo_url VARCHAR(500) NOT NULL DEFAULT 'assets/img/trainer-placeholder.svg',
  bio TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE members (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL UNIQUE,
  weight_kg DECIMAL(5,2) NOT NULL DEFAULT 70.00,
  height_cm DECIMAL(5,2) NOT NULL DEFAULT 170.00,
  body_fat_percent DECIMAL(4,1) NULL,
  target ENUM('fat_loss', 'muscle_gain') NOT NULL DEFAULT 'fat_loss',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_members_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE trainer_assignments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  member_id INT UNSIGNED NOT NULL,
  trainer_id INT UNSIGNED NOT NULL,
  assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_member_trainer (member_id),
  CONSTRAINT fk_ta_member FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
  CONSTRAINT fk_ta_trainer FOREIGN KEY (trainer_id) REFERENCES trainers(id) ON DELETE CASCADE
);

-- goal_date stores the calendar day for the goal (maps to spec "date")
CREATE TABLE daily_goals (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  member_id INT UNSIGNED NOT NULL,
  goal_name VARCHAR(255) NOT NULL,
  target_value DECIMAL(10,2) NOT NULL DEFAULT 1,
  unit VARCHAR(50) NOT NULL DEFAULT 'session',
  status ENUM('pending', 'completed') NOT NULL DEFAULT 'pending',
  goal_date DATE NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_goals_member FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
  INDEX idx_goals_member_date (member_id, goal_date)
);

-- assigned_by_trainer: 0 = system-suggested, 1 = trainer/admin assigned
CREATE TABLE tasks (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  member_id INT UNSIGNED NOT NULL,
  task_description VARCHAR(500) NOT NULL,
  assigned_by_trainer TINYINT(1) NOT NULL DEFAULT 0,
  due_date DATE NULL,
  status ENUM('pending', 'in_progress', 'completed') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_tasks_member FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
  INDEX idx_tasks_member (member_id)
);

CREATE TABLE equipment (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  description TEXT,
  category VARCHAR(80) NULL,
  quantity INT UNSIGNED NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE services (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  description TEXT,
  price_monthly DECIMAL(10,2) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Weight history for member progress charts (logged on each profile update)
CREATE TABLE weight_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  member_id INT UNSIGNED NOT NULL,
  weight_kg DECIMAL(5,2) NOT NULL,
  logged_at DATE NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_wl_member FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
  INDEX idx_wl_member_date (member_id, logged_at)
);

-- Seed: admin (password = "password", bcrypt)
INSERT INTO users (name, email, password, role) VALUES
('System Admin', 'admin@fitlifegym.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

INSERT INTO trainers (name, specialty, photo_url, bio) VALUES
('Jordan Miles', 'HIIT & Fat Loss', 'https://images.unsplash.com/photo-1571019614242-c5c5dee9f50b?w=400&h=400&fit=crop', 'Helps members burn fat safely with structured cardio and nutrition habits.'),
('Riley Stone', 'Strength & Muscle Gain', 'https://images.unsplash.com/photo-1583454110551-21f2fa2afe61?w=400&h=400&fit=crop', 'Focuses on progressive overload and form for sustainable muscle growth.'),
('Sam Rivera', 'Mobility & Recovery', 'https://images.unsplash.com/photo-1594381898411-846e7d193883?w=400&h=400&fit=crop', 'Keeps you training consistently with recovery, stretching, and injury prevention.'),
('Taylor Brooks', 'Nutrition Coaching', 'https://images.unsplash.com/photo-1518611012111-3962d316e199?w=400&h=400&fit=crop', 'Budget-friendly meal planning for deficit or surplus goals.');

INSERT INTO equipment (name, description, category, quantity) VALUES
('Treadmills', 'Commercial-grade cardio for steady-state and intervals.', 'Cardio', 8),
('Rowing Machines', 'Full-body low-impact conditioning.', 'Cardio', 4),
('Power Racks', 'Squats, presses, and compound lifts with safety bars.', 'Strength', 3),
('Dumbbell Sets', '5–50 kg adjustable zones for all levels.', 'Strength', 12),
('Cable Stations', 'Isolation work and functional patterns.', 'Strength', 2),
('Kettlebells', 'Swings, carries, and metabolic circuits.', 'Functional', 20),
('Resistance Bands', 'Warm-ups, rehab, and travel-friendly training.', 'Accessories', 30),
('Bench Press Stations', 'Flat and incline pressing.', 'Strength', 4);

INSERT INTO services (name, description, price_monthly) VALUES
('Essential Membership', 'Floor access, locker, and orientation. Best value for beginners.', 29.99),
('Coach Plus', 'Monthly check-in, program tweaks, and goal reviews.', 49.99),
('Nutrition Add-on', 'Simple meal templates aligned to fat loss or muscle gain.', 15.00),
('Small Group Training', 'Up to 8 people, structured sessions 3x/week.', 79.99),
('Open Gym + Classes', 'All equipment plus scheduled HIIT and yoga slots.', 59.99);
