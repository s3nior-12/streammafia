# CineHub

CineHub is a PHP and MySQL movie and television catalogue. It uses TMDB for title discovery and metadata, and includes user accounts, watchlists, playback pages, download links, and an administration area.

## Features

- Browse movies, television series, and anime
- Search local catalogue entries and TMDB titles
- Display title details such as synopsis, release information, genres, cast, ratings, and trailers when TMDB provides them
- Import titles from TMDB into the local catalogue
- Mark catalogue items as featured, published, or draft
- Add tags, quality details, audio languages, custom video URLs, and download links
- Configure video embed server URL templates for movies and episodes
- Register and manage user accounts, roles, and active status
- Let signed-in users maintain a watchlist
- Set the site name, tagline, accent color, social links, display counts, registration state, and maintenance mode

## Requirements

- PHP 7.4 or newer
- PHP PDO and PDO MySQL extensions
- MySQL or MariaDB
- Apache with `mod_rewrite` for the pretty `/movie/slug` and `/series/slug` routes in `.htaccess`
- A TMDB API key for TMDB discovery, title import, and metadata requests

The site should be installed at the web root of a PHP-capable host. GitHub Pages serves static files and does not run PHP. The `.htaccess` file is for Apache; on another web server, configure equivalent routing or use the `.php` page URLs.

## Project layout

```text
/
├── index.php                 Home page and featured/trending sections
├── movies.php                Movie browser
├── series.php                Series browser and detail route
├── anime.php                 Anime browser
├── genres.php                Genre browser
├── search.php                Search page
├── movie.php                 Movie details
├── watch.php                 Playback page
├── watchlist.php             Signed-in user's watchlist
├── login.php                 Sign-in
├── register.php              Account registration
├── logout.php                Sign-out
├── config.php                Database and service configuration
├── database.sql              New installation schema and initial settings
├── migrate.sql               Schema updates for an existing installation
├── .htaccess                 Apache routing and directory protection
├── api/                      Search and watchlist endpoints
├── includes/                 Shared database, auth, and page components
├── admin/                    Administration pages
└── assets/                   Styles, scripts, and image assets
```

## Installation tutorial

### 1. Prepare PHP hosting and a database

Choose hosting that runs PHP and MySQL or MariaDB. Create an empty database and a database user with access to that database. Keep the database host, database name, username, and password available for the server configuration.

The site uses root-relative paths such as `/assets/css/style.css`, so install it at the domain's document root (for example, the host's `public_html` directory).

### 2. Set server-side database configuration

`config.php` reads these values from the PHP process environment:

| Variable | Purpose |
| --- | --- |
| `DB_HOST` | Database server hostname |
| `DB_NAME` | Database name |
| `DB_USER` | Database username |
| `DB_PASS` | Database password |
| `BASE_URL` | Optional base URL setting; the current pages use root-relative paths and are intended for installation at the domain root |

Set these variables in the hosting provider's PHP or application environment settings. For local development, set them in the environment that launches PHP. Do not put real database credentials in a public repository or shared copy of `config.php`.

### 3. Create the database tables

Import `database.sql` into the empty database. With phpMyAdmin, select the database, open **Import**, choose `database.sql`, and run the import. The script creates the tables for settings, users, media, download links, embed servers, episode videos, and watchlists. It also inserts initial site settings and example embed URL templates.

There is no pre-created administrator account in the database file.

### 4. Upload and open the site

Place the project files and folders directly in the web root. Keep the `admin`, `api`, `includes`, and `assets` folders in their original locations. Open the domain in a browser and confirm the home page loads.

For local development, serve the project through PHP (rather than opening the PHP files directly as local files). Apache rewrite rules in `.htaccess` provide the short movie and series URLs; direct `.php` URLs remain available.

### 5. Create the first administrator account

Open `/register.php` and register the account that should administer the site. Registration creates a regular user account. In the database administration tool, promote that account by running the following query with its email address:

```sql
UPDATE users
SET role = 'admin'
WHERE email = 'YOUR_EMAIL_ADDRESS';
```

Confirm that the query affected exactly the intended account. Sign out and sign in again. The Admin Panel link should then appear in the account menu. After setting up the intended accounts, public registration can be disabled in **Admin → Site Settings**.

