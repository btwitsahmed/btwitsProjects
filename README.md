# btwitsProjects

Safarny, a travel site in HTML, PHP and MySQL, made to run in XAMPP.

## Run it

Put this folder in XAMPP's `htdocs`, or run `php -S localhost:8000` here and open `http://localhost:8000/index.php`.
Sign-in and the admin pages also need MySQL with `database/safarnydb.sql` imported. The country pages do not.

## Where things are

| Path | What it is |
| --- | --- |
| `index.php` | Home page. The country tiles come from `countries.json` |
| `country.php` | The page for every country, such as `country.php?name=canada` |
| `countries.json` | Each country's name, flag, photos and visa source |
| `visa_requirements.php` | Prints the saved requirements |
| `scraping/` | `sources.json` lists the official sites, `scrape.py` reads them, `data/` holds the results |
| `admin/` | Admin pages and the PHP behind them |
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
