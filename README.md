# 💪 Smart Gym & Fitness Management System

> **Train smarter. Eat better. Track everything.** — an all-in-one web app for workouts, diet, body progress and gym administration.

[![Live Demo](https://img.shields.io/badge/Live%20Demo-smartgymfitness.rf.gd-E63946?style=for-the-badge)](https://smartgymfitness.rf.gd)
![PHP](https://img.shields.io/badge/PHP-8-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-14%20tables-00758F?style=for-the-badge&logo=mysql&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-ES6-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)
![License](https://img.shields.io/badge/License-MIT-1A1D24?style=for-the-badge)

**🌐 Live demo:** https://smartgymfitness.rf.gd
**🔑 Demo logins:** Member `ahmed@example.com / member123` · Admin `admin@smartgym.com / admin123`

![Dashboard](docs/screenshots/dashboard.jpg)

---

## 📌 About
Gym-goers usually juggle a paper register, a notes app for workouts, a separate calorie app and random online calculators — nothing is connected. **Smart Gym** brings everything into one place: personalised calorie & macro targets, structured workout plans, workout logging with a rest timer, a meal planner with Pakistani foods, progress charts, a water tracker and a complete admin panel for gym staff.

Built as the semester project for **Web Technologies (BS CS, 5th Semester)** using HTML5, CSS3, JavaScript, PHP and MySQL — no frameworks.

## ✨ Features
### Members
| Module | What it does |
|---|---|
| 🔐 Registration & Login | 3-step sign-up wizard with live BMI preview, bcrypt passwords, login lock after 5 failed attempts |
| 📊 Dashboard | Weight change, BMI, calories vs target, weekly workouts, streak, weight & activity charts, next plan day |
| 🗓️ Workout Plans | 6 day-by-day programs filtered by goal and level; join / complete / leave |
| 🏋️ Exercise Library | 34 exercises with search, muscle filter and step-by-step instructions |
| 📝 Workout Logger | Pre-fill from a plan day, dynamic sets/reps/weight rows, live kcal estimate, rest timer |
| 📜 History & PRs | Expandable sessions, month filter, personal records |
| 🥗 Diet Plans & Meal Planner | 5 ready-made plans, 40-food database, calories & macros vs targets, macro chart |
| 📈 Progress Tracker | Weight, body fat, measurements with switchable charts and goal % |
| 🧮 Calculators | BMI gauge, BMR (Mifflin-St Jeor), TDEE, calorie target, ideal weight, water, macros |
| 💧 Water Tracker | One-tap AJAX tracker with weight-based daily goal |

### Admin
Statistics dashboard with charts · member search / view / block / delete · workout-plan builder with day-wise exercise rows · exercise, food and diet-plan CRUD · contact-message inbox.

## 🖼️ Screenshots
| Home | Workout Plan | Workout Logger |
|---|---|---|
| ![](docs/screenshots/home.jpg) | ![](docs/screenshots/plan.jpg) | ![](docs/screenshots/log_workout.jpg) |
| **Meal Planner** | **Progress Tracker** | **Calculators** |
| ![](docs/screenshots/meal.jpg) | ![](docs/screenshots/progress.jpg) | ![](docs/screenshots/bmi.jpg) |
| **Admin Dashboard** | **Mobile** | |
| ![](docs/screenshots/admin_dashboard.jpg) | <img src="docs/screenshots/mobile.jpg" width="200"> | |

## 🛠️ Tech Stack
| Layer | Technology |
|---|---|
| Frontend | HTML5, CSS3 (custom design system, Grid/Flexbox, media queries), JavaScript ES6 |
| Charts | Chart.js 4.4 (bundled locally) |
| Backend | PHP 8 with PDO, sessions, CSRF tokens |
| Database | MySQL / MariaDB — 14 InnoDB tables with foreign keys & transactions |
| Hosting | InfinityFree (Apache) |

## 📁 Folder Structure
```
smart_gym_fitness_system/
├── *.php                 # Member & public pages (frontend views + backend logic)
├── api.php               # JSON endpoint used by JavaScript (water tracker)
├── admin/                # Admin panel (backend management screens)
├── config/db.php         # PDO connection, reads .env
├── includes/             # Shared PHP: helpers, calculations, header/footer
├── assets/css, assets/js # Frontend: stylesheet, main.js, Chart.js
├── uploads/              # Protected upload folder
├── docs/screenshots/     # Images used in this README
├── database.sql          # Schema + sample data
├── .env.example          # Required environment variables (no real values)
├── .gitignore · .htaccess · LICENSE · README.txt
```

## 🚀 Installation
### Local (XAMPP)
1. Clone or download into `C:\xampp\htdocs\smart_gym_fitness_system`
   ```bash
   git clone https://github.com/moizsahi153-ship-it/smart-gym-fitness.git
   ```
2. Start **Apache** and **MySQL** in XAMPP.
3. Open `http://localhost/phpmyadmin`, create a database **smart_gym** and import `database.sql`.
4. Copy `.env.example` to `.env` (defaults already match XAMPP).
5. Visit `http://localhost/smart_gym_fitness_system/`.

### Online (InfinityFree or any PHP 8 + MySQL host)
1. Create a MySQL database in the control panel and import `database.sql` with phpMyAdmin.
2. Create `.env` with the host, username, password and database name.
3. Upload all project files into `htdocs`.

## ⚙️ Environment Variables
| Variable | Example | Description |
|---|---|---|
| `DB_HOST` | `localhost` | MySQL host |
| `DB_USER` | `root` | MySQL user |
| `DB_PASS` | *(empty)* | MySQL password |
| `DB_NAME` | `smart_gym` | Database name |
| `APP_TIMEZONE` | `Asia/Karachi` | Timezone for dates & streaks |

## 🔒 Security
bcrypt password hashing · PDO prepared statements · CSRF token on every form and AJAX call · output escaping · session regeneration on login · server-side + client-side validation · `.htaccess` protection for `config/`, `includes/` and `.env`.

## 🗺️ Roadmap
- [ ] Forgot-password email & Urdu language option
- [ ] Gemini-powered AI meal and workout suggestions
- [ ] QR-code attendance and trainer accounts
- [ ] Online fee payments and a mobile app (PWA)

## 📄 License
Released under the [MIT License](LICENSE).

---
Made with ❤️ for Web Technologies — BS Computer Science, The University of Faisalabad · Supervisor: Mr. Hassan Abbas
