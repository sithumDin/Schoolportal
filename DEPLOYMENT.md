# Deployment — installing on the school server

Follow **Part A (Ubuntu, recommended)** *or* **Part B (Windows)**, then Parts C–G.
Replace `192.168.1.10` with your server's address and `marks.example.lk` with your domain.

> **Never run `php artisan db:seed` on the school server.** That loads the demo school
> with known passwords. `school:install` is the correct first step.

---

## A. Ubuntu Server 24.04 LTS + Nginx + PHP 8.3 + MySQL 8

### A1. Install the software

```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y nginx mysql-server git unzip curl composer \
  php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml php8.3-zip \
  php8.3-gd php8.3-curl php8.3-intl php8.3-bcmath
```

Node.js builds the screens. Ubuntu's own version is too old, so use NodeSource:

```bash
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash -
sudo apt install -y nodejs
```

### A2. Create the database

Choose a long password and keep it; you need it in step A4.

```bash
sudo mysql
```
```sql
CREATE DATABASE school CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'school'@'localhost' IDENTIFIED BY 'PUT-A-LONG-PASSWORD-HERE';
GRANT ALL PRIVILEGES ON school.* TO 'school'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### A3. Copy the application

From a Git repository (or copy the folder with a USB drive, without `vendor` and `node_modules`):

```bash
sudo mkdir -p /var/www/school
sudo chown $USER:www-data /var/www/school
git clone YOUR-REPOSITORY-ADDRESS /var/www/school
cd /var/www/school
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

### A4. Settings (`.env`)

```bash
cp .env.production.example .env
nano .env          # set APP_URL and DB_PASSWORD
php artisan key:generate
sudo chown $USER:www-data .env && chmod 640 .env
```

Important values: `APP_DEBUG=false`, `APP_ENV=production`, `APP_URL`.
Leave `SESSION_SECURE_COOKIE` unset (explained in the file).

### A5. Database tables and the first admin

```bash
php artisan migrate --force
php artisan school:install        # asks for school name and the admin's NIC, teacher number, password
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
sudo usermod -aG www-data $USER   # log out and in again afterwards
sudo -u www-data php artisan optimize
```

### A6. PHP limits (needed for Excel import)

```bash
printf 'upload_max_filesize=10M\npost_max_size=12M\nmemory_limit=256M\nmax_execution_time=300\nexpose_php=Off\n' \
  | sudo tee /etc/php/8.3/fpm/conf.d/99-school.ini
sudo systemctl restart php8.3-fpm
```

### A7. Web server

`sudo nano /etc/nginx/sites-available/school`

```nginx
server {
    listen 80 default_server;
    server_name _;
    root /var/www/school/public;
    index index.php;
    client_max_body_size 12m;
    server_tokens off;

    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "same-origin" always;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /index.php {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_read_timeout 300;
    }

    location ~ \.php$ { return 404; }
    location ~ /\.   { deny all; }
}
```

```bash
sudo ln -s /etc/nginx/sites-available/school /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl reload nginx
sudo ufw allow OpenSSH && sudo ufw allow 'Nginx HTTP' && sudo ufw enable
```

---

## B. Windows PC with Laragon (alternative)

1. Install **Laragon** (Full) with **PHP 8.3 or newer** and **MySQL 8**. Install **Node.js 22 LTS**.
2. Menu → PHP → Extensions: make sure `pdo_mysql, mbstring, zip, gd, intl, fileinfo, openssl, curl` are ticked.
   In `php.ini` set `upload_max_filesize=10M`, `post_max_size=12M`, `memory_limit=256M`, `max_execution_time=300`.
3. Put the application in `C:\laragon\www\school`.
4. Open Laragon's **Terminal**:
   ```bat
   cd C:\laragon\www\school
   mysql -u root -e "CREATE DATABASE school CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE USER 'school'@'localhost' IDENTIFIED BY 'PUT-A-LONG-PASSWORD-HERE'; GRANT ALL ON school.* TO 'school'@'localhost';"
   composer install --no-dev --optimize-autoloader
   npm ci
   npm run build
   copy .env.production.example .env
   notepad .env
   php artisan key:generate
   php artisan migrate --force
   php artisan school:install
   php artisan optimize
   ```
5. Make the web server use the **`public`** folder (never the project folder itself):
   Menu → Apache → `sites-enabled` → edit the default site so `DocumentRoot` and the `<Directory>` line are
   `C:/laragon/www/school/public`. Restart Laragon.
6. Windows Firewall: allow **Apache HTTP Server** on **Private** networks.
7. Set Laragon to start with Windows, and set the PC never to sleep.

**XAMPP** works the same way: copy to `C:\xampp\htdocs\school`, set `DocumentRoot` to its `public`
folder in `httpd.conf`, enable `mod_rewrite` and the PHP extensions above.

---

## C. Using it inside the school (LAN)

1. Give the server a **fixed address**. Easiest: in the Wi-Fi router, find "DHCP reservation" (or
   "address reservation") and reserve `192.168.1.10` for the server.
2. Teachers connect to the school Wi-Fi and open `http://192.168.1.10` in Chrome.
3. This works even when the internet is down.

