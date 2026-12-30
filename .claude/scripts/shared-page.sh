#!/usr/bin/env bash
set -euo pipefail

root=${SHARED_PAGE_ROOT:-$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)}
version_file="$root/.claude/scripts/shared-page.version"
source_dirs=(js css images fonts)
usage() { echo "usage: shared-page.sh sync <tag> | check" >&2; exit 2; }
[[ $# -ge 1 ]] || usage
command=$1
case "$command" in
  sync) [[ $# -eq 2 ]] || usage; requested_tag=$2; [[ $requested_tag =~ ^v[0-9]+\.[0-9]+\.[0-9]+$ ]] || { echo "invalid tag: $requested_tag" >&2; exit 1; } ;;
  check) [[ $# -eq 1 ]] || usage ;;
  *) usage ;;
esac
temp=$(mktemp -d)
trap 'rm -rf "$temp"' EXIT
if [[ -n ${SHARED_PAGE_SOURCE:-} ]]; then
  source_root=$SHARED_PAGE_SOURCE
else
  if [[ $command == sync ]]; then source_tag=$requested_tag
  else
    [[ -f $version_file ]] || { echo "missing $version_file" >&2; exit 1; }
    IFS= read -r source_tag < "$version_file" || true
    [[ $source_tag =~ ^v[0-9]+\.[0-9]+\.[0-9]+$ ]] || { echo "invalid tag in $version_file" >&2; exit 1; }
  fi
  archive="$temp/source.tar.gz"
  curl -fsSL --retry 5 --retry-all-errors --max-time 60 "https://github.com/yuta-yoshinaga/reversigo/archive/refs/tags/$source_tag.tar.gz" -o "$archive"
  mkdir "$temp/archive"
  tar -xzf "$archive" -C "$temp/archive"
  source_root=$(find "$temp/archive" -mindepth 1 -maxdepth 1 -type d -print -quit)/public
fi
for entry in "$source_root"/.[!.]* "$source_root"/..?* "$source_root"/*; do
  [[ -e $entry || -L $entry ]] || continue
  name=${entry##*/}
  if [[ $name != index.html && $name != manifest.json && ! " ${source_dirs[*]} " =~ " $name " ]]; then
    echo "unknown entry in source: $name" >&2; exit 1
  fi
done
for name in "${source_dirs[@]}"; do [[ -d "$source_root/$name" ]] || { echo "missing source $name" >&2; exit 1; }; done
[[ -f "$source_root/index.html" ]] || { echo "missing source index.html" >&2; exit 1; }
[[ -f "$source_root/manifest.json" ]] || { echo "missing source manifest.json" >&2; exit 1; }
if [[ $command == sync ]]; then
  index_tag=$requested_tag
else
  [[ -f $version_file ]] || { echo "missing $version_file" >&2; exit 1; }
  IFS= read -r index_tag < "$version_file" || true
  [[ $index_tag =~ ^v[0-9]+\.[0-9]+\.[0-9]+$ ]] || { echo "invalid tag in $version_file" >&2; exit 1; }
fi
python3 -I - "$source_root/index.html" "$temp/index.html" "$index_tag" <<'PY'
import pathlib
import re
import sys

source = pathlib.Path(sys.argv[1]).read_bytes()
tag = sys.argv[3].encode()
lines = source.splitlines(keepends=True)
old = b"        Reversi.start('#reversi');"
new = b"        Reversi.start('#reversi', { players: 4, url: './scripts/Controller/index.php', para: 'fields', storage: 'php4color', dialect: 'legacy', features: ['resume', 'redraw', 'undo', 'changeSettings', 'Moves', 'GameResult', 'Type3'] });"
count = sum(line.rstrip(b"\r\n") == old for line in lines)
if count != 1:
    raise SystemExit(f"expected one startup line, found {count}")
for i, line in enumerate(lines):
    if line.rstrip(b"\r\n") == old:
        lines[i] = new + (b"\r\n" if line.endswith(b"\r\n") else b"\n" if line.endswith(b"\n") else b"")
        break
text = b"".join(lines)
text, count = re.subn(rb'(property="og:image" content=")https://reversigo\.onrender\.com', rb'\1https://reversi4colorphp.onrender.com', text)
if count != 1:
    raise SystemExit(f"expected one og:image host, found {count}")
for old, replacement, label, expected in (
    (b"<title>Reversi</title>", b"<title>Reversi4Color</title>", "title", 1),
    (b'property="og:title" content="Reversi"', b'property="og:title" content="Reversi4Color"', "og:title", 1),
    ('CPU や友だちと遊べるリバーシ。'.encode(), '4 色の石で競うリバーシ。CPU や友だちと遊べます。'.encode(), "description", 2),
):
    count = text.count(old)
    if count != expected:
        raise SystemExit(f"expected {expected} {label} occurrence(s), found {count}")
    text = text.replace(old, replacement)
pattern = rb'((?:src|href)="\./(?:js/[^"/]+\.js|css/[^"/]+\.css))("(?:\s|>))'
refs = list(re.finditer(pattern, text))
js = sum(b"./js/" in match.group(1) for match in refs)
css = sum(b"./css/" in match.group(1) for match in refs)
if not js or not css or len(refs) != text.count(b'"./js/') + text.count(b'"./css/'):
    raise SystemExit(f"expected js and css references of a known form, found js={js} css={css}")
text = re.sub(pattern, lambda match: match.group(1) + b"?v=" + tag + match.group(2), text)
if b"reversigo.onrender.com" in text:
    raise SystemExit("reversigo.onrender.com remains in rewritten index.html")
pathlib.Path(sys.argv[2]).write_bytes(text)
PY
stage="$temp/page"
mkdir "$stage"
for name in "${source_dirs[@]}"; do cp -a "$source_root/$name" "$stage/$name"; done
cp "$temp/index.html" "$stage/index.html"
cp "$source_root/manifest.json" "$stage/manifest.json"
if [[ $command == sync ]]; then
  for name in "${source_dirs[@]}"; do rm -rf "$root/$name"; cp -a "$stage/$name" "$root/$name"; done
  cp "$stage/index.html" "$root/index.html"
  cp "$stage/manifest.json" "$root/manifest.json"
  printf '%s\n' "$requested_tag" > "$version_file"
  echo "the page matches reversigo $requested_tag"
  exit 0
fi
[[ -f $version_file ]] || { echo "missing $version_file" >&2; exit 1; }
IFS= read -r tag < "$version_file" || true
[[ $tag =~ ^v[0-9]+\.[0-9]+\.[0-9]+$ ]] || { echo "invalid tag in $version_file" >&2; exit 1; }
status=0
ln -s "$stage" "$temp/expected"
ln -s "$root" "$temp/actual"
for name in "${source_dirs[@]}"; do if ! (cd "$temp" && diff -rq -- "expected/$name" "actual/$name") >&2; then status=1; fi; done
for name in index.html manifest.json; do
  if ! cmp -s "$stage/$name" "$root/$name"; then
    diff -u --label="expected/$name" --label="actual/$name" "$stage/$name" "$root/$name" >&2 || true
    status=1
  fi
done
if [[ $status -eq 0 ]]; then echo "the page matches reversigo $tag"; fi
exit "$status"
