#!/usr/bin/env bash
# Serves this app from Amp's orb image in local Docker, set up by .agents/setup.
#
# Usage: scripts/local-orb.sh [up|stop|reset|logs|shell]
#   up     Create or start the container, clone or update the repo, rerun setup, and restart the app (default).
#   stop   Stop the container. `up` starts it again with its data.
#   reset  Delete the container and all its data.
#   logs   Follow the app's log.
#   shell  Open a shell in the container's checkout.
#
# Settings: LOCAL_ORB_PORT (8000), LOCAL_ORB_BRANCH (upgrade-l13), LOCAL_ORB_NAME, LOCAL_ORB_IMAGE, LOCAL_ORB_REPO_URL.
# The repository is private: the clone uses GH_TOKEN, GITHUB_TOKEN, or `gh auth token`.
# SKSU_R2_ACCOUNT_ID, SKSU_R2_READ_ACCESS_KEY_ID, and SKSU_R2_READ_SECRET_ACCESS_KEY load the orbs' database snapshot once.
set -euo pipefail

IMAGE=${LOCAL_ORB_IMAGE:-us-central1-docker.pkg.dev/amp-prod-0/amp-orb/amp-orb:latest}
NAME=${LOCAL_ORB_NAME:-sksusearch-orb}
PORT=${LOCAL_ORB_PORT:-8000}
BRANCH=${LOCAL_ORB_BRANCH:-upgrade-l13}
REPO_URL=${LOCAL_ORB_REPO_URL:-https://github.com/oxytoxin/sksusearch}
REPO_DIR=/home/user/workspace/repo
APP_URL="http://localhost:$PORT"

step() {
	printf '\n### %s\n' "$1"
}

as_user() {
	docker exec -i -u user -e HOME=/home/user -w "$REPO_DIR" "$@"
}

container_state() {
	docker inspect -f '{{.State.Status}}' "$NAME" 2>/dev/null || true
}

ensure_container() {
	step "Container $NAME"
	case "$(container_state)" in
	"")
		docker run -d --name "$NAME" --hostname "$NAME" \
			--privileged --cgroupns=private --tmpfs /run --tmpfs /run/lock \
			--restart unless-stopped --label "local-orb.port=$PORT" \
			-p "127.0.0.1:$PORT:$PORT" -u root \
			"$IMAGE" /sbin/init systemd.unit=multi-user.target >/dev/null
		;;
	running) ;;
	*) docker start "$NAME" >/dev/null ;;
	esac

	local published_port
	published_port=$(docker inspect -f '{{index .Config.Labels "local-orb.port"}}' "$NAME")
	if [ "$published_port" != "$PORT" ]; then
		echo "$NAME publishes port $published_port, not $PORT. Run '$0 reset' to change it." >&2
		exit 1
	fi

	# systemd reports "degraded" when an unrelated unit fails, which is fine here.
	docker exec "$NAME" systemctl is-system-running --wait >/dev/null || true
}

sync_repo() {
	step "Repository ($BRANCH)"
	local token=${GH_TOKEN:-${GITHUB_TOKEN:-}}
	if [ -z "$token" ] && command -v gh >/dev/null 2>&1; then
		token=$(gh auth token 2>/dev/null || true)
	fi
	if [ -z "$token" ]; then
		echo "No GitHub token: run 'gh auth login' or set GH_TOKEN." >&2
		exit 1
	fi

	GH_TOKEN=$token docker exec -i -u user -e HOME=/home/user -e GH_TOKEN -e GIT_TERMINAL_PROMPT=0 \
		-e REPO_URL="$REPO_URL" -e BRANCH="$BRANCH" -e REPO_DIR="$REPO_DIR" "$NAME" bash -s <<'EOF'
set -euo pipefail
git() {
	command git -c credential.helper= \
		-c 'credential.helper=!f() { if [ "$1" = get ]; then printf "username=x-access-token\npassword=%s\n" "$GH_TOKEN"; fi; }; f' \
		"$@"
}
if [ -d "$REPO_DIR/.git" ]; then
	cd "$REPO_DIR"
	git fetch origin "$BRANCH"
	git checkout -B "$BRANCH" FETCH_HEAD
else
	git clone --branch "$BRANCH" "$REPO_URL" "$REPO_DIR"
fi
git -C "$REPO_DIR" log --oneline -1
EOF
}

