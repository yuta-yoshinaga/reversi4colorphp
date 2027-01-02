# Reversi4colorPHP

[![CI](https://github.com/yuta-yoshinaga/reversi4colorphp/actions/workflows/ci.yml/badge.svg?branch=develop)](https://github.com/yuta-yoshinaga/reversi4colorphp/actions/workflows/ci.yml)
[![Release](https://img.shields.io/github/v/release/yuta-yoshinaga/reversi4colorphp)](https://github.com/yuta-yoshinaga/reversi4colorphp/releases)
[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)

ブラウザで遊べる 4 色のリバーシです。黒、白、青、赤の 4 人で石を取り合います。ルールの判定と CPU の思考は、PHP で書いたサーバーが行います。

**[遊んでみる](https://reversi4colorphp.onrender.com/)**（しばらくアクセスがないとサーバーが止まるため、最初の表示に時間がかかることがあります）

<img src="docs/images/board.png" alt="対局中の画面" width="480">

## できること

- 3 人の CPU との対戦（弱い・普通・やや強い・強い、プレイヤー 1〜4 を選択）と、1 台での四人対戦
- 6×6 から 16×16 までの盤
- 置ける場所と、裏返せる石の数の表示（アシスト）
- 「待った」と、棋譜、最後に置かれた石の印の表示
- CPU の強さごとの戦績（待ったを使った対局は数えません）
- キーボードでの操作（盤の上では矢印キーで動き、Enter で石を置きます）
- ゲームの速さと、終了時のアニメーションの切り替え
- 石、マス、枠線の色と、テーマの変更

設定と戦績はブラウザに保存されます。ページを再読み込みしても、続きから遊べます。

## ルール

- 相手の石を自分の石で挟むと、裏返して自分の色にできます。挟む石は、何色が混ざっていてもかまいません。
- プレイヤー 1（黒）、2（白）、3（青）、4（赤）の順に打ちます。置ける場所がない人の番は飛ばします。
- 誰も置けなくなったら終わりです。石が一番多い人が勝ちです。
- 石の数が一番多い人が 2 人以上いれば、その人たちの引き分けです。

## 動かし方

```sh
git clone https://github.com/yuta-yoshinaga/reversi4colorphp.git
cd reversi4colorphp
```

PHP がある場合は、次のコマンドで起動します。動作は PHP 8.4 と 8.5 で確認しています。

```sh
php -S 127.0.0.1:8080
```

Docker を使う場合は、次のコマンドで起動します。

```sh
docker build -t reversi4colorphp .
docker run --rm -p 127.0.0.1:8080:8080 reversi4colorphp
```

どちらもリポジトリの直下で実行し、<http://127.0.0.1:8080/> を開きます。`php -S` は手元で遊ぶための起動方法です。

## 仕組み

ブラウザは、押されたマスの座標をサーバーに送ります。サーバーは石を置けるかを判定し、CPU の手まで進めて、描画の指示を JSON で返します。強い CPU は、乱数で最後まで打つ試し打ちの勝率で手を選びます。対局の状態は PHP のセッションに保存します。手順も Cookie に残し、セッションが消えたときはそこから対局を戻します。

| 場所 | 役割 |
|---|---|
| `index.html`、`manifest.json`、`js/`、`css/`、`images/`、`fonts/` | [reversigo](https://github.com/yuta-yoshinaga/reversigo) から取り込む画面 |
| `scripts/Controller/index.php` | リクエストの入口 |
| `scripts/Controller/` のほかのファイル | リクエストの解釈、対局の操作、JSON への変換、セッションの保存 |
| `scripts/Model/ReversiPlay.php` | 対局の進行と CPU（弱い・普通） |
| `scripts/Model/ReversiSearch.php` | CPU の試し打ち（やや強い・強い） |
| `scripts/Model/Reversi.php` | 盤とルール |
| `scripts/Test/` | テスト |

クラスと関数の説明は [API ドキュメント](https://yuta-yoshinaga.github.io/reversi4colorphp/) で読めます。`develop` にマージするたびに更新されます。

## ほかの版

2 色のリバーシは、いろいろな言語で作っています。

[PHP](https://github.com/yuta-yoshinaga/reversiphp) ／ [Go](https://github.com/yuta-yoshinaga/reversigo) ／ [Rust](https://github.com/yuta-yoshinaga/reversirust) ／ [Zig](https://github.com/yuta-yoshinaga/reversizig) ／ [Kotlin](https://github.com/yuta-yoshinaga/reversikotlin) ／ [Swift](https://github.com/yuta-yoshinaga/reversiswift) ／ [Haskell](https://github.com/yuta-yoshinaga/reversihaskell) ／ [Elixir](https://github.com/yuta-yoshinaga/reversielixir) ／ [Ruby](https://github.com/yuta-yoshinaga/reversiruby) ／ [Python](https://github.com/yuta-yoshinaga/ReversiPython) ／ [Java](https://github.com/yuta-yoshinaga/reversijava) ／ [Spring Boot](https://github.com/yuta-yoshinaga/reversispring) ／ [Node.js](https://github.com/yuta-yoshinaga/reversinodejs) ／ [ASP.NET Core](https://github.com/yuta-yoshinaga/ReversiAspDotNetCore) ／ [C](https://github.com/yuta-yoshinaga/reversic) ／ [C++](https://github.com/yuta-yoshinaga/reversicplusplus) ／ [D](https://github.com/yuta-yoshinaga/reversid) ／ [Objective-C](https://github.com/yuta-yoshinaga/reversiobjectivec) ／ [COBOL](https://github.com/yuta-yoshinaga/reversicobol)

4 色のリバーシには、[Java](https://github.com/yuta-yoshinaga/reversi4colorjava) の版もあります。

PC に入れて遊ぶアプリもあります。

2 色: [Electron（Windows・Mac・Linux）](https://github.com/yuta-yoshinaga/electron_reversi) ／ [WPF（Windows）](https://github.com/yuta-yoshinaga/reversiwpf) ／ [Windows Forms（Windows）](https://github.com/yuta-yoshinaga/reversiform)

4 色: [Electron（Windows・Mac・Linux）](https://github.com/yuta-yoshinaga/electron_reversi4color) ／ [WPF（Windows）](https://github.com/yuta-yoshinaga/reversi4colorwpf) ／ [Windows Forms（Windows）](https://github.com/yuta-yoshinaga/reversi4colorform)

## 開発

| コマンド | 内容 |
|---|---|
| `bash .claude/scripts/composer.sh install` | PHPUnit のインストール（初回のみ） |
| `bash .claude/scripts/run-tests.sh` | テスト |
| `bash .claude/scripts/coverage.sh` | 行カバレッジ（80% 未満で失敗） |
| `bash .claude/scripts/lint.sh` | PHP の構文チェック |
| `bash .claude/scripts/shared-page.sh check` | reversigo から取り込んだ画面の確認 |
| `bash .claude/scripts/container-test.sh` | コンテナの動作確認（Docker が必要） |

テストと構文チェックは、PHP がなければ Docker で動きます。その場合は、先に `docker pull php:8.5-cli-alpine` と `docker pull composer:2` を実行してください。詳しくは [CLAUDE.md](CLAUDE.md) を見てください。

画面は [reversigo](https://github.com/yuta-yoshinaga/reversigo) のコピーです。修正は reversigo で行います。新しい版は週 1 回自動で Pull Request になり、人がマージします。

変更は `develop` 向けの Pull Request で送ってください。

`master` に反映すると、[本番環境](https://reversi4colorphp.onrender.com/) が更新され、タグと [Release](https://github.com/yuta-yoshinaga/reversi4colorphp/releases) が自動で作られます。

## コントリビューション

コントリビューション歓迎です！手順は [CONTRIBUTING.md](CONTRIBUTING.md) を参照してください。

1. Fork する
2. `develop` からブランチを作る (`git switch -c feat/amazing-feature`)
3. コミットする (`git commit -m 'feat: add amazing feature'`)
4. push する (`git push origin feat/amazing-feature`)
5. `develop` へ Pull Request を送る

## ライセンス

[MIT](LICENSE)

同梱しているライブラリは、それぞれのライセンスに従います。
