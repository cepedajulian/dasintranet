# Nginx y PHP-FPM
**Español · [English](NGINX.en.md)**

La configuración Docker se encuentra en `docker/nginx/default.conf`. En un servidor Debian con PHP 8.4-FPM instalado, adapta este ejemplo (comprueba la ruta real del socket FPM y del proyecto):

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

Instala Nginx, PHP-FPM, PDO MySQL, cURL, OPcache y Composer usando los paquetes disponibles en tu distribución. Ejecuta Composer con usuario de despliegue. Habilita el sitio según la configuración del servidor, ejecuta `sudo nginx -t` y `sudo systemctl reload nginx`. Ajusta DNS y configura TLS con Certbot/Let's Encrypt antes de usar credenciales reales; redirige HTTP a HTTPS. Solo `public/` debe ser accesible; el usuario FPM necesita lectura del código y escritura solo en los directorios privados necesarios. Deshabilita el laboratorio (`DEMO_ENABLED=0`), no publiques Adminer, no reutilices las cuentas demo y configura secretos a través del entorno FPM (comprueba `clear_env` y `env[...]`). Mantén `display_errors=Off`, logs privados y OPcache en producción. Para subdominios crea server blocks separados con el document root correspondiente. Revisa `journalctl -u php8.4-fpm` y `/var/log/nginx/error.log` para diagnóstico. No es una receta de producción completa: añade copias de seguridad, actualización de seguridad, TLS y controles de autenticación propios.