run_setup() {
	step "Setup (.agents/setup)"
	as_user "$NAME" bash -lc .agents/setup
}

load_snapshot() {
	step "Database snapshot (.agents/resume)"
	as_user -e SKSU_R2_ACCOUNT_ID -e SKSU_R2_READ_ACCESS_KEY_ID -e SKSU_R2_READ_SECRET_ACCESS_KEY "$NAME" bash -lc '
		.agents/resume
		if [ -f .env.snapshot ]; then
			DATABASE_URL= php artisan migrate --env=snapshot --no-interaction
			DATABASE_URL= php artisan tinker --env=snapshot --execute "DB::table(\"users\")->update([\"password\" => Hash::make(\"password\")]);"
		else
			echo "No snapshot loaded: set SKSU_R2_ACCOUNT_ID, SKSU_R2_READ_ACCESS_KEY_ID, and SKSU_R2_READ_SECRET_ACCESS_KEY. The app serves the empty database."
		fi'
}

start_app() {
	step "App"
	as_user "$NAME" bash -lc 'if [ -f .amp/services.yaml ]; then
		uv run --quiet --no-project --with pyyaml python3 -c "
import sys, yaml
web = yaml.safe_load(open(\".amp/services.yaml\"))[\"services\"][\"web\"]
open(sys.argv[1], \"w\").write(web[\"command\"])
open(sys.argv[2], \"w\").write(web.get(\"health\", \"/\"))
" "$HOME/.local-orb-command" "$HOME/.local-orb-health"
	else
		printf %s "php artisan serve --no-reload --host=0.0.0.0 --port=\"\$PORT\"" >"$HOME/.local-orb-command"
		printf / >"$HOME/.local-orb-health"
	fi'

	local database=
	if docker exec "$NAME" test -f "$REPO_DIR/.env.snapshot"; then
		database="DB_CONNECTION=mysql DB_SOCKET=/run/mysqld/mysqld.sock DB_DATABASE=orb_snapshot DB_USERNAME=snapshot DB_PASSWORD="
	fi

	docker exec -i -u root "$NAME" bash -s <<EOF
set -euo pipefail
cat >/etc/systemd/system/local-orb-web.service <<'UNIT'
[Unit]
Description=Web service from .amp/services.yaml
After=mariadb.service
Wants=mariadb.service

[Service]
User=user
WorkingDirectory=$REPO_DIR
Environment=HOME=/home/user PORT=$PORT PUBLIC_URL=$APP_URL APP_URL=$APP_URL $database
ExecStart=/bin/bash -lc 'exec bash -c "\$\$(cat \$\$HOME/.local-orb-command)"'
Restart=on-failure

[Install]
WantedBy=multi-user.target
UNIT
systemctl daemon-reload
systemctl enable local-orb-web >/dev/null 2>&1
systemctl restart local-orb-web
EOF

	local health attempt
	health=$(docker exec "$NAME" cat /home/user/.local-orb-health)
	for attempt in $(seq 60); do
		if [ "$(curl -s -o /dev/null -w '%{http_code}' "$APP_URL$health" || true)" != 000 ]; then
			printf '\nApp is running at %s%s\n' "$APP_URL" "$health"
			return
		fi
		sleep 1
	done
	echo "The app did not answer at $APP_URL$health. See '$0 logs'." >&2
	exit 1
}

case "${1:-up}" in
up)
	ensure_container
	sync_repo
	run_setup
	load_snapshot
	start_app
	;;
stop)
	docker stop "$NAME" >/dev/null
	echo "Stopped $NAME."
	;;
reset)
	docker rm -f "$NAME" >/dev/null 2>&1 || true
	echo "Deleted $NAME and its data."
	;;
logs)
	docker exec "$NAME" journalctl -u local-orb-web -n 100 -f
	;;
shell)
	docker exec -it -u user -e HOME=/home/user -w "$REPO_DIR" "$NAME" bash -l
	;;
*)
	sed -n '2,13p' "$0" | sed 's/^# \{0,1\}//'
	exit 1
	;;
esac
