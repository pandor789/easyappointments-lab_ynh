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
    for worker in sync notifications outlook; do
        load=$(systemctl show -p LoadState --value "$app-$worker.timer" 2>/dev/null) || true
        case "$load" in
            not-found) continue ;;
            loaded) systemctl disable --now "$app-$worker.timer" || return 1 ;;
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
    local mail_file="$install_dir/application/config/email.php"
    # Replace only the byte-identical disabled template previously shipped by this package.
    # An administrator's hand-written file must survive upgrades without being executed as root.
    if [[ -f "$mail_file" && ! -L "$mail_file" ]] &&
        [[ "$(sha256sum -- "$mail_file" | cut -d' ' -f1)" == d0634940d45058dd02612e280c48a4ad51af40df38b093f8b094cd12ec13fec5 ]]; then
        ynh_config_add --template="email.php" --destination="$mail_file" || return 1
    fi
}
