-- ==========================================================
-- SkillConnect - Student Skill Intelligence & Campus Talent Platform
-- Complete Database Schema & Initial Sample Data (All-in-One)
-- Database Name: skillconnect
-- ==========================================================

CREATE DATABASE IF NOT EXISTS `skillconnect` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `skillconnect`;

SET FOREIGN_KEY_CHECKS = 0;

-- 1. USERS TABLE (Main authentication table for all 4 roles)
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `login_id` VARCHAR(50) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('student', 'faculty', 'company', 'admin') NOT NULL,
  `status` ENUM('active', 'inactive') DEFAULT 'active',
  `must_change_password` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. STUDENT PROFILES
DROP TABLE IF EXISTS `student_profiles`;
CREATE TABLE `student_profiles` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL UNIQUE,
  `full_name` VARCHAR(100) NOT NULL,
  `roll_no` VARCHAR(50) NOT NULL UNIQUE,
  `department` VARCHAR(100) NOT NULL,
  `semester` INT DEFAULT 6,
  `cgpa` DECIMAL(3,2) DEFAULT 0.00,
  `graduation_year` INT DEFAULT 2026,
  `bio` TEXT NULL,
  `is_recruiter_visible` TINYINT(1) DEFAULT 1,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. FACULTY PROFILES
DROP TABLE IF EXISTS `faculty_profiles`;
CREATE TABLE `faculty_profiles` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL UNIQUE,
  `full_name` VARCHAR(100) NOT NULL,
  `department` VARCHAR(100) NOT NULL,
  `designation` VARCHAR(100) NOT NULL,
  `employee_id` VARCHAR(50) NOT NULL UNIQUE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. COMPANY PROFILES
DROP TABLE IF EXISTS `companies`;
CREATE TABLE `companies` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL UNIQUE,
  `company_name` VARCHAR(150) NOT NULL,
  `industry` VARCHAR(100) NOT NULL,
  `website` VARCHAR(150) NULL,
  `contact_person` VARCHAR(100) NULL,
  `contact_email` VARCHAR(100) NULL,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. MASTER SKILLS TABLE
DROP TABLE IF EXISTS `skills`;
CREATE TABLE `skills` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `skill_name` VARCHAR(100) NOT NULL UNIQUE,
  `category` ENUM('Programming', 'Database', 'Web Development', 'AI/ML', 'Cybersecurity', 'Cloud', 'Soft Skills', 'Other') NOT NULL,
  `description` VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. STUDENT SKILLS (Links students to skills with proficiency & verification)
DROP TABLE IF EXISTS `student_skills`;
CREATE TABLE `student_skills` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `skill_id` INT NOT NULL,
  `skill_level` ENUM('Beginner', 'Intermediate', 'Advanced') DEFAULT 'Beginner',
  `is_verified` TINYINT(1) DEFAULT 0,
  `verified_by` INT NULL,
  `verified_at` DATETIME NULL,
  UNIQUE KEY `unique_student_skill` (`student_id`, `skill_id`),
  FOREIGN KEY (`student_id`) REFERENCES `student_profiles`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`skill_id`) REFERENCES `skills`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`verified_by`) REFERENCES `faculty_profiles`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. CERTIFICATIONS TABLE
