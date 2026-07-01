# 💰 Expense Tracker (PHP + MySQL)

A simple, working expense tracker with user registration/login, daily expense
logging, category filters, and invoice/receipt uploads (image or PDF).

## Features
- User registration & login (passwords hashed with `password_hash`)
- Add expenses with category, amount, date, description
- Upload an invoice/receipt per expense (JPG, PNG, or PDF, max 5MB)
- View, filter (by category/month), and delete expenses
- Dashboard summary: today's total, this month's total, all-time total
- SQL injection protection via prepared statements throughout

## File Structure
```
expense_tracker/
├── database.sql              ← Import this into MySQL first
├── index.php                  ← Redirects to login or dashboard
├── register.php
├── login.php
├── logout.php
├── dashboard.php              ← Main app page (add/view/delete expenses)
├── includes/
│   ├── db.php                 ← Database connection settings
│   ├── auth.php                ← Session/login helper functions
│   ├── navbar.php
│   └── upload_handler.php     ← Invoice upload validation/logic
├── assets/
│   └── css/style.css
└── uploads/                   ← Uploaded invoice files are saved here
```

## Setup Instructions (XAMPP + VS Code)

### 1. Install & Start XAMPP
- Download XAMPP from https://www.apachefriends.org if you don't have it.
- Open the **XAMPP Control Panel** and click **Start** next to both:
  - `Apache`
  - `MySQL`

### 2. Copy the project into htdocs
- Find your XAMPP install folder (Windows: `C:\xampp`, Mac: `/Applications/XAMPP`).
- Copy the entire `expense_tracker` folder into:
  - Windows: `C:\xampp\htdocs\expense_tracker`
  - Mac: `/Applications/XAMPP/htdocs/expense_tracker`
  - Linux: `/opt/lampp/htdocs/expense_tracker`

### 3. Create the database
1. Open your browser and go to: `http://localhost/phpmyadmin`
2. Click **Import** in the top menu.
3. Click **Choose File** and select `database.sql` from the project folder.
4. Click **Go** at the bottom. This creates the `expense_tracker` database
   with `users`, `categories`, and `expenses` tables (with sample categories).

   **Alternative (SQL tab):** Click the **SQL** tab in phpMyAdmin, paste the
   contents of `database.sql`, and click **Go**.

### 4. Check database config (only if needed)
Open `includes/db.php`. The defaults match a stock XAMPP install:
```php
$host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "expense_tracker";
```
If you've set a MySQL root password, update `$db_pass` accordingly.

### 5. Set folder permissions for uploads (Mac/Linux only)
Windows users can skip this. On Mac/Linux, run:
```bash
chmod 755 uploads
```

### 6. Open the project in VS Code (optional, for editing)
```bash
cd /path/to/htdocs/expense_tracker
code .
```
Install the **PHP Intelephense** extension in VS Code for better autocomplete
(optional, not required to run the app).

### 7. Run the app
Open your browser and visit:
```
http://localhost/expense_tracker/
```
You should land on the **Login** page. Click **Register** to create your
first account, then log in.

## Usage
1. **Register** a new account with name, email, and password.
2. **Login** with your credentials.
3. On the **Dashboard**:
   - Fill out the "Add New Expense" form (category, amount, date, optional
     description and invoice file) and click **Add Expense**.
   - View all your expenses in the table below, with summary totals at the top.
   - Use the filter bar to narrow expenses by category or month.
   - Click **View File** to open an uploaded invoice in a new tab.
   - Click **Delete** to remove an expense (and its invoice file).

## Troubleshooting

**"Connection failed: Access denied for user..."**
→ Your MySQL username/password in `includes/db.php` doesn't match your
  XAMPP MySQL setup. Default XAMPP has no password for `root`.

**Blank white page**
→ Turn on PHP error display temporarily by adding this to the top of
  `includes/db.php`:
  ```php
  error_reporting(E_ALL);
  ini_set('display_errors', 1);
  ```

**"The uploads directory is not writable" / file upload fails**
→ Make sure the `uploads/` folder exists inside `expense_tracker/` and has
  write permissions (`chmod 755 uploads` on Mac/Linux).

**Page not found at localhost/expense_tracker**
→ Double check the folder is directly inside `htdocs` and is named
  `expense_tracker` (or update the URL to match whatever folder name you used).

## Security Notes
- Passwords are hashed with PHP's `password_hash()` (bcrypt) — never stored
  in plain text.
- All database queries use prepared statements to prevent SQL injection.
- Uploaded files are validated by extension AND real MIME type, renamed to
  random names, and the `uploads/` folder blocks script execution via
  `.htaccess`.
- This is a learning/demo project. For production use, also add HTTPS,
  CSRF tokens, rate limiting on login, and stronger session security.
