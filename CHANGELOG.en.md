# Changelog

**[Español](CHANGELOG.md) · English**

## Framework 2.0.0 update

Compared with the previous `dasintranet-main` archive:

- Removed the Composer path dependency and bundled `framework/`; use Packagist `dasintranet/framework:^2.0`.
- Kept `/`, `/helloRender` and `/helloExtend` as examples.
- Migrated DB and View to static APIs, with lazy connection configuration in `set.php`.
- Added routing, layouts, partials, modular views, errors, Request/Response and Loader examples.
- Added bilingual navigation, runnable examples, paginated CRUD, validation, sessions, two roles, middleware, CSRF, persistent opaque tokens and public/protected APIs.
- Added a local HTTP fixture, upload validation and diagnostics.
- Added Compose for Nginx, PHP-FPM, MariaDB, Adminer and fixture, plus a PHP development server alternative.
- Added bilingual docs, HTTP tests and CI. The example does not change the published framework.

## Previous

Minimal three-route example with head/footer layouts and a bundled 1.x framework.
