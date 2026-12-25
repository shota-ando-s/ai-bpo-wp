# ops/ — kantan-ai.jp の観測・レポート・助言

運用の中身は [MANUAL.md](MANUAL.md)。ここには、このリポジトリ（Mac で動かす）での違いだけを書く。

- サイト名: `kantan`、URL: `https://kantan-ai.jp`（`/sitemap.xml` は `/sitemap_index.xml` へ301。ツールは転送を追うのでそのままでよい）
- 設定と鍵は**リポジトリの外**: `~/.config/siteops/env`（`SITEOPS_SITES`・`GA4_PROPERTY_IDS` など）と `~/.config/siteops/sa.json`（サービスアカウントの鍵）。`siteops_google.py` が環境変数に無い値をここから読む。鍵はチャット・記録・コミットに出さない。
- ops/ はサーバーの `~/repos/ai-bpo-wp/` に pull されるが、wp-content へは symlink されていないので公開されない。デプロイ（`deploy.sh`）を起動するものでもない。
- Bing Webmaster Tools: `~/.config/siteops/env` の `BING_API_KEY`（Bing の「設定 → API アクセス」で発行）。未設定なら日次チェックは「Bing: not connected」と出すだけ。検索ワードとページは `python3 ops/tools/siteops_bing.py kantan https://kantan-ai.jp 14`。流入の大半が Bing なので、検索ワードは Search Console より Bing が主。
- **旧ドメイン hikitsugi.jp を必ず足して見る（日次・週次・月次とも）。** 2026-11-08 に hikitsugi.jp から移行した。Google は旧 URL を検索に出し続けていて、その表示・クリックは旧ドメインのプロパティ（サイト名 `hikitsugi`）にしか載らない。kantan-ai.jp だけを見て「0近くに落ちた」と判断しない。
  - 新旧の並びと合計、/area/ とそれ以外の内訳: `python3 ops/tools/gsc_combined.py`（日次は毎回これも実行し、記録には合計を書く。週次・月次の Google の前週比・/area/ の見張り①も合計で判断する）
  - `daily_check.py`・`weekly_data.py` の Search Console の数字は kantan-ai.jp だけ。
  - 旧 URL から新 URL への切り替わり: `python3 ops/tools/old_url_status.py`（週次・月次で実行。いつも同じ60件。2026-12-25 は57件が旧 URL のまま登録）。2026-12-25 に旧 URL 1248件のサイトマップ（`ops/hikitsugi-old-urls.xml`、公開先は hikitsugi.jp の `/.well-known/`）を Google に送信した。旧ドメインの表示が減り新ドメインが増えるのは、ねらいどおりの動き。
  - 旧ドメインへの表示が1か月続けてほぼ0になったら、合計を見るのをやめてよいか運営者に聞く。
- 実行例:

```bash
python3 ops/tools/daily_check.py kantan https://kantan-ai.jp
python3 ops/tools/weekly_data.py kantan /tmp/siteops-data 2026-09-01 && python3 ops/tools/weekly_report.py /tmp/siteops-data 1
```

- 記録: `ops/records/`（形式は MANUAL.md 7章）。

## 定期実行（この Mac のスケジュール済みタスク）

Claude アプリの「Scheduled」で動く。アプリが開いていて Mac が起きているときだけ走り、閉じていた間の分は次に開いたときに走る。プロンプトは `~/.claude/scheduled-tasks/<ID>/SKILL.md`。

| ID | いつ | 内容 |
|---|---|---|
| `kantan-siteops-daily` | 毎朝 7:18 ごろ | 日次チェック → `records/daily-log.md` に追記・コミット |
| `kantan-siteops-weekly` | 月曜 9:22 ごろ | 週次レビュー → `records/YYYY-MM-DD-weekly.md` |
| `kantan-siteops-monthly` | 毎月1日 10:17 ごろ | 月次レビュー → `records/YYYY-MM-DD-analysis-report.md` |

どれも観測と記録だけで、投稿・デプロイ・push はしない（記録はローカルにコミットされ、次の `deploy.sh` で一緒に push される）。
