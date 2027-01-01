#!/bin/bash

# A separate package identity is the principal safety barrier. Check before
# operating on any app data, credentials, webserver or scheduler.
lab_guard() {
    [[ "${app:-}" == "easyappointments-lab" ]] || {
        echo "Refusing to operate on an instance other than easyappointments-lab." >&2
        exit 1
    }
    [[ "${install_dir:-}" == "/var/www/easyappointments-lab" ]] || {
        echo "Unexpected application directory; refusing operation." >&2
        exit 1
    }
    [[ "${domain:-}" != "rdv.owavi.com" ]] || {
        echo "The production domain rdv.owavi.com is reserved." >&2
        exit 1
    }
}

lab_database_guard() {
    # YunoHost normalizes dashes to underscores for MariaDB identifiers.
    [[ "${db_name:-}" == "easyappointments_lab" || "${db_name:-}" == "easyappointments-lab" ]] &&
    [[ "${db_user:-}" == "easyappointments_lab" || "${db_user:-}" == "easyappointments-lab" ]] || {
        echo "Unexpected database identity; refusing operation." >&2
        exit 1
    }
}

# An in-flight SMTP or DAV handoff is not safe to interrupt or replay.
# This only changes the three LAB timers. Allow even the longest oneshot (240s)
# to finish while its current code and configuration remain available.
lab_drain_for_upgrade() {
    local worker load state deadline
    lab_running_timers=()
    for worker in sync notifications outlook; do
        load=$(systemctl show -p LoadState --value "$app-$worker.timer" 2>/dev/null) || true
        case "$load" in
            not-found|masked) continue ;;
            loaded)
                state=$(systemctl show -p ActiveState --value "$app-$worker.timer") || return 1
                case "$state" in
                    active|activating|reloading) lab_running_timers+=("$app-$worker.timer") ;;
                    inactive|deactivating|failed) ;;
                    *) echo "Cannot determine prior LAB timer state." >&2; return 1 ;;
                esac
                systemctl stop "$app-$worker.timer" || return 1 ;;
            *) echo "Cannot verify LAB timer $worker." >&2; return 1 ;;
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
                *) echo "Unknown state of LAB worker $worker." >&2; return 1 ;;
            esac
            if (( SECONDS >= deadline )); then
                echo "LAB worker $worker still running. Source replacement cancelled." >&2
                return 1
            fi
            sleep 2
        done
    done
}

lab_stop_workers() {
    # Stop timers before services to prevent a trigger while updating.
    local worker
    for worker in sync notifications outlook; do
        systemctl disable --now "$app-$worker.timer" 2>/dev/null || true
        systemctl stop "$app-$worker.service" 2>/dev/null || true
    done
    rm -f "/etc/yunohost/apps/$app/workers-approved" "/etc/yunohost/apps/$app/outlook-approved"
}

lab_install_workers() {
    local worker suffix
    for worker in sync notifications outlook; do
        for suffix in service timer; do
            ynh_config_add --template="$worker.$suffix" --destination="/etc/systemd/system/$app-$worker.$suffix"
        done
    done
    systemctl daemon-reload
}

lab_remove_workers() {
    lab_stop_workers
    local worker
    for worker in sync notifications outlook; do
        rm -f "/etc/systemd/system/$app-$worker.service" "/etc/systemd/system/$app-$worker.timer"
    done
    systemctl daemon-reload
}

# Check what the preserved PHP configuration would actually use, not only
# YunoHost's settings. Run as the app and do not read or print the password.
lab_check_kept_config() {
    ynh_exec_as_app php"$php_version" -d display_errors=0 -r '
        require $argv[1];
        $ok = rtrim(Config::BASE_URL, "/") === "https://" . $argv[2]
            && in_array(Config::DB_HOST, ["localhost", "127.0.0.1", "::1"], true)
            && Config::DB_NAME === $argv[3]
            && Config::DB_USERNAME === $argv[4];
        if (!$ok) {
            fwrite(STDERR, "LAB config.php does not match the LAB URL or database. Upgrade stopped.\n");
            exit(1);
        }
    ' -- "$install_dir/config.php" "$domain" "$db_name" "$db_user"
}

# Systemd owns the clocks. Per-task choices live in the app, outside the web server's privileges.
lab_start_timers() {
    lab_guard || return 1
    lab_database_guard || return 1
    systemctl enable --now "$app-sync.timer" "$app-outlook.timer" "$app-notifications.timer" || return 1
}

lab_refresh_mail_defaults() {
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
lab_resume_timers() {
    lab_guard || return 1
    lab_database_guard || return 1
    local timer
    for timer in "${lab_running_timers[@]}"; do
        systemctl start "$timer" || return 1
    done
}

# YunoHost owns the password and sender map. No personal secret or Postfix edits.
# The setting is regenerated into a root-owned file on restore and upgrade.
lab_configure_smtp_identity() (
    set +x
    umask 077
    lab_guard || exit 1
    local directory=/etc/easyappointments-lab peer sender credential temp
    sender="$app@${1:-$domain}"
    peer="$(postconf -h myhostname)" || exit 1
    [[ "$peer" =~ ^[A-Za-z0-9.-]+\.[A-Za-z0-9-]+$ && "$sender" =~ ^easyappointments-lab@[A-Za-z0-9.-]+$ ]] || exit 1
    credential="$(ynh_app_setting_get --key=mail_pwd)" || exit 1
    if [[ ${#credential} -lt 16 || "$credential" == *$'\n'* || "$credential" == *$'\r'* ]]; then
        echo "YunoHost did not provision the LAB mail identity." >&2
        exit 1
    fi
    if [[ "${YNH_APP_ACTION:-}" == upgrade || "${YNH_APP_ACTION:-}" == install ]]; then
        if [[ "$(postmap -q "$sender" hash:/etc/postfix/app_senders_login_maps)" != "$app" ]]; then
            echo "YunoHost SMTP sender map does not match the LAB identity." >&2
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