DROP TABLE IF EXISTS `certifications`;
CREATE TABLE `certifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `certificate_name` VARCHAR(200) NOT NULL,
  `issuing_organization` VARCHAR(200) NOT NULL,
  `issue_date` DATE NOT NULL,
  `expiry_date` DATE NULL,
  `certificate_file` VARCHAR(255) NULL,
  `status` ENUM('Pending', 'Verified', 'Rejected') DEFAULT 'Pending',
  `rejection_reason` TEXT NULL,
  `verified_by` INT NULL,
  `verified_at` DATETIME NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `student_profiles`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`verified_by`) REFERENCES `faculty_profiles`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. PROJECTS TABLE
DROP TABLE IF EXISTS `projects`;
CREATE TABLE `projects` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT NOT NULL,
  `technologies_used` VARCHAR(255) NOT NULL,
  `project_url` VARCHAR(255) NULL,
  `start_date` DATE NULL,
  `end_date` DATE NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `student_profiles`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. INTERNSHIPS TABLE
DROP TABLE IF EXISTS `internships`;
CREATE TABLE `internships` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `company_name` VARCHAR(200) NOT NULL,
  `role_title` VARCHAR(150) NOT NULL,
  `description` TEXT NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NULL,
  `is_completed` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `student_profiles`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 10. RECRUITER SHORTLISTS
DROP TABLE IF EXISTS `shortlists`;
CREATE TABLE `shortlists` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `company_id` INT NOT NULL,
  `student_id` INT NOT NULL,
  `notes` TEXT NULL,
  `shortlisted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_company_shortlist` (`company_id`, `student_id`),
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`student_id`) REFERENCES `student_profiles`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 11. RECRUITER SEARCH LOGS (For Admin Recruiter Demand Analytics)
DROP TABLE IF EXISTS `recruiter_searches`;
CREATE TABLE `recruiter_searches` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `company_id` INT NULL,
  `searched_skill` VARCHAR(100) NOT NULL,
  `minimum_level` VARCHAR(50) DEFAULT 'Any',
  `verified_only` TINYINT(1) DEFAULT 0,
  `searched_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 12. LEARNING RESOURCES (For Skill Gap Recommendations)
DROP TABLE IF EXISTS `learning_resources`;
CREATE TABLE `learning_resources` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `skill_name` VARCHAR(100) NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `platform` VARCHAR(100) NOT NULL,
  `resource_url` VARCHAR(255) NOT NULL,
  `level` VARCHAR(50) DEFAULT 'Beginner'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================================
-- INITIAL POPULATION & SEED DATA
-- =========================================================

-- 1. INSERT USERS
INSERT INTO `users` (`id`, `login_id`, `password_hash`, `role`, `status`, `must_change_password`) VALUES
(1, 'ADMIN001', '$2y$10$eInT3ufV58gQ0jfQdXAmpubDEb7GDRPiLWvfUF9FihLGyiiHPibBG', 'admin', 'active', 0),
(2, 'FAC001', '$2y$10$ZiscRoQiBxf.nUY2I5j19OuZQWQIeoA4jVz7YkojYuokGli7iRVMi', 'faculty', 'active', 0),
(3, 'FAC002', '$2y$10$ZiscRoQiBxf.nUY2I5j19OuZQWQIeoA4jVz7YkojYuokGli7iRVMi', 'faculty', 'active', 0),
(4, 'FAC003', '$2y$10$ZiscRoQiBxf.nUY2I5j19OuZQWQIeoA4jVz7YkojYuokGli7iRVMi', 'faculty', 'active', 0),
(5, 'COMP001', '$2y$10$N1XwE7J4GbBl2VXRgX9PXehCJTrCy.Zdj7C5XFZHJFBTLKdlrkhki', 'company', 'active', 0),
(6, 'COMP002', '$2y$10$N1XwE7J4GbBl2VXRgX9PXehCJTrCy.Zdj7C5XFZHJFBTLKdlrkhki', 'company', 'active', 0),
(7, 'COMP003', '$2y$10$N1XwE7J4GbBl2VXRgX9PXehCJTrCy.Zdj7C5XFZHJFBTLKdlrkhki', 'company', 'active', 0),
(8,  'STU001', '$2y$10$upxt5OR6lEUS7lVkiTx.We/OKH35sITgWUKZsq./8FCo0wLFCAQza', 'student', 'active', 0),
(9,  'STU002', '$2y$10$upxt5OR6lEUS7lVkiTx.We/OKH35sITgWUKZsq./8FCo0wLFCAQza', 'student', 'active', 0),
(10, 'STU003', '$2y$10$upxt5OR6lEUS7lVkiTx.We/OKH35sITgWUKZsq./8FCo0wLFCAQza', 'student', 'active', 0),
(11, 'STU004', '$2y$10$upxt5OR6lEUS7lVkiTx.We/OKH35sITgWUKZsq./8FCo0wLFCAQza', 'student', 'active', 0),
(12, 'STU005', '$2y$10$upxt5OR6lEUS7lVkiTx.We/OKH35sITgWUKZsq./8FCo0wLFCAQza', 'student', 'active', 0),
(13, 'STU006', '$2y$10$upxt5OR6lEUS7lVkiTx.We/OKH35sITgWUKZsq./8FCo0wLFCAQza', 'student', 'active', 0),
(14, 'STU007', '$2y$10$upxt5OR6lEUS7lVkiTx.We/OKH35sITgWUKZsq./8FCo0wLFCAQza', 'student', 'active', 0),
(15, 'STU008', '$2y$10$upxt5OR6lEUS7lVkiTx.We/OKH35sITgWUKZsq./8FCo0wLFCAQza', 'student', 'active', 0),
(16, 'STU009', '$2y$10$upxt5OR6lEUS7lVkiTx.We/OKH35sITgWUKZsq./8FCo0wLFCAQza', 'student', 'active', 0),
(17, 'STU010', '$2y$10$upxt5OR6lEUS7lVkiTx.We/OKH35sITgWUKZsq./8FCo0wLFCAQza', 'student', 'active', 0);

