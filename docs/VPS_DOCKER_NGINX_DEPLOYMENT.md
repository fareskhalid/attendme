# VPS Deployment with Docker and Nginx Reverse Proxy

This guide assumes:

- You deploy multiple apps on one VPS.
- Host-level Nginx is the reverse proxy.
- AttendMe runs in Docker Compose.
- You want clean host/path routing and TLS termination at Nginx.

## 1) Recommended production topology

- **Host Nginx**: handles HTTPS, domains, reverse proxy rules
- **AttendMe frontend container**: serves React build (Nginx in container)
- **AttendMe backend container**: PHP/Apache API
- **MySQL container**: internal DB only

For production, avoid exposing DB to public interfaces.

## 2) Production compose strategy

You currently use a dev-friendly Compose with bind mounts and Vite (excellent for rapid changes).  
For VPS production, use a separate file, e.g. `docker-compose.prod.yml`, with:

- frontend built from `frontend/Dockerfile`
- backend built from `backend/Dockerfile`
- no source bind mounts
- internal network only for API/DB
- optional localhost-only port mapping for reverse proxy

Example:

```yaml
services:
  mysql:
    image: mysql:8.4
    restart: unless-stopped
    environment:
      MYSQL_ROOT_PASSWORD: ${MYSQL_ROOT_PASSWORD}
      MYSQL_DATABASE: attendance_db
      MYSQL_USER: attendance_user
      MYSQL_PASSWORD: ${MYSQL_PASSWORD}
    volumes:
      - mysql_data:/var/lib/mysql
      - ./database/init.sql:/docker-entrypoint-initdb.d/init.sql:ro
    networks: [attendme]

  backend:
    build: ./backend
    restart: unless-stopped
    environment:
      APP_TIMEZONE: Africa/Cairo
      CORS_ORIGIN: https://attendme.example.com
      DB_HOST: mysql
      DB_PORT: 3306
      DB_NAME: attendance_db
      DB_USER: attendance_user
      DB_PASSWORD: ${MYSQL_PASSWORD}
    depends_on:
      mysql:
        condition: service_healthy
    networks: [attendme]
    ports:
      - "127.0.0.1:18080:80"

  frontend:
    build: ./frontend
    restart: unless-stopped
    depends_on: [backend]
    networks: [attendme]
    ports:
      - "127.0.0.1:13000:80"

volumes:
  mysql_data:

networks:
  attendme:
```

## 3) Host Nginx reverse proxy config

### Option A: Separate subdomains (recommended)

- Frontend: `attendme.example.com`
- API: `api-attendme.example.com`

```nginx
server {
    listen 80;
    server_name attendme.example.com;
    return 301 https://$host$request_uri;
}

server {
    listen 80;
    server_name api-attendme.example.com;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    server_name attendme.example.com;

    ssl_certificate /etc/letsencrypt/live/attendme.example.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/attendme.example.com/privkey.pem;

    location / {
        proxy_pass http://127.0.0.1:13000;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }
}

server {
    listen 443 ssl http2;
    server_name api-attendme.example.com;

    ssl_certificate /etc/letsencrypt/live/api-attendme.example.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/api-attendme.example.com/privkey.pem;

    client_max_body_size 20m;

    location / {
        proxy_pass http://127.0.0.1:18080;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_http_version 1.1;
    }
}
```

### Option B: Single domain + path routing

- Frontend: `example.com`
- API: `example.com/attendme-api/*`

You can also proxy API as `/api/` if your routes are already prefixed by `/api`.

## 4) Environment values to align

- Frontend `VITE_API_BASE_URL`:
  - subdomain mode: `https://api-attendme.example.com`
  - same-domain path mode: `https://attendme.example.com`
- Backend `CORS_ORIGIN` must match frontend origin exactly.

## 5) Deployment steps

1. Copy project to VPS.
2. Create `.env` for production secrets (`MYSQL_ROOT_PASSWORD`, `MYSQL_PASSWORD`).
3. Start production stack:
   - `docker compose -f docker-compose.prod.yml up -d --build`
4. Apply Nginx config in `/etc/nginx/sites-available/`.
5. Enable site symlink + test:
   - `nginx -t`
   - `systemctl reload nginx`
6. Issue TLS certs (if needed):
   - `certbot --nginx -d attendme.example.com -d api-attendme.example.com`

## 6) Zero/minimal downtime updates

- Pull code update.
- Rebuild only changed services:
  - `docker compose -f docker-compose.prod.yml up -d --build frontend backend`
- Nginx stays up and proxies to restarted containers.

## 7) Security checklist for multi-app VPS

- Keep container ports bound to `127.0.0.1` when behind host Nginx.
- Do not expose MySQL port publicly unless strictly required.
- Rotate default seeded passwords immediately.
- Use strong DB passwords in environment files.
- Enable UFW firewall for 22/80/443 only.
- Schedule DB backups (`mysqldump` + offsite copy).

## 8) About “no rebuild after every update”

- **Development mode** (your current compose): supports live code updates without rebuild.
- **Production mode**: should prefer immutable images; rebuild on releases only.
- Recommended workflow:
  - local/dev: fast bind mounts + hot reload
  - VPS/prod: controlled releases with image rebuild for stability