**Good to know:** over plain `http://`, traffic on the school network is not encrypted. Use a
password-protected staff Wi-Fi that students cannot join. For encryption inside the school too, use
your domain on the LAN: add a router DNS entry pointing `marks.example.lk` to `192.168.1.10`, and
install a certificate with `certbot` using the DNS-01 method (`python3-certbot-dns-cloudflare`).
"Add to Home screen" as a full app needs an `https://` address.

---

## D. Using it from home (internet)

### D1. Cloudflare Tunnel (recommended: no static IP, no router changes, free HTTPS)

You need a domain added to a (free) Cloudflare account.

```bash
# Install cloudflared
sudo mkdir -p /usr/share/keyrings
curl -fsSL https://pkg.cloudflare.com/cloudflare-main.gpg | sudo tee /usr/share/keyrings/cloudflare-main.gpg >/dev/null
echo 'deb [signed-by=/usr/share/keyrings/cloudflare-main.gpg] https://pkg.cloudflare.com/cloudflared any main' \
  | sudo tee /etc/apt/sources.list.d/cloudflared.list
sudo apt update && sudo apt install -y cloudflared

cloudflared tunnel login                      # open the link it shows and choose your domain
cloudflared tunnel create school              # note the tunnel ID it prints
cloudflared tunnel route dns school marks.example.lk
sudo mkdir -p /etc/cloudflared
sudo cp ~/.cloudflared/TUNNEL-ID.json /etc/cloudflared/
sudo nano /etc/cloudflared/config.yml
```
```yaml
tunnel: TUNNEL-ID
credentials-file: /etc/cloudflared/TUNNEL-ID.json
ingress:
  - hostname: marks.example.lk
    service: http://localhost:80
  - service: http_status:404
```
```bash
sudo cloudflared service install
sudo systemctl enable --now cloudflared
```

In the Cloudflare dashboard turn on **Always Use HTTPS**. Do **not** add a "cache everything" rule.
On Windows, install `cloudflared.exe` and run `cloudflared service install` the same way.

The tunnel must connect to `localhost`, as above, so the app sees each teacher's real address
(used for login rate limiting).

### D2. Alternative: port forwarding + Let's Encrypt

Needs a public IP from the internet provider. Forward ports 80 and 443 on the router to the server,
point the domain at your public IP, set `server_name marks.example.lk;` in Nginx, then:

```bash
sudo apt install -y certbot python3-certbot-nginx
sudo ufw allow 'Nginx Full'
sudo certbot --nginx -d marks.example.lk
```

---

## E. Backups

A backup contains students' personal data. Keep the copies somewhere locked.

### Ubuntu (every day at 7 p.m.)

```bash
sudo mkdir -p /var/backups/school && sudo chmod 700 /var/backups/school
sudo /var/www/school/scripts/backup.sh          # test it now
sudo crontab -e
```
```
0 19 * * * BACKUP_COPY_DIR=/mnt/backup-disk /var/www/school/scripts/backup.sh >> /var/log/school-backup.log 2>&1
```
Remove `BACKUP_COPY_DIR=...` if there is no second disk, but **do** keep a copy somewhere else.

### Windows

Task Scheduler → Create Basic Task → Daily → *Start a program*:
`powershell`, arguments `-ExecutionPolicy Bypass -File C:\laragon\www\school\scripts\backup.ps1 -CopyDir E:\school-backups`
(add `-MysqlDump C:\laragon\bin\mysql\<version>\bin\mysqldump.exe` if mysqldump is not found).

Backups older than 30 days are deleted automatically.

### Restoring

```bash
cd /var/www/school
php artisan down
gunzip -c /var/backups/school/db_YYYY-MM-DD_HHMM.sql.gz | sudo mysql school
sudo tar -xzf /var/backups/school/files_YYYY-MM-DD_HHMM.tar.gz -C /var/www/school
sudo chown -R www-data:www-data storage
php artisan up
```
On Windows: unzip the backup, run `mysql -u root school < db_....sql`, and copy `.env` and the `app`
folder (into `storage\`) back.

**Try a restore once**, on a spare computer, before you need it.

---

## F. Updating the application

```bash
cd /var/www/school
sudo ./scripts/backup.sh
php artisan down
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
sudo -u www-data php artisan optimize
sudo systemctl reload php8.3-fpm
php artisan up
```

---

## G. First-run checklist (in the app, as admin)

1. **Academic years & terms** — create the year; check each term's dates.
2. **Subjects** — adjust the list to what your school teaches.
3. **Classes** — create each class.
4. **Excel import** — teachers first, then students, then class and subject teachers.
5. **Holidays** and **Settings** (logo, pass mark, report ranges).
6. Ask teachers to use **Set up account**; approve them under **Teachers**.
   Check the phone number before approving: colleagues may know each other's NIC and teacher number.

## Problems

| Problem | Check |
|---|---|
| Blank page or "500" | `storage/logs/`; folder permissions (step A5) |
| Screens have no styling | run `npm run build` |
| Changes to `.env` ignored | `php artisan optimize` again |
| Excel upload fails | PHP limits (A6) and `client_max_body_size` |
| Forgot the only admin's password | on the server, run `php artisan tinker`, then `App\Models\Teacher::where('teacher_no','T001')->first()->update(['password'=>'new-password-here','must_change_password'=>true]);` |