### 6. Add the TMDB API key

Create or use a TMDB account and obtain a v3 API key. Sign in with an administrator account, open **Admin → API Settings** (`/admin/api-settings.php`), enter the key, and save it. The key is stored in the site's database settings and is used by the PHP server for TMDB requests.

The key is not included in this project package. If movie lists remain empty, check the key and the server's outbound HTTPS access to TMDB.

### 7. Configure the site appearance and access

Open **Admin → Site Settings** (`/admin/settings.php`) to adjust:

- Site name and tagline
- Accent color
- Social profile links (leave a field empty to hide that link)
- Number of items shown on the home and browse pages
- Hero slider visibility
- Public account registration
- Maintenance mode

Save changes at the bottom of the settings form.

## Content management tutorials

### Import a movie or series

1. Sign in as an administrator and open **Admin → Import from TMDB**.
2. Select movie or series search, enter a title, and search.
3. Choose the matching result and use its Import action.
4. Open **Admin → All Media** to find the imported entry.
5. Open its edit page to review details, set it as featured, or change its status to draft.

The importer uses TMDB IDs to avoid duplicate movie or series entries. A movie and a series with the same numeric ID are treated as separate types.

### Edit title details

From **Admin → All Media**, open an item to change its title, year, overview, rating, runtime, director, IMDb ID, audio language, tags, publication status, and featured status. Tags are comma-separated and appear as badges. The optional custom video URL is used as the playback source for that item instead of the configured embed servers.

### Add download links

Open an item in the admin edit page and use its Download Links section. Add the link title and URL, then fill any applicable quality, format, codec, HDR, file size, audio, season, and episode fields. For an item with multiple links, add a separate link for each option. Use the page controls to edit or remove links later.

Season and episode fields let a link be associated with a specific season or episode. Leave them unset for a whole movie or a link that applies to the full series.

### Configure embed servers

Open **Admin → Embed Servers**. Each server has a name, movie URL template, television URL template, sort order, ID type, and active state. URL templates can use these placeholders:

- `{tmdb_id}` for a TMDB title ID
- `{imdb_id}` for an IMDb ID
- `{season}` for a season number
- `{episode}` for an episode number

Choose the ID type that the provider expects and enter a URL template that the provider documents. The site stores and opens the configured URLs; it does not host video files. Provider availability and playback behavior are controlled by the external provider and the viewer's browser.

### Manage users

Open **Admin → Users** to review registered accounts. The page can change another account's role, deactivate/reactivate it, or delete it. The current signed-in administrator cannot change or delete their own account from this page.

## Database updates

`database.sql` is for a new installation. `migrate.sql` contains changes for an existing database. Back up the database before applying a migration, then run the migration in the database tool. Do not re-import the full schema over an existing site unless you intend to apply its table definitions and initial settings again.

## Troubleshooting

- **Database connection error:** Check that all four `DB_*` values are set in the PHP environment, the database server permits connections from the web host, and the database user has privileges on the selected database.
- **Blank page or HTTP 500:** Check the PHP error log and confirm PHP 7.4+, PDO, and PDO MySQL are enabled.
- **Home or browse pages show no TMDB content:** Confirm the TMDB key is saved in Admin → API Settings and that outbound HTTPS requests from the server are allowed.
- **Movie or series slug returns 404:** Confirm Apache `mod_rewrite` is enabled and `.htaccess` overrides are allowed. The `.php` detail routes can also be opened directly.
- **Styles or images do not load:** Confirm the project is installed at the domain root and that the `assets` directory was uploaded with the rest of the files.
- **Playback does not start:** Check the item's custom video URL or the active embed server template. The source provider must support embedding and the URL must contain the needed ID placeholders.
- **Admin page redirects to the home page:** Sign in again after promoting the account to the `admin` role.

## Security notes

- Store database values in server-side environment configuration, not in versioned files.
- Use a strong password for the initial administrator account.
- Keep registration disabled when public account creation is not needed.
- The bundled SQL does not create an administrator or include real database/TMDB credentials.
- Use HTTPS on the live site and limit database permissions to the application's database.