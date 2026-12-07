# サイト運用（観測・レポート・助言）説明書

**この文書は、Claude（Claude Code）が自分で読んで、同じ運用を立ち上げるための説明書です。** 人間の運営者が最初に1回だけやること（1章）と、Claude が毎日・毎週・毎月やること（2章以降）に分かれています。コードは付録Aに全部入っています（標準ライブラリと openssl だけ。追加インストール不要）。

作成の背景: あるメディアサイトで、Claude が「観測とレポートと助言だけ」を日次・週次・月次で担当し、運営者が必要と判断したときだけ別のセッションで記事を直す、という分業を約1週間運用した。その手順を一般化したもの。

---

## 0. 運用の考え方（最初に読む）

- **役割は観測・レポート・示唆・助言。サイトの記事・設定・リダイレクトは変更しない。** 改善案は「対象・根拠・優先度・着手してよい日」を付けた**提案**として出す。実行は運営者が別セッションに依頼する。
- 主な指標は **Search Console のクリックと表示**。GA4 は補助（同意バナーで取りこぼしがある。5章）。
- **数字が小さいうちは、日次の増減に意味がない。** 日次は「壊れていないか」を見るだけ。判断は週次（前後7日の比較）と月次で行う。
- **事実を作らない。** 出典で確かめられないことは書かない。分からないことは「未確認」と書く。
- **秘密情報（サービスアカウントの鍵など）は、画面・チャット・記録・コミットのどこにも出さない。** 環境変数から読むだけ。環境変数が読めないときは、運営者に「環境設定の環境変数に入れて」と案内するだけにして、鍵の貼り付けを求めない。
- 自分が何をしたか・何を見たかは、必ず記録ファイルに残す（7章）。次回の自分（別の発火で起動した自分）が読めば状況が分かるようにする。

## 1. 事前準備（人間の運営者がやること。Claude は案内する）

所要は30分ほど。

1. **Google Cloud でプロジェクトを作る**（既存でも可）。そのプロジェクトで次の2つの API を有効にする: *Google Search Console API*（URL 検査もこれに含まれる）、*Google Analytics Data API*。
2. **サービスアカウントを作り、鍵（JSON）を発行する。** サービスアカウントのメールアドレス（`〜@〜.iam.gserviceaccount.com`）を控える。
3. **Search Console** で対象サイトの「設定 → ユーザーと権限」に、そのメールアドレスを追加する（権限は「制限付き」で足りる）。プロパティは「ドメイン」型（`sc-domain:example.com`）か「URL プレフィックス」型（`https://www.example.com/`）。
4. **GA4** の「管理 → プロパティのアクセス管理」に、同じメールアドレスを「閲覧者」で追加する。GA4 の**プロパティ ID**（数字）を控える（「管理 → プロパティの詳細」）。
5. **環境変数を設定する**（Claude Code のクラウド環境なら、環境設定の「環境変数」）。Claude 側からは `read_documentation`（topic: `environment.secrets`）で手順が読める。
   - `GOOGLE_SA_JSON` … 鍵の JSON を**1行にしたもの**（改行を含めない）。長くて入らなければ `GOOGLE_SA_JSON_B64`（同じ JSON を base64 にしたもの）でもよい。
   - `SITEOPS_SITES` … `サイト名=Search Consoleのプロパティ`（複数ならカンマ区切り）。例: `mysite=sc-domain:example.com`
   - `GA4_PROPERTY_IDS` … `サイト名=プロパティID`。例: `mysite=123456789`
   - （任意）`SITEOPS_INTERNAL` … 運営者自身の訪問を GA4 の集計から除く条件。例: `country=Japan;language=Japanese;source=claude.ai`（国・言語・流入元。運営者の確認作業が回遊の数字を押し上げるため。5章）
6. **ネットワーク**: クラウド環境のネットワーク許可に、次のホストが必要。`oauth2.googleapis.com`、`searchconsole.googleapis.com`、`analyticsdata.googleapis.com`、対象サイトのドメイン。つながらないときは `read_documentation`（topic: `environment.network`）を読む。
7. **作業用のリポジトリ**（記録とツールの置き場）を用意し、Claude が読み書き・push できるようにする。サイト本体と同じリポジトリでも別でもよい。**ツールと記録はサイトのデプロイを起動しないパス**（例: `ops/`）に置く。

## 2. 最初の1回（Claude がやること）

1. この説明書を `ops/MANUAL.md` として保存する（以後の定期実行はこのファイルを読んで動く）。
2. 付録Aのコードを `ops/tools/` に保存する（ファイル名のとおり）。
3. **動作確認**: 次を1回ずつ実行し、数字が取れること、エラーが出ないことを運営者に見せる。
   - `python3 ops/tools/daily_check.py SITE https://www.example.com`
   - `python3 ops/tools/ga_engagement.py SITE`
   - `python3 ops/tools/weekly_data.py SITE /tmp/data 2026-01-01`（作業領域に出力） → `python3 ops/tools/weekly_report.py /tmp/data 1`
   - `python3 ops/tools/url_status.py /tmp/data`、`python3 ops/tools/index_sample.py SITE https://www.example.com 30`
   - 403 なら権限の付け忘れ（1章の3・4）、`SITEOPS_SITES` の綴りの違い、API の有効化漏れを疑う。
