# S.E.A.R.C.H.

## Runtime requirements

- PHP 8.3 or newer
- Composer 2
- Node.js 20.19 or newer, or Node.js 22.12 or newer
- Laravel 13

Install the locked frontend dependencies with `npm ci`. The application uses
Vite 7 and `laravel-vite-plugin` 2; the old Vite 2 downgrade workaround no
longer applies.

```bash
composer install
npm ci
npm run build
```

## Run the app locally in an orb container

`scripts/local-orb.sh` serves the app at http://localhost:8000 from Amp's orb
image in Docker Desktop, so the Mac needs no PHP or database. It clones
`upgrade-l13` into the container and runs the same `.agents/setup` and
`.amp/services.yaml` web command as our orbs. Updates keep the database.

To serve the scrubbed production copy that orbs restore, export the orbs' R2
read credentials before the first run (`SKSU_R2_ACCOUNT_ID`,
`SKSU_R2_READ_ACCESS_KEY_ID`, `SKSU_R2_READ_SECRET_ACCESS_KEY`). The script
then runs `.agents/resume` to load it once, migrates it on every update, and
serves it with the local login links. Every account's password in this copy is
`password`, and the login-link accounts have a sample signature and, if they had
no contact number, a placeholder one. Without the credentials, the app serves an
empty database.

```bash
gh auth login                # once; the private clone uses `gh auth token` or GH_TOKEN
scripts/local-orb.sh         # first run sets everything up; later runs pull, migrate, rebuild, and restart
scripts/local-orb.sh stop    # stop the container, keeping its data
scripts/local-orb.sh reset   # delete the container and its data
scripts/local-orb.sh logs    # follow the server log; `shell` opens a shell in the checkout
```

Set `LOCAL_ORB_PORT` or `LOCAL_ORB_BRANCH` to serve another port or branch.

## Realtime broadcasting

Realtime notifications use Laravel Reverb over private, authorized channels.
Production environments must configure the `REVERB_*` and `VITE_REVERB_*`
variables documented in `.env.example`, run `reverb:start` under a process
supervisor, and configure the reverse proxy for WebSocket upgrades.

## Historical allocation branch

Do not delete `version-before-2026-allocation`. It represents the application
state from 2025-08-22.