-- 2. INSERT FACULTY PROFILES
INSERT INTO `faculty_profiles` (`id`, `user_id`, `full_name`, `department`, `designation`, `employee_id`) VALUES
(1, 2, 'Dr. Rajesh Verma', 'Computer Science & Engineering', 'Professor & HOD', 'EMP-CSE-101'),
(2, 3, 'Prof. Sunita Rao', 'Information Technology', 'Associate Professor', 'EMP-IT-204'),
(3, 4, 'Dr. Amit Deshmukh', 'AI & Data Science', 'Assistant Professor', 'EMP-AI-308');

-- 3. INSERT COMPANY PROFILES
INSERT INTO `companies` (`id`, `user_id`, `company_name`, `industry`, `website`, `contact_person`, `contact_email`) VALUES
(1, 5, 'TCS Talent Acquisition', 'IT & Consulting Services', 'https://www.tcs.com', 'Suresh Menon', 'campus@tcs.com'),
(2, 6, 'Infosys Digital Careers', 'Software Engineering & Cloud', 'https://www.infosys.com', 'Pooja Hegde', 'careers@infosys.com'),
(3, 7, 'Cognizant Tech Labs', 'Enterprise Solutions & AI', 'https://www.cognizant.com', 'Manish Kapoor', 'talent@cognizant.com');

-- 4. INSERT STUDENT PROFILES
INSERT INTO `student_profiles` (`id`, `user_id`, `full_name`, `roll_no`, `department`, `semester`, `cgpa`, `graduation_year`, `bio`, `is_recruiter_visible`) VALUES
(1,  8,  'Rahul Patel',   '21CS045', 'Computer Science & Engineering', 7, 8.85, 2026, 'Aspiring Full Stack Web Developer with passion for clean PHP, Python, and modern UI design.', 1),
(2,  9,  'Priya Sharma',  '21IT012', 'Information Technology',         7, 9.10, 2026, 'Data Science enthusiast with deep hands-on project experience in Machine Learning and Python.', 1),
(3,  10, 'Amit Kumar',    '22CS089', 'Computer Science & Engineering', 5, 7.90, 2027, 'Passionate about Linux systems administration, Network Security and SIEM tooling.', 1),
(4,  11, 'Sneha Gupta',   '21AI033', 'AI & Data Science',              7, 8.60, 2026, 'Hands-on practitioner in Natural Language Processing, SQL, and Data Visualization.', 1),
(5,  12, 'Rohan Mehta',   '22IT054', 'Information Technology',         5, 8.20, 2027, 'Web frontend and backend developer focused on JavaScript and PHP database systems.', 1),
(6,  13, 'Ananya Iyer',   '21CS008', 'Computer Science & Engineering', 7, 8.95, 2026, 'Cloud architecture practitioner with Docker and AWS certification.', 1),
(7,  14, 'Vikram Singh',  '21EC091', 'Electronics & Comm.',            7, 7.50, 2026, 'Embedded C++ developer with interest in IoT hardware & networking.', 0),
(8,  15, 'Pooja Nair',    '22AI019', 'AI & Data Science',              5, 8.40, 2027, 'Data analyst skilled in Python, SQL data querying, and predictive modeling.', 1),
(9,  16, 'Karan Verma',   '22CS110', 'Computer Science & Engineering', 5, 7.20, 2027, 'Core Java programmer interested in Object-Oriented Software Engineering.', 1),
(10, 17, 'Neha Joshi',    '21IT078', 'Information Technology',         7, 8.70, 2026, 'Full-stack application developer with strong knowledge of MySQL, PHP, and Git.', 1);

