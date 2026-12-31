<div align="center">

<img src="public/img/logo-mudik.png" alt="MudikPJT2027 logo" width="180">

# 🚌 MudikPJT2027

**Registration app for free homecoming and return trips, Greater Bandung ➜ Central Java**

![PHP](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)
![CSS](https://img.shields.io/badge/CSS-663399?style=for-the-badge&logo=css&logoColor=white)

[✨ Features](#-features) • [🔒 Security](#-security) • [📁 Structure](#-structure) • [⚙️ Installation](#%EF%B8%8F-local-installation-xampp)

</div>

---

## ✨ Features

### 🧳 Travelers
- 📝 Step-by-step registration form, up to 5 people per group
- 🔍 Form filling assisted by ID card (KTP) and bank book photos (OCR with Tesseract.js)
- 📤 Upload of ID card, Bank BJB savings book, and SKTM (certificate of financial hardship)
- 💺 Choice of bus route, meeting point, and seat numbers
- 🔎 Ticket status check using the ticket code and phone number
- 🎫 Digital QR ticket after approval, printable or shareable on WhatsApp

### 🛠️ Committee
- ✅ Review applicants (approve or reject) and view their documents
- 🚌 Manage buses, sponsors, and admin accounts
- 📢 Departure attendance and announcements
- 📊 Reports by bus, cancellations, and passengers by seat (print or CSV export)

## 🔒 Security
- 🔑 Admin passwords are stored as hashes
- 🛡️ CSRF tokens on forms
- ⏱️ Rate limiting on registration, ticket check, and login
- 🗂️ Uploaded documents are stored outside the public folder and only admins can open them

## 📁 Structure

```
├── public/          Web pages, CSS, JavaScript, and images
├── database.sql     Database schema
├── upgrade.sql      Update for older database versions
├── upgrade2.sql     Further updates
└── .htaccess        Routes requests to the public folder
```

## ⚙️ Local installation (XAMPP)

> **Note:** `config.php` is not included because it holds secrets, so the app cannot run from this repository alone. The `sponsor` table and the `kab_tujuan` column are also missing from the SQL files.

1. Copy the project into the `htdocs` folder.
2. Start Apache and MySQL.
3. Import `database.sql`, then `upgrade2.sql` using phpMyAdmin.
4. Add your own `config.php` to the project root.
5. Create an `uploads/` folder in the project root.
6. Open `admin.php` through `localhost` to create the first admin.

## 👨‍💻 Author

**Karen Agus Welas** · [GitHub](https://github.com/karenarchives) · [Portfolio](https://karen-portofolio.vercel.app)
