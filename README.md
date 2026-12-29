# Reversi4colorPHP
リバーシアルゴリズムをPHPで実装

## Description
リバーシのアルゴリズムをPHPで実装したプロジェクトです。
フロントエンドからクリックされたマスの座標を通知されると、そのマスに置けるか否か、置いた結果のマス状況などをレスポンスするようにサーバーサイドが実装されています。
マスの状況はセッションに保存されており、フロントエンドのGUI設定などはWeb Storageに保存されて、ゲーム開始時にフロントエンドからサーバーへ通知されます。

[遊んでみる](https://reversi4colorphp.onrender.com/)（しばらくアクセスがないと停止し、最初の表示に時間がかかります。対局は再配備や15分間の無通信で消えます。）

## Usage
### Install
```sh
git clone https://github.com/yuta-yoshinaga/reversi4colorphp.git
cd reversi4colorphp
```

Docker で起動:
```sh
docker build -t reversi4colorphp .
docker run --rm -p 127.0.0.1:8080:8080 reversi4colorphp
```
http://127.0.0.1:8080/

| ブランチ | 公開先 |
| --- | --- |
| develop | https://reversi4colorphp-dev.onrender.com/ |
| master | https://reversi4colorphp.onrender.com/ |

### Document
[API Document](https://yuta-yoshinaga.github.io/reversi4colorphp/)

## Future Releases
TensorFlowを使って、AIの更新がしたい。

## Contribution
1. Fork it  
2. Create your feature branch  
3. Commit your changes  
4. Push to the branch  
5. Create new Pull Request

## License
[MIT](LICENSE)