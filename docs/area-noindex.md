# 地域ページの noindex（検索に出さない設定）

2026-12-08 から kantan-ai.jp の検索表示がほぼ0になった。手動による対策はなく、登録も正常だったので、自動の評価が下がったと見ている（Google のスパム対策の更新が 12/8〜12/9。原因は確定していない）。独自の情報が少ない地域ページ 715 を検索から外し、サイト全体の評価の回復をねらう。

- 対象: `themes/generatepress-child/inc/area-noindex.txt`（1行に1ページ）
- 処理: `themes/generatepress-child/inc/area-noindex.php`（robots を noindex, follow にし、サイトマップからも外す）
- ページは削除しない。サイト内のリンクもそのまま

## 反映（Mac で）

1. ブランチ `area-noindex` を `main` に取り込む
2. `./deploy.sh`（**「投稿して」は使わない**。未投稿の東京都の多摩・島しょ39ページも一緒に公開されてしまう）
3. ページのキャッシュは消さなくてよい（2026-12-24 時点で、サーバーにページキャッシュのプラグインは入っていない）。あとで入れたときは、ここでそのキャッシュを消す
4. サイトマップのキャッシュを消す（Rank Math の設定は変わらない。次に開いたときに作り直される）:

   ```bash
   ssh sakura "cd ~/www/aibpo && wp eval '\\RankMath\\Sitemap\\Cache::invalidate_storage();'"
   ```

5. 確かめる
   - `https://kantan-ai.jp/area/nara/ando/` の robots が `noindex, follow`
   - `https://kantan-ai.jp/area/nara/` と `https://kantan-ai.jp/` は `index, follow` のまま
   - `page-sitemap*.xml` に `/area/nara/ando/` がない

## 戻し方

- 1ページだけ: `area-noindex.txt` からその行を消して、2〜4 をもう一度
- 全部: `functions.php` の `require_once` の行を消して、2〜4 をもう一度
