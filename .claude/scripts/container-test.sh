#!/usr/bin/env bash
# Build the image that Render runs and check it over HTTP.
set -euo pipefail

root=$(cd "$(dirname "$0")/../.." && pwd)
image=reversi4colorphp-container-test
# A port other than the default proves that PORT is honoured.
port=10000
version=0123456789abcdef0123456789abcdef01234567
cid=''
tmp=$(mktemp -d)
cleanup() {
  [ -z "$cid" ] || docker rm -f "$cid" >/dev/null 2>&1 || true
  rm -rf "$tmp"
}
trap cleanup EXIT

docker build -q -t "$image" "$root" >/dev/null
cid=$(docker run -d --memory 512m -e PORT="$port" -e RENDER_GIT_COMMIT="$version" -p "127.0.0.1::$port" "$image")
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

if [ "$(curl -fsS -D "$tmp/version-head" "$base/version")" = "$version" ] && \
  grep -qi '^content-type: text/plain; charset=utf-8' "$tmp/version-head" && \
  grep -qi '^cache-control: no-store' "$tmp/version-head" && \
  grep -qi '^x-content-type-options: nosniff' "$tmp/version-head" && \
  ! grep -qi '^set-cookie:' "$tmp/version-head"; then
  ok 'serves the runtime commit from /version without a cookie'
else
  ng '/version does not return the runtime commit and required headers'
fi

for path in / /manifest.json /js/func.js /js/markup.js /js/ReversiSetting.js /css/bootstrap.min.css /css/style.css /css/theme/Cerulean/bootstrap.min.css "/fonts/$(ls "$root/fonts" | head -n 1)" /images/favicon.ico /images/icon-192.png; do
  if [ "$(status "$base$path")" = 200 ]; then ok "serves $path"; else ng "does not serve $path"; fi
done
if [ "$(status "$base/")" = 200 ] && grep -Fq "Reversi.start('#reversi', { players: 4," "$tmp/body"; then ok 'page starts the four-player client'; else ng 'page does not start the four-player client'; fi
for path in /README.md /Dockerfile /.git/config /CLAUDE.md /scripts/Model/Reversi.php /scripts/Controller/ReversiSession.php /scripts/Controller/GameCookie.php /scripts/Test/ReversiTest.php /js/ /css/ /composer.json /composer.lock /phpunit.xml /vendor/autoload.php; do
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

# Every CPU strength must answer in a four-player 8x8 game.
for cpu_type in 0 1 2 3; do
  status "${setting[@]}" -d 'para[mMode]=0' -d "para[mType]=$cpu_type" "$api" >/dev/null
  code=$(status -d func=reversiPlay -d y=1 -d x=3 "$api"); got=$(drawn)
  if [ "$code" = 200 ] && [ "$got" != error ] && [ "${got#* }" -gt 2 ]; then ok "the CPU type $cpu_type answers"; else ng "the CPU type $cpu_type answered $code with '$got'"; fi
done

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

# Print the attributes of a cookie in the last reply, in lower case, without its value.
cookie() { tr -d '\r' <"$tmp/head" | sed -n "s/^Set-Cookie: $1=[^;]*; //Ip" | tr '[:upper:]' '[:lower:]'; }
# Print the parameters of the last event with this name.
event() { python3 -I -c 'import json,sys; print([[str(f.get("param%d" % i, "")) for i in (1, 2)] for f in json.load(open(sys.argv[1]))["callbacks"].get("funcs", []) if f["func"] == sys.argv[2]][-1])' "$tmp/body" "$1" 2>/dev/null || echo none; }

rm -f "$tmp/jar"
for func in reset redraw undo 'reversiPlay&y=1&x=3'; do
  code=$(status -d "func=$func" "$api")
  if [ "$code" = 409 ] && [ -z "$(cookie reversi-game)" ]; then ok "$func without a game answers 409"; else ng "$func without a game answered $code"; fi
done
status "${setting[@]}" -d 'para[mMode]=1' "$api" >/dev/null
status -d func=reversiPlay -d y=1 -d x=3 "$api" >/dev/null
if [ "$(event Moves)" = "['1d2', '1']" ] && [ "$(event LastMove)" = "['1', '3']" ]; then ok 'names the moves and the last move'; else ng "Moves $(event Moves), LastMove $(event LastMove)"; fi
case "$(cookie reversi-game)" in *path=/scripts/controller/index.php*httponly*samesite=lax*) ok 'protects the game cookie' ;; *) ng "game cookie: $(cookie reversi-game)" ;; esac
case "$(cookie reversi-game)" in *secure*) ng 'the game cookie is Secure over HTTP' ;; *) ok 'the game cookie works over HTTP' ;; esac

# A restart loses the session. The game cookie alone must bring the game back.
game=$(tr -d '\r' <"$tmp/head" | sed -n 's/^Set-Cookie: \(reversi-game=[^;]*\);.*/\1/Ip')
rm -f "$tmp/jar"
expect 'the game cookie restores the board' '64 17' -H "Cookie: $game" -d func=redraw "$api"
if [ "$(event Moves)" = "['1d2', '1']" ]; then ok 'the game cookie restores the moves'; else ng "restored Moves $(event Moves)"; fi
expect 'undo takes the move back' '64 16' -d func=undo "$api"
rm -f "$tmp/jar"
code=$(status -H 'Cookie: reversi-game=damaged' -d func=redraw "$api")
if [ "$code" = 409 ]; then ok 'a damaged game cookie answers 409'; else ng "a damaged game cookie answered $code"; fi

# Render ends TLS in front of the container.
rm -f "$tmp/jar"
status -H 'X-Forwarded-Proto: https' "${setting[@]}" "$api" >/dev/null
for name in PHPSESSID reversi-game; do
  case "$(cookie "$name")" in *secure*) ok "$name is Secure over HTTPS" ;; *) ng "$name over HTTPS: $(cookie "$name")" ;; esac
done

for from in 'Sec-Fetch-Site: cross-site' 'Origin: https://foreign.example'; do
  rm -f "$tmp/jar"
  code=$(status -H "$from" "${setting[@]}" "$api")
  if [ "$code" = 403 ] && ! header 'set-cookie'; then ok "refuses $from"; else ng "$from answered $code"; fi
done
for from in 'Sec-Fetch-Site: same-origin' "Origin: $base"; do
  code=$(status -H "$from" "${setting[@]}" "$api")
  if [ "$code" = 200 ]; then ok "allows $from"; else ng "$from answered $code"; fi
done

if [ "$(docker exec "$cid" id -u)" != 0 ]; then ok 'does not run as root'; else ng 'runs as root'; fi
docker logs "$cid" >"$tmp/log" 2>&1
if grep -E 'PHP (Warning|Fatal|Deprecated|Notice|Parse)|\[error\]|\[emerg\]' "$tmp/log" | grep -v 'AH01630\|AH01276'; then ng 'the log has errors'; else ok 'the log has no errors'; fi
exit "$fail"
