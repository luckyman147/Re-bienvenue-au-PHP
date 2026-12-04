# Deploy on AWS Lightsail — operations

This is the second part of the Lightsail deployment. Start with
[setup](deploy-lightsail.md), then use this guide for verification, backups,
updates and troubleshooting.

## Verify the deployment

```bash
# Show the response headers of a GET request (the router has no HEAD route).
curl -s -D - -o /dev/null https://partenaires.mon-lycee.fr/

curl -s -o /dev/null -w "%{http_code}\n" https://partenaires.mon-lycee.fr/login
curl -s -o /dev/null -w "%{http_code}\n" https://partenaires.mon-lycee.fr/offer
```

Expected: HTTP 200, `Strict-Transport-Security`, `X-Frame-Options: DENY` and
`Content-Security-Policy: default-src 'self'`.

Check the database:

```bash
docker compose -f docker-compose.prod.yml exec db \
  psql -U schuman_admin -d schuman -c "select count(*) from companies;"
```

Then test manually: log in as admin, open `/settings`, create a demo user, and
confirm the public offer form at `/offer`.

## Backups

The simplest backup is a Lightsail snapshot of the whole disk (code, `.env`,
database):

1. Lightsail console → instance → **Snapshots** → enable **Automatic
   snapshots** (daily).
2. Take a manual snapshot before every update.

Snapshots cost about $0.05/GB-month; a 40 GB disk is about $2/month.

Optional database-only dump, downloadable to your machine:

```bash
docker compose -f docker-compose.prod.yml exec -T db \
  pg_dump -U schuman_admin -d schuman -Fc > ~/schuman-$(date +%F).dump
```

Copy it off the server with `scp`. Restore only when needed:

```bash
docker compose -f docker-compose.prod.yml exec -T db \
  pg_restore -U schuman_admin -d schuman --clean --if-exists < backup.dump
```

## Updates

```bash
cd ~/schuman
git pull
docker compose -f docker-compose.prod.yml up -d --build
```

PHP code is baked into the image, so the rebuild is required. Static files
(`public/`) are mounted read-only into Caddy and update immediately.

Never run `docker compose -f docker-compose.prod.yml down -v` on the server:
the `-v` flag deletes the PostgreSQL volume and all school data. Use
`down` without `-v` if you need to stop the stack.

There is no migration runner. Apply a new SQL migration once, by hand:

```bash
docker compose -f docker-compose.prod.yml exec -T db \
  psql -U schuman_admin -d schuman -v ON_ERROR_STOP=1 \
  < database/migrations/00X-new-migration.sql
```

## Troubleshooting

**Caddy cannot obtain a certificate**
- DNS does not return the static IP yet. Check with `nslookup`.
- Ports 80/443 are closed in the Lightsail firewall.
- Cloudflare proxy is on. Set the record to DNS only.
- Look at `docker compose -f docker-compose.prod.yml logs web`. Repeated
  failures can hit Let's Encrypt rate limits; fix the cause before retrying.

**502 Bad Gateway**
- PHP-FPM is not running: `docker compose -f docker-compose.prod.yml ps`.
- Rebuild: `docker compose -f docker-compose.prod.yml up -d --build`.
- Check `docker compose -f docker-compose.prod.yml logs app`.

**Database connection error (French 500 page)**
- The server `.env` must have `DB_HOST=db` and `DB_PORT=5432`.
- Passwords must match: `DB_PASS` is used by the init script and by the app.
- If you changed `DB_PASS` after the first start, the role still has the old
  password. Run `docker compose -f docker-compose.prod.yml exec db psql -U schuman_admin -d schuman`,
  then `\password schuman_app`, and enter the value now in `.env`.
- Check `docker compose -f docker-compose.prod.yml logs app`; by design the
  app logs only the SQLSTATE code, never the host, user or password.

**Permission denied on `.env`**
- `sudo chown "$USER":33 .env && chmod 640 .env`
- Recreate the app container:
  `docker compose -f docker-compose.prod.yml up -d app`

**Changes to PHP are not visible**
- Rebuild the image; opcache timestamps are disabled in production.

**Out of memory during build**
- Add swap (setup step 5) or resize to the 2 GB plan.

## Cost and guardrails

| Item | Monthly |
|---|---|
| Lightsail 2 GB (recommended) | $12 |
| Snapshots (~60 GB) | ~$3 |
| Domain (already owned) | — |
| **Total** | **~$15** |

The 1 GB plan is about $9 with snapshots. Do not add a load balancer ($18),
managed database (from $15), NAT gateway or CloudFront for this app.

Set an **AWS Budgets** alert at $15–20. If the AWS account is new, remember
that the Free plan gives credits but closes the account after 6 months; upgrade
to a paid plan before using it for the school.

## Security checklist

- [ ] Static IP attached; only 80/443 public; SSH restricted.
- [ ] `.env` mode 640, group 33, never committed.
- [ ] Database port 5432 not published.
- [ ] HTTPS certificate issued by Caddy; HSTS enabled.
- [ ] `display_errors=Off` in `docker/php/production.ini`.
- [ ] First `admin` created; other accounts promoted deliberately.
- [ ] Demo seed removed for real school data.
- [ ] Automatic snapshots enabled and tested.
- [ ] `sudo apt-get update && sudo apt-get upgrade -y` run monthly.
