#!/bin/bash

# A separate package identity is the principal safety barrier. Check before
# operating on any app data, credentials, webserver or scheduler.
prod_guard() {
    [[ "${app:-}" == "owavirdv" ]] || {
        echo "Refusing to operate on an instance other than owavirdv." >&2
        exit 1
    }
    [[ "${install_dir:-}" == "/var/www/owavirdv" ]] || {
        echo "Unexpected application directory; refusing operation." >&2
        exit 1
    }
    [[ "${domain:-}" == "rdv.owavi.com" ]] || {
        echo "This package requires rdv.owavi.com." >&2
        exit 1
    }
}

prod_database_guard() {
    # YunoHost normalizes dashes to underscores for MariaDB identifiers.
    [[ "${db_name:-}" == "owavirdv" ]] &&
    [[ "${db_user:-}" == "owavirdv" ]] || {
        echo "Unexpected database identity; refusing operation." >&2
        exit 1
    }
}

# An in-flight SMTP or DAV handoff is not safe to interrupt or replay.
# This only changes the three OWAVI timers. Allow even the longest oneshot (240s)
# to finish while its current code and configuration remain available.
prod_drain_for_upgrade() {
    local worker load state deadline
    prod_running_timers=()
    for worker in sync notifications outlook; do
        load=$(systemctl show -p LoadState --value "$app-$worker.timer" 2>/dev/null) || true
        case "$load" in
            not-found|masked) continue ;;
            loaded)
                state=$(systemctl show -p ActiveState --value "$app-$worker.timer") || return 1
                case "$state" in
                    active|activating|reloading) prod_running_timers+=("$app-$worker.timer") ;;
                    inactive|deactivating|failed) ;;
                    *) echo "Cannot determine prior OWAVI timer state." >&2; return 1 ;;
                esac
                systemctl stop "$app-$worker.timer" || return 1 ;;
            *) echo "Cannot verify OWAVI timer $worker." >&2; return 1 ;;
        esac
    done
    rm -f "/etc/yunohost/apps/$app/workers-approved" "/etc/yunohost/apps/$app/outlook-approved" || return 1
    deadline=$((SECONDS + 260))
    for worker in sync notifications outlook; do
        while true; do
            state=$(systemctl show -p ActiveState --value "$app-$worker.service") || return 1
            case "$state" in
                inactive|failed) break ;;
                activating|active|deactivating|reloading) ;;
                *) echo "Unknown state of OWAVI worker $worker." >&2; return 1 ;;
            esac
            if (( SECONDS >= deadline )); then
                echo "OWAVI worker $worker still running. Source replacement cancelled." >&2
                return 1
            fi
            sleep 2
        done
    done
}

prod_stop_workers() {
    # Stop timers before services to prevent a trigger while updating.
    local worker
    for worker in sync notifications outlook; do
        systemctl disable --now "$app-$worker.timer" 2>/dev/null || true
        systemctl stop "$app-$worker.service" 2>/dev/null || true
    done
    rm -f "/etc/yunohost/apps/$app/workers-approved" "/etc/yunohost/apps/$app/outlook-approved"
}

prod_install_workers() {
    local worker suffix
    for worker in sync notifications outlook; do
        for suffix in service timer; do
            ynh_config_add --template="$worker.$suffix" --destination="/etc/systemd/system/$app-$worker.$suffix"
        done
    done
    systemctl daemon-reload
}

prod_remove_workers() {
    prod_stop_workers
    local worker
    for worker in sync notifications outlook; do
        rm -f "/etc/systemd/system/$app-$worker.service" "/etc/systemd/system/$app-$worker.timer"
    done
    systemctl daemon-reload
}

# Check what the preserved PHP configuration would actually use, not only
# YunoHost's settings. Run as the app and do not read or print the password.
prod_check_kept_config() {
    ynh_exec_as_app php"$php_version" -d display_errors=0 -r '
        require $argv[1];
        $ok = rtrim(Config::BASE_URL, "/") === "https://" . $argv[2]
            && in_array(Config::DB_HOST, ["localhost", "127.0.0.1", "::1"], true)
            && Config::DB_NAME === $argv[3]
            && Config::DB_USERNAME === $argv[4];
        if (!$ok) {
            fwrite(STDERR, "OWAVI config.php does not match the OWAVI URL or database. Upgrade stopped.\n");
            exit(1);
        }
    ' -- "$install_dir/config.php" "$domain" "$db_name" "$db_user"
}

# Systemd owns the clocks. Per-task choices live in the app, outside the web server's privileges.
prod_start_timers() {
    prod_guard || return 1
    prod_database_guard || return 1
    systemctl enable --now "$app-sync.timer" "$app-outlook.timer" "$app-notifications.timer" || return 1
}