-- 5. INSERT MASTER SKILLS LIST
INSERT INTO `skills` (`id`, `skill_name`, `category`, `description`) VALUES
(1,  'Python',           'Programming',      'General purpose programming, scripting, and data analysis language.'),
(2,  'Java',             'Programming',      'Object-oriented enterprise application programming language.'),
(3,  'C++',              'Programming',      'High-performance systems and competitive programming language.'),
(4,  'JavaScript',       'Web Development',  'Core interactive scripting language for frontend and web apps.'),
(5,  'HTML',             'Web Development',  'Standard markup language for web document structure.'),
(6,  'CSS',              'Web Development',  'Styling language for responsive and aesthetic web interfaces.'),
(7,  'PHP',              'Web Development',  'Server-side scripting language for relational web applications.'),
(8,  'SQL',              'Database',         'Structured Query Language for relational database management.'),
(9,  'MySQL',            'Database',         'Open-source relational database management system.'),
(10, 'MongoDB',          'Database',         'Document-based NoSQL database for unstructured data.'),
(11, 'Git',              'Software Dev',     'Distributed version control system for source code tracking.'),
(12, 'Linux',            'Cybersecurity',    'Open-source operating system fundamentals, shell & bash scripting.'),
(13, 'Networking',       'Cybersecurity',    'Computer networks, TCP/IP protocols, and OSI model concepts.'),
(14, 'Cybersecurity',    'Cybersecurity',    'Information security fundamentals, threat analysis, and defense.'),
(15, 'Web Security',     'Cybersecurity',    'OWASP Top 10 web vulnerabilities and security best practices.'),
(16, 'SIEM',             'Cybersecurity',    'Security Information and Event Management log analysis.'),
(17, 'Machine Learning', 'AI/ML',            'Supervised and unsupervised statistical learning algorithms.'),
(18, 'Data Analysis',    'AI/ML',            'Data wrangling, exploratory analysis, and visualization.'),
(19, 'Statistics',       'AI/ML',            'Probability, hypothesis testing, and quantitative reasoning.'),
(20, 'Docker',           'Cloud',            'Containerization platform for software packaging and deployment.'),
(21, 'Cloud',            'Cloud',            'Cloud computing infrastructure concepts and cloud architecture.'),
(22, 'Data Structures',  'Programming',      'Core algorithms, complexity analysis, trees, and graphs.');