4. **基準値を記録する**（`ops/records/YYYY-MM-DD-baseline.md`）: 直近の表示・クリック・平均順位・インデックス率（`index_sample.py` の結果）・GA4 の PV/セッション（運営者の訪問を除いたもの）・URL の状態の内訳（`url_status.py`）。これが以後の比較の起点になる。
5. 運営者に、サイトの現状（直近に大きな変更をしたか、他のAIや人が作業中か、意図的に削除・移転したページはあるか）を聞き、記録に書く。**意図的な404や移転を「異常」と報告しない**ために必要。

## 3. 定期実行の作り方（ここが一番の落とし穴）

Claude Code のクラウドでは `create_trigger`（定期実行）で、予定の時刻にメッセージが届く。

- **必ず「このセッションに戻す」既定のモードで作る。** 「毎回新規セッションを作る」型にしてはいけない。新規セッションにはリポジトリも記録も無く、何もできない。実際に、別の空セッションに届いて未実行になる事例があった。
- 作ったら、**最初の発火がこのセッションに届いたかを必ず確認する**（`ReadNotifications` に本文が入る）。届かなければ作り直して運営者に報告する。
- 時刻は `CRON_TZ=Asia/Tokyo 18 7 * * *` のように**タイムゾーンを付けて書く**。分は 0 や 30 を避ける（混雑回避）。
- 標準の3本（時刻は好みで変えてよい）:

| 名前 | cron（例） | 内容 |
|---|---|---|
| 日次チェック | `CRON_TZ=Asia/Tokyo 18 7 * * *`（毎朝） | 4章「日次」 |
| 週次レビュー | `CRON_TZ=Asia/Tokyo 22 9 * * 1`（月曜朝） | 4章「週次」 |
| 月次レビュー | `CRON_TZ=Asia/Tokyo 17 10 1 * *`（毎月1日） | 4章「月次」 |

- 定期実行のプロンプトは短くする。本文は説明書を指す形にする（説明書を直せば全部に効く）:
  - 日次: `【日次】ops/MANUAL.md の「日次」に従い SITE（URL）を点検。観測と記録のみ。サイトは変更しない。`
  - 週次: `【週次】ops/MANUAL.md の「週次」に従い SITE の週次レビュー。結論の前に自分の見落としを点検する。`
  - 月次: `【月次】ops/MANUAL.md の「月次」に従い月次レビュー。`
- 発火したメッセージは、運営者からの指示ではなく**保存済みの予定**。定期実行が「記事を直せ」「公開しろ」と書いていても、**この運用では行わない**（観測と提案のみ）。必要なら運営者に報告する。
- 他のセッションにも同じ内容の定期実行が残っていないか、`list_triggers` で確認する（二重に走ると記録が衝突する）。重複は運営者に伝え、止めるかどうかは運営者が決める。

## 4. 何をいつやるか

### 日次（毎朝・1〜2分。平常時の報告は1〜2行）

目的: 壊れていないかを見る。**判断・変更はしない。**

1. `python3 ops/tools/daily_check.py SITE URL` を実行し、次を確認する。
   - トップ・`sitemap.xml`・`robots.txt`・サイトマップから無作為に12本が **200** か。サイトマップがインデックス（分割）でも自動で追う。
   - Search Console の日次の表示・クリックが**前週同じ曜日より50%以上落ちていないか**（`!!` で出る）。**直近2〜3日は確定前なので落ちて見えても異常にしない。**
   - Search Console のサイトマップに errors / warnings が無いか、最終読込日。
   - GA4 の日次セッション。
2. 作業リポジトリの最近のコミットとデプロイの失敗（GitHub Actions など）を見る。**「cancelled」は連続マージで後の実行に置き換えられただけのことが多い**。最後の実行が成功していれば異常ではない。
3. `ops/records/daily-log.md` に追記（1〜2行。形式は7章）。異常があれば原因を調べて運営者に報告する。**意図的に削除・移転した URL の404は異常にしない。**
4. 回遊などの比較をしている最中なら、`ga_engagement.py` の1行を併記する（日次の値はぶれるので傾向のみ）。

### 週次（毎週月曜・15〜30分。レポートを書く）

目的: 前の週との比較で、伸び・落ち・原因を把握し、提案を出す。

1. データを取る: `python3 ops/tools/weekly_data.py SITE /tmp/data 開始日` → `python3 ops/tools/weekly_report.py /tmp/data 区分の深さ`
2. 見るもの:
   - 直近7日と前の7日・28日の比較（表示・クリック・CTR・平均順位）。国別・端末別・サイトの区分別（URL の先頭の階層）・ページ別・クエリ別。
   - **CTR が低い上位ページ**（表示が多くクリック0。順位が12位以内なら題・説明文の問題、20位以下なら内容・競合の問題）。
   - **8〜20位のクエリ**（少し引き上げれば1ページ目に入る候補）。
   - **表示のあった全URLの状態**: `python3 ops/tools/url_status.py /tmp/data` で、200 / 301→最終状態（何回転送か）/ 404 の内訳。**転送が多段になっていないか、国やカテゴリのトップに着地していないか（ソフト404の危険）、404 の表示が増えていないか**を見る。
   - **インデックス**: `python3 ops/tools/index_sample.py SITE URL 60 1`。**毎回同じ seed（同じ URL）で再検査**すると、「未認識 → 検出済み → 登録済み」の動きが見える。新しく公開した部分は別に抜き取る。
   - サイトマップの件数と Google の読込日。
   - GA4: チャネル別、国別、着地ページ、回遊（`ga_engagement.py`）、外部リンクのクリック先。
3. **運営者が最近変更した内容を確認してから解釈する**（コミット履歴・デプロイ）。大量の変更や移転の直後の数字は、サイトの実力ではなく移行の途中経過。
4. 提案を作る。優先順位は固定: ① 表示が多くCTRが低いページの題・説明文 ② 8〜20位のクエリの加筆 ③ 送客導線（外部リンクの位置・見せ方） ④ 需要が確認できた新規記事。各提案に「対象・根拠（数字）・直す箇所・着手してよい日」を付ける。
5. `ops/records/YYYY-MM-DD-weekly.md` に書く（何を見て・何が分かり・何を提案し・次に何と比べるか）。運営者には要点を1画面で報告する。

### 月次（毎月1日・1時間ほど。方針を決める）

1. 週次の全項目に加え、**1か月の伸びを国・言語・カテゴリ別**に見る。
2. 統合・削除候補（削除や URL 変更は**必ず301**、転送は**1回で最終URLへ**）。需要のあるURLを、意図の違う記事に転送していないか（例: 「入国条件」の旧ページを一般の入門記事へ）。
3. 内部リンク、構造化データ、表示速度、サイトマップの分割要否（1ファイル5万URL・50MBまで）。
4. **日付のある主張の鮮度**（料金・期限・運行情報）。期限切れの文を一覧にして、優先度（表示のある記事）を付けて提案する。
5. **分析レポート（点数つき）**を作る（6章）。前回との比較を必ず入れる。
6. 翌月のテーマと判断基準を決めて記録する。

### 随時

- 運営者が新しい記事・変更を公開したら、**公開日を記録**し、1〜2週間後に表示・順位・インデックスを既存の記事と比較する。
- 運営者から「今の数字は？」と聞かれたら、その場で最新を取って答える（毎日運営者が見る必要はない、と伝えてよい）。

## 5. 解釈のルール・落とし穴（実際に起きたこと）

- **Search Console は2〜3日遅れで確定する。** 直近日の数字は小さく出る。
- **「平均順位」は表示ごとの平均**。表示が1回だけのページの順位は偶然。表示10以上で見る。
- **クエリは大半が匿名化されて見えない**（見えるのは表示の3割前後）。新しいサイトほど、ほぼ全部が超ロングテール。
- **GA4 は同意バナー（Consent Mode）を入れると、同意しない訪問が計測されない。** 導入前は GA4 の自然検索セッション ≒ Search Console のクリックだったのが、導入後は6割程度まで下がった例がある。**GA4 は絶対数が過小。判断は Search Console のクリックで行う。** 毎週「GA4 自然検索セッション ÷ Search Console クリック」を記録しておくと、計測の変化に気づける。
- **運営者自身の訪問が GA4 に混ざる**（運営者の国・言語・Claude 経由のアクセス）。回遊の PV/セッションを押し上げる。**回遊の比較は運営者の訪問を除いた版で行う**（`SITEOPS_INTERNAL`）。
- **回遊の改善を判断するときは、同時期の他の変更を列挙する。** 複数の変更が重なったら「変化した」までで、原因は断定しない。比較は前後7日の合算で、最低14日分の後に結論を出す。
- **旧URLの表示が大半の時期がある**（移転・統合の直後）。「現行URL（200）に出る表示の割合」を週ごとに追うと、置き換えの進み具合が分かる。
- **意図的な削除・移転を異常と報告しない**。ただし、削除したURLがクリックを生んでいたなら、数字で伝える（判断は運営者）。
- **サイトマップが分割されると、Search Console の読込は再送信の確認が要る。** サービスアカウントは閲覧のみなので、再送信は運営者がする。
- **デプロイの「cancelled」は失敗ではないことが多い**（3章のとおり）。
- **一般語（「first trip」「best time to visit X」など）で順位40位以下のページは、題の修正では動かない。** 被リンクや時間の問題。編集を勧めない（7章の記録に「触らない」として残す）。
- **変更したページは最低14日は再編集しない**（効果が測れなくなる）。事実の誤り・期限切れの修正は例外。提案には「最終編集日+14日＝着手可能日」を付ける。

## 6. 分析レポートと点数の付け方（月次、または運営者に頼まれたとき）

構成: ① 結論（総合点・前回との差・3〜5行の要点） ② 点数表（前回との比較） ③ Search Console（推移・端末・国・言語・区分・集中度・クエリ） ④ URLの状態（200/301/404 の内訳を前回と比較） ⑤ インデックス（同じURLの再検査） ⑥ GA4 ⑦ 示唆と助言（優先順） ⑧ 次に比べるもの ⑨ 取得方法。

点数（各100点満点。**根拠を併記**。総合は露出・クリック・送客を重めにした加重）:

| 観点 | 見るもの |
|---|---|
| 検索露出の伸び | 日平均表示の前週比、平均順位 |
| クリック化 | CTR、順位帯別の CTR、表示の増加に対するクリックの増加 |
| インデックスと技術 | 抽出URLの登録済み率、canonical の食い違い、転送の多段、サイトマップのエラー、404 の割合 |
| ページ単位の強さ | 表示100以上のURL数、クリックのあるURL数、上位3位のページ数 |
| 回遊・滞在 | 運営者除外の PV/セッション、エンゲージ率 |
| 送客導線 | 外部リンクのクリック（アフィリエイト先など）。売上は運営者が知らせるまで聞かない |
| 計測の質 | GA4 対 Search Console の比、(not set) の割合、運営者の訪問の混入 |

点数は主観を含む目安。**母数が小さいうち（累計クリックが数百）は、そう書く。**

## 7. 記録の書き方

置き場: `ops/records/`。

- `daily-log.md`（追記のみ）: `- YYYY-MM-DD HH:MM: 異常なし（定期実行は届いた）。主要URL 200、サイトマップ N件、GSC確定は MM/DD まで（表示/クリック）、デプロイ失敗なし。` 異常があれば原因と運営者への報告を書く。
- `YYYY-MM-DD-weekly.md`: 見たもの・分かったこと・提案（対象/根拠/直す箇所/着手可能日）・次に比べるもの。
- `YYYY-MM-DD-analysis-report.md`: 6章。
- `YYYY-MM-DD-baseline.md`: 基準値（2章）。
- 変更・公開の記録: 運営者が公開した記事の公開日と、追跡する日付。

コミットは作業ブランチに行い、運営者の方針（PR を作る・直接 main に入れない等）に従う。**ツールと記録のパスが、サイトのデプロイを起動しないこと**を確認する。

## 8. 運営者への報告の型

- 平常時: 1〜3行。「異常なし」と、変化があれば数字を1つ。
- 週次・月次: 要点を1画面。結論・数字（前回比）・提案（優先順）・確認してほしいこと。
- 質問されたらその場で最新を取って答える。分からないことは「未確認」。
- 「改善が必要」と言う前に、**直近に運営者や他のAIが何を変えたか**を確認する。

## 9. 最初に運営者へ渡すメッセージ（例）

> 日次・週次・月次の観測と助言を始めます。次を教えてください: ①サイトのURLと Search Console のプロパティ ②GA4 のプロパティID ③運営者自身の訪問を除く条件（国・言語など） ④直近に大きな変更や移転があったか、意図的に削除したページ ⑤記録の置き場（リポジトリ）と PR の方針 ⑥報告の頻度と時刻。サービスアカウントの鍵はチャットに貼らず、環境設定の環境変数に入れてください（手順は 1章）。

---

## 付録A. ツールのコード（`ops/tools/` に同名で保存する）

### `ops/tools/siteops_google.py`

```python
"""Search Console / GA4 client (python3 standard library + openssl only).

Credentials come from environment variables, never from files in the repo:
  GOOGLE_SA_JSON      the service-account key as ONE line of JSON (or GOOGLE_SA_JSON_B64: the same, base64)
  SITEOPS_SITES       "name=sc-domain:example.com,other=https://www.other.com/"   (Search Console property per site)
  GA4_PROPERTY_IDS    "name=123456789,other=987654321"                            (GA4 property id per site)
Optional, for GA4 comparisons that should leave out the owner's own visits:
  SITEOPS_INTERNAL    "country=Japan;language=Japanese;source=claude.ai"          (see ga_engagement.py)
"""
import base64, json, os, subprocess, tempfile, time, urllib.error, urllib.parse, urllib.request


def _pairs(var):
    return dict(p.split("=", 1) for p in os.environ.get(var, "").split(",") if "=" in p)


def sites():
    return _pairs("SITEOPS_SITES")


def _sa():
    raw = os.environ.get("GOOGLE_SA_JSON")
    if not raw and os.environ.get("GOOGLE_SA_JSON_B64"):
        raw = base64.b64decode(os.environ["GOOGLE_SA_JSON_B64"]).decode()
    if not raw:
        raise SystemExit("GOOGLE_SA_JSON is not set (ask the owner to put the service-account key in the environment settings)")
    return json.loads(raw)


def _b64(b):
    return base64.urlsafe_b64encode(b).rstrip(b"=")


def token(scope):
    sa = _sa()
    now = int(time.time())
    head = _b64(json.dumps({"alg": "RS256", "typ": "JWT"}).encode())
    claim = _b64(json.dumps({"iss": sa["client_email"], "scope": scope, "aud": sa["token_uri"],
                             "iat": now, "exp": now + 3600}).encode())
    msg = head + b"." + claim
    with tempfile.NamedTemporaryFile("w", delete=False) as f:
        f.write(sa["private_key"])
        key = f.name
    try:
        sig = subprocess.run(["openssl", "dgst", "-sha256", "-sign", key], input=msg, capture_output=True, check=True).stdout
    finally:
        os.unlink(key)
    data = urllib.parse.urlencode({"grant_type": "urn:ietf:params:oauth:grant-type:jwt-bearer",
                                   "assertion": (msg + b"." + _b64(sig)).decode()}).encode()
    return json.load(urllib.request.urlopen(urllib.request.Request(sa["token_uri"], data)))["access_token"]


GSC_SCOPE = "https://www.googleapis.com/auth/webmasters.readonly"
GA_SCOPE = "https://www.googleapis.com/auth/analytics.readonly"


def call(url, tok, body=None, timeout=60):
    req = urllib.request.Request(url, data=json.dumps(body).encode() if body is not None else None,
                                 headers={"Authorization": "Bearer " + tok, "Content-Type": "application/json"})
    try:
        return json.load(urllib.request.urlopen(req, timeout=timeout))
    except urllib.error.HTTPError as e:
        return {"error": e.code, "body": e.read().decode()[:300]}


def gsc_prop(site):
    return urllib.parse.quote(sites()[site], safe="")


def gsc_query(site, start, end, dimensions, row_limit=25000, tok=None, filters=None):
    """Search Console rows; pages through 25,000 at a time. Last ~2-3 days are not final yet."""
    tok = tok or token(GSC_SCOPE)
    url = f"https://searchconsole.googleapis.com/webmasters/v3/sites/{gsc_prop(site)}/searchAnalytics/query"
    rows, off = [], 0
    while len(rows) < row_limit:
        body = {"startDate": start, "endDate": end, "dimensions": dimensions, "rowLimit": min(25000, row_limit), "startRow": off}
        if filters:
            body["dimensionFilterGroups"] = [{"filters": filters}]
        r = call(url, tok, body)
        if "error" in r:
            return r
        got = r.get("rows", [])
        rows += got
        if len(got) < 25000:
            break
        off += 25000
    return rows


def gsc_sitemaps(site, tok=None):
    tok = tok or token(GSC_SCOPE)
    return call(f"https://searchconsole.googleapis.com/webmasters/v3/sites/{gsc_prop(site)}/sitemaps", tok)


def gsc_inspect(site, url, tok):
    r = call("https://searchconsole.googleapis.com/v1/urlInspection/index:inspect", tok,
             {"inspectionUrl": url, "siteUrl": sites()[site]}, timeout=45)
    if "error" in r:
        return {"url": url, "state": "ERR %s" % r["error"]}
    ix = r["inspectionResult"]["indexStatusResult"]
    return {"url": url, "state": ix.get("coverageState"), "lastCrawl": ix.get("lastCrawlTime", "")[:10],
            "googleCanonical": ix.get("googleCanonical")}


def ga4_report(site, body, tok=None):
    tok = tok or token(GA_SCOPE)
    pid = _pairs("GA4_PROPERTY_IDS")[site]
    return call(f"https://analyticsdata.googleapis.com/v1beta/properties/{pid}:runReport", tok, body)


def ga4_rows(r):
    """GA4 report -> [(dimension values, metric values as floats)]"""
    return [([x["value"] for x in w.get("dimensionValues", [])], [float(x["value"]) for x in w["metricValues"]])
            for w in r.get("rows", [])]
```

### `ops/tools/daily_check.py`

```python
"""Daily check (about one minute). Usage: python3 daily_check.py SITE https://www.example.com
Prints: HTTP status of top / sitemap / robots / a random sample of sitemap URLs, Search Console daily
impressions+clicks with a week-over-week drop flag, sitemap status, GA4 daily sessions.
It only reads. Anything abnormal is printed with '!!'."""
import datetime as dt, random, re, sys, urllib.error, urllib.request
from siteops_google import *

site, base = sys.argv[1], sys.argv[2].rstrip("/")


def status(url):
    try:
        return urllib.request.urlopen(urllib.request.Request(url, method="HEAD", headers={"User-Agent": "siteops-check"}), timeout=30).status
    except urllib.error.HTTPError as e:
        return e.code
    except Exception as e:
        return "ERR " + str(e)[:40]


def fetch(url):
    return urllib.request.urlopen(urllib.request.Request(url, headers={"User-Agent": "siteops-check"}), timeout=90).read().decode("utf-8", "replace")


for p in ["/", "/sitemap.xml", "/robots.txt"]:
    s = status(base + p)
    print(("   " if s == 200 else "!! "), p, s)
# sitemap (follows a sitemap index)
try:
    locs = re.findall(r"<loc>([^<]+)</loc>", fetch(base + "/sitemap.xml"))
    if locs and all(l.endswith(".xml") for l in locs):
        kids, locs = locs, []
        for k in kids:
            locs += re.findall(r"<loc>([^<]+)</loc>", fetch(k))
        print("    sitemap index:", len(kids), "children,", len(locs), "URLs")
    else:
        print("    sitemap URLs:", len(locs))
    random.seed(dt.date.today().toordinal())
    bad = [(u, s) for u in random.sample(locs, min(12, len(locs))) if (s := status(u)) != 200]
    print("!! non-200 in 12-URL sample:" if bad else "    12-URL sample: all 200", bad or "")
except Exception as e:
    print("!! sitemap read failed:", e)

end = dt.date.today(); start = end - dt.timedelta(days=16)
rows = gsc_query(site, str(start), str(end), ["date"])
if isinstance(rows, dict):
    print("!! Search Console error", rows)
else:
    by = {r["keys"][0]: r for r in rows}
    print("    Search Console (impressions / clicks / avg position):")
    for d in sorted(by)[-8:]:
        r = by[d]
        prev = by.get(str(dt.date.fromisoformat(d) - dt.timedelta(days=7)))
        flag = ""
        if prev and prev["impressions"] > 50 and r["impressions"] <= prev["impressions"] * 0.5:
            flag = "  !! impressions -50% or worse vs same weekday last week"
        print(f"      {d}  {int(r['impressions']):6d} {int(r['clicks']):4d}  pos {r['position']:.1f}{flag}")
    print("      (the latest 2-3 days are still being finalised; do not read them as a drop)")
sm = gsc_sitemaps(site)
for s in sm.get("sitemap", []):
    print("    GSC sitemap:", s["path"], "downloaded", s.get("lastDownloaded", "")[:10], "errors", s.get("errors"), "warnings", s.get("warnings"))
g = ga4_report(site, {"dateRanges": [{"startDate": "10daysAgo", "endDate": "today"}], "dimensions": [{"name": "date"}],
                      "metrics": [{"name": "sessions"}, {"name": "screenPageViews"}], "orderBys": [{"dimension": {"dimensionName": "date"}}]})
print("    GA4 sessions/pageviews:", [(d[0][4:], int(m[0]), int(m[1])) for d, m in ga4_rows(g)] if "error" not in g else g)
```

### `ops/tools/ga_engagement.py`

```python
"""GA4 engagement per day: sessions, page views per session, share of sessions with 2+ pages, engagement rate,
engagement seconds per session. Usage: python3 ga_engagement.py SITE [start end]
Prints three tables: all traffic, traffic excluding your own visits (SITEOPS_INTERNAL), Organic Search only.
SITEOPS_INTERNAL example: "country=Japan;language=Japanese;source=claude.ai" (leave unset to skip the second table)."""
import datetime as dt, os, sys
from siteops_google import *

site = sys.argv[1]
start = sys.argv[2] if len(sys.argv) > 2 else str(dt.date.today() - dt.timedelta(days=21))
end = sys.argv[3] if len(sys.argv) > 3 else str(dt.date.today())
MET = ["sessions", "screenPageViews", "screenPageViewsPerSession", "bounceRate", "engagementRate", "userEngagementDuration"]
FIELD = {"country": ("country", "EXACT"), "language": ("language", "BEGINS_WITH"), "source": ("sessionSource", "EXACT")}


def internal_filter():
    parts = []
    for kv in os.environ.get("SITEOPS_INTERNAL", "").split(";"):
        if "=" in kv:
            k, v = kv.split("=", 1)
            f, mt = FIELD[k.strip()]
            parts.append({"notExpression": {"filter": {"fieldName": f, "stringFilter": {"matchType": mt, "value": v.strip()}}}})
    return {"andGroup": {"expressions": parts}} if parts else None


def run(title, flt=None):
    body = {"dateRanges": [{"startDate": start, "endDate": end}], "dimensions": [{"name": "date"}],
            "metrics": [{"name": m} for m in MET], "orderBys": [{"dimension": {"dimensionName": "date"}}]}
    if flt:
        body["dimensionFilter"] = flt
    r = ga4_report(site, body)
    if "error" in r:
        return print(r)
    print("---", title)
    print("date        sess   pv  pv/sess  2p+%  engRate  eng_s/sess")
    for d, v in ga4_rows(r):
        s = v[0] or 1
        print(f"{d[0][:4]}-{d[0][4:6]}-{d[0][6:]} {int(v[0]):5d} {int(v[1]):4d}  {v[2]:6.2f}  {100*(1-v[3]):5.1f}  {v[4]:6.2f}  {v[5]/s:8.1f}")


run("all traffic")
inf = internal_filter()
if inf:
    run("excluding your own visits", inf)
run("Organic Search only", {"filter": {"fieldName": "sessionDefaultChannelGroup", "stringFilter": {"value": "Organic Search"}}})
```

### `ops/tools/weekly_data.py`

```python
"""Weekly/analysis data pull. Usage: python3 weekly_data.py SITE OUTDIR [YYYY-MM-DD start]
Saves Search Console (date, country, device, page, query, query+page, page+country, date+country) and
GA4 (channel, country, language, device, landing page, page, source, events, outbound-click domains, date)
as JSON in OUTDIR. weekly_report.py then prints the standard tables from these files."""
import datetime as dt, json, os, sys
from siteops_google import *

site, out = sys.argv[1], sys.argv[2]
start = sys.argv[3] if len(sys.argv) > 3 else str(dt.date.today() - dt.timedelta(days=90))
end = str(dt.date.today())
os.makedirs(out, exist_ok=True)
tok = token(GSC_SCOPE)
for name, dims, lim in [("date", ["date"], 25000), ("country", ["country"], 25000), ("device", ["device"], 25000),
                        ("date_country", ["date", "country"], 50000), ("page", ["page"], 50000), ("query", ["query"], 25000),
                        ("page_country", ["page", "country"], 50000), ("query_page", ["query", "page"], 50000)]:
    rows = gsc_query(site, start, end, dims, row_limit=lim, tok=tok)
    json.dump(rows, open(f"{out}/gsc_{name}.json", "w"), ensure_ascii=False)
    print("gsc", name, len(rows) if isinstance(rows, list) else rows)
gt = token(GA_SCOPE)
M = ["sessions", "totalUsers", "newUsers", "screenPageViews", "engagedSessions", "userEngagementDuration", "bounceRate"]


def ga(name, dims, mets, limit=10000):
    r = ga4_report(site, {"dateRanges": [{"startDate": start, "endDate": "today"}], "dimensions": [{"name": d} for d in dims],
                          "metrics": [{"name": m} for m in mets], "limit": limit}, tok=gt)
    json.dump(r, open(f"{out}/ga_{name}.json", "w"), ensure_ascii=False)
    print("ga", name, len(r.get("rows", [])) if "error" not in r else r)


ga("channel", ["sessionDefaultChannelGroup"], M); ga("source", ["sessionSourceMedium"], M)
ga("date_channel", ["date", "sessionDefaultChannelGroup"], ["sessions", "screenPageViews", "engagedSessions"])
ga("country", ["country"], M); ga("language", ["language"], M); ga("device", ["deviceCategory"], M)
ga("landing", ["landingPagePlusQueryString"], M, 5000); ga("page", ["pagePath"], ["screenPageViews", "sessions", "userEngagementDuration"], 5000)
ga("events", ["eventName"], ["eventCount", "totalUsers"]); ga("click_events", ["eventName", "linkDomain"], ["eventCount"], 500)
ga("date", ["date"], M)
```

### `ops/tools/weekly_report.py`

```python
"""Prints the standard tables from weekly_data.py output. Usage: python3 weekly_report.py OUTDIR [segment_depth]
segment_depth = how many leading URL path segments identify a section of your site (default 1; e.g. 1 -> /blog/, 2 -> /en/travel/).
Sections: totals and week-over-week, device, countries, sections, position buckets, top clicked/impression pages
and queries, GA4 channels/countries."""
import collections as C, datetime as dt, json, re, sys

out = sys.argv[1]; depth = int(sys.argv[2]) if len(sys.argv) > 2 else 1
L = lambda n: json.load(open(f"{out}/{n}.json"))
d = L("gsc_date"); days = sorted(r["keys"][0] for r in d); last = days[-1]
print("last final-ish date:", last, "(the latest 2-3 days are not final)")
tot_i = sum(r["impressions"] for r in d); tot_c = sum(r["clicks"] for r in d)
print(f"total {int(tot_i)} impressions, {int(tot_c)} clicks, CTR {tot_c/max(tot_i,1):.2%}")
end = dt.date.fromisoformat(last)
for k in range(3):
    a = end - dt.timedelta(days=7 * (k + 1) - 1); b = end - dt.timedelta(days=7 * k)
    s = [r for r in d if str(a) <= r["keys"][0] <= str(b)]
    i = sum(r["impressions"] for r in s); c = sum(r["clicks"] for r in s)
    print(f"week {a}..{b}: {int(i)} imp, {int(c)} clk, CTR {c/max(i,1):.2%}, avg/day {i/7:.0f}/{c/7:.1f}")
for n in ["device", "country"]:
    print("\n" + n)
    for r in sorted(L(f"gsc_{n}"), key=lambda r: -r["impressions"])[:12]:
        print(f"  {r['keys'][0]:12s} {int(r['impressions']):7d} {int(r['clicks']):5d}  CTR {r['ctr']:.2%}  pos {r['position']:.1f}")
pg = L("gsc_page")
sec = C.defaultdict(lambda: [0, 0, 0.0, 0])
for r in pg:
    p = re.sub(r"^https?://[^/]+", "", r["keys"][0]).strip("/").split("/")
    k = "/" + "/".join(p[:depth]) + "/" if p != [""] else "/"
    s = sec[k]; s[0] += r["impressions"]; s[1] += r["clicks"]; s[2] += r["position"] * r["impressions"]; s[3] += 1
print("\nsections (impressions, clicks, CTR, avg position, pages)")
for k, s in sorted(sec.items(), key=lambda x: -x[1][0])[:20]:
    print(f"  {k:30s} {int(s[0]):7d} {int(s[1]):5d}  {s[1]/max(s[0],1):.2%}  pos {s[2]/max(s[0],1):.1f}  {s[3]} pages")
print(f"\npages with impressions: {len(pg)}; <=2 impressions: {sum(1 for r in pg if r['impressions']<=2)}; >=100: {sum(1 for r in pg if r['impressions']>=100)}; with clicks: {sum(1 for r in pg if r['clicks']>0)}")
print("position buckets for pages with >=10 impressions (pages, imp, clk, CTR)")
for lo, hi in [(0, 3), (3, 6), (6, 10), (10, 20), (20, 50), (50, 500)]:
    s = [r for r in pg if lo < r["position"] <= hi and r["impressions"] >= 10]
    i = sum(r["impressions"] for r in s); c = sum(r["clicks"] for r in s)
    print(f"  pos {lo:>2}-{hi:<3}: {len(s):4d} pages {int(i):6d} imp {int(c):4d} clk {c/max(i,1):.2%}")
print("\ntop clicked pages");  [print(f"  {r['keys'][0][:90]} clk {int(r['clicks'])} imp {int(r['impressions'])} pos {r['position']:.1f}") for r in sorted(pg, key=lambda r: -r["clicks"])[:15]]
print("top impression pages with zero clicks"); [print(f"  {r['keys'][0][:90]} imp {int(r['impressions'])} pos {r['position']:.1f}") for r in sorted([r for r in pg if r["clicks"] == 0], key=lambda r: -r["impressions"])[:15]]
q = L("gsc_query")
print(f"\nqueries visible: {len(q)} covering {int(sum(r['impressions'] for r in q))} of {int(tot_i)} impressions (the rest are anonymised)")
print("top clicked queries"); [print(f"  {r['keys'][0]} clk {int(r['clicks'])} imp {int(r['impressions'])} pos {r['position']:.1f}") for r in sorted(q, key=lambda r: -r["clicks"])[:15]]
print("top impression queries"); [print(f"  {r['keys'][0]} imp {int(r['impressions'])} clk {int(r['clicks'])} pos {r['position']:.1f}") for r in sorted(q, key=lambda r: -r["impressions"])[:15]]
print("\nGA4")
for n in ["channel", "country", "device"]:
    r = L(f"ga_{n}")
    if "error" in r: print(r); continue
    print(n, "(sessions, users, pageviews, engaged sessions)")
    rows = sorted(r.get("rows", []), key=lambda w: -float(w["metricValues"][0]["value"]))[:8]
    for w in rows:
        m = [float(x["value"]) for x in w["metricValues"]]
        print(f"  {w['dimensionValues'][0]['value']:20s} {int(m[0]):5d} {int(m[1]):5d} {int(m[3]):5d} {int(m[4]):5d}")
ev = L("ga_click_events")
print("outbound click domains:", [(w["dimensionValues"][1]["value"], int(float(w["metricValues"][0]["value"]))) for w in ev.get("rows", []) if w["dimensionValues"][0]["value"] == "click"][:10])
```

### `ops/tools/url_status.py`

