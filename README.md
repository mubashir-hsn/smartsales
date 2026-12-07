# SmartSales — Sales Analytics & Decision Support System (DSS)

SmartSales is a university semester project built with **Core PHP**, **MySQL (PDO)**, **Bootstrap 5**, **Chart.js**, and **Font Awesome**. It helps business managers analyze sales transactions, revenue, profit, products, customers, and regions, forecast future sales, and receive automated rule-based business recommendations.

---

## 1. Demo Login Credentials

| Role | Email | Password | Permissions |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin@smartsales.com` | `Admin@123` | Full access: manage users, products, categories, customers, regions, sales, analytics, forecasting, recommendations, and reports |
| **Manager** | `manager@smartsales.com` | `Manager@123` | View dashboard, sales analytics, regional analysis, forecasting, recommendations, and reports |

---

## 2. XAMPP Installation Instructions

1. **Install & Start XAMPP**: Open the XAMPP Control Panel and start **Apache** and **MySQL**.
2. **Copy Project Folder**: Place this project folder inside `C:\xampp\htdocs\smartsales\`.
3. **Import Database**:
   - Open `http://localhost/phpmyadmin` in your browser.
   - Click the **Import** tab.
   - Choose `database/smartsales.sql` and click **Go**.
   - This creates the `smartsales` database, 8 tables, and sample data (2 users, 6 categories, 30 products, 5 regions, 50 customers, and 240 sales transactions).
4. **Launch Application**:
   - Open `http://localhost/smartsales/` in your browser.
   - Sign in using the Demo Login Credentials above.

---

## 3. Core Business Formulas

All completed-sales analytics exclude `status = 'cancelled'` orders:

- **Revenue** = `Quantity × Selling Price`
- **Total Cost** = `Quantity × Cost Price`
- **Profit** = `Revenue − Total Cost`
- **Profit Margin (%)** = `(Profit / Revenue) × 100`
- **Simple Moving Average (SMA)** = `(Sum of last N months' revenue) / N` (where `N = 3, 4, or 6`)

---

## 4. Presentation Explanation (Easy English)

- **What is SmartSales?**
  SmartSales is a web-based **Sales Decision Support System (DSS)** built in Core PHP and MySQL. Instead of just storing sales receipts, it turns raw transactions into clear charts, forecasts, and business advice.
- **How does it keep profit accurate?**
  When a sale is saved, SmartSales copies the product's current `cost_price` and `selling_price` into `sale_items`. Even if a product's price changes next month, past profit calculations stay 100% accurate. Cancelled orders are excluded from all completed analytics.
- **How does Forecasting work?**
  It uses the **Simple Moving Average (SMA)** method—taking the average revenue of the last 3, 4, or 6 completed months to estimate next month's sales, while clearly noting that it is a statistical estimate.
- **How does the DSS Recommendation Engine work?**
  A rule-based PHP engine checks real database numbers:
  1. Products whose sales dropped by 25%+ get a promotion review alert.
  2. Products whose sales grew by 25%+ get a stock-up reminder.
  3. Products with a profit margin under 20% get a pricing/cost review alert.
  4. Regions earning under 70% of the regional average get a marketing recommendation.
  5. Three-month revenue streaks highlight either consistent growth or consecutive decline.
