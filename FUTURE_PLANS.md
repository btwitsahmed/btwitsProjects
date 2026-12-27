# Future plans

In the order I would do them. Sizes: S is an evening, M is a few evenings, L is a few weeks.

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

## 3. Sign in with Google, Facebook and LinkedIn (M for Google, S for each one after)

The buttons are on the page and do nothing yet. All three work the same way:

1. Register the site with the provider. You get a client id and a secret, which go in `config.local.php`.
2. The button sends the customer to the provider with a random `state` value kept in the session.
3. The provider sends them back with a code. Check `state`, then exchange the code for their id, name and email, server to server.
4. Add a table `social_login`: provider, the provider's user id, account. Look customers up by that id, never by name.
5. If the email already has an account, ask for that account's password once before linking the two. Otherwise someone could take over an account through an email they do not own.

Use a library, `league/oauth2-client`, instead of writing the exchange by hand. Start with Google: most people have it. Facebook can require a review of your app. LinkedIn is for work, so ask whether travellers need it at all.

These customers have no username, password, phone or address, so sign-up needs a short "complete your profile" step.

## 4. Payments, the next steps

The payment page works through Paymob. Still to do:

| What | Size |
| --- | --- |
| Open a Paymob account, fill in `config.local.php`, and pay with their test cards. This was only tested against a stand-in, never the real Paymob | S |
| Decide whether 200 EGP is once or monthly. Now it is once and Premium does not expire. Monthly needs an end date, reminders and probably Paymob's subscriptions | M |
| Email a receipt. Ask an accountant about invoices and tax | S |
| Ask Paymob about payments that stay "pending", in case one of its messages is lost | M |

## 5. Make it more useful

| What | Size |
| --- | --- |
| Thailand: run `python scraping/scrape.py thailand` from a home connection. The embassy refused the server used so far | S |
| Run the scraper weekly and get a message when a source fails | S |
| Show what changed since the last copy. This is the feature a visa site could be known for | M |
| Printable checklist per country, saved in the account | M |
| Arabic version. Most customers apply in Egypt | L |
| More countries, starting with those that publish a page for Egyptians | S each |

## 6. Upkeep

| What | Size |
| --- | --- |
| Put the header and footer in one file. They are copied into every page, so each change is made many times | S |
| Add automatic tests that run on every push, starting with login and payment | M |
| Look through `old/`, then delete it. Git keeps the history | S |
| Shrink `media/`. It holds about 150 MB, mostly video, which is slow on a phone | S |
| Host it. GitHub Pages cannot run PHP, so it needs a host with PHP 8.1 and MariaDB | M |
