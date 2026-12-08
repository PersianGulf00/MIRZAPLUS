#!/usr/bin/env bash
set -euo pipefail

repo_root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
# Load the real, self-contained helper without executing the installer.
source <(sed -n '/^apt_process_pids() {/,/^}/p' "$repo_root/install.sh")
if ! declare -F apt_process_pids >/dev/null; then
    echo "Could not load apt_process_pids from install.sh." >&2
    exit 1
fi

proc_root="$(mktemp -d)"
trap 'rm -rf "$proc_root"' EXIT

make_proc() {
    local pid="$1" comm="$2" arg
    shift 2
    mkdir -p "$proc_root/$pid"
    printf '%s\n' "$comm" > "$proc_root/$pid/comm"
    : > "$proc_root/$pid/cmdline"
    for arg in "$@"; do
        printf '%s\0' "$arg" >> "$proc_root/$pid/cmdline"
    done
}

# Actual package-manager processes must still be detected.
make_proc 100 apt /usr/bin/apt install curl
make_proc 110 apt-get /usr/bin/apt-get update
make_proc 111 dpkg /usr/bin/dpkg --configure -a
make_proc 120 apt.systemd.dai /usr/lib/apt/apt.systemd.daily upgrade
make_proc 121 sh /bin/sh /usr/lib/apt/apt.systemd.daily update
make_proc 231 unattended-upgr /usr/bin/python3 /usr/share/unattended-upgrades/unattended-upgrade --download-only

# Regression: this shutdown waiter has the same truncated comm as the real
# unattended-upgrade, but it is not an apt/dpkg operation and must be ignored.
make_proc 788 unattended-upgr /usr/bin/python3 /usr/share/unattended-upgrades/unattended-upgrade-shutdown --wait-for-signal

# Names mentioned only inside options or unrelated Python processes are not jobs.
make_proc 130 python3 /usr/bin/python3 --version
make_proc 131 python3 /usr/bin/python3 --description=/usr/share/unattended-upgrades/unattended-upgrade

actual="$(apt_process_pids "$proc_root")"
expected=$'100\n110\n111\n120\n121\n231'
if [[ "$actual" != "$expected" ]]; then
    printf 'apt_process_pids returned an unexpected PID list.\nExpected:\n%s\nActual:\n%s\n' "$expected" "$actual" >&2
    exit 1
fi

echo "APT process detection tests passed."
