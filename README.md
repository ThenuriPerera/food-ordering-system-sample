# food-ordering-system-sample

## Admin login

Import `database/schema.sql` into MySQL to create the database and demo admin account.
Then open `http://localhost/projects/food-ordering-sample/admin/login.php` and sign in with:

- Email: `admin@foodie.local`
- Password: `FoodieAdmin@2026!`

The schema only creates this account if the email does not already exist. Change its
password before deploying the application publicly.

## Database configuration

`config/db.php` loads the ignored `config/db.local.php` when present. For a fresh
checkout, copy `config/db.local.php.example` to `config/db.local.php` and set your
local database credentials, or provide `DB_HOST`, `DB_USERNAME`, `DB_PASSWORD`, and
`DB_DATABASE` as environment variables. Never commit `config/db.local.php`.