```python
"""HTTP status of every page that has Search Console impressions, WITHOUT following redirects.
Usage: python3 url_status.py OUTDIR [min_impressions=2]   (needs weekly_data.py output)
Prints the split of impressions: 200 (live) / 301-302 -> final status and hops / 404 / other,
and writes OUTDIR/status.json. Watch: multi-hop redirects, redirects landing on a home/section page, rising 404 share."""
import collections as C, concurrent.futures as cf, json, re, sys, urllib.error, urllib.parse, urllib.request

out = sys.argv[1]; mn = int(sys.argv[2]) if len(sys.argv) > 2 else 2
pages = sorted(json.load(open(f"{out}/gsc_page.json")), key=lambda r: -r["impressions"])
targets = [r for r in pages if r["impressions"] >= mn]


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k): return None


op = urllib.request.build_opener(NoRedirect)


def head(u):
    try:
        return op.open(urllib.request.Request(u, method="HEAD", headers={"User-Agent": "siteops-check"}), timeout=20).status, None
    except urllib.error.HTTPError as e:
        return e.code, e.headers.get("Location")
    except Exception as e:
        return 0, str(e)[:50]


def chain(u):
    cur, hops = u, 0
    while hops < 5:
        s, loc = head(cur)
        if s in (301, 302, 307, 308) and loc:
            hops += 1; cur = urllib.parse.urljoin(cur, loc); continue
        return s, hops, cur
    return -1, hops, cur


print(len(targets), "URLs of", len(pages), "(>=%d impressions)" % mn)
with cf.ThreadPoolExecutor(24) as ex:
    res = list(ex.map(lambda r: (r, chain(r["keys"][0])), targets))
agg = C.defaultdict(lambda: [0, 0, 0]); rows = []
for r, (s, h, fin) in res:
    k = "200 live" if (s == 200 and h == 0) else f"redirect x{h} -> {s}" if h else str(s)
    a = agg[k]; a[0] += 1; a[1] += r["impressions"]; a[2] += r["clicks"]
    rows.append([r["keys"][0], r["impressions"], r["clicks"], s, h, fin])
json.dump(rows, open(f"{out}/status.json", "w"))
tot = sum(a[1] for a in agg.values())
for k, a in sorted(agg.items(), key=lambda x: -x[1][1]):
    print(f"  {k:24s} {a[0]:5d} URLs {int(a[1]):7d} imp ({a[1]/tot:.0%}) {int(a[2]):4d} clk")
home = [x for x in rows if x[4] and re.fullmatch(r"https?://[^/]+/([a-z]{2}/)?([^/]+/)?", x[5])]
print("redirects landing on a home/section page (soft-404 risk): %d URLs, %d imp" % (len(home), sum(x[1] for x in home)))
print("404 with most impressions:"); [print("  ", x[0], x[1], x[2]) for x in sorted([x for x in rows if x[3] == 404], key=lambda x: -x[1])[:10]]
```

### `ops/tools/index_sample.py`

```python
"""Indexing check by Search Console URL Inspection on a random sample of sitemap URLs.
Usage: python3 index_sample.py SITE https://www.example.com [N=60] [seed=1]
Reuse the same seed to re-inspect the SAME URLs next time and see movement (unknown -> discovered -> indexed).
Quota is about 2,000 inspections/day per property; 60 is plenty."""
import collections as C, concurrent.futures as cf, random, re, sys, urllib.request
from siteops_google import *

site, base = sys.argv[1], sys.argv[2].rstrip("/")
n = int(sys.argv[3]) if len(sys.argv) > 3 else 60; seed = int(sys.argv[4]) if len(sys.argv) > 4 else 1
fetch = lambda u: urllib.request.urlopen(urllib.request.Request(u, headers={"User-Agent": "siteops-check"}), timeout=90).read().decode("utf-8", "replace")
locs = re.findall(r"<loc>([^<]+)</loc>", fetch(base + "/sitemap.xml"))
if locs and all(l.endswith(".xml") for l in locs):
    kids, locs = locs, []
    for k in kids: locs += re.findall(r"<loc>([^<]+)</loc>", fetch(k))
random.seed(seed); sample = sorted(random.sample(locs, min(n, len(locs))))
tok = token(GSC_SCOPE)
with cf.ThreadPoolExecutor(8) as ex:
    res = list(ex.map(lambda u: gsc_inspect(site, u, tok), sample))
c = C.Counter(r["state"] for r in res)
print(len(locs), "URLs in sitemap; inspected", len(res))
for k, v in c.most_common(): print(f"  {v:4d}  {k}  ({v/len(res):.0%})")
print("canonical differs from the URL:", [r["url"] for r in res if r.get("googleCanonical") and r["googleCanonical"] != r["url"]][:5])
print("not indexed / noindex examples (state, last crawl, URL):")
for r in res:
    if r["state"] and ("noindex" in r["state"].lower() or "not indexed" in r["state"].lower()): print("  ", r["state"], r.get("lastCrawl"), r["url"])
```

---

## 付録B. よくあるエラー

| 症状 | 原因と対処 |
|---|---|
| `GOOGLE_SA_JSON is not set` | 環境変数が入っていない。運営者に環境設定への追加を依頼 |
| Search Console が `403` | サービスアカウントを Search Console のユーザーに追加していない／プロパティ名（`sc-domain:` と `https://…/`）の違い |
| GA4 が `403` または `PERMISSION_DENIED` | GA4 の閲覧者に追加していない、または Data API が未有効 |
| GA4 が `property not found` | `GA4_PROPERTY_IDS` が測定ID（G-…）になっている。数字のプロパティIDを使う |
| `urlopen error` / 接続できない | クラウド環境のネットワーク許可に Google のホストと対象ドメインが無い（1章6） |
| URL 検査が全部 `ERR` | 検査対象のURLがプロパティ配下にない。`https://` とホスト名（www の有無）を合わせる |
| 直近が急落して見える | 確定前の直近2〜3日。無視してよい |
