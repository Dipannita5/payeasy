# PayEasy — Digital Mobile Banking (Educational Demo)

A full-stack demo of a mobile financial service built with **HTML, CSS, JavaScript, PHP, and MySQL**.

> ⚠️ **This is an educational project.** All money, balances, and transactions are
> simulated. It is **not** affiliated with, and does not represent, any real bank
> or mobile financial service. Do not connect it to a real payment gateway or
> present it as a real financial product.

---

## 1. Features

- User registration & login (PHP sessions, hashed passwords)
- Dashboard with balance + quick actions
- Send Money (atomic balance transfer between users)
- Cash Out (via simulated agents, with a service charge)
- Mobile Recharge (simulated, no real operator contacted)
- Transaction History (filter by type/date, pagination)
- Profile management (update info, change password)
- CSRF protection, prepared statements, server-side validation throughout

---

## 2. Requirements

- [XAMPP](https://www.apachefriends.org/) (or any Apache/Nginx + PHP 8.0+ + MySQL/MariaDB stack)
- PHP extensions: `pdo_mysql` (included by default in XAMPP)

---

## 3. Installation (XAMPP)

1. **Install XAMPP** and start the **Apache** and **MySQL** modules from the XAMPP Control Panel.

2. **Copy the project** into your XAMPP `htdocs` folder:
   - Windows: `C:\xampp\htdocs\payeasy`
   - macOS: `/Applications/XAMPP/htdocs/payeasy`
   - Linux: `/opt/lampp/htdocs/payeasy`

3. **Create the database:**
   - Open `http://localhost/phpmyadmin` in your browser.
   - Click **New** in the left sidebar, or just go to the **Import** tab.
   - Click **Import**, choose the file `database/schema.sql` from this project, and click **Go**.
   - This creates the `payeasy_db` database along with all tables and sample/test data.

4. **Configure the database connection** (only if your MySQL setup differs from defaults):
   - Open `config/database.php`.
   - Update `$DB_USER` and `$DB_PASS` if your MySQL root user has a password set.
     (XAMPP's default is user `root` with an **empty** password, which is already configured.)

5. **Run the project:**
   - Open your browser and visit: `http://localhost/payeasy/`

That's it — you should see the PayEasy home page.

---

## 4. Test Accounts

The schema includes two pre-created demo accounts (password for both: **`Test@1234`**):

| Mobile Number  | Password     | Role  | Starting Balance |
|----------------|--------------|-------|-------------------|
| `01711000001`  | `Test@1234`  | user  | ৳5,000.00         |
| `01711000000`  | `Test@1234`  | admin | ৳0.00             |

A demo **cash-out agent** is also seeded:

| Agent Number   | Name                     |
|----------------|--------------------------|
| `01911000001`  | City Super Shop Agent    |

New accounts you register yourself start with a simulated **৳500.00** demo balance.

---

## 5. Test Scenarios

1. **Registration**
   - Go to `register.php`, create a new account with a unique mobile number and email.
   - Try registering again with the same mobile number — you should see a duplicate-account error.
   - Try a weak/short password — you should see a validation error.

2. **Login**
   - Log in with `01711000001` / `Test@1234` — should land on the dashboard with ৳5,000.00 balance.
   - Try an incorrect password — should show "Invalid mobile number or password."
   - After 8 failed attempts, the form should temporarily lock login for ~5 minutes.

3. **Send Money**
   - From the `01711000001` account, send ৳200 to any other registered account's mobile number.
   - Confirm the sender's balance decreases by ৳200 and the recipient's increases by ৳200.
   - Try sending more money than your balance — should show an "insufficient balance" error.
   - Try sending to your own number — should be blocked.

4. **Cash Out**
   - Cash out ৳500 to agent `01911000001`.
   - Confirm the 1.85% service charge is calculated and deducted along with the amount.

5. **Mobile Recharge**
   - Recharge any operator/number with an amount between ৳10–৳1,000.
   - Confirm the balance is deducted and the transaction appears in history.

6. **Transaction History**
   - Visit `transactions.php`, filter by type (e.g. "Send Money") and by date.
   - Confirm pagination works if you generate more than 10 transactions.

7. **Profile**
   - Update your name/email on `profile.php`.
   - Change your password, then log out and log back in with the new password.

---

## 6. Project Structure

```
payeasy/
├── index.php              # Home page
├── register.php           # User registration
├── login.php              # User login
├── logout.php             # Session destroy
├── dashboard.php          # User dashboard
├── send_money.php         # Send money between users
├── cash_out.php           # Cash out via agent
├── mobile_recharge.php    # Simulated mobile recharge
├── transactions.php       # Transaction history (filter + pagination)
├── profile.php            # Profile & password management
├── config/
│   └── database.php       # PDO database connection
├── includes/
│   ├── functions.php      # Shared helpers (CSRF, auth guards, validation)
│   ├── header.php         # Shared page header/nav
│   └── footer.php         # Shared page footer
├── assets/
│   ├── css/style.css      # Theme (pink/white/dark), responsive layout
│   └── js/script.js       # Form validation, nav toggle, charge calculator
├── database/
│   └── schema.sql         # Full MySQL schema + sample data
└── README.md
```

---

## 7. Security Notes

- Passwords are hashed with `password_hash()` / verified with `password_verify()`.
- All database queries use PDO prepared statements (no raw string interpolation).
- CSRF tokens are required on every state-changing form.
- Money transfers use `FOR UPDATE` row locks inside DB transactions to prevent
  race conditions / double-spending, and re-check balances server-side —
  client-submitted amounts are never trusted for the actual deduction.
- All monetary values use `DECIMAL(14,2)` columns (not floats) to avoid rounding errors.

## 8. Troubleshooting

- **"Service temporarily unavailable" error:** MySQL isn't running, or the
  credentials in `config/database.php` don't match your MySQL setup.
- **Blank white page:** Enable PHP error display temporarily by adding
  `ini_set('display_errors', 1); error_reporting(E_ALL);` at the top of
  `config/database.php` while debugging (remove before any public deployment).
- **"Table doesn't exist" error:** Re-import `database/schema.sql` via phpMyAdmin.
