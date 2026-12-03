# SkillConnect: Comprehensive Project Viva & Faculty Defense Guide

This guide is written in **simple, clear, and student-friendly language** to help you confidently answer every technical, architectural, database, and logic question asked by your faculty or external examiners during your Viva.

---

## 1. What is the project?
**Answer:**
**SkillConnect (Student Skill Intelligence & Campus Talent Platform)** is a unified college web application that brings four stakeholders together:
1. **Students** who showcase their technical skills, verified certificates, projects, and internships.
2. **Faculty members** who audit and authenticate student certificates.
3. **Corporate Recruiters** who search, filter, and shortlist students based on verified technical skills.
4. **College Administrators** who manage user accounts and monitor college-wide skill availability vs. corporate recruitment demand.

---

## 2. Why did we create it?
**Answer:**
Traditionally, campus placements rely heavily on static paper resumes and academic CGPA, which do not reflect a student's actual technical competencies. Furthermore, students often don't know what skills they lack for specific job profiles, and colleges lack visibility into whether their curriculum matches current industry hiring demands. We created SkillConnect to bring transparency, data-driven skill assessment, and direct skill-to-recruiter matching to campus recruitment.

---

## 3. What problem does it solve?
**Answer:**
- **Problem 1 (Unverified Resume Claims):** Students often list skills on resumes without proof. *Solution:* Faculty evaluators digitally audit and verify certificates before skills are marked as verified.
- **Problem 2 (Lack of Student Guidance):** Students are unsure how to prepare for specific career paths. *Solution:* The platform's Rule-Based Skill Gap Analysis calculates their match percentage against 5 career tracks and gives targeted course recommendations for missing skills.
- **Problem 3 (Inefficient Recruiter Search):** Companies spend weeks screening hundreds of generic resumes. *Solution:* Recruiters can perform multi-skill searches (e.g. Python + SQL + Intermediate Level + Verified Only) to instantly discover qualified candidates.
- **Problem 4 (Institutional Blindspots):** Colleges don't know what skills companies are looking for. *Solution:* The platform logs recruiter search queries to generate live demand analytics for administrators.

---

## 4. Who are the four users?
**Answer:**
1. **Student** (Identified by prefix `STU...`, e.g. `STU001`)
2. **Faculty** (Identified by prefix `FAC...`, e.g. `FAC001`)
3. **Company / Recruiter** (Identified by prefix `COMP...`, e.g. `COMP001`)
4. **Administrator** (Identified by prefix `ADMIN...`, e.g. `ADMIN001`)

---

## 5. What does each user do?
**Answer:**
- **Student**: Manages profile, adds skills with proficiency levels (Beginner, Intermediate, Advanced), uploads certificate files, lists academic projects with GitHub links, records internships, tracks their 0–100 Skill Score, analyzes skill gaps, views learning recommendations, and toggles recruiter visibility on/off.
- **Faculty**: Views students in their academic department, reviews pending certificate uploads, views uploaded documents, and approves (verifies) or rejects them with mandatory remarks.
- **Company / Recruiter**: Searches candidates using multi-skill filters (up to 3 skills), filters by minimum proficiency level and verification status, inspects student dossiers, and shortlists candidates with internal interview notes.
- **Admin**: Creates and manages accounts (Student, Faculty, Company), activates/deactivates access, manages the master skills catalog, resets forgotten passwords with temporary credentials, and analyzes real-time skill distribution and recruiter demand charts.

---

## 6. How does login work?
**Answer:**
1. There is a **single unified login page (`login.php`)**. The user does **not** pick their role manually.
2. The user enters their **Login ID** (e.g., `STU001`) and **Password**.
3. The PHP script queries the `users` table:
   ```sql
   SELECT id, password_hash, role, status, must_change_password FROM users WHERE login_id = ?
   ```
4. It verifies the hashed password using PHP's built-in `password_verify($password, $user['password_hash'])`.
5. It checks if `status == 'active'`.
6. It starts a PHP session and stores `$_SESSION['user_id']`, `$_SESSION['role']`, `$_SESSION['login_id']`, and `$_SESSION['user_name']`.
7. If the user has `must_change_password == 1`, they are redirected to `change-password.php`. Otherwise, they are redirected automatically to their role dashboard (e.g., `student/dashboard.php`, `admin/dashboard.php`).

---

