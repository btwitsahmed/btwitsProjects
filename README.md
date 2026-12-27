# btwitsProjects

Safarny, a travel site in HTML, PHP and MySQL, made to run in XAMPP.

## Run it

Put this folder in XAMPP's `htdocs`, or run `php -S localhost:8000` here and open `http://localhost:8000/index.php`.
It needs PHP 8.1 or newer. The country pages work without a database. Sign-in and the admin pages need this once:

1. In phpMyAdmin, create the database `safarnydb`, then import `database/safarnydb.sql`.
2. Import `database/update.sql`. If you already have the database, export a backup and do only this step.
3. Create an admin: `php admin/create_admin.php`. With XAMPP on Windows: `C:\xampp\php\php.exe admin\create_admin.php`.

Then sign in at `admin/login.php`.

Before the site goes online, give the database its own user and password, put them in `config.local.php` (copy `config.example.php`), and use HTTPS. The `.htaccess` files that keep visitors out of `database/`, `includes/`, `scraping/` and `old/` only work in Apache, which XAMPP uses.

What comes next is in [FUTURE_PLANS.md](FUTURE_PLANS.md).

## Checklists

`checklists.json` holds the tick lists. They are written by hand, because official pages mix rules for everyone and even list documents that are not accepted.

- `from` quotes the official words behind an item. When those words disappear, the item says so.
- `if` shows an item only to the people it is for, and `only` explains when it is needed.
- When an official list changes, the scraper prints the difference and the checklist warns visitors. Correct the items, then copy the printed number into `reviewed`.

## Sign in with Google

Until this is set up, the Google button says that it is not open yet.

1. In the [Google Cloud console](https://console.cloud.google.com), make a project and fill in the consent screen. While it is in testing, add your own address as a test user.
2. Create an OAuth client of the type Web application. As redirect address, enter your `site_url` followed by `/google-callback.php`, for example `http://localhost/safarny/google-callback.php`. It has to match exactly.
3. Copy `config.example.php` to `config.local.php` and fill in `site_url` and the `google` part.
4. Open the site through the same address as `site_url`. With `127.0.0.1` instead of `localhost`, the sign-in is forgotten halfway.

Online, Google only accepts an `https://` address.

## Payments

Premium is paid through [Paymob](https://paymob.com). Customers type their card on Paymob's page, never on this site. Until it is set up, `payment.php` says that payments are not open yet.

1. Open a Paymob account and switch its dashboard to Test.
2. Copy `config.example.php` to `config.local.php` and fill in the Test keys, the HMAC secret and the integration ids.
3. Set `site_url` to an address that Paymob can reach. On your own computer, use ngrok.
4. Pay with one of [Paymob's test cards](https://developers.paymob.com/paymob-docs/developers/test-credentials). The account becomes Premium, and the payment shows up in the admin pages.
5. For real payments, replace all of these with the Live values.

Refund in Paymob's dashboard. Any refund, even a partial one, ends Premium here.

## Where things are

| Path | What it is |
| --- | --- |
| `index.php` | Home page. The country tiles come from `countries.json` |
| `country.php` | The page for every country, such as `country.php?name=canada` |
| `countries.json` | Each country's name, flag, photos and visa source |
| `visa_requirements.php` | Prints the saved requirements |
| `scraping/` | `sources.json` lists the official sites, `scrape.py` reads them, `data/` holds the results |
| `signin-up.php` | Sign-in and sign-up forms. `loginuser.php`, `insertuser1.php` and `logout.php` handle them |
| `google-login.php` | Starts a Google sign-in. Google returns to `google-callback.php`, and `google-finish.php` asks new customers for a username |
| `checklist.php` | The tick list for one country. The code is in `includes/checklists.php` |
| `payment.php` | Starts a payment. Paymob reports to `payment_callback.php`, and customers return to `payment_result.php` |
| `includes/` | Settings, database connection, sessions, form protection and payments |
| `admin/` | Admin pages. `tables.php` lists what admins can edit, `manage.php` does the work |
| `css/`, `script/`, `media/`, `bootstrap/` | Styles, scripts, pictures |
| `database/` | The database dump |
| `old/` | Earlier versions and test pages. Nothing uses them |
| `dashboard/`, `xampp/`, `img/`, `applications.html`, `bitnami.css` | Come with XAMPP, not part of Safarny |

## Visa requirements

```
pip install -r scraping/requirements.txt
python -m playwright install chromium   # once, a browser for the sites that need one
python scraping/scrape.py            # all sites
python scraping/scrape.py canada     # only one
```

- If a site is down or has changed its page, the last good copy stays and the reason is printed.
- Pages say when their copy was made, and warn when it is more than 30 days old. To refresh weekly on Windows, add the second command to Task Scheduler.
- Schengen countries share one source, `schengen`: the EU's list for people applying in Egypt.

GitHub runs it every Sunday (`.github/workflows/visa-requirements.yml`), saves the result in `main`, and opens an issue when a list changed or a site stopped working. Pull before you work, and upload `scraping/data/` to your web host, because a live site does not get the update by itself. In a public repository, GitHub stops the weekly run after 60 days without activity. Turn it on again in the Actions tab.

To add a country, add it to `countries.json`. If it is a Schengen country, use `"source": "schengen"`. Otherwise add its official page to `scraping/sources.json` and run the script. The top of `scrape.py` explains each setting: it can read normal pages, pages that need a browser, and PDFs behind a link. Then write its tick list in `checklists.json`.

If a site refuses automatic visits, the script says so and does not try to get around it.
