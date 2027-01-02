-- MindCare Wellbeing System Database Schema & Sample Data
-- Import this file into: if0_43806559_mindcare

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS appointments;
DROP TABLE IF EXISTS assessments;
DROP TABLE IF EXISTS resources;
DROP TABLE IF EXISTS counsellors;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- Users table (supports student, counsellor, admin roles)
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    phone VARCHAR(30) DEFAULT '',
    password VARCHAR(255) NOT NULL,
    role ENUM('student', 'counsellor', 'admin') NOT NULL DEFAULT 'student',
    status ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
    email_verified TINYINT(1) NOT NULL DEFAULT 1,
    avatar_path VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;


-- Counsellors profile table linked to users
CREATE TABLE counsellors (
    counsellor_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    specialty VARCHAR(120) DEFAULT 'General Student Wellbeing',
    room_location VARCHAR(100) DEFAULT 'Student Counselling Unit, Level 2',
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT fk_counsellor_user
    FOREIGN KEY (user_id)
    REFERENCES users(user_id)
    ON DELETE SET NULL
) ENGINE=InnoDB;

-- Self-assessments table
CREATE TABLE assessments (
    assessment_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    assessment_date DATE NOT NULL,
    score INT NOT NULL,
    result VARCHAR(30) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_assessment_user
    FOREIGN KEY (user_id)
    REFERENCES users(user_id)
    ON DELETE CASCADE
) ENGINE=InnoDB;

-- Counselling appointments table
CREATE TABLE appointments (
    appointment_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    counsellor_id INT NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    status ENUM('Pending', 'Confirmed', 'Completed', 'Cancelled')
    NOT NULL DEFAULT 'Pending',
    reason TEXT,
    counsellor_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_appt_user
    FOREIGN KEY (user_id)
    REFERENCES users(user_id)
    ON DELETE CASCADE,
    CONSTRAINT fk_appt_counsellor
    FOREIGN KEY (counsellor_id)
    REFERENCES counsellors(counsellor_id)
    ON DELETE CASCADE
) ENGINE=InnoDB;

