# Upgrade the previous example

**[Español](UPGRADE.md) · English**

Start with a clean copy or branch and back up your changes. This ZIP is a complete distribution with files at its root, not a patch that deletes obsolete files. Review any customized application before replacing files.

1. Keep `.git` and back up your code. Extract the archive into a temporary directory and compare it with `dasintranet`, not `framework`.
2. Copy the new/changed files. Explicitly remove the old bundled `framework/`, `app/controllers/functions.php`, `app/views/index.php`, `app/views/error404.php`, `app/views/layouts/appHead.php`, `app/views/layouts/appFooter.php` only after confirming they contain no custom work. Remove an old generated `vendor/` if necessary.
3. Run `composer update dasintranet/framework --with-all-dependencies` if retaining an old lock, otherwise `composer install`. There is no path repository in the new composer.json. Commit the generated lock, not vendor.
4. Start Docker or the local PHP server; verify the original routes, login, CRUD and API. Run the tests in the README.
5. Review `git status` and `git diff`, commit and push to the example repository. No framework release changes are required.

## API changes

Previously: `$db = new Db(); $db->query($sql);` and `(new View())->render(...)`. Now use `Db::select`, `Db::query`, `View::render`, `View::extend`. `Db::connection()` replaces `db()`, `lastInsertId()` returns `string|false`, and transactions use static calls in the callback. Api/ApiFree remain instances; Api requires HTTPS for tokens, and ApiFree no longer forwards responses by default. See the framework manual for all breaking changes.

Seed SQL runs on a fresh volume. Never run `down -v` on data you want to keep. Demo identities are local test credentials, not production users.