-- 6. INSERT STUDENT SKILLS
INSERT INTO `student_skills` (`student_id`, `skill_id`, `skill_level`, `is_verified`, `verified_by`, `verified_at`) VALUES
(1, 1,  'Advanced',     1, 1, '2026-08-10 10:30:00'),
(1, 4,  'Advanced',     1, 1, '2026-08-10 10:32:00'),
(1, 5,  'Advanced',     1, 1, '2026-08-10 10:35:00'),
(1, 6,  'Advanced',     1, 1, '2026-08-10 10:35:00'),
(1, 7,  'Advanced',     1, 1, '2026-08-10 10:38:00'),
(1, 8,  'Intermediate', 1, 1, '2026-08-10 10:40:00'),
(1, 11, 'Intermediate', 0, NULL, NULL),
(2, 1,  'Advanced',     1, 3, '2026-08-12 11:15:00'),
(2, 8,  'Advanced',     1, 3, '2026-08-12 11:18:00'),
(2, 17, 'Advanced',     1, 3, '2026-08-12 11:20:00'),
(2, 18, 'Advanced',     1, 3, '2026-08-12 11:22:00'),
(2, 19, 'Intermediate', 1, 3, '2026-08-12 11:25:00'),
(3, 12, 'Advanced',     1, 1, '2026-08-15 14:10:00'),
(3, 13, 'Intermediate', 1, 1, '2026-08-15 14:12:00'),
(3, 14, 'Intermediate', 0, NULL, NULL),
(3, 15, 'Beginner',     0, NULL, NULL),
(4, 1,  'Advanced',     1, 3, '2026-08-16 09:40:00'),
(4, 18, 'Intermediate', 1, 3, '2026-08-16 09:42:00'),
(4, 8,  'Intermediate', 0, NULL, NULL),
(5, 5,  'Advanced',     1, 2, '2026-08-18 15:00:00'),
(5, 6,  'Intermediate', 1, 2, '2026-08-18 15:05:00'),
(5, 4,  'Intermediate', 0, NULL, NULL),
(5, 7,  'Beginner',     0, NULL, NULL),
(6, 11, 'Advanced',     1, 1, '2026-08-20 16:30:00'),
(6, 20, 'Intermediate', 1, 1, '2026-08-20 16:35:00'),
(6, 21, 'Advanced',     1, 1, '2026-08-20 16:40:00'),
(6, 12, 'Intermediate', 0, NULL, NULL),
(8, 1,  'Intermediate', 1, 3, '2026-08-22 10:10:00'),
(8, 8,  'Advanced',     1, 3, '2026-08-22 10:12:00'),
(8, 18, 'Intermediate', 0, NULL, NULL),
(10, 5, 'Advanced',     1, 2, '2026-08-25 11:00:00'),
(10, 6, 'Advanced',     1, 2, '2026-08-25 11:02:00'),
(10, 7, 'Intermediate', 1, 2, '2026-08-25 11:05:00'),
(10, 8, 'Intermediate', 1, 2, '2026-08-25 11:10:00');

-- 7. INSERT CERTIFICATIONS
INSERT INTO `certifications` (`id`, `student_id`, `certificate_name`, `issuing_organization`, `issue_date`, `expiry_date`, `certificate_file`, `status`, `rejection_reason`, `verified_by`, `verified_at`) VALUES
(1, 1, 'Full Stack Web Development Professional', 'Meta / Coursera', '2025-06-15', '2028-06-15', 'meta_fullstack.pdf', 'Verified', NULL, 1, '2026-08-10 11:00:00'),
(2, 1, 'Python for Everybody Specialization', 'University of Michigan', '2025-01-20', NULL, 'python_umich.pdf', 'Verified', NULL, 1, '2026-08-10 11:05:00'),
(3, 1, 'Oracle Certified MySQL Database Associate', 'Oracle Academy', '2026-02-10', '2029-02-10', 'mysql_cert.pdf', 'Pending', NULL, NULL, NULL),
(4, 2, 'Machine Learning Specialization', 'DeepLearning.AI / Stanford', '2025-05-10', NULL, 'stanford_ml.pdf', 'Verified', NULL, 3, '2026-08-12 12:00:00'),
(5, 2, 'Google Data Analytics Professional Certificate', 'Google', '2025-09-18', NULL, 'google_data.pdf', 'Verified', NULL, 3, '2026-08-12 12:05:00'),
(6, 3, 'CompTIA Security+ Exam Prep', 'Udemy Certificate', '2026-01-05', NULL, 'comptia_sec.pdf', 'Pending', NULL, NULL, NULL),
(7, 3, 'Introduction to Ethical Hacking', 'Random Website Online', '2024-11-12', NULL, 'fake_cert.pdf', 'Rejected', 'The issuing organization URL is not recognized and certificate credentials could not be authenticated.', 1, '2026-08-15 15:00:00'),
(8, 6, 'AWS Certified Cloud Practitioner', 'Amazon Web Services', '2025-11-20', '2028-11-20', 'aws_practitioner.pdf', 'Verified', NULL, 1, '2026-08-20 17:00:00'),
(9, 8, 'SQL for Data Science Bootcamp', 'Coursera', '2026-03-01', NULL, 'sql_coursera.pdf', 'Pending', NULL, NULL, NULL);