-- Wellness resources table
CREATE TABLE resources (
    resource_id INT AUTO_INCREMENT PRIMARY KEY,
    category VARCHAR(60) NOT NULL DEFAULT 'Wellbeing Guide',
    title VARCHAR(180) NOT NULL,
    description TEXT NOT NULL,
    resource_link VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Sample users
-- Password: MindCare123!

INSERT INTO users
(user_id, full_name, email, phone, password, role, status)
VALUES
(1, 'System Administrator', 'admin@mindcare.edu.my',
'010-1000001', '$2y$12$GaB.XOwmi0ng8N6aSL0I6OVpYqnw7EdK40F2.Uejv2FmtKT8aO.K6', 'admin', 'Active'),

(2, 'Mr. MUHAMAD HAZRUL BIN MD ESA', 'hazrul.esa@mindcare.edu.my',
'012-3001001', '$2y$12$GaB.XOwmi0ng8N6aSL0I6OVpYqnw7EdK40F2.Uejv2FmtKT8aO.K6', 'counsellor', 'Active'),

(3, 'Mr. MUHAMMAD AZRI NAZMI BIN ILIES', 'azri.ilies@mindcare.edu.my',
'012-3001002', '$2y$12$GaB.XOwmi0ng8N6aSL0I6OVpYqnw7EdK40F2.Uejv2FmtKT8aO.K6', 'counsellor', 'Active'),

(4, 'Ms. MUSLIHA BINTI YUSOFF', 'musliha.yusoff@mindcare.edu.my',
'012-3001003', '$2y$12$GaB.XOwmi0ng8N6aSL0I6OVpYqnw7EdK40F2.Uejv2FmtKT8aO.K6', 'counsellor', 'Active'),

(5, 'Ms. EZA NUR FASYA BT KALIL', 'eza.kalil@mindcare.edu.my',
'012-3001004', '$2y$12$GaB.XOwmi0ng8N6aSL0I6OVpYqnw7EdK40F2.Uejv2FmtKT8aO.K6', 'counsellor', 'Active'),

(6, 'Ms. MARSITAH BINTI ABU BAKAR', 'marsitah.abubakar@mindcare.edu.my',
'012-3001005', '$2y$12$GaB.XOwmi0ng8N6aSL0I6OVpYqnw7EdK40F2.Uejv2FmtKT8aO.K6', 'counsellor', 'Active'),

(7, 'Aisyah Binti Ahmad', 'aisyah@student.mindcare.edu.my',
'013-8881234', '$2y$12$GaB.XOwmi0ng8N6aSL0I6OVpYqnw7EdK40F2.Uejv2FmtKT8aO.K6', 'student', 'Active');

-- Sample counsellors
INSERT INTO counsellors
(counsellor_id, user_id, full_name, email, specialty, room_location, is_available)
VALUES
(1, 2, 'Mr. MUHAMAD HAZRUL BIN MD ESA',
'hazrul.esa@mindcare.edu.my', 'Academic Stress & Anxiety',
'Counselling Room 1, Student Centre', 1),

(2, 3, 'Mr. MUHAMMAD AZRI NAZMI BIN ILIES',
'azri.ilies@mindcare.edu.my', 'Career & Personal Development',
'Counselling Room 2, Student Centre', 1),

(3, 4, 'Ms. MUSLIHA BINTI YUSOFF',
'musliha.yusoff@mindcare.edu.my', 'Emotional Wellbeing & Adjustment',
'Counselling Room 3, Student Centre', 1),

(4, 5, 'Ms. EZA NUR FASYA BT KALIL',
'eza.kalil@mindcare.edu.my', 'Sleep & Mindfulness Support',
'Counselling Room 4, Student Centre', 1),

(5, 6, 'Ms. MARSITAH BINTI ABU BAKAR',
'marsitah.abubakar@mindcare.edu.my', 'Peer Relationships & Burnout',
'Counselling Room 5, Student Centre', 1);

-- Sample wellness resources
INSERT INTO resources
(category, title, description, resource_link)
VALUES
('Stress Management',
'Managing Academic Stress Effectively',
'Practical time-blocking, exam preparation routines, and grounding exercises to reduce semester overwhelm.',
'https://www.who.int/news-room/questions-and-answers/item/stress'),

('Sleep Hygiene',
'Healthy Sleep Habits for University Students',
'Evidence-based tips to fix irregular sleep schedules, limit late-night screen exposure, and improve rest quality.',
'https://www.sleepfoundation.org/sleep-hygiene'),

('Mindfulness',
'5-Minute Breathing & Grounding Techniques',
'Quick physiological calm-down methods you can practice before presentations, tests, or stressful deadlines.',
'https://www.mind.org.uk/information-support/tips-for-everyday-living/relaxation/relaxation-exercises/'),

('Student Life',
'Balancing Studies, Social Life & Rest',
'Strategies for setting healthy boundaries, avoiding burnout, and knowing when to reach out for support.',
'https://www.mentalhealth.org.uk/explore-mental-health/publications/how-manage-and-reduce-stress');

-- Sample assessment records
INSERT INTO assessments
(user_id, assessment_date, score, result)
VALUES
(7, DATE_SUB(CURDATE(), INTERVAL 14 DAY), 46, 'Moderate'),
(7, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 32, 'Moderate');

-- Sample counselling appointment
INSERT INTO appointments
(user_id, counsellor_id, appointment_date, appointment_time,
status, reason, counsellor_notes)
VALUES
(7, 1, DATE_ADD(CURDATE(), INTERVAL 3 DAY),
'10:00:00', 'Confirmed',
'Feeling overwhelmed with final year project deadlines.',
'Initial intake confirmed. Prepare study load management plan.');
