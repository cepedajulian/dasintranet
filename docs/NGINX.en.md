# Nginx and PHP-FPM
**[Español](NGINX.md) · English**

Docker uses `docker/nginx/default.conf`. On Debian with PHP 8.4-FPM installed, adapt this example and verify your actual FPM socket and project paths:

```nginx
server {
    listen 80;
    server_name demo.example.com;
    root /var/www/dasintranet/public;
    index index.php;
    location / { try_files $uri $uri/ /index.php?$query_string; }
    location = /index.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root/index.php;
        fastcgi_param HTTP_AUTHORIZATION $http_authorization;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
    }
    location ~ \.php$ { return 404; }
    location ~ /\. { deny all; }
}
```

Install Nginx, PHP-FPM, PDO MySQL, cURL, OPcache and Composer from packages available in your distribution. Run Composer as your deployment user. Enable the site, run `sudo nginx -t`, then `sudo systemctl reload nginx`. Configure DNS and TLS using Certbot/Let's Encrypt before transmitting real credentials; redirect HTTP to HTTPS. Expose only `public/`; FPM needs read access to code and write access only to necessary private directories. Disable the lab (`DEMO_ENABLED=0`), keep Adminer private, replace demo accounts and pass secrets to FPM securely (check `clear_env` and `env[...]`). Keep `display_errors=Off`, private logs and OPcache in production. For subdomains use separate server blocks with corresponding roots. Check `journalctl -u php8.4-fpm` and `/var/log/nginx/error.log`. This is not a complete production setup; add backups, security updates, TLS and application authentication controls.
