"""Static package isolation and scheduler checks; does not need YunoHost."""
import pathlib
import subprocess
import tomllib

root = pathlib.Path(__file__).resolve().parents[1]
manifest = tomllib.loads((root / "manifest.toml").read_text())
assert manifest["resources"]["system_user"]["allow_email"] is True
assert manifest["id"] == "owavirdv"
assert manifest["integration"]["multi_instance"] is False
assert manifest["install"]["init_main_permission"]["default"] == "admins"
assert manifest["resources"]["database"]["type"] == "mysql"
permissions = manifest["resources"]["permissions"]
assert permissions["main"] == {"url": "/"}
assert permissions["calendar_feed"] == {"url": "re:/index[.]php/calendar_feed/read$", "allowed": ["admins"], "show_tile": False, "auth_header": False}
nginx = (root / "conf/nginx.conf").read_text()
assert "location = __PATH__/index.php/calendar_feed/read {" in nginx
assert "access_log off;" in nginx.split("location = __PATH__/index.php/calendar_feed/read {", 1)[1].split("}", 1)[0]
assert "alias __INSTALL_DIR__/index.php;" in nginx.split("location = __PATH__/index.php/calendar_feed/read {", 1)[1].split("}", 1)[0]
assert "php8.5" in manifest["resources"]["apt"]["packages"]
assert manifest["version"] == "1.6.1~ynh34"
assert manifest["resources"]["sources"]["main"]["url"] == "https://github.com/pandor789/easyappointments/releases/download/ynh-lab-1.6.1-calendar-links-f042198/ea-lab-f042198.zip"
assert manifest["resources"]["sources"]["main"]["sha256"] == "54d8c4d2ae8c771d4bd72939c3a26a5b0303e1a71f4d6ed84a6402dceeb3b81c"
config = (root / "conf/config.php").read_text()
assert "__DB_NAME__" in config and "__DB_USER__" in config and "__DB_PWD__" in config
smtp=(root / "conf/email.php").read_text()
assert "127.0.0.1" in smtp and " = 587;" in smtp and " = true;" in smtp and " = 'tls';" in smtp and "mail.invalid" not in smtp
common = root / "scripts/_common.sh"
for p in (root / "scripts").iterdir():
    subprocess.run(["bash", "-n", str(p)], check=True)
    if p != common:
        assert "prod_guard" in p.read_text(), p
for env, success in [
    ({"app":"easyappointments", "install_dir":"/var/www/easyappointments", "domain":"rdv.owavi.com"}, False),
    ({"app":"owavirdv", "install_dir":"/var/www/easyappointments", "domain":"rdv.owavi.com"}, False),
    ({"app":"owavirdv", "install_dir":"/var/www/owavirdv", "domain":"rdv-test.owavi.com"}, False),
    ({"app":"easyappointments-lab","install_dir":"/var/www/easyappointments-lab","domain":"rdv.owavi.com"}, False),
    ({"app":"owavirdv", "install_dir":"/var/www/owavirdv", "domain":"rdv.owavi.com"}, True),
]:
    p = subprocess.run(["bash", "-c", 'source "$1"; prod_guard', "test", str(common)], env=env)
    assert (p.returncode == 0) == success
for database, success in [("easyappointments", False), ("easyappointments_lab", False), ("owavirdv", True)]:
    p = subprocess.run(["bash", "-c", 'source "$1"; prod_database_guard', "test", str(common)],
                       env={"db_name": database, "db_user": database})
    assert (p.returncode == 0) == success
install = (root / "scripts/install").read_text()
assert "prod_install_workers" in install and "prod_start_timers" in install
assert "console install" not in install
assert "console migrate fresh" not in (root / "scripts/upgrade").read_text()
for worker, seconds in [("sync", 60), ("notifications", 15), ("outlook", 300)]:
    service = (root / f"conf/{worker}.service").read_text()
    timer = (root / f"conf/{worker}.timer").read_text()
    assert "User=__APP__" in service
    assert f"console scheduled {worker}" in service and "ConditionPathExists" not in service
    assert f"Unit=__APP__-{worker}.service" in timer
    assert f"OnUnitInactiveSec={seconds}s" in timer
    if worker == "outlook":
        assert "console scheduled outlook" in service and "console sync" not in service
