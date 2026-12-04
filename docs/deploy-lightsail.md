# Deploy on AWS Lightsail — setup

Single-instance deployment: Caddy (HTTPS) + PHP 8.4-FPM + PostgreSQL 16, all
in Docker. Suitable for a school team of a few dozen users. Cost is about
$9–15/month, excluding the domain name.

```
Internet
  │  80/443
  ▼
Caddy ──FastCGI──► PHP 8.4-FPM ──► PostgreSQL 16
(HTTPS,             (app code)       (private Docker network,
 static files)                       no public port)
```

The application exposes several interfaces once deployed:

- `/` — the staff interface ("Aujourd'hui", companies, offers, tax).
- `/settings` — the administration dashboard (user list, role assignment,
  RBAC matrix). The user table is visible to `admin` only.
- `/offer` — the public company offer form, no account needed.
- `/login` and `/register` — staff login and self-registration.

The first administrator must be created from the command line. After that, the
administrator can promote users at `/settings`.

---

## 0. Before creating the server

1. Push the deployment files to your GitHub repository from your Windows
   machine:

   ```bash
   git add Dockerfile docker-compose.prod.yml .dockerignore .env.example \
     .gitattributes docker/ README.md docs/deploy-lightsail*.md
   git commit -m "Add production deployment for Lightsail"
   git push
   ```

2. Have a domain or subdomain ready, for example
   `partenaires.mon-lycee.fr`. Caddy needs a real DNS name to obtain a
   Let's Encrypt certificate.
3. Choose the Paris region (`eu-west-3`): low latency and EU data residency.

## 1. Create the Lightsail instance

1. Open the AWS Console → **Lightsail** → **Instances** → **Create instance**.
2. Region: **Paris (eu-west-3)**.
3. Platform: **Linux/Unix**. Blueprint: **OS Only → Ubuntu 24.04 LTS**.
4. Plan:
   - **$7/month, 1 GB RAM** works with a swap file.
   - **$12/month, 2 GB RAM** is more comfortable for Docker builds. Recommended.
5. Name: `schuman-app`. Create the instance.

## 2. Static IP and firewall

1. Open the instance → **Networking** → **Static IP** → attach a new static IP.
   Without it, the public IP can change after a stop/start.
2. Still under **Networking → IPv4 Firewall**, add:

   | Application | Protocol | Port | Restricted to |
   |---|---|---|---|
   | SSH | TCP | 22 | your own IP (or remove if you only use browser SSH) |
   | HTTP | TCP | 80 | Anywhere |
   | HTTPS | TCP | 443 | Anywhere |

   Do not open port 5432 (PostgreSQL). The production compose file does not
   publish it.

## 3. DNS

At your registrar (OVH, Cloudflare, Namecheap, Route 53…), create an **A**
record:

```
partenaires.mon-lycee.fr  →  <static IP from step 2>
```

If the domain is on Cloudflare, set the record to **DNS only** (grey cloud) for
the first deployment. Caddy must be able to answer the ACME challenge directly.

Check from your machine:

```bash
nslookup partenaires.mon-lycee.fr
```

Wait until it returns the static IP before starting the app.

## 4. Connect to the server

Easiest: Lightsail console → your instance → **Connect** → browser SSH
terminal. No key setup needed.

Or from Windows PowerShell with the Lightsail key:

```powershell
ssh -i C:\path\to\LightsailDefaultKey-eu-west-3.pem ubuntu@<static-ip>
```

## 5. Install Docker and swap

```bash
sudo apt-get update && sudo apt-get upgrade -y
curl -fsSL https://get.docker.com | sudo sh
sudo usermod -aG docker "$USER"
```

Log out and reconnect (or run `newgrp docker`), then check:

```bash
docker --version
docker compose version
```

On a 1 GB instance, add 2 GB of swap before building:

```bash
sudo fallocate -l 2G /swapfile
sudo chmod 600 /swapfile
sudo mkswap /swapfile
sudo swapon /swapfile
echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab
free -h
```

## 6. Get the code

Public repository:

```bash
cd ~
git clone https://github.com/<your-account>/<your-repo>.git schuman
cd schuman
```

Private repository: create a key with
`ssh-keygen -t ed25519 -C "lightsail" -f ~/.ssh/github_deploy`, add the
`.pub` content as a read-only deploy key in GitHub → repository →
**Settings → Deploy keys**, then clone with
`GIT_SSH_COMMAND='ssh -i ~/.ssh/github_deploy' git clone git@github.com:<account>/<repo>.git schuman`.

Normalize the database init script; a Windows checkout may have CRLF endings
and the PostgreSQL container will refuse to run it:

```bash
cd ~/schuman
sed -i 's/\r$//' docker/initdb/03-app-password.sh
```

## 7. Create the production `.env`

The app container reads `/var/www/html/.env`, so the file must use the Docker
service name `db`, not `127.0.0.1`. Generate both database passwords directly
into the file (they are not printed):

```bash
cd ~/schuman

cat > .env <<EOF
DB_HOST=db
DB_PORT=5432
DB_NAME=schuman
DB_TEST_NAME=schuman_test
DB_USER=schuman_app
DB_PASS=$(openssl rand -hex 32)
DB_ADMIN_USER=schuman_admin
DB_ADMIN_PASS=$(openssl rand -hex 32)
DB_SSLMODE=disable
APP_ENV=production
APP_DEBUG=0
APP_DOMAIN=partenaires.mon-lycee.fr
ACME_EMAIL=admin@mon-lycee.fr
EOF

sudo chown "$USER":33 .env
chmod 640 .env
```

`GID 33` is `www-data` inside the PHP image. Mode `640` lets the container read
the file without making it world-readable. Never commit this file.

## 8. Start the stack

Make sure DNS already points to the static IP, then:

```bash
docker compose -f docker-compose.prod.yml up -d --build
```

The first build takes a few minutes. Check:

```bash
docker compose -f docker-compose.prod.yml ps
docker compose -f docker-compose.prod.yml logs --tail=100 web
docker compose -f docker-compose.prod.yml logs --tail=100 app
```

In the `web` logs, wait for `certificate obtained successfully`. Then open:

```
https://partenaires.mon-lycee.fr
```

If the certificate fails, see
[operations: troubleshooting](deploy-lightsail-operations.md#troubleshooting).

The compose file includes `database/seed.sql` with fictional demo data, useful
for a challenge demo. For a real deployment, comment out the `05-seed.sql`
mount line **before** the first start so the database starts empty.

## 9. Create the administrator and users

Create the first account:

```bash
docker compose -f docker-compose.prod.yml exec app \
  php bin/create-user.php \
  --email=admin@mon-lycee.fr \
  --name="Admin Schuman" \
  --role=admin
```

It prompts for a password (at least 8 characters). Then:

1. Open `https://partenaires.mon-lycee.fr/login` and sign in.
2. `/` shows the staff interface.
3. `/settings` shows the admin dashboard: all users, role assignment and the
   permission matrix.

How the other accounts work:

- A user can self-register at `/register`. The account gets the `pending` role:
  it can sign in but sees no school data, only the waiting page.
- An `admin` promotes the account at `/settings` to `pending`, `teacher`,
  `relations`, `direction` or `admin`.
- You can also create users directly:

  ```bash
  docker compose -f docker-compose.prod.yml exec app \
    php bin/create-user.php \
    --email=relations@mon-lycee.fr \
    --name="Responsable relations" \
    --role=relations
  ```

Never create a second `admin` without a reason; `relations` covers the daily
work and `direction` can approve tax campaigns.

Continue with verification, backups, updates and troubleshooting:

**→ [Operations guide](deploy-lightsail-operations.md)**
