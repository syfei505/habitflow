# ⚡ HabitFlow — Habit Tracker Web App

Dibuat oleh: **Kreatica** | Syafei Alhizarroh

## Tech Stack
- PHP Native
- MySQL Database
- Bootstrap 5 (via CDN)
- Chart.js (via CDN)
- Font Awesome 6 (via CDN)
- Poppins Font (Google Fonts)

## Cara Install

### 1. Requirements
- PHP >= 7.4
- MySQL >= 5.7
- Web server (Apache/Nginx) atau XAMPP/Laragon

### 2. Setup Database
```sql
-- Import file ini ke phpMyAdmin atau via terminal:
mysql -u root -p < database/habit_tracker.sql
```

### 3. Konfigurasi
Edit file `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // username MySQL kamu
define('DB_PASS', '');           // password MySQL kamu
define('DB_NAME', 'habit_tracker');
define('APP_URL',  'http://localhost/habit-tracker');
```

### 4. Jalankan
- Taruh folder `habit-tracker` di `htdocs` (XAMPP) atau `www` (Laragon)
- Buka browser: `http://localhost/habit-tracker`

## Demo Login
- **Email:** `fei@kreatica.id`
- **Password:** `password`

## Struktur Folder
```
habit-tracker/
├── api/
│   └── habit_action.php      ← AJAX complete/undo habit
├── assets/
│   ├── css/style.css          ← Main stylesheet (pastel theme)
│   ├── js/app.js              ← Main JavaScript
│   └── images/uploads/        ← Foto profil user
├── auth/
│   ├── login.php
│   ├── register.php
│   └── logout.php
├── config/
│   └── database.php           ← Konfigurasi DB + helper functions
├── dashboard/
│   ├── home.php               ← Dashboard utama
│   ├── habits.php             ← Kelola habit (CRUD)
│   ├── statistics.php         ← Statistik + Chart.js
│   ├── calendar.php           ← Kalender aktivitas
│   ├── mood.php               ← Mood tracker harian
│   ├── achievements.php       ← Badge & level system
│   ├── profile.php            ← Edit profil + password
│   ├── header.php             ← Shared navbar
│   └── footer.php             ← Shared footer
├── database/
│   └── habit_tracker.sql      ← Schema + data demo
└── index.php                  ← Entry point (redirect)
```

## Fitur
✅ Login & Register dengan session  
✅ Dashboard dengan stats real-time  
✅ Habit CRUD (Tambah, Edit, Hapus)  
✅ Complete habit via AJAX (tanpa reload)  
✅ Weekly view per habit  
✅ Statistik dengan Chart.js  
✅ Kalender aktivitas seperti GitHub Contribution  
✅ Mood Tracker harian  
✅ Achievement & Badge System  
✅ Level System (6 level)  
✅ Streak System otomatis  
✅ Dark Mode (cookie-based)  
✅ Upload foto profil  
✅ Responsive (mobile-friendly)  

---
Made with 💜 by Kreatica
