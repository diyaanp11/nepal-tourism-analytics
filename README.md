# 🇳🇵 Nepal Tourism Analytics & Destination Recommendation System

![PHP](https://img.shields.io/badge/PHP-8.3-777BB4?style=for-the-badge&logo=php)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql)
![JavaScript](https://img.shields.io/badge/JavaScript-Vanilla-F7DF1E?style=for-the-badge&logo=javascript)
![Custom CSS](https://img.shields.io/badge/CSS-Custom_No_Bootstrap-264de4?style=for-the-badge&logo=css3)

A full-stack decision-support system designed to analyze Nepal's tourism data and provide personalized destination recommendations. Built entirely from scratch using a custom PHP MVC architecture, without heavy frameworks or external CDNs.

## 📖 About the Project

Nepal's tourism data is publicly available but locked inside complex PDF reports and unformatted spreadsheets. This system solves two major problems:

1. **For Researchers:** Transforms raw government data into interactive dashboards, calculating national trends, destination market share, and national demand forecasts, alongside a macro-economic Business Intelligence table.
2. **For Tourists:** Uses a dynamic, **Entropy-Weighted Algorithm** to recommend the top 5 destinations based on their specific interests, budget, and travel month.

## ✨ Key Features (Role-Based)

### 👨‍💻 Admin

- **CSV Data Importer:** Upload real government data (National Monthly Arrivals, Arrivals by Nationality, Arrivals by Purpose, Annual Destination Demand, Foreign Exchange Earnings) with strict row-by-row validation and header verification.
- **Destination Management:** Auto-creates "Pending" destinations from CSV imports. Admin can upload photos, set NPR costs, assign regions, define Best Months, and activate destinations.
- **Import Management:** View any import's data, toggle imports active/inactive (destination demand is locked active for integrity), and delete duplicate log entries.
- **System Logs:** Tracks every import, activation, deletion, and user action for accountability.

### 📊 Researcher

- **Analytics Dashboard:** Interactive charts — Arrival Trend (line), Nationality Mix (donut), Purpose Mix (bar), Lifecycle Scatter Plot (BCG Matrix), National Demand Forecast (bar) — plus a **Business Intelligence table for Foreign Exchange Earnings** across fiscal years.
- **Auto-Generated Insights:** Plain-English descriptions generated dynamically under every chart so non-experts can understand the data.
- **Export Options:** Export filtered data to CSV, or use the custom print stylesheet to generate a clean PDF report (hides the sidebar, navbar, and buttons).

### 🏖️ Tourist

- **Netflix-Style Dashboard:** Horizontally scrolling rows of destination cards with visual star ratings and match percentages.
- **Personalized Recommendations:** The system dynamically calculates the weight of 5 factors (Interest, Season, Budget, Popularity, Rating) using Shannon Entropy.
- **Discovery:** Keyword search by destination name or type, plus type filters.
- **Interactions:** Save destinations to Favourites, write 1–5 star interactive reviews, view locations on Google Maps, and see newly-activated destinations appear live via AJAX polling.
- **Country-Aware Budget:** Budget is entered in NPR "from Kathmandu" (excludes international airfare); a country multiplier adjusts costs for SAARC nationals.

## 🧠 The Algorithms (Mathematical Core)

Five algorithms implemented from scratch and mathematically verified via CLI tests:

1. **Seasonal Index:** Calculates national peak, shoulder, and low seasons used internally by the forecast.
2. **Destination Lifecycle (BCG Matrix):** Classifies destinations into Star, Question Mark, Cash Cow, or Dog based on Year-over-Year growth and market share.
3. **Demand Forecast:** Uses Multiplicative Classical Decomposition (Trend × Season) with OLS linear regression to predict next month's **national** arrivals.
4. **Recommendation Score:** Uses **Shannon Entropy** to calculate criterion weights from data variance. No arbitrary hardcoded weights.
5. **YoY Growth:** Tracks year-over-year performance for national and destination-level data.

## 🛡️ Security & Architecture

- **Custom MVC:** No frameworks used. Clean separation of Controllers, Views, and Models.
- **Service-Repository Pattern:** Database queries are completely decoupled from the analytical math (Service Layer).
- **Security Best Practices:**
  - **SQL Injection:** Prevented via PDO Prepared Statements.
  - **XSS Protection:** Outputs escaped using `htmlspecialchars()` and `image_src()`.
  - **CSRF:** Tokens on every POST form.
  - **File Uploads:** Validated via `getimagesize()` (real MIME type) with randomized filenames.
  - **RBAC:** Strict Role-Based Access Control via `Auth::requireRole()`.

## 📂 Folder Structure

```text
nepal-tourism-analytics/
├── app/
│   ├── Controllers/    # Admin, Researcher, Tourist, and Auth controllers
│   ├── Core/           # Router, Database, Session, CSRF, Auth
│   ├── Models/         # Data models
│   ├── Services/       # Analytics & Recommendation Algorithms + Repositories
│   └── Views/          # UI Templates
├── assets/
│   ├── css/            # Custom stylesheet
│   ├── js/             # Vanilla JS (app.js, researcher.js)
│   ├── img/            # Placeholder + landing hero image
│   ├── uploads/        # Uploaded destination images
│   └── vendor/chartjs/ # Local Chart.js UMD build (offline)
├── config/             # Application configuration
├── database/           # schema.sql (22 tables, with seed rows) and seed_admin.php
├── storage/            # Logs and temporary CSV imports
├── tests/              # CLI Analytics Tests (87 assertions)
└── index.php           # Front Controller
```

## 🚀 Installation (XAMPP)

1. **Clone the repository** into your XAMPP `htdocs` folder:

   ```bash
   cd C:\xampp\htdocs
   git clone https://github.com/diyaanp11/nepal-tourism-analytics.git nepal-tourism
   ```

2. **Start Apache and MySQL** in the XAMPP Control Panel.

3. **Database Setup:** Create a database named `nepal_tourism` in phpMyAdmin and import `database/schema.sql`.  
   The schema includes seed rows for roles (`admin`, `researcher`, `tourist`) and interest types (`Trekking`, `Cultural`, `Wildlife`, `Adventure`, `Pilgrimage`), so you do not need to create these manually.

4. **Create the first admin user** via the CLI seeder:

   ```bash
   cd C:\xampp\htdocs\nepal-tourism
   php database/seed_admin.php admin@example.com ChangeMe123 "Site Admin"
   ```

   Expected output: `Admin created. id=1, email=admin@example.com`

5. **Configuration:** The default `config/config.php` uses `root` with no password (XAMPP default). If your setup differs, edit it directly, or create a `config/config.local.php` that returns an override array:

   ```php
   <?php
   return ['db' => ['user' => 'root', 'pass' => 'your_password']];
   ```

6. **Run:** Visit `http://localhost/nepal-tourism/` — you'll see the landing page with Sign Up and Log In buttons.

## 🧪 Testing

The mathematical logic is decoupled from the database to allow pure unit testing. To verify algorithmic accuracy, run:

```bash
cd C:\xampp\htdocs\nepal-tourism
php tests/analytics_test.php
```

**Expected output:**

```text
PASSED: 87
FAILED: 0
```

The 87 assertions cover Forecast (linear series, missing-month series), Best Months, Lifecycle Classification, Entropy Weights, YoY Growth, and Recommender Reasons and Scores.

---

*Developed as a final-semester project for the Bachelor in Computer Application (BCA) at Tribhuvan University.*