## 7. How does the database work?
**Answer:**
The system uses **MySQL (InnoDB engine)** with 12 structured tables:
1. `users`: Stores login ID, BCrypt password hash, role (`student`, `faculty`, `company`, `admin`), account status, and password reset flag.
2. `student_profiles`: Stores student personal details, roll number, department, semester, CGPA, graduation year, bio, and `is_recruiter_visible` toggle.
3. `faculty_profiles`: Stores faculty name, employee ID, department, and designation.
4. `companies`: Stores company name, industry sector, website, and recruiter contact info.
5. `skills`: Master catalog of all approved technical competencies and categories.
6. `student_skills`: Links students to skills with proficiency level (`Beginner`, `Intermediate`, `Advanced`), verification flag (`is_verified`), and faculty verifier ID.
7. `certifications`: Stores certificate title, issuing organization, dates, uploaded document filename, status (`Pending`, `Verified`, `Rejected`), and rejection reason.
8. `projects`: Stores project titles, descriptions, tech stacks, and repository URLs.
9. `internships`: Stores industrial attachment details, company name, role, and duration.
10. `shortlists`: Stores candidate selections made by companies with interview notes.
11. `recruiter_searches`: Stores every search query executed by companies (`searched_skill`, `minimum_level`, `verified_only`, `searched_at`) for analytics.
12. `learning_resources`: Stores curated courses, platforms, and URLs mapped to skills for recommendations.

All tables use **Foreign Keys with `ON DELETE CASCADE`** to maintain referential integrity.

---

## 8. How does certificate verification work?
**Answer:**
1. A student uploads a certificate file (PDF/PNG/JPG) with metadata (Title, Organization, Dates) via `student/certifications.php`.
2. The submission is stored with default status `'Pending'`.
3. The faculty member logs in and sees all pending certificates on their `faculty/dashboard.php` and `faculty/certifications.php`.
4. The faculty clicks **Audit & Verify** to open `faculty/verify.php`, where they inspect the uploaded file.
5. If valid: Faculty clicks **Verify & Approve**. Status is updated to `'Verified'`, storing `verified_by` (Faculty ID) and `verified_at` (current timestamp). If the certificate name matches any of the student's claimed skills (e.g., Python, AWS), that skill is also automatically verified!
6. If invalid: Faculty enters a mandatory **Rejection Reason** (e.g., *"Unaccredited organization"* or *"Document unreadable"*) and clicks **Reject**. The student immediately sees the feedback on their dashboard.

---

## 9. How is Skill Score calculated?
**Answer:**
The Skill Score is an intuitive, explainable index ranging from **0 to 100** based on 4 weighted pillars:

$$\text{Skill Score} = \text{Skills (30\%)} + \text{Certifications (25\%)} + \text{Projects (25\%)} + \text{Internships (20\%)} = 100\text{ max}$$

- **Skills Component (Max 30 pts):**
  Calculated as: $\min(30, \text{Total Acquired Skills} \times 4\text{ pts})$.
- **Certifications Component (Max 25 pts):**
  Calculated as: $\min(25, (\text{Verified Certs} \times 10\text{ pts}) + (\text{Pending Certs} \times 2\text{ pts}))$.
- **Projects Component (Max 25 pts):**
  Calculated as: $\min(25, \text{Total Completed Projects} \times 8\text{ pts})$.
- **Internships Component (Max 20 pts):**
  Calculated as: $\min(20, \text{Total Internships} \times 10\text{ pts})$.

### Score Classification:
- **80 – 100**: **Excellent** (Campus recruitment ready)
- **60 – 79**: **Good** (Solid foundation)
- **40 – 59**: **Developing** (Intermediate learner)
- **0 – 39**: **Beginner** (Early stage)

### Student Skill Readiness Tier (Rule-Based Intelligence):
- **High Readiness**: Skill Score $\ge 80$ **AND** Projects $\ge 3$ **AND** Verified Certifications $\ge 2$.
- **Medium Readiness**: Skill Score $\ge 50$ **AND** Projects $\ge 1$.
- **Low Readiness**: Early stage learner.

---

## 10. How does Skill Gap Analysis work?
**Answer:**
Instead of using opaque black-box models, we use a transparent **Rule-Based Gap Analysis**:
1. We define standard required skill sets for 5 core industry tracks:
   - **Web Development**: HTML, CSS, JavaScript, PHP, SQL, Git
   - **AI / Machine Learning**: Python, Statistics, Machine Learning, SQL, Data Analysis
   - **Cybersecurity & Defense**: Networking, Linux, Cybersecurity, Web Security, SIEM
   - **Software Development**: Python, SQL, Git, Data Structures, Linux, Cloud
   - **Cloud & DevOps**: Linux, Docker, Cloud, Networking, Git
2. The algorithm fetches the student's acquired skills from `student_skills`.
3. It calculates:
   $$\text{Skill Match \%} = \left(\frac{\text{Matching Acquired Skills}}{\text{Total Required Track Skills}}\right) \times 100$$
4. It clearly separates acquired skills (Green badges) from missing skills (Red badges).

---

