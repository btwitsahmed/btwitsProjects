# Future plans

Sizes: S is an evening, M is a few evenings, L is a few weeks.

## 0. Where Safarny can win

The closest competitor is [Veeza AI](https://www.veeza.ai/en), an Egyptian startup. This is what its own site and [an interview with its founder](https://enterpriseam.com/egypt/2026/08/10/one-egyptian-founder-and-ai-enthusiast-is-out-to-fix-the-broken-visa-process-plaguing-residents-of-the-global-south/) said in December 2026. Check again before relying on it.

| | Veeza | Safarny today |
| --- | --- | --- |
| Does | Fills in the forms, checks documents, books the appointment | Shows official requirements for 20 countries |
| People | An expert reviews each file | None |
| Price | About EGP 1,500 to 4,000 a person, plus visa centre and embassy fees | Free. Premium is EGP 200 and has nothing in it yet |
| Backing | Y Combinator, Fall 2026 | None |
| Languages | English and Arabic | English |
| Contact | WhatsApp and voice | A form that does not send |

**Do not copy it.** Booking and expert review need staff, money and responsibility for other people's passports. Safarny would be a worse Veeza.

**Serve the people who apply by themselves.** Veeza's own Sweden page says that anyone can apply for free, "and plenty of people do", and that the hard parts are the exact format of each document and finding an appointment. The first one is a problem Safarny can solve, for free or for EGP 200, without holding a single passport.

Its founder also complains about checklists that change without notice. Safarny already copies the official lists with their date, so it can notice when they change. I did not find a page on Veeza's site that offers this, but I did not see all of it.

### What to build, in this order

| | What | Why | Size |
| --- | --- | --- | --- |
| 1 | Ask 10 people who applied from Egypt what went wrong and what they paid for | Everything below is a guess until then | S |
| 2 | Done: a checklist you can tick, that remembers where you were | See `checklist.php` | |
| 3 | Done: questions that hide what does not apply | Part of the checklist | |
| 4 | "This list changed on 3 March: bank statement now 6 months" and an email about it | Nobody has to trust us, the official source is linked. The scraper already prints what changed, and the checklist warns. Still needed: the weekly scrape, a page with the changes, and an email service | M |
| 5 | Arabic, written by a person, starting with the checklists | Veeza has it. Without it we lose most of Egypt | L |
| 6 | For each document: what it is, where in Egypt to get it, how long it takes, what it costs, a sample | The "exact format" problem. Has to be researched by hand, which is why it is hard to copy | L |
| 7 | Timeline: enter the travel date, get the dates to start each document and book | Simple dates, very useful | S |

**What Premium could be:** 2, 4 and 7 for one trip, with a printable file and reminders. Keep the official requirements free, because they bring the visitors.

**Where AI helps:** explaining a requirement in plain Egyptian Arabic, always next to the official text. **Where it does not, yet:** checking uploaded passports and bank statements. A wrong "looks fine" can cost someone their trip, and holding those files is a big responsibility.

**Leave appointments alone.** Watching the booking sites automatically can break their rules and get customers blocked. Link to the official booking page.

**Never promise a visa.** Around 54,000 applications by Egyptians did not end in a visa in 2025, according to [Les Afriques](https://lesafriques.com/en/2026/11/schengen-visa-rejection-rates-for-african-countries-2025-rankings/), which used the European Commission's numbers.

**Know if it works:** count how many people open a checklist, tick at least five items, and come back within a week. Visitors alone say little.

## 1. Before the site goes online

| What | Why | Size |
| --- | --- | --- |
| Give Premium something real | Subscriptions promises bundles, appointment reservation and an escort. None of them exist, so nobody should be charged yet | L |
| Remove the invented appointment times | Canada and China show fixed slots, one until 2 am. People could plan around them. They are in `countries.json` | S |
| Own database user with a password, and HTTPS | XAMPP's default is `root` without a password. See `config.example.php` | S |
| Terms, privacy policy, refund policy, contact details | The footer links go nowhere, and a payment provider will probably ask for these pages | M |
| Make the contact form send | It has no code behind it, so messages are lost. Save them in the database first, email later | S |
| Decide about the passport number | See below | S to M |

### Passport number

Sign-up asks for it and stores a one-way hash. That protects it, but nobody can ever read it back, so it has no use today. Two ways forward:

1. **Ask later (better).** Take it out of sign-up. Ask only when someone books an appointment that needs it, and delete it afterwards. Data you do not hold cannot leak.
2. **Keep it readable.** Encrypt it with `sodium_crypto_secretbox`, keep the key in `config.local.php`, show it only to admins who need it, and log each time it is opened. Existing hashes cannot be converted: those customers have to type it again.

Egypt's personal data law (151 of 2020) covers this kind of data. Check what it asks of you first.

## 2. Forgot your password (M)

The link is on the sign-in page and does nothing yet.

1. Choose an email service, and send with PHPMailer. PHP's own `mail()` usually ends up in spam, and XAMPP does not send at all.
2. Add a table `password_reset`: account, hash of the token, expiry, used or not.
3. The customer types their email. Always answer "If we know this address, we sent a link", or the form reveals who has an account.
4. Make the token with `random_bytes(32)`. Email the token, store only its hash. It works once, for 30 minutes.
5. The link opens a page for a new password. Afterwards, end that customer's other sessions.
6. Limit the requests per address, as `check_login()` does for passwords.

Emails are not unique today: two accounts can share one. Fix that first, and confirm addresses at sign-up with the same kind of link.

## 3. Sign in with Facebook and LinkedIn (S each)

Google is built (`includes/google.php`), but was only tested against a stand-in. Try it with real keys first. The other two buttons are on the page and do nothing yet. They follow the same steps, and the table `social_login` already has a column for the provider:

1. Register the site with the provider and put the id and secret in `config.local.php`.
2. Copy the Google files and change the addresses. Read each provider's current documentation first: Facebook does not work exactly like Google.
3. Move the parts they share into one file, instead of having three copies.

Facebook can require a review of your app. LinkedIn is for work, so ask whether travellers need it at all.

## 4. Payments, the next steps

The payment page works through Paymob. Still to do:

| What | Size |
| --- | --- |
| Open a Paymob account, fill in `config.local.php`, and pay with their test cards. This was only tested against a stand-in, never the real Paymob | S |
| Decide whether 200 EGP is once or monthly. Now it is once and Premium does not expire. Monthly needs an end date, reminders and probably Paymob's subscriptions | M |
| Email a receipt. Ask an accountant about invoices and tax | S |
| Ask Paymob about payments that stay "pending", in case one of its messages is lost | M |

## 5. The visa data

| What | Size |
| --- | --- |
| Thailand: run `python scraping/scrape.py thailand` from a home connection. The embassy refused the server used so far | S |
| Run the scraper weekly and get a message when a source fails | S |
| More Schengen countries. Look for the embassy's own leaflet for Egypt first, as Switzerland and Portugal have. Otherwise the EU list should apply, after checking where people in Egypt apply | S each |
| Countries whose sites refuse the scraper (in December 2026: USA, Japan, Turkey, South Korea, Ireland, Morocco): let someone read the page and enter the list by hand, with the date, and warn when it is over 60 days old | M |

## 6. Upkeep

| What | Size |
| --- | --- |
| Use `includes/header.php` and `includes/footer.php` on every page. Only the country pages and checklists do so far. The rest have their own copy, so each change is made many times | S |
| Add automatic tests that run on every push, starting with login and payment | M |
| Look through `old/`, then delete it. Git keeps the history | S |
| Shrink `media/`. It holds about 150 MB, mostly video, which is slow on a phone | S |
| Host it. GitHub Pages cannot run PHP, so it needs a host with PHP 8.1 and MariaDB | M |
