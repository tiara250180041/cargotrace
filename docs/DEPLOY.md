# Deployment guide (Railway + MySQL, ~10 minutes)

The project ships with a `Dockerfile` whose entrypoint (`docker/entrypoint.sh`) generates the app key if missing, waits for
the database, runs migrations, seeds demo data **only when the database is empty**, and serves on `$PORT`.

1. Push the repository to GitHub (public).
2. Create an account at https://railway.app → **New Project → Deploy from GitHub repo** → pick the repository.
3. In the same project click **+ New → Database → Add MySQL**.
4. Open the app service → **Variables** and add:

   | Variable | Value |
   |---|---|
   | `APP_ENV` | `production` |
   | `APP_DEBUG` | `false` |
   | `APP_KEY` | output of `php artisan key:generate --show` on your computer (starts with `base64:`) |
   | `APP_URL` | your public URL, e.g. `https://cargotrace-production.up.railway.app` (must be `https://`) |
   | `DB_URL` | `${{MySQL.MYSQL_URL}}` (reference to the MySQL service) |
   | `DEMO_SEED` | `true` |
   | `CARGOTRACE_GROUP`, `DELAY_THRESHOLD_HOURS`, … | your group scenario values |

5. Service → **Settings → Networking → Generate Domain**. Put that URL into `APP_URL`, then redeploy.
6. Open the URL and sign in with the demo accounts (password `password`). Put the URL in `README.md` ("Live demo").
7. Optional: set `DEMO_SEED=false` after the first start, and change the demo passwords if the site stays public.

Hourly delay refresh (`shipments:refresh-delays`) needs the scheduler; on Railway add a second service/cron running
`php artisan schedule:work`, or simply run `php artisan shipments:refresh-delays` before a demo. Delay is also recalculated
whenever a shipment or tracking event changes.

Other hosts: any PHP 8.2+/MySQL VPS works (see README → Deployment). Free Docker hosts that only offer PostgreSQL are not
supported out of the box (only MySQL/SQLite connections are configured).
