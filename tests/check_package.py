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
assert "php8.5" in manifest["resources"]["apt"]["packages"]
assert manifest["version"] == "1.6.1~ynh3"
assert manifest["resources"]["sources"]["main"]["url"] == "https://github.com/pandor789/easyappointments/releases/download/ynh-lab-1.6.1-baikal-central-529d197/ea-lab-529d197.zip"
assert manifest["resources"]["sources"]["main"]["sha256"] == "110f0305b0743bd3aa4cd02d055c9115086a2b36ac3f110a50b9addb2271f975"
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
for worker, seconds in [("sync", 60), ("notifications", 15)]:
    service = (root / f"conf/{worker}.service").read_text()
    timer = (root / f"conf/{worker}.timer").read_text()
    assert "User=__APP__" in service
    assert "ConditionPathExists=/etc/yunohost/apps/__APP__/workers-approved" in service
    assert f"OnUnitInactiveSec={seconds}s" in timer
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
systemctl() { :; }
rm() { :; }
''')
    env = dict(os.environ, app="easyappointments-lab",
               install_dir="/var/www/easyappointments-lab",
               domain="lab.invalid", db_name="easyappointments_lab",
               db_user="easyappointments_lab", php_version="8.5",
               TEST_HELPERS=str(helpers),
               TEST_TRACE=str(path / "trace"),
               TEST_RESTORED_SQL=str(path / "restored.sql"))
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
    # Missing common helper must fail before attempting any backup work.
    (scripts / "_common.sh").unlink()
    trace_before = (path / "trace").read_text()
    result = subprocess.run(["bash", str(scripts / "backup")],
                            cwd=archive, env=env)
    assert result.returncode != 0 and (path / "trace").read_text() == trace_before
print("PACKAGE_BACKUP_RESTORE_CWD_OK: actual entrypoints executed from archive directory")
