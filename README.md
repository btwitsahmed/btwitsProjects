# btwitsProjects

Safarny, a travel site in HTML, PHP and MySQL, made to run in XAMPP.

## Visa requirements

The four country pages show tourist visa requirements copied from official sites.

```
pip install -r Scraping/requirements.txt
python Scraping/scrape.py
```

- The results are saved in `Scraping/data/`, one file per country. The PHP pages read those files, so they need no database.
- If a site is down or has changed its page, the last good copy stays and the reason is printed.
- Pages say when their copy was made, and warn when it is more than 30 days old. To refresh weekly on Windows, add the second command to Task Scheduler.
- To try the pages without XAMPP: `php -S localhost:8000`, then open `http://localhost:8000/index.html`.
