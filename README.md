# 3D Periodic Table – People Data

Built for the Kasatria assignment. Instead of chemical elements, each tile shows a person from a Google Sheet.

**Live:** https://kasatria-assignment-516404.as.r.appspot.com (sign in with any Google account)

## What it does

- Sign in with Google, checked on the server with PHP
- Pulls the data live from a Google Sheet, so edits show up after a refresh
- Each tile shows country, age, photo, name and interest
- Tiles are coloured by net worth: red under $100K, orange $100K–$200K, green over $200K
- Four layouts: **Table** (20 × 10), **Sphere**, **Double Helix** and **Grid** (5 × 4 × 10)

## Built with

HTML, CSS, PHP and JavaScript (three.js), hosted on Google App Engine. The sheet is read through the Google Sheets API with a service account, so the sheet itself stays private.

## Files

- `index.php`: sign-in page
- `auth.php`: verifies the Google sign-in and starts the session
- `table.php` / `app.js`: the 3D table and layouts
- `data.php`: reads the sheet and returns JSON
- `logout.php`: ends the session
- `router.php`: only lets the pages above be opened
- `styles.css`: all the styling

`config.php` and the service account key aren't in the repo. See `config.example.php` for the setup.