## 11. How does company skill search work?
**Answer:**
1. A recruiter opens `company/search.php` and enters up to 3 required skills (e.g. Primary: *Python*, Secondary: *SQL*, Tertiary: *Git*).
2. They select a minimum proficiency level (*Any, Intermediate, Advanced*) and can check *Require Verified Skills Only*.
3. The SQL query filters `student_profiles` joined with `student_skills` where:
   - `student_profiles.is_recruiter_visible = 1` (respecting student privacy)
   - Skills match the query list and meet the minimum proficiency and verification criteria.
4. The system calculates and displays the matching students' Skill Scores, CGPA, projects, and verified badges.

---

## 12. How does recruiter matching work?
**Answer:**
When a student has enabled **Recruiter Visibility** (`is_recruiter_visible = 1`), their portfolio becomes discoverable. Recruiters inspect the candidate's verified skills, GitHub projects, and certifications on `company/student-profile.php`. With a single click, the recruiter can add the student to their **Shortlist** with custom interview notes. The student immediately receives a shortlist notification on their dashboard!

---

## 13. How does admin analytics work?
**Answer:**
Whenever any recruiter searches for a skill on the platform, an entry is inserted into the `recruiter_searches` table with the searched skill name and timestamp.
The Admin Dashboard (`admin/dashboard.php`) runs aggregation queries:
- **Skill Demand:** `SELECT searched_skill, COUNT(*) FROM recruiter_searches GROUP BY searched_skill ORDER BY count DESC LIMIT 5`
- **Skill Supply:** `SELECT skill_name, COUNT(student_skills.id) FROM skills JOIN student_skills GROUP BY skill_name ORDER BY count DESC LIMIT 5`
- **Average College Skill Score:** Computes the arithmetic mean of all students' 4-pillar scores.

This allows administrators to see exactly which skills are in high demand by corporate employers versus what students currently possess.

---

## 14. What is the role of Chart.js?
**Answer:**
**Chart.js** is a lightweight, open-source JavaScript visualization library. We use it to render responsive, interactive charts on dashboards using actual data fetched from MySQL:
- **Student Dashboard:**
  1. *Doughnut Chart*: Distribution of student's skills across categories (Programming, Database, Web, AI/ML, Cloud).
  2. *Pie Chart*: Certification status breakdown (Verified vs. Pending vs. Rejected).
- **Admin Dashboard:**
  1. *Doughnut Chart*: College-wide skill categories.
  2. *Pie Chart*: Institutional certification verification breakdown.
  3. *Bar Chart*: Top 5 student skills (Talent Supply).
  4. *Bar Chart*: Top 5 recruiter-demanded skills (Corporate Demand).

---

## 15. Why did we use PHP?
**Answer:**
1. **Beginner-Friendly & Readable:** PHP is easy to read, write, and explain during a viva without needing to understand hidden framework magic.
2. **Native MySQL Integration:** PHP's `mysqli` extension provides straightforward, native support for prepared statements.
3. **Built-in Session Management:** PHP provides built-in `session_start()`, `$_SESSION`, and secure cookie handling.
4. **Ubiquitous & Standard:** It runs smoothly on any standard XAMPP/WAMP local development stack.

---

## 16. Why did we use MySQL?
**Answer:**
1. **Relational Data Model:** Our system is naturally relational (Users $\rightarrow$ Students $\rightarrow$ Skills $\rightarrow$ Certifications $\rightarrow$ Shortlists).
2. **ACID Compliance & Referential Integrity:** Foreign keys with cascading deletes guarantee clean data relationships.
3. **Structured Query Language (SQL):** Standard SQL queries allow us to perform aggregation, joins, and filtering efficiently.

---

## 17. Why did we not use a complicated framework (e.g. React, Node.js, Laravel)?
**Answer:**
- In large frameworks like Laravel or React, much of the routing, ORM logic, state management, and authentication is hidden behind abstractions, multiple layers, and boilerplate code.
- As a student, using clean procedural PHP allows me to **understand and explain every single line of code, every SQL query, and every session variable** directly to examiners.
- It avoids unnecessary dependencies, build steps (`npm run build`), or complex deployment overhead while delivering a modern, responsive user experience.

---

## 18. What is the future scope?
**Answer:**
1. **Automated Certificate OCR:** Integrating Optical Character Recognition (Tesseract OCR / Google Vision API) to automatically extract text and certificate IDs from uploaded PDF/image files before faculty review.
2. **Direct Interview Scheduling:** Adding an in-app calendar module allowing recruiters to schedule interview time slots with shortlisted candidates.
3. **Alumni Mentorship Matching:** Connecting students with skill gaps to college alumni working in those specific career tracks.
4. **Automated Resume PDF Generation:** Allowing students to export an institutionally verified, standard-format PDF resume containing only verified skills and projects.
