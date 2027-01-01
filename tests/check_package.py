"""Static package isolation and scheduler checks; does not need YunoHost."""
import pathlib
import subprocess
import tomllib

root = pathlib.Path(__file__).resolve().parents[1]
manifest = tomllib.loads((root / "manifest.toml").read_text())
assert manifest["id"] == "easyappointments-lab"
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
assert manifest["version"] == "1.6.1~ynh13"
assert manifest["resources"]["sources"]["main"]["url"] == "https://github.com/pandor789/easyappointments/releases/download/ynh-lab-1.6.1-booking-aee2383/ea-lab-aee2383.zip"
assert manifest["resources"]["sources"]["main"]["sha256"] == "bd69b42ddafa730ac21beaae9bb44f2888e3cb5c79e25410e79df8aeacdd8f5f"
config = (root / "conf/config.php").read_text()
assert "__DB_NAME__" in config and "__DB_USER__" in config and "__DB_PWD__" in config
assert "'mail.invalid'" in (root / "conf/email.php").read_text()
common = root / "scripts/_common.sh"
for p in (root / "scripts").iterdir():
    subprocess.run(["bash", "-n", str(p)], check=True)
    if p != common:
        assert "lab_guard" in p.read_text(), p
for env, success in [
    ({"app":"easyappointments", "install_dir":"/var/www/easyappointments", "domain":"rdv.owavi.com"}, False),
    ({"app":"easyappointments-lab", "install_dir":"/var/www/easyappointments", "domain":"lab.invalid"}, False),
    ({"app":"easyappointments-lab", "install_dir":"/var/www/easyappointments-lab", "domain":"rdv.owavi.com"}, False),
    ({"app":"easyappointments-lab", "install_dir":"/var/www/easyappointments-lab", "domain":"lab.invalid"}, True),
]:
    p = subprocess.run(["bash", "-c", 'source "$1"; lab_guard', "test", str(common)], env=env)
    assert (p.returncode == 0) == success
for database, success in [("easyappointments", False), ("easyappointments_lab", True)]:
    p = subprocess.run(["bash", "-c", 'source "$1"; lab_database_guard', "test", str(common)],
                       env={"db_name": database, "db_user": database})
    assert (p.returncode == 0) == success
install = (root / "scripts/install").read_text()
assert "lab_install_workers" in install and "enable --now" not in install
assert "console install" not in install
assert "console migrate fresh" not in (root / "scripts/upgrade").read_text()
for worker, seconds in [("sync", 60), ("notifications", 15), ("outlook", 300)]:
    service = (root / f"conf/{worker}.service").read_text()
    timer = (root / f"conf/{worker}.timer").read_text()
    assert "User=__APP__" in service
    marker = "outlook-approved" if worker == "outlook" else "workers-approved"
    assert f"ConditionPathExists=/etc/yunohost/apps/__APP__/{marker}" in service
    assert f"Unit=__APP__-{worker}.service" in timer
    assert f"OnUnitInactiveSec={seconds}s" in timer
    if worker == "outlook":
        assert "console outlook_sync" in service and "console sync" not in service
assert 'for worker in sync notifications outlook; do' in common.read_text()
assert '/etc/yunohost/apps/$app/outlook-approved' in common.read_text()
print("PACKAGE_ISOLATION_OK: separate identity, database guard, production domain guard, disabled workers, syntax and manifest")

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
    helpers = path / "helpers"
    helpers.write_text(r'''
ynh_print_info() { :; }
ynh_script_progression() { :; }
ynh_backup() { printf '%s\n' "$1" >> "$TEST_TRACE"; }
ynh_restore() { printf '%s\n' "$1" >> "$TEST_TRACE"; }
ynh_mysql_dump_db() { printf 'LAB TEST SQL\n'; }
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
sudo() { printf '%s\n' "$@" > "$TEST_MIGRATION"; }
php8.5() { return 97; }
chmod() { printf '%s\n' "$*" >> "$TEST_MODE"; }
chown() { printf '%s\n' "$*" >> "$TEST_OWNER"; }
pushd() { :; }
popd() { :; }
systemctl() { :; }
rm() { :; }
''')
    env = dict(os.environ, app="easyappointments-lab",
               install_dir="/var/www/easyappointments-lab",
               domain="lab.invalid", db_name="easyappointments_lab",
               db_user="easyappointments_lab", php_version="8.5",
               TEST_HELPERS=str(helpers),
               TEST_TRACE=str(path / "trace"),
               TEST_RESTORED_SQL=str(path / "restored.sql"),
               TEST_SETUP=str(path / "setup"),
               TEST_MIGRATION=str(path / "migration"),
               TEST_MODE=str(path / "mode"),
               TEST_OWNER=str(path / "owner"))
    shutil.copyfile(common, scripts / "_common.sh")
    for action in ("backup", "restore"):
        source = (root / "scripts" / action).read_text()
        assert 'source "$(dirname -- "${BASH_SOURCE[0]}")/_common.sh" || exit 1' in source
        (scripts / action).write_text(source.replace(
            "source /usr/share/yunohost/helpers", 'source "$TEST_HELPERS"'))
        subprocess.run(["bash", "-eu", str(scripts / action)],
                       cwd=archive, env=env, check=True)
    assert (archive / "db.sql").read_text() == "LAB TEST SQL\n"
    assert (path / "restored.sql").read_text() == "LAB TEST SQL\n"
    assert (path / "trace").read_text().splitlines().count(
        "/var/www/easyappointments-lab") == 2
    # Execute the upgrade script with the actual helper signature (not the older
    # ynh_exec_as), and verify the migration runs as the LAB system account.
    source = (root / "scripts" / "upgrade").read_text()
    assert 'ynh_exec_as "$app"' not in source
    (scripts / "upgrade").write_text(source.replace(
        "source /usr/share/yunohost/helpers", 'source "$TEST_HELPERS"'))
    subprocess.run(["bash", "-eu", str(scripts / "upgrade")],
                   cwd=scripts, env=env, check=True)
    command = (path / "migration").read_text().splitlines()
    assert command[:3] == ["-u", "easyappointments-lab", "env"]
    assert command[6:] == [
        "php8.5", "/var/www/easyappointments-lab/index.php", "console", "migrate"]
    assert "--keep=config.php storage/ application/config/email.php" in (
        path / "setup").read_text().splitlines()
    assert "600 /var/www/easyappointments-lab/config.php /var/www/easyappointments-lab/application/config/email.php" in (
        path / "mode").read_text().splitlines()
    assert "easyappointments-lab:easyappointments-lab /var/www/easyappointments-lab/config.php /var/www/easyappointments-lab/application/config/email.php" in (
        path / "owner").read_text().splitlines()
    migration_before = (path / "migration").read_bytes()
    result = subprocess.run(["bash", "-eu", str(scripts / "upgrade")],
                            cwd=scripts, env=dict(env, db_name="easyappointments"))
    assert result.returncode != 0 and (path / "migration").read_bytes() == migration_before
    print("PACKAGE_UPGRADE_HELPERS_21_OK: migration as isolated LAB account and private credentials")
    # Missing common helper must fail before attempting any backup work.
    (scripts / "_common.sh").unlink()
    trace_before = (path / "trace").read_text()
    result = subprocess.run(["bash", str(scripts / "backup")],
                            cwd=archive, env=env)
    assert result.returncode != 0 and (path / "trace").read_text() == trace_before
print("PACKAGE_BACKUP_RESTORE_CWD_OK: actual entrypoints executed from archive directory")