prod_refresh_mail_defaults() {
    local digest mail_file="$install_dir/application/config/email.php"
    # Only migrate known package defaults, never evaluate a custom PHP file as root.
    if [[ -f "$mail_file" && ! -L "$mail_file" ]]; then
        digest="$(sha256sum -- "$mail_file" | cut -d' ' -f1)" || return 1
        case "$digest" in
            d0634940d45058dd02612e280c48a4ad51af40df38b093f8b094cd12ec13fec5|a743cd1e8e47f823919ce5d2799beec1b64a4fe06cd74bd233ff86e65677ecd4)
                ynh_config_add --template="email.php" --destination="$mail_file" || return 1 ;;
        esac
    fi
}

# Preserve enablement, including timers stopped manually but enabled on boot.
prod_resume_timers() {
    prod_guard || return 1
    prod_database_guard || return 1
    local timer
    for timer in "${prod_running_timers[@]}"; do
        systemctl start "$timer" || return 1
    done
}

# YunoHost owns the password and sender map. No personal secret or Postfix edits.
# The setting is regenerated into a root-owned file on restore and upgrade.
prod_configure_smtp_identity() (
    set +x
    umask 077
    prod_guard || exit 1
    local directory=/etc/owavirdv peer sender credential temp
    sender="$app@${1:-$domain}"
    peer="$(postconf -h myhostname)" || exit 1
    [[ "$peer" =~ ^[A-Za-z0-9.-]+\.[A-Za-z0-9-]+$ && "$sender" =~ ^owavirdv@[A-Za-z0-9.-]+$ ]] || exit 1
    credential="$(ynh_app_setting_get --key=mail_pwd)" || exit 1
    if [[ ${#credential} -lt 16 || "$credential" == *$'\n'* || "$credential" == *$'\r'* ]]; then
        echo "YunoHost did not provision the OWAVI mail identity." >&2
        exit 1
    fi
    if [[ "${YNH_APP_ACTION:-}" == upgrade || "${YNH_APP_ACTION:-}" == install ]]; then
        if [[ "$(postmap -q "$sender" hash:/etc/postfix/app_senders_login_maps)" != "$app" ]]; then
            echo "YunoHost SMTP sender map does not match the OWAVI identity." >&2
            exit 1
        fi
    fi
    [[ ! -L "$directory" ]] || exit 1
    install -d -m 0750 -o root -g "$app" "$directory" || exit 1
    temp="$(mktemp "$directory/.smtp.XXXXXXXX")" || exit 1
    trap 'rm -f -- "$temp"' EXIT
    printf '%s\n' "$sender" "$peer" "$credential" > "$temp" || exit 1
    unset credential
    chown "root:$app" "$temp" || exit 1
    chmod 0640 "$temp" || exit 1
    mv -fT -- "$temp" "$directory/smtp" || exit 1
)

# Read the patch as the installer and run patch under the application UID.
# Never import another instance's settings, data, tokens or mail credentials.
prod_apply_identity() {
    prod_guard
    prod_database_guard
    local script_dir
    script_dir="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd -P)" || return 1
    ynh_exec_as_app patch --batch --forward --fuzz=0 -p1 -d "$install_dir" < "$script_dir/../conf/production.patch" || return 1
    prod_publish_assets "$script_dir/../conf/production.patch" || return 1
}

# A replacement written by patch as the app user can lose the www-data group
# set by ynh_setup_source. Only grant read access to public patched CSS and JS.
prod_publish_assets() {
    local patch_file="$1"
    python3 -I -B - "$install_dir" "$app" "$patch_file" <<'PYASSET'
import os, pwd, grp, stat, sys, re
base, app, patch = sys.argv[1:]
uid = pwd.getpwnam(app).pw_uid
gid = grp.getgrnam('www-data').gr_gid
flags = os.O_RDONLY | os.O_NOFOLLOW
root = os.open(base, flags | os.O_DIRECTORY)
with open(patch, encoding='utf-8') as stream:
    paths = {line[6:].strip() for line in stream if line.startswith('+++ b/assets/')}
if not paths:
    raise SystemExit('Missing public asset list.')
for path in sorted(paths):
    if not re.fullmatch(r'assets/(?:[A-Za-z0-9_-]+/)+[A-Za-z0-9_.-]+[.](?:js|css)',path):
        raise SystemExit('Unexpected asset path.')
    parts = path.split('/')
    parent = os.dup(root)
    for folder in parts[:-1]:
        sub = os.open(folder, flags | os.O_DIRECTORY, dir_fd=parent)
        os.close(parent)
        parent = sub
    fd = os.open(parts[-1],flags | os.O_NONBLOCK,dir_fd=parent)
    info = os.fstat(fd)
    if not stat.S_ISREG(info.st_mode) or info.st_nlink!=1 or info.st_uid!=uid:
        raise SystemExit('Unexpected owner or type for '+path)
    os.fchown(fd,-1,gid)
    os.fchmod(fd,0o640)
    os.close(fd)
    os.close(parent)
os.close(root)
print('Static assets readable by www-data:',len(paths))
PYASSET
}
