# SkillConnect: Student Skill Intelligence & Campus Talent Platform

An intelligent, transparent, and easy-to-explain campus recruitment and student competence management web application built using **PHP 8**, **MySQL (MySQLi)**, **Bootstrap 5**, and **Chart.js**.

---

## 🌟 Key Highlights & Core Features

- **Four Dedicated User Portals**:
  1. **Student (`STU001`)**: Add skills, upload certificates, record projects & internships, track Skill Score (0-100), analyze skill gaps, and explore targeted learning suggestions.
  2. **Faculty (`FAC001`)**: Review departmental student portfolios and audit/verify or reject certificate submissions with mandatory feedback remarks.
  3. **Company / Recruiter (`COMP001`)**: Multi-skill candidate filtering (up to 3 skills), minimum proficiency checks, verified talent inspection, and one-click student shortlisting.
  4. **Admin (`ADMIN001`)**: Manage student, faculty, and company accounts, maintain the institutional master skills taxonomy, execute password resets, and inspect live recruiter search demand analytics with Chart.js.

- **Intelligent, Explainable Algorithms**:
  - **4-Pillar Skill Score (0-100)**: 30% Skills + 25% Certifications + 25% Projects + 20% Internships.
  - **Rule-Based Skill Gap Analysis**: Measures match percentage against 5 career tracks (Web Dev, AI/ML, Cybersecurity, Software Dev, Cloud & DevOps).
  - **Rule-Based Recommendations**: Directly maps missing skills to curated courses and resources.
  - **Recruiter Demand Analytics**: Every company search query is automatically logged to visualize college supply vs. corporate demand.

---

## 🛠️ Technology Stack

- **Backend**: Pure Procedural PHP 8+ (using secure MySQLi prepared statements)
- **Database**: MySQL 5.7+ / 8.0+ (InnoDB with cascading foreign keys)
- **Frontend / Styling**: HTML5, CSS3, Bootstrap 5.3, Bootstrap Icons
- **Visual Analytics**: Chart.js 4.x
- **Development Server**: XAMPP (Apache + MySQL)

---

## 🚀 Step-by-Step Installation & Setup (XAMPP)

### Step 1: Place Project Files
Ensure this project folder is placed in your XAMPP `htdocs` directory:
```
C:\xampp\htdocs\skill\
```

### Step 2: Start XAMPP Control Panel
Open **XAMPP Control Panel** and start both:
- **Apache**
- **MySQL**

### Step 3: Initialize Database (Choose Option A or Option B)

#### Option A (Easiest - One-Click in Browser):
1. Open your browser and go to:
   ```
   http://localhost/skill/setup.php
   ```
2. Click **"Initialize Database Now"**.
3. It will automatically create the `skillconnect` database, build all 12 tables, and insert all sample users and records!

---

#### Option B (Via phpMyAdmin):
1. Open your web browser and navigate to: `http://localhost/phpmyadmin/`
2. Click **Import** in the top navigation bar.
3. Select `database/database.sql` (This file now contains both the **complete schema AND all sample data** in one single file).
4. Click **Import**.

> **Note on `sample_data.sql`:**
> `sample_data.sql` contains the realistic demo dataset (10 students, 3 faculty, 3 companies, 22 skills, certificates, and recruiter demand logs). It is now also merged directly into `database/database.sql` so you only need to import one file!

### Step 4: Open the Platform
Navigate to:
```
http://localhost/skill/
```

---

## 🔑 Pre-Configured Demo Login Credentials

The unified login portal (`http://localhost/skill/login.php`) automatically detects user role from their Login ID:

| Role | Login ID | Default Password | Primary Dashboard & Capabilities |
| :--- | :--- | :--- | :--- |
| **Admin** | `ADMIN001` | `admin123` | Analytics dashboard, manage users, master skills, reset passwords |
| **Faculty** | `FAC001` | `faculty123` | Department student roster, certificate verification queue |
| **Company** | `COMP001` | `company123` | Multi-skill talent search, candidate dossiers, shortlists |
| **Student** | `STU001` | `student123` | Skill score (77/100), gap analysis, learning recommendations |

*Additional student accounts available for testing: `STU002` through `STU010` (all default password: `student123`).*

---

## 📁 Project Folder Structure

```
skill/
│
├── index.php                 # Public landing page with role portals & platform overview
├── login.php                 # Unified authentication portal with role auto-detection
├── logout.php                # Secure session termination
├── database.php              # MySQLi database connection & auth helper functions
├── header.php                # Global HTML head, Bootstrap 5, Icons, Chart.js CDN
├── navbar.php                # Top navigation bar for logged-in users
├── sidebar.php               # Dynamic role-based sidebar menu
├── footer.php                # Global dashboard footer
├── style.css                 # Custom styles, cards, score circles, and badges
├── script.js                 # UI helper scripts (delete confirmations, alerts)
├── README.md                 # Setup guide and project overview
├── VIVA_GUIDE.md             # Complete 18-question Viva preparation guide
│
├── database/
│   ├── database.sql          # 12 MySQL table definitions & foreign key constraints
│   └── sample_data.sql       # Realistic sample data (10 students, 3 faculty, 3 companies)
│
├── student/
│   ├── dashboard.php         # Skill score (0-100), readiness tier, KPI cards, Chart.js
│   ├── profile.php           # Student personal summary, CGPA, graduation year
│   ├── skills.php            # Add/edit/delete skills with proficiency levels
│   ├── certifications.php    # Certificate uploads & faculty audit remarks
│   ├── projects.php          # Manage academic and personal software projects
│   ├── internships.php       # Industrial training & corporate experiences
│   ├── skill-analysis.php    # Rule-based skill gap evaluation against 5 career tracks
│   ├── recommendations.php   # Course pathways mapped to missing skills
│   ├── visibility.php        # Toggle recruiter discovery on/off
│   └── change-password.php   # Password update form
│
├── faculty/
│   ├── dashboard.php         # Pending certificate queue & evaluation stats
│   ├── students.php          # Department student roster & portfolio dossiers
│   ├── certifications.php    # All student certificates filterable by status
│   └── verify.php            # Approve or reject certificate with required remarks
│
├── company/
│   ├── dashboard.php         # Recruiter command center & recent searches
│   ├── search.php            # Multi-skill search engine with query logging
│   ├── student-profile.php   # Candidate portfolio dossier & shortlist action
│   ├── shortlisted.php       # Shortlisted candidates & internal interview notes
│   └── profile.php           # Recruiter organization profile management
│
├── admin/
│   ├── dashboard.php         # Institution KPI cards & 4 real-time Chart.js graphs
│   ├── students.php          # Register new student accounts & manage status
│   ├── faculty.php           # Register faculty evaluators & manage status
│   ├── companies.php         # Register partner hiring companies & manage status
│   ├── skills.php            # Manage standardized master skills catalog
│   ├── certifications.php    # College-wide certificate inspection list
│   └── reset-password.php    # Generate temporary passwords for any user
│
└── uploads/                  # Directory for uploaded certificate PDF/PNG/JPG files
```

---

## 🛡️ Security & Clean Code Principles

1. **Prepared SQL Statements (`$stmt->prepare()`)**: Used across all queries to prevent SQL Injection.
2. **Standard Password Hashing**: Utilizes `password_hash()` and `password_verify()` (BCrypt).
3. **Session Access Control (`check_auth()`)**: Restricts unauthorized users from accessing pages of another role.
4. **Beginner-Friendly Code**: Simple, linear procedural PHP without complex OOP or obscure dependencies.