-- 8. INSERT PROJECTS
INSERT INTO `projects` (`id`, `student_id`, `title`, `description`, `technologies_used`, `project_url`, `start_date`, `end_date`) VALUES
(1, 1, 'College Campus Recruitment & Skill Tracker', 'A comprehensive platform for tracking student competencies and matching them with hiring companies.', 'PHP, MySQL, Bootstrap 5, JavaScript', 'https://github.com/rahul/skillconnect', '2026-01-10', '2026-04-20'),
(2, 1, 'Automated Hospital Appointment System', 'Web portal enabling patients to schedule consultations and doctors to manage medical histories.', 'PHP, MySQL, HTML/CSS', 'https://github.com/rahul/hospital-system', '2025-07-01', '2025-11-15'),
(3, 1, 'E-Commerce Analytics & Inventory Dashboard', 'Admin dashboard visualizing daily sales trends, stock shortages, and revenue forecasts.', 'Python, SQLite, Chart.js', 'https://github.com/rahul/ecommerce-dash', '2025-03-01', '2025-05-30'),
(4, 2, 'Customer Churn Prediction in Telecom', 'Built supervised machine learning classification models using Random Forest and XGBoost with 92% accuracy.', 'Python, Scikit-Learn, Pandas, Seaborn', 'https://github.com/priya/telecom-churn', '2025-08-01', '2025-12-10'),
(5, 2, 'Sentiment Analysis on Product Reviews', 'NLP pipeline analyzing 50,000 customer reviews to categorize brand sentiments.', 'Python, NLTK, Flask', 'https://github.com/priya/nlp-sentiment', '2025-02-15', '2025-06-01'),
(6, 3, 'Automated Network Packet Sniffer & Analyzer', 'Python socket programming tool to capture and inspect real-time TCP/IP traffic anomalies.', 'Python, Linux, Wireshark, Scapy', 'https://github.com/amit/packet-sniffer', '2025-09-01', '2025-12-20'),
(7, 6, 'Containerized Microservice Deployment on AWS', 'Dockerized multi-tier application deployed with automated CI/CD pipeline.', 'Docker, AWS EC2, Git, Linux', 'https://github.com/ananya/aws-docker', '2025-10-01', '2026-02-15');

-- 9. INSERT INTERNSHIPS
INSERT INTO `internships` (`id`, `student_id`, `company_name`, `role_title`, `description`, `start_date`, `end_date`, `is_completed`) VALUES
(1, 1, 'Infosys Springboard', 'Web Development Intern', 'Developed responsive user interfaces and backend database APIs for internal training portal.', '2025-06-01', '2025-08-31', 1),
(2, 2, 'TechMahindra AI Labs', 'Data Science Intern', 'Assisted in feature engineering and preprocessing of large tabular datasets for predictive modeling.', '2025-05-15', '2025-07-31', 1),
(3, 6, 'CloudScale Solutions', 'Cloud Operations Intern', 'Managed Linux server configurations, containerized services, and monitored AWS cloud metrics.', '2025-06-01', '2025-08-15', 1);