assert 'for worker in sync notifications outlook; do' in common.read_text()
assert '/etc/yunohost/apps/$app/outlook-approved' in common.read_text()
print("PACKAGE_ISOLATION_OK: separate identity, database guard, production domain guard, automatic timers, syntax and manifest")

# YunoHost 12.1 runs backup and restore from the archive data directory, not
# from the scripts directory. Execute the real entrypoints under that layout.
# Stub only the host-specific YunoHost/systemd commands in a disposable copy.
import os
import shutil
import tempfile

with tempfile.TemporaryDirectory(prefix="lab-package-test-") as directory:
    path = pathlib.Path(directory)
    scripts = path / "scripts"
    archive = path / "archive"
    scripts.mkdir()
    archive.mkdir()
    (path / "conf").mkdir()
    shutil.copyfile(root/"conf/production.patch",path/"conf/production.patch")
    helpers = path / "helpers"
    helpers.write_text(r'''
ynh_print_info() { :; }
ynh_die() { exit 1; }
ynh_app_setting_get() { [[ "$1" == "--key=mail_pwd" ]] && printf '%s' "$FAKE_SECRET"; }
postconf() { [[ "$*" == "-h myhostname" ]] && echo "smtp.example.org"; }
postmap() {
    [[ "$*" == "-q owavirdv@rdv.owavi.com hash:/etc/postfix/app_senders_login_maps" ]] || return 1
    echo "${FAKE_MAP:-owavirdv}"
}
install() { mkdir -p "${!#}"; }
ynh_script_progression() { :; }
ynh_backup() { printf '%s\n' "$1" >> "$TEST_TRACE"; }
ynh_restore() { printf '%s\n' "$1" >> "$TEST_TRACE"; }
ynh_mysql_dump_db() { printf 'OWAVI TEST SQL\n'; }
ynh_mysql_db_shell() { cat > "$TEST_RESTORED_SQL"; }
ynh_systemctl() { :; }
ynh_config_add() { :; }
ynh_config_add_nginx() { :; }
ynh_config_add_phpfpm() { :; }
ynh_setup_source() { printf '%s\n' "$@" > "$TEST_SETUP"; }
# Match the documented helper of YunoHost 12.1.46, helpers 2.1. Intercept sudo
# below, so nothing is executed on the host as a different user.
ynh_exec_as_app() {
    sudo -u "$app" env PATH="$PATH" COREPACK_ENABLE_DOWNLOAD_PROMPT="0" NPM_CONFIG_UPDATE_NOTIFIER="false" "$@"
}
sudo() { if [[ "$*" == *" patch --batch "* ]]; then cat >/dev/null; echo patch >> "$TEST_TRACE"; return 0; fi; printf '%s\n' "$@" > "$TEST_MIGRATION"; }
php8.5() { return 97; }
chmod() { printf '%s\n' "$*" >> "$TEST_MODE"; }
chown() { printf '%s\n' "$*" >> "$TEST_OWNER"; }
pushd() { :; }
popd() { :; }
systemctl() {
    printf '%s\n' "$*" >> "$TEST_TRACE"
    case "$1 ${2:-} ${3:-}" in
      "show -p LoadState") echo loaded ;;
      "show -p ActiveState")
        if [[ ${FAIL_INSPECTION:-0} == 1 ]]; then return 1; fi
        if [[ $5 == *-sync.timer || $5 == *-notifications.timer ]]; then echo active; return 0; fi
        if [[ $5 == *-notifications.service && ! -e "$TEST_TRACE.ready" ]]; then
            touch "$TEST_TRACE.ready"
            echo activating
        else
            echo inactive
        fi ;;
    esac
    return 0
}
sleep() { printf 'wait\n' >> "$TEST_TRACE"; }
rm() { :; }
''')
    env = dict(os.environ, app="owavirdv",
               install_dir="/var/www/owavirdv",
               domain="rdv.owavi.com", db_name="owavirdv",
               db_user="owavirdv", php_version="8.5",
               TEST_HELPERS=str(helpers), FAKE_SECRET="fixture-secret-for-lab-only", YNH_APP_ACTION="upgrade",
               TEST_TRACE=str(path / "trace"),
               TEST_RESTORED_SQL=str(path / "restored.sql"),
               TEST_SETUP=str(path / "setup"),
               TEST_MIGRATION=str(path / "migration"),
               TEST_MODE=str(path / "mode"),
               TEST_OWNER=str(path / "owner"))

    # Regression: migrate only the exact old package template. A custom file remains untouched.
    probe = path / "profile/application/config/email.php"
    probe.parent.mkdir(parents=True)
    for payload, replaced in [('<?php defined(\'BASEPATH\') or exit(\'No direct script access allowed\');\n\n// Staging: fail closed until the operator explicitly configures a test SMTP sink.\n$config[\'useragent\'] = \'Easy!Appointments LAB\';\n$config[\'protocol\'] = \'smtp\';\n$config[\'mailtype\'] = \'html\';\n$config[\'smtp_host\'] = \'mail.invalid\';\n$config[\'smtp_port\'] = 2525;\n$config[\'smtp_auth\'] = false;\n$config[\'smtp_crypto\'] = \'\';\n$config[\'smtp_debug\'] = 0;\n$config[\'from_address\'] = \'lab@example.invalid\';\n$config[\'reply_to\'] = \'lab@example.invalid\';\n$config[\'crlf\'] = "\\r\\n";\n$config[\'newline\'] = "\\r\\n";\n',True), ('<?php defined(\'BASEPATH\') or exit(\'No direct script access allowed\');\n\n// YunoHost loopback fallback. The administrator\'s verified profile takes precedence.\n$config[\'useragent\'] = \'Gestionnaire de RDV\';\n$config[\'protocol\'] = \'smtp\';\n$config[\'mailtype\'] = \'html\';\n$config[\'smtp_host\'] = \'127.0.0.1\';\n$config[\'smtp_port\'] = 25;\n$config[\'smtp_auth\'] = false;\n$config[\'smtp_crypto\'] = \'\';\n$config[\'smtp_debug\'] = 0;\n$config[\'from_address\'] = \'\';\n$config[\'reply_to\'] = \'\';\n$config[\'crlf\'] = "\\r\\n";\n$config[\'newline\'] = "\\r\\n";\n',True), ("custom settings",False)]:
        probe.write_text(payload)
        runner = 'source "$1"; ynh_config_add() { cp "$TEMPLATE" "$install_dir/application/config/email.php"; }; prod_refresh_mail_defaults'
        subprocess.run(["bash","-eu","-c",runner,"check",str(common)],check=True,
            env=dict(env,install_dir=str(path/"profile"),TEMPLATE=str(root/"conf/email.php")))
        assert probe.read_text()==(smtp if replaced else payload)
    print("SMTP_TEMPLATE_OK: migrated known placeholder and preserved custom profile")
    isolated = scripts / "_common.sh"
    private = path / "private"
    isolated.write_text(common.read_text().replace("directory=/etc/owavirdv", "directory="+str(private)))
    with isolated.open("a") as helper:
        helper.write("\nprod_publish_assets() { echo publish >> \"$TEST_TRACE\"; }\n")
    assert 'postconf -e' not in common.read_text()
    assert 'postmap -q ' in common.read_text()
    identity = private / 'smtp'
    for overrides,ok in [({},True),({"FAKE_SECRET":"short"},False),({"FAKE_MAP":"different"},False),
                         ({"FAKE_SECRET":"second-disposable-credential"},True)]:
        current=dict(env,**overrides)
        proc=subprocess.run(["bash","-eux","-c",'source "$TEST_HELPERS"; source "$1"; prod_configure_smtp_identity',
            "fixture",str(isolated)],env=current,capture_output=True,text=True)
        assert current["FAKE_SECRET"] not in proc.stdout+proc.stderr
        assert (proc.returncode==0)==ok,proc.stderr
        if ok:
            assert identity.read_text().splitlines()==["owavirdv@rdv.owavi.com","smtp.example.org",current["FAKE_SECRET"]]
            assert "0640 " in (path / "mode").read_text()
            assert "root:owavirdv " in (path / "owner").read_text()
        else:
            assert identity.read_text().splitlines()[2]==env["FAKE_SECRET"]
    identity.unlink()
    print("SMTP_IDENTITY_PACKAGE_OK application setting, mapping, rotation, permissions, no secret in trace")
    for action in ("backup", "restore"):
        source = (root / "scripts" / action).read_text()
        assert 'source "$(dirname -- "${BASH_SOURCE[0]}")/_common.sh" || exit 1' in source
        (scripts / action).write_text(source.replace(
            "source /usr/share/yunohost/helpers", 'source "$TEST_HELPERS"'))
        subprocess.run(["bash", "-eu", str(scripts / action)],
                       cwd=archive, env=env, check=True)
    assert identity.read_text().splitlines()[2]==env["FAKE_SECRET"]
    assert (archive / "db.sql").read_text() == "OWAVI TEST SQL\n"
    assert (path / "restored.sql").read_text() == "OWAVI TEST SQL\n"
    assert (path / "trace").read_text().splitlines().count(
        "/var/www/owavirdv") == 2
    # Execute the upgrade script with the actual helper signature (not the older
    # ynh_exec_as), and verify the migration runs as the OWAVI system account.
    source = (root / "scripts" / "upgrade").read_text()
    assert 'ynh_exec_as "$app"' not in source
    (scripts / "upgrade").write_text(source.replace(
        "source /usr/share/yunohost/helpers", 'source "$TEST_HELPERS"'))
    subprocess.run(["bash", "-eu", str(scripts / "upgrade")],
                   cwd=scripts, env=env, check=True)
    trace = (path / "trace").read_text().splitlines()
    assert "patch" in trace and trace.index("patch") < trace.index("publish")
    resume = trace[trace.index('wait'):]
    assert [line for line in resume if line.startswith('start ')]==['start owavirdv-sync.timer','start owavirdv-notifications.timer']
    assert not any(line.startswith(('enable ','disable ')) for line in resume)
    print("TIMER_PRESERVATION_OK: active timers restored, inactive Outlook untouched")
    assert trace.count('wait') == 1, trace
    before_wait = trace[:trace.index('wait')]
    for worker in ('notifications','sync','outlook'):
        assert 'stop owavirdv-'+worker+'.timer' in before_wait
    assert not any(line.startswith('stop ') for line in trace[trace.index('wait'):])
    assert trace.count('show -p ActiveState --value owavirdv-notifications.service') == 2
    print("OWAVI_DRAIN_OK: all timers stopped before waiting for a simulated active mail handoff")
    command = (path / "migration").read_text().splitlines()
    assert command[:3] == ["-u", "owavirdv", "env"]
    assert command[6:] == [
        "php8.5", "/var/www/owavirdv/index.php", "console", "migrate"]
    assert "--keep=config.php storage/ application/config/email.php" in (
        path / "setup").read_text().splitlines()
    assert "600 /var/www/owavirdv/config.php /var/www/owavirdv/application/config/email.php" in (
        path / "mode").read_text().splitlines()
    assert "owavirdv:owavirdv /var/www/owavirdv/config.php /var/www/owavirdv/application/config/email.php" in (
        path / "owner").read_text().splitlines()
    sentinel = path / "setup-refused"
    failed = subprocess.run(["bash","-eu",str(scripts / "upgrade")],cwd=scripts,
        env=dict(env, FAIL_INSPECTION="1",TEST_SETUP=str(sentinel)))
    assert failed.returncode != 0 and not sentinel.exists()
    migration_before = (path / "migration").read_bytes()
    result = subprocess.run(["bash", "-eu", str(scripts / "upgrade")],
                            cwd=scripts, env=dict(env, db_name="easyappointments"))
    assert result.returncode != 0 and (path / "migration").read_bytes() == migration_before
    print("PACKAGE_UPGRADE_HELPERS_21_OK: migration as isolated OWAVI account and private credentials")
    # Missing common helper must fail before attempting any backup work.
    (scripts / "_common.sh").unlink()
    trace_before = (path / "trace").read_text()
    result = subprocess.run(["bash", str(scripts / "backup")],
                            cwd=archive, env=env)
    assert result.returncode != 0 and (path / "trace").read_text() == trace_before
    (scripts / "_common.sh").write_text(common.read_text().replace("directory=/etc/owavirdv", "directory="+str(private)))
    with isolated.open("a") as helper:
        helper.write("\nprod_publish_assets() { echo publish >> \"$TEST_TRACE\"; }\n")
    (scripts / "install").write_text(install.replace("source /usr/share/yunohost/helpers",'source "$TEST_HELPERS"'))
    for domain,perm,success in [("rdv-test.owavi.com","admins",False),("rdv.owavi.com","visitors",False),("rdv.owavi.com","admins",True)]:
        trace_before = (path/"trace").read_text()
        result=subprocess.run(["bash","-eu",str(scripts/"install")],cwd=archive,
            env=dict(env,YNH_APP_ACTION="install",domain=domain,init_main_permission=perm))
        assert (result.returncode==0)==success
        if not success: assert (path/"trace").read_text()==trace_before
        else: assert (path/"trace").read_text().endswith("enable --now owavirdv-sync.timer owavirdv-outlook.timer owavirdv-notifications.timer\n")
