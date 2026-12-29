#!/usr/bin/env bash
# Build the image that Render runs and check it over HTTP.
set -euo pipefail

root=$(cd "$(dirname "$0")/../.." && pwd)
image=reversi4colorphp-container-test
# A port other than the default proves that PORT is honoured.
port=10000
cid=''
tmp=$(mktemp -d)
cleanup() {
  [ -z "$cid" ] || docker rm -f "$cid" >/dev/null 2>&1 || true
  rm -rf "$tmp"
}
trap cleanup EXIT

docker build -q -t "$image" "$root" >/dev/null
cid=$(docker run -d --memory 512m -e PORT="$port" -p "127.0.0.1::$port" "$image")
base="http://$(docker port "$cid" "$port" | head -1)"

fail=0
ok() { echo "ok   $1"; }
ng() { echo "FAIL $1" >&2; fail=1; }

ready=0
for _ in $(seq 30); do
  if curl -fsS -m 2 -o /dev/null "$base/" 2>/dev/null; then ready=1; break; fi
  sleep 0.5
done
if [ "$ready" -ne 1 ]; then docker logs "$cid" >&2; ng 'the page does not answer'; exit 1; fi

api="$base/scripts/Controller/index.php"
status() { curl -s -m 10 -o "$tmp/body" -D "$tmp/head" -w '%{http_code}' -b "$tmp/jar" -c "$tmp/jar" "$@"; }
header() { grep -qi "^$1" "$tmp/head"; }

for path in / /js/func.min.js /js/ReversiSetting.min.js /css/bootstrap.min.css /css/theme/Cerulean/bootstrap.min.css /fonts/glyphicons-halflings-regular.woff2 /images/favicon.ico; do
  if [ "$(status "$base$path")" = 200 ]; then ok "serves $path"; else ng "does not serve $path"; fi
done
for path in /README.md /Dockerfile /.git/config /CLAUDE.md /composer.json /scripts/debuglib.php /scripts/Model/Reversi.php /scripts/Test/Test.php /js/ /css/; do
  code=$(status "$base$path")
  case "$code" in 403|404) ok "hides $path" ;; *) ng "$path answered $code" ;; esac
done

# Print how many squares were drawn, and how many of them hold a stone.
drawn() {
  python3 -I -c '
import json, sys
squares, stones = set(), set()
for f in json.load(open(sys.argv[1]))["callbacks"].get("funcs", []):
    if f["func"] == "DrawSingle":
        at = (str(f["param1"]), str(f["param2"]))
        squares.add(at)
        if f["param3"]:
            stones.add(at)
print(len(squares), len(stones))' "$tmp/body" 2>/dev/null || echo error
}
expect() {
  local name=$1 want=$2 code got; shift 2
  code=$(status "$@"); got=$(drawn)
  if [ "$code" = 200 ] && [ "$got" = "$want" ]; then ok "$name"; else ng "$name: answered $code with '$got', expected '$want'"; fi
}
setting=(-d func=setSetting -d 'para[mAssist]=0' -d 'para[mMasuCnt]=8')
expect 'starts a four-player 8x8 game' '64 16' "${setting[@]}" -d 'para[mMode]=1' "$api"
# The move must see the game that the first request stored in the session.
expect 'plays a move in the stored game' '2 2' -d func=reversiPlay -d y=1 -d x=3 "$api"

# With the normal CPU three opponents answer, so more squares change than the two of the player.
status "${setting[@]}" -d 'para[mMode]=0' -d 'para[mType]=1' "$api" >/dev/null
code=$(status -d func=reversiPlay -d y=1 -d x=3 "$api"); got=$(drawn)
if [ "$code" = 200 ] && [ "$got" != error ] && [ "${got#* }" -gt 2 ]; then ok 'the CPU players answer'; else ng "a move against the CPU answered $code with '$got'"; fi

expect 'ignores an impossible board size' '144 16' -d func=setSetting -d 'para[mMasuCnt]=1000' "$api"
expect 'accepts settings that are not a list' '144 16' -d func=setSetting -d para=x "$api"

for args in 'y=abc&x=3' 'y=1&x=-1' 'y=100&x=3' 'y[]=1&x=3' 'x=3'; do
  code=$(status -d func=reversiPlay -d "$args" "$api")
  if [ "$code" = 200 ] && python3 -I -c 'import json,sys; sys.exit(json.load(open(sys.argv[1])) != "パラメータが不正です。")' "$tmp/body"; then ok "refuses the square $args"; else ng "the square $args answered $code"; fi
done

for args in 'func=<script>alert(1)</script>' 'func[]=reset' 'other=1'; do
  code=$(status --data-urlencode "$args" "$api")
  if [ "$code" = 400 ] && ! grep -q '<script' "$tmp/body" && header 'content-type: text/plain'; then ok "refuses $args as plain text"; else ng "$args answered $code"; fi
done

code=$(status -d func=reset -d aj_debug=1 "$api")
if [ "$code" = 200 ] && header 'content-type: application/json' && [ "$(drawn)" = '144 16' ]; then ok 'has no debug output'; else ng "aj_debug answered $code"; fi
if header 'access-control-allow'; then ng 'allows other origins to read replies'; else ok 'does not allow other origins to read replies'; fi
rm -f "$tmp/jar"; status -d func=reset "$api" >/dev/null
if header 'set-cookie:.*httponly' && header 'set-cookie:.*samesite=lax'; then ok 'protects the session cookie'; else ng 'the session cookie lacks HttpOnly or SameSite'; fi
if header 'x-powered-by'; then ng 'names the PHP version'; else ok 'does not name the PHP version'; fi

if [ "$(docker exec "$cid" id -u)" != 0 ]; then ok 'does not run as root'; else ng 'runs as root'; fi
docker logs "$cid" >"$tmp/log" 2>&1
if grep -E 'PHP (Warning|Fatal|Deprecated|Notice|Parse)|\[error\]|\[emerg\]' "$tmp/log" | grep -v 'AH01630\|AH01276'; then ng 'the log has errors'; else ok 'the log has no errors'; fi
exit "$fail"