-- 10. INSERT LEARNING RESOURCES
INSERT INTO `learning_resources` (`id`, `skill_name`, `title`, `platform`, `resource_url`, `level`) VALUES
(1,  'Linux',            'Linux Fundamentals & Command Line Mastery',     'Coursera / Linux Foundation', 'https://www.coursera.org/learn/linux-fundamentals', 'Beginner'),
(2,  'SQL',              'SQL & Relational Database Design Bootcamp',      'Khan Academy / Mode Analytics', 'https://www.khanacademy.org/computing/computer-programming/sql', 'Beginner'),
(3,  'Git',              'Git & GitHub Version Control Essentials',       'GitHub Skills Lab', 'https://skills.github.com/', 'Beginner'),
(4,  'Docker',           'Docker Containerization for Modern Developers', 'Docker Docs & Tutorials', 'https://docs.docker.com/get-started/', 'Intermediate'),
(5,  'Machine Learning', 'Machine Learning Foundations for Beginners',    'DeepLearning.AI', 'https://www.deeplearning.ai/', 'Intermediate'),
(6,  'Cybersecurity',    'Foundations of Cybersecurity & Defense',        'Google Career Certificates', 'https://grow.google/certificates/cybersecurity/', 'Beginner'),
(7,  'PHP',              'PHP 8 Web Application Development',             'PHP.net Official Guides', 'https://www.php.net/manual/en/tutorial.php', 'Beginner'),
(8,  'Python',           'Python for Data Science and Engineering',       'freeCodeCamp', 'https://www.freecodecamp.org/learn', 'Beginner'),
(9,  'Web Security',     'OWASP Top 10 Web Application Security',        'OWASP Foundation', 'https://owasp.org/www-project-top-ten/', 'Intermediate'),
(10, 'SIEM',             'Security Information & Event Monitoring (SIEM)','Splunk Free Training', 'https://www.splunk.com/en_us/training.html', 'Intermediate'),
(11, 'Cloud',            'Cloud Computing & AWS Architecture Essentials', 'AWS Skill Builder', 'https://explore.skillbuilder.aws/', 'Beginner'),
(12, 'Data Analysis',    'Data Analysis with Python and Pandas',          'Kaggle Learn', 'https://www.kaggle.com/learn', 'Beginner');

-- 11. INSERT RECRUITER SEARCHES
INSERT INTO `recruiter_searches` (`company_id`, `searched_skill`, `minimum_level`, `verified_only`, `searched_at`) VALUES
(1, 'Python',           'Intermediate', 1, '2026-08-01 10:14:00'),
(1, 'Python',           'Advanced',     1, '2026-08-02 11:20:00'),
(1, 'SQL',              'Intermediate', 1, '2026-08-03 14:05:00'),
(1, 'JavaScript',       'Intermediate', 0, '2026-08-05 09:30:00'),
(2, 'Python',           'Intermediate', 1, '2026-08-06 15:40:00'),
(2, 'Machine Learning', 'Intermediate', 1, '2026-08-08 16:10:00'),
(2, 'SQL',              'Intermediate', 0, '2026-08-10 11:15:00'),
(2, 'Docker',           'Beginner',     0, '2026-08-12 12:00:00'),
(3, 'Python',           'Advanced',     1, '2026-08-14 13:25:00'),
(3, 'PHP',              'Intermediate', 0, '2026-08-15 14:50:00'),
(3, 'SQL',              'Intermediate', 1, '2026-08-18 10:05:00'),
(3, 'Linux',            'Intermediate', 1, '2026-08-20 15:30:00'),
(1, 'Python',           'Intermediate', 1, '2026-08-22 09:50:00'),
(2, 'Java',             'Intermediate', 0, '2026-08-24 11:40:00'),
(3, 'Python',           'Beginner',     0, '2026-08-26 16:20:00');

-- 12. INSERT SHORTLISTS
INSERT INTO `shortlists` (`company_id`, `student_id`, `notes`, `shortlisted_at`) VALUES
(1, 1, 'Excellent full stack portfolio and verified Python/PHP skill profile. Suitable for Web Engineering Track.', '2026-08-20 14:30:00'),
(2, 2, 'Outstanding CGPA (9.1) and Stanford Machine Learning certification. Shortlisted for Data Science Associate role.', '2026-08-21 11:00:00'),
(3, 6, 'Strong cloud competencies and verified AWS certification.', '2026-08-22 16:15:00');

SET FOREIGN_KEY_CHECKS = 1;
