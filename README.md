# Kartony Wiśnik

A PrestaShop 9.2 shop with packaging, in Polish: a child theme of Hummingbird and its own modules. A portfolio piece by
[helban.dev](https://helban.dev). The company does not exist and nothing is ever sent.

Live: **https://wisnik.helban.dev**. The payment is a test one, any six digits work as the code. "Wejdź jako firma" on the
[company page](https://wisnik.helban.dev/konto-firmowe) lets you in as an approved business.

PageSpeed Insights, 27 December 2026, home page: 97/100/100/100 on a phone and 100 four times on a computer. The 3D scene
is loaded after the first move of a visitor, so it does not change the result: without it the phone scored 97 to 99.

## Modules

The modules need PHP 8.1 or newer. PrestaShop 8.2 runs on 7.2 to 8.1, so there it has to be 8.1. `bin/build-zips.sh` packs them for the panel.

## Run it

    npm ci
    docker run --rm -u "$(id -u):$(id -g)" -v "$PWD":/app composer:2 install --ignore-platform-req=php
    ./bin/install-local.sh      # about two minutes

The shop answers at http://localhost:8880, the panel at `/admin-dev` (admin@example.com, local-only-panel), mail at
http://localhost:8881. After an edit of `theme.yml`, a template or a translation run `./bin/refresh-local.sh`.

`content/seed.php` brings the shop back to what the files in `content` say, over whatever was changed in the panel. It also
removes what this shop does not use: modules other than its own and a short list of the core's, other languages and
currencies, pages and carriers. Do not run it on a shop that has something to lose.

    docker compose exec -u www-data shop php /repo/content/seed.php

## Map

| Path | What lives there |
|---|---|
| `modules/cartonfinder` | the finder with a 3D carton, sizes of a carton, the parcel locker it needs |
| `modules/businessaccounts` | company accounts: tax number, approval in the panel, net prices, orders from a list |
| `modules/lockerdelivery` | a carrier with a list of (made-up) parcel lockers |
| `modules/sandboxblik` | BLIK through a Stripe sandbox, refuses a live key |
| `modules/demoguard` | limits, clean-up after a day, notices, the ready company account |
| `modules/pricenotes` | price tiers in lists, the lowest price of the 30 days before a reduction |
| `themes/wisnik` | child theme of Hummingbird: colours, header, product page, missing Polish translations |
| `content` | products, categories, pages and photos with the script that loads them |
| `bin` | local installation and upkeep |
| `upgrade` | the same shop taken from 8.2.9 to 9.2.2: scripts, times and what went wrong |
| `tests/unit`, `tests/integration`, `tests/js`, `tests/browser` | PHPUnit, PHPUnit inside the shop, node:test, Playwright |

## Checks

    docker run --rm -u "$(id -u):$(id -g)" -v "$PWD":/app composer:2 test
    docker run --rm -u "$(id -u):$(id -g)" -v "$PWD":/app composer:2 vendor/bin/php-cs-fixer fix --dry-run --diff
    docker compose exec -e _PS_ROOT_DIR_=/var/www/html -w /repo shop vendor/bin/phpstan analyse --configuration=tests/phpstan/phpstan.neon
    docker compose exec -u www-data -w /repo shop vendor/bin/phpunit -c tests/integration/phpunit.xml
    npm run lint
    npm test
    npm run test:browser

BLIK shows up in the checkout once the panel (Modules, BLIK, Configure) has the secret key of a Stripe sandbox. The browser
tests of the checkout need it too.

## On a server

The local installer is for a local machine only: its password stands in this file. On a server install PrestaShop with a
password of its own and close the directory of the panel, for example with `Require all denied` in its `.htaccess`.

Call the round from cron every 15 minutes: it finishes payments of customers who closed the page and deletes customers,
orders, carts and messages older than a day.

    php modules/demoguard/bin/sweep.php

Mail is switched off with PrestaShop's own setting (Advanced Parameters, E-mail, "Never send emails").

## Scripts of the carton finder

The sources are in `modules/cartonfinder/assets/js`, the bundles in `views/js/dist` are made by `npm run build` and kept in
the repository, so that the module works straight from a ZIP. After a change of the scene run `node bin/make-poster.js`: it
takes the pictures shown before the 3D code arrives.

## Business rules and traps

- Every request that leaves a row in the database counts towards an hourly limit, whatever its method: PrestaShop takes most
  forms by GET too. The list is `modules/demoguard/src/Watchlist.php`, and a test checks that its controllers still exist.
- The payment checks the delivery and the parcel locker once more, because a request may reach it without the checkout.
- An order fills the shelves again at once: nothing is sent, so nothing may run out.
- The badge of a reduced product carries no amount. It would have to be counted from the lowest price of the last 30 days,
  not from the crossed-out one.
- three.js loads on the first sign of life (pointer, key, scroll). Until then, and without WebGL 2, a picture stands in.
- Tape and filling in the finder are never ticked for the customer.
- Companies have their own customer group with net prices. Approval adds a customer to it, refusal takes them out.
- The check digit of a tax number is verified, no office is asked about it.
- The size in the name of a carton is the size inside. A parcel locker is chosen by the size outside, which is a feature
  of its own; the module writes the locker next to it whenever the product is saved.
- Width, height and depth of a product are the parcel as it is sent, with cartons folded flat, from the shortest side to
  the longest. PrestaShop compares each with the same limit of a carrier and never turns the parcel, so the order matters.
  That is how a large carton stops offering a parcel locker.
- Locker sizes come from inpost.pl, read on 27 December 2026. XS is left out: only the InPost app offers it.
- A module named in `modules_to_hook` of `theme.yml` loses every other display hook when the theme is enabled. Name all of
  them there, `tests/integration/HooksTest.php` checks it.
- Install modules before enabling the theme: it places them in hooks and fails in the console when one is missing.
- The one-page checkout (0.6.7) shows no delivery and no payment to a guest until a required consent next to the e-mail
  is ticked, and waits for ever when there is none. `ps_dataprivacy` adds it, so that module has to stay.
- `{l}` in a front template prints the values of `sprintf` as they are. Text typed by a customer goes outside the wording or
  through `escape`.
- Texts saved in the panel lose `loading="lazy"`. The theme puts it back in the block of departments.
- A size in the name of a product is held together by no-break spaces. The search does not mind them, a plain comparison of
  strings does.
- PrestaShop reads `%count%` in a wording as a plural form and drops a word before a colon. Use another name.
- 112 of the 378 wordings of Hummingbird 2.1.3 had no Polish translation in the package for 9.2.2 on 27 December 2026.
  The ones this shop shows are in `themes/wisnik/translations`. So are the wordings of `ps_onepagecheckout`: its version
  0.6.7 ships a Polish file under another domain than its code asks for.

## Licence

AFL-3.0, see `LICENSE.md`. Work of others is listed in `THIRD-PARTY.md`.
