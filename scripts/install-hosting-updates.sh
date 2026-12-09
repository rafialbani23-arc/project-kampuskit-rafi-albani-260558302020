#!/usr/bin/env bash
set -euo pipefail
umask 077
state=/home/aleezaam/.kampuskit-deploy
for tool in curl git rsync flock crontab composer php; do
    command -v "$tool" >/dev/null || { echo "Perintah belum tersedia: $tool" >&2; exit 1; }
done
mkdir -p "$state"
curl --fail --silent --show-error --location 'https://raw.githubusercontent.com/rafialbani23-arc/project-kampuskit-rafi-albani-260558302020/main/scripts/hosting-update.sh' -o "$state/updater.download"
bash -n "$state/updater.download"
mv "$state/updater.download" "$state/update.sh"
printf 'export PATH=%q\nexport KAMPUSKIT_PHP=%q\n' "$PATH" "$(php -r 'echo PHP_BINARY;')" > "$state/runtime.env"
cat > "$state/run.sh" <<'RUN'
#!/usr/bin/env bash
set -euo pipefail
source /home/aleezaam/.kampuskit-deploy/runtime.env
exec /bin/bash /home/aleezaam/.kampuskit-deploy/update.sh
RUN
# First deployment must succeed before automatic polling is enabled.
/bin/bash "$state/run.sh"
cronfile=$(mktemp "$state/crontab.XXXXXX")
trap 'rm -f "$cronfile"' EXIT
crontab -l > "$cronfile" 2>/dev/null || true
line='*/5 * * * * /bin/bash /home/aleezaam/.kampuskit-deploy/run.sh >> /home/aleezaam/.kampuskit-deploy/update.log 2>&1'
if ! grep -Fq '/home/aleezaam/.kampuskit-deploy/run.sh' "$cronfile"; then
    printf '\n%s\n' "$line" >> "$cronfile"
fi
crontab "$cronfile"
echo 'Selesai. Hosting akan memeriksa pembaruan GitHub setiap 5 menit.'
