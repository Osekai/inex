<img src="https://inex.osekai.net/frontend/dist/c96c4f47b13977873b00.png" width="400">

# Welcome to <strong>[Osekai Inex!](https://inex.osekai.net)</strong>
> [!CAUTION]
> This is a rewrite in the new Tirian framework! You can find documentation for Tirian at [https://tirian.cc](https://tirian.cc) - this framework is VERY new and still in early development, so bare with us as we iron out bugs and work on it more!
> 
> The long term plan is to use Tirian for https://inex.osekai.net, https://untone.org, https://untonemusic.com, https://tonefury.com, and https://anthera.art, but we'll also be supporting any other third party projects that want to use it!

---

# Setup

## Initial Requirements;
- PHP 8.2+ (preferably 8.3)
- MariaDB 10.6+ (preferably 12.x.x)
- [Bun](https://bun.com/docs/installation)
- Composer
- Linux (or WSL) - MacOS will probably work, Windows will NOT work.


##### PHP requirements:
Composer should warn you about any missing ones, remember to run `composer install` after installing composer! You'll also need `curl`, `gd`, `intl`, `mysqli` and `pdo_mysql`, which it won't warn you about.

##### Optional Requirements:
- Memcached (and `memcached` php extension)
        <br>Running without memcached is supported, but each page will take 1-2 seconds to load as they will need to do an osu! api fetch each time - to run smoothly I'd highly recommend you install memcached!
---

## Config setup
Before getting started, copy the `.env.example` file to `.env`, and set `DEV` to `true`.

##### Oauth Setup
- Set the URL to something reasonable (i'd recommend `http://127.0.0.1:8900`, which is the default)
- Go to https://osu.ppy.sh/home/account/edit, scroll to the bottom, and click "New OAuth Application" - set the application name to anything, and then in the application callback URLs, put in `http://127.0.0.1:8900/oauth`, then click "Create"
- it'll give you a Client ID and Client Secret, paste these into `OAUTH_CLIENT_ID` and `OAUTH_CLIENT_SECRET` in the .env

#####  Database Setup
- Using any database management tool, create a new database - this can be called anything but remember it!
- You can create a new user with full permissions on the database, or you can use the root user
- Paste the database details into the .env, keep `DB_HOST` to localhost unless you know what you're doing!
- When finished, run `./harmony db:migrate` to create the tables (you'll need to have run `composer install` first) - remember to run this whenever there are new schema changes!

Note: `OLD_DB_NAME` is used to transfer data from a database from before INEX moved to Tirian (with `./harmony task Single.ImportOld`), you can leave this blank.


##### Other values
**Webhooks**: Webhooks are not required to run INEX, but if you want to test/develop moderation features, you'll have to hook these up - just create a webhook inside a discord channel anywhere and paste the URL into the .env.
**Memcached**: If you're not using memcached, make sure `USE_MEMCACHE` is set to `false`!

If you want to check that everything's set up right, run `./harmony env:check`!

---

## Starting up INEX

#### Running INEX
- Open a terminal inside the root folder of the project
- Run `composer install` to install all PHP requirements
- Run `git submodule update --init` to get the translations, and `./harmony translations:compile` so the site can read them
- Run `./harmony install` to install all frontend requirements
- Run `./harmony db:migrate` to ensure the database is up to date
- Run `./harmony dev` to start the server!

#### Vite (frontend JS/CSS)
- There's nothing extra to run, `./harmony dev` also starts watching for changes, and reloads the page when something does!

If you run into any problems at all, feel free to ask in the #dev channel in the [Osekai Server!](https://discord.gg/m4mEGdnc) - Not many people beyond me have really ran the project in it's entirety so I'm unsure how it'll work on other machines.

---

## Getting test data
By default, there's no data included with dev builds (no medals, solutions, beatmaps, anything) - to get these, you can download a database dump **for inex-tirian** from [here](https://tanza.me/int/auto-up/M7k4uhUw/inex-tirian.sql) (assorted data, no certain date, data will be INCORRECT but work for development) and import it into your database, after running `./harmony db:migrate`:

```bash
mariadb -u root -p your_database < inex-tirian.sql
```

Keep in mind this SQL package excludes comments, votes, user medal achievement data (so suggestions wont work and profiles might be a little sad).

# Contributing

When it comes to new features, we'd really recommend you let us know what you're planning to contribute before you do it! It'd be best to know what everyone's doing so there's no overlap.
## Please join our [Osekai Server!](https://discord.gg/m4mEGdnc) to talk!

With small bug fixes, feel free to submit a pull request any time.

We're always looking for more help making Osekai as great as it can be!