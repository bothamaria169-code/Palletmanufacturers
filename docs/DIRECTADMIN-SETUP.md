# Durban's Pallets on DirectAdmin — durbans-pallets.co.za

Upload one zip, import one SQL file and fill in four lines. About **25 minutes**.

You get these files from your developer. They are private and never go on GitHub:

| File | What it is |
|---|---|
| `durbans-pallets-site.zip` | The whole website, ready to extract into `public_html` |
| `durbans-pallets-database.sql` | All tables, the 37 products, categories, blog posts and the admin login |
| `Durbans-Pallets-Logins.pdf` | The admin password (keep it private) |

Where-badges: 🟧 **DIRECTADMIN** (hosting panel) · 🟩 **ADMIN** (the site's admin panel at `/admin`).

## Every value you'll type

| Where | Field | Value |
|---|---|---|
| `config/secrets.php` | `db_name` | the full database name, e.g. `yourusername_pallets` |
| `config/secrets.php` | `db_user` | the full database user, e.g. `yourusername_pallets` |
| `config/secrets.php` | `db_pass` | the database user's password |
| 🟩 Settings → Email | Sending mailbox | `sales@durbans-pallets.co.za` |
| 🟩 Settings → Email | Mail server | `mail.durbans-pallets.co.za` (port 465) |
| Admin login | Email | `admin@durbans-pallets.co.za` |

---

## 1. Database (5 min)

1. 🟧 DirectAdmin → **Account Manager** → **MySQL Management** → **Create new Database**.
2. Database name: `pallets`. Username: `pallets`. Press **Random** for the password and **copy it somewhere**. Then **Create**.
3. The next screen shows the **full** names, starting with your DirectAdmin username and `_`. Copy them.
4. Back on **MySQL Management**, click **phpMyAdmin** and sign in with that user and password.
5. In phpMyAdmin click the database name on the left → **Import** → **Choose File** → `durbans-pallets-database.sql` → **Import** (bottom of the page).

> The database must be **new and empty**. Don't import into a database that already has tables.

✅ **Test:** phpMyAdmin shows 19 tables on the left, and `products` has 37 rows.

## 2. Upload the website (5 min)

1. 🟧 DirectAdmin → **System Info & Files** → **File Manager** → `domains` → `durbans-pallets.co.za` → `public_html`.
2. Delete the placeholder files DirectAdmin put there (usually `index.html` and `logo.png`). Leave `cgi-bin` if it is there.
3. **Upload files** → `durbans-pallets-site.zip` → wait for 100%.
4. Tick the zip → **Extract** → keep the path `/domains/durbans-pallets.co.za/public_html` → **Extract**. Then delete the zip.

✅ **Test:** `public_html` now contains `index.php`, `admin`, `assets`, `config`, `vendor`, `uploads` and `.htaccess`. Turn on **Show hidden files** if `.htaccess` is missing from the list.

## 3. Connect the database (3 min)

1. File Manager → `public_html/config/secrets.php` → **Edit**.
2. Replace the three `CHANGE_ME_…` values with the database name, user and password from section 1. Keep the quotes, for example `'db_pass' => 'Xy7…',`.
3. **Save**.

✅ **Test:** open **https://durbans-pallets.co.za**. The home page shows the banner and the pallets. A "We'll be right back" page tells you exactly which value is wrong.

## 4. PHP version and SSL (3 min)

1. 🟧 DirectAdmin → **Extra Features** → **Select PHP version** (or **Domain Setup** → durbans-pallets.co.za → **PHP Version**) → **8.2** → **Save**.
2. 🟧 **Account Manager** → **SSL Certificates** → **Get automatic certificate from ACME Provider (Let's Encrypt)** → tick `durbans-pallets.co.za` and `www.durbans-pallets.co.za` → **Save**.

✅ **Test:** https://durbans-pallets.co.za shows a padlock.

## 5. Sign in to the admin panel (2 min)

1. https://durbans-pallets.co.za/admin → `admin@durbans-pallets.co.za` + the password from the login sheet → **Sign in**.
2. Bottom of the left menu → **My account** → **Password** → choose your own → **Change password**.

✅ **Test:** the Dashboard opens and **Products** lists 37 pallets.

## 6. Email — everything goes through sales@ (10 min)

1. 🟧 DirectAdmin → **E-Mail Manager** → **E-Mail Accounts** → **Create Account**:
   - `sales` (sends and receives all customer mail),
   - `info` (shown on the website),
   - `admin` (the admin login; password-reset links go here).
2. 🟩 Admin → **Settings → Email** → **Mailbox password** = the sales@ password → **Save**.
3. Type a Gmail address in **Send the test email to** → **Send test email**. Then press **Test inbox**.
4. 🟧 **E-Mail Manager** → **DKIM** (or **DNS Management**): make sure DKIM is **enabled**, and that the TXT record for `durbans-pallets.co.za` starts with `v=spf1` and includes the server's IP. DirectAdmin usually adds both by itself.
5. 🟩 Settings → **Invoices** → bank details → **Save**.

✅ **Test:** the Gmail test arrives. In Gmail, **⋮** → **Show original** shows **SPF: PASS** and **DKIM: PASS**. Admin → **Inbox** lists the sales@ emails.

## 7. Final checks (3 min)

- Place a quote in a private window: add a pallet → **My quote** → **Send quote request**. It shows in 🟩 **Quotes**, and sales@ gets an email.
- Open https://durbans-pallets.co.za/config/secrets.php. It must say **Forbidden**.
- Optional: 🟧 **Extra Features** → **Cronjobs** isn't needed. The site has no scheduled jobs.

## Later: turn on "always https"

Once the padlock works, edit `public_html/.htaccess` and remove the `#` in front of the four lines under *"Turn on once AutoSSL has issued the certificate"*. Visitors then always land on https.

## Updating the site later

There's no Git button on DirectAdmin. Your developer sends a new zip. Upload it to `public_html` → **Extract** → **Overwrite**. `config/secrets.php` and `uploads/` are kept: the zip's own `secrets.php` must be left out when updating. Ask for an "update zip".

## Troubleshooting

| You see | Fix |
|---|---|
| "We'll be right back" + a hint | Read the hint: wrong `db_name`, `db_user` or `db_pass`, or the user isn't linked to the database. |
| "Setting up the database failed" | The database wasn't empty. Make a new one, import the SQL again, update `secrets.php`. |
| 500 error on every page | PHP version is below 8.1 → section 4. |
| Plain list of files instead of the site | The zip was extracted into a sub-folder. `index.php` must sit directly in `public_html`. |
| Can't sign in as admin | In `secrets.php` set `'admin_reset_password' => 'NewPass123',` → load any page → sign in → set it back to `''`. |
| Emails go to spam / Gmail bounces | Section 6, step 4 (SPF + DKIM). |