print("PACKAGE_BACKUP_RESTORE_CWD_OK: actual entrypoints executed from archive directory")

# Verify the exact PHP preflight directly against disposable copies of the package template.
# No live database, mail, app bootstrap or YunoHost service are involved.
import shutil
import sys
upgrade = (root / "scripts/upgrade").read_text()
check = "prod_check_kept_config || exit 1"
assert upgrade.index(check) < upgrade.index("prod_drain_for_upgrade")
assert upgrade.index("ynh_setup_source") < upgrade.rindex(check) < upgrade.index("console migrate")
php = shutil.which("php")
if not php and "--require-php" in sys.argv:
    raise RuntimeError("The live configuration fixture requires PHP CLI")
if php:
    with tempfile.TemporaryDirectory(prefix="lab-config-fixture-") as workdir:
        template = config.replace("__DOMAIN__", "rdv.owavi.com").replace("__DB_NAME__", "owavirdv").replace("__DB_USER__", "owavirdv").replace("__DB_PWD__", "mock-password-never-print")
        fixture = pathlib.Path(workdir) / "config.php"
        for change, expected in [(None, True), (("rdv.owavi.com", "rdv-test.owavi.com"), False),
                (("localhost", "remote.invalid"), False),
                (("DB_NAME = 'owavirdv'", "DB_NAME = 'easyappointments'"), False),
                (("DB_USERNAME = 'owavirdv'", "DB_USERNAME = 'easyappointments'"), False)]:
            data = template.replace(*change) if change else template
            fixture.write_text(data)
            result = subprocess.run(["bash", "-eu", "-c",
                'source "$1"; ynh_exec_as_app() { "$@"; }; prod_check_kept_config', "test", str(common)],
                capture_output=True, env=dict(os.environ, domain="rdv.owavi.com", db_name="owavirdv",
                db_user="owavirdv", php_version="", install_dir=workdir))
            assert (result.returncode == 0) == expected
            assert b"mock-password-never-print" not in result.stderr + result.stdout
        print("OWAVI_KEPT_CONFIG_OK: URL, local host, database and SQL user checked before migration")
