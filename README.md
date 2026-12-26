# btwitsProjects

Safarny, a travel site in HTML, PHP and MySQL, made to run in XAMPP.

## Run it

Put this folder in XAMPP's `htdocs`, or run `php -S localhost:8000` here and open `http://localhost:8000/index.php`.
It needs PHP 8.1 or newer. The country pages work without a database. Sign-in and the admin pages need this once:

1. In phpMyAdmin, create the database `safarnydb`, then import `database/safarnydb.sql`.
2. Import `database/update.sql`. If you already have the database, export a backup and do only this step.
3. Create an admin: `php admin/create_admin.php`. With XAMPP on Windows: `C:\xampp\php\php.exe admin\create_admin.php`.

Then sign in at `admin/login.php`.

Before the site goes online, give the database its own user and password, put them in `config.local.php` (see `includes/db.php`), and use HTTPS. The `.htaccess` files that keep visitors out of `database/`, `includes/`, `scraping/` and `old/` only work in Apache, which XAMPP uses.

## Where things are

| Path | What it is |
| --- | --- |
| `index.php` | Home page. The country tiles come from `countries.json` |
| `country.php` | The page for every country, such as `country.php?name=canada` |
| `countries.json` | Each country's name, flag, photos and visa source |
| `visa_requirements.php` | Prints the saved requirements |
| `scraping/` | `sources.json` lists the official sites, `scrape.py` reads them, `data/` holds the results |
| `signin-up.php` | Sign-in and sign-up forms. `loginuser.php`, `insertuser1.php` and `logout.php` handle them |
| `includes/` | Database connection, sessions and form protection |
| `admin/` | Admin pages. `tables.php` lists what admins can edit, `manage.php` does the work |
| `css/`, `script/`, `media/`, `bootstrap/` | Styles, scripts, pictures |
| `database/` | The database dump |
| `old/` | Earlier versions and test pages. Nothing uses them |
| `dashboard/`, `xampp/`, `img/`, `applications.html`, `bitnami.css` | Come with XAMPP, not part of Safarny |

## Visa requirements

```
pip install -r scraping/requirements.txt
python scraping/scrape.py            # all sites
python scraping/scrape.py canada     # only one
```

- If a site is down or has changed its page, the last good copy stays and the reason is printed.
- Pages say when their copy was made, and warn when it is more than 30 days old. To refresh weekly on Windows, add the second command to Task Scheduler.
- Schengen countries share one source, `schengen`: the EU's list for people applying in Egypt.

To add a country, add it to `countries.json`. If it is a Schengen country, use `"source": "schengen"`. Otherwise add its official page to `scraping/sources.json` and run the script.
