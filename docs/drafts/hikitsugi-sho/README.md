# 引き継ぎ書の記事の加筆案（2026-12-26 作成・未投稿）

- `article.md` … `articles/2026-06-22-hikitsugi-sho-template.md` を置き換える下書き。題・slug は変えない
- `hikitsugi-sho-template.xlsx` / `.docx` … 配布ファイル
- `content.json` … 記入例の文面。直したら `build_xlsx.py` と `build_docx.js` で作り直し、`article.md` の表も合わせる

## 公開するとき（2026-12-28 の週次の数字を見て、運営者の了承を得てから）

1. 配布ファイル2つを `themes/generatepress-child/downloads/` に置き、`article.md` を元の記事に上書きしてコミット
2. `./deploy.sh`（先にファイルを公開しないと、記事のリンクが切れる）
3. `python3 post.py articles/2026-06-22-hikitsugi-sho-template.md`（この1件だけ。`post_changed.py` は使わない）
4. ダウンロード2本、見出し画像、スマホの表示、FAQ の構造化データを確かめる
