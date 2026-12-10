# Verificación de la entrega / Delivery verification

- PHP CLI 8.4.24: todos los archivos PHP superan `php -l`.
- 38 comprobaciones HTTP superadas con el servidor PHP integrado y las clases reales del ZIP Dasintranet Framework 2.0.0. Para estas pruebas se usó un autoloader temporal que apunta al ZIP extraído del framework, **no Composer**. Ese autoloader no forma parte del paquete.
- JavaScript: `node --check` superado. Shell: `sh -n` superado. YAML de Compose analizado correctamente.
- Pendiente: construcción y arranque real de Docker, resolución de dependencias con Composer/Packagist, Nginx/PHP-FPM, consultas contra MariaDB, operaciones de clientes cURL y ejecución de integración. El entorno de preparación no tiene Docker, Composer, PDO MySQL ni extensión cURL. No se incluye un `composer.lock` inventado: Composer lo generará al instalar. No se ha realizado validación visual en navegador.
- CI incluido para ejecutar las pruebas con los servicios reales.

English: PHP lint, 38 HTTP checks, JS and shell syntax and Compose YAML parsing passed. HTTP tests used the actual Framework 2.0.0 source with a temporary test autoloader (excluded from this archive). Docker, Composer installation, MariaDB and PHP cURL integration remain unverified in this environment. The lockfile is generated on installation. No visual browser test was performed.
