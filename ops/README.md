# ops/ — kantan-ai.jp の観測・レポート・助言

運用の中身は [MANUAL.md](MANUAL.md)。ここには、このリポジトリ（Mac で動かす）での違いだけを書く。

- サイト名: `kantan`、URL: `https://kantan-ai.jp`（`/sitemap.xml` は `/sitemap_index.xml` へ301。ツールは転送を追うのでそのままでよい）
- 設定と鍵は**リポジトリの外**: `~/.config/siteops/env`（`SITEOPS_SITES`・`GA4_PROPERTY_IDS` など）と `~/.config/siteops/sa.json`（サービスアカウントの鍵）。`siteops_google.py` が環境変数に無い値をここから読む。鍵はチャット・記録・コミットに出さない。
- ops/ はサーバーの `~/repos/ai-bpo-wp/` に pull されるが、wp-content へは symlink されていないので公開されない。デプロイ（`deploy.sh`）を起動するものでもない。
- 実行例:

```bash
python3 ops/tools/daily_check.py kantan https://kantan-ai.jp
python3 ops/tools/weekly_data.py kantan /tmp/siteops-data 2026-09-01 && python3 ops/tools/weekly_report.py /tmp/siteops-data 1
```

- 記録: `ops/records/`（形式は MANUAL.md 7章）。
