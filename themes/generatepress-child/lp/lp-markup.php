<?php
/**
 * かんたんAI ランディングページ 本体マークアップ
 *
 * front-page.php から include される。
 * tools/build-lp-preview.php / tools/serve-lp.php からも同じファイルを読み込むため、
 * WordPress 関数には依存せず、呼び出し側が渡す変数だけを使う。
 *
 * デザイン仕様書：docs/hikitsugi-lp-design.md（Claude Design の出力）
 * 元デザインが全面インラインスタイルのため、ピクセル単位の再現性を優先して
 * その方式を維持している。インラインで書けないもの（@keyframes・:hover・
 * スクロール連動の状態・prefers-reduced-motion）だけが assets/lp.css にある。
 *
 * @var string $lp_home        サイトルートURL
 * @var string $lp_img         LP画像ディレクトリのURL（末尾スラッシュなし）
 * @var string $lp_privacy     プライバシーポリシーURL
 * @var string $lp_tokusho     特定商取引法に基づく表記URL
 * @var string $lp_company     運営会社サイトURL
 * @var string $lp_archives    記事一覧URL
 * @var string $lp_checklist   業務チェックリスト配布サイトのURL（空なら帯ごと出さない）
 * @var string $lp_form_action フォームの送信先（未接続なので既定は '#'）
 * @var array  $lp_pickup      ピックアップ記事（空なら該当セクションごと出さない）
 * @var array  $lp_latest      新着記事（空なら該当セクションごと出さない）
 * @var array  $lp_areas       地域ページ。[ 'name', 'url', 'cities' => [ [ 'name', 'url' ], ... ] ] の配列
 *                             （空なら該当セクションごと出さない）
 * @var string $lp_area_url    地域ガイド（/area/）のURL
 * @var string $lp_form_html   Contact Form 7 が出力したフォームHTML。
 *                             空なら静的フォーム（送信不可）にフォールバックする。
 *
 * $lp_pickup / $lp_latest の各要素は次の形。WP依存を持ち込まないよう、
 * WP_Query の結果は front-page.php 側でこの配列に均してから渡す。
 *   [ 'title', 'url', 'cat', 'date'（表示用 2026.06.21）,
 *     'datetime'（属性用 2026-06-21）, 'thumb', 'thumb_w', 'thumb_h' ]
 */

if ( ! isset( $lp_home ) )        { $lp_home        = '/'; }
if ( ! isset( $lp_img ) )         { $lp_img         = '/wp-content/themes/generatepress-child/images/lp'; }
if ( ! isset( $lp_privacy ) )     { $lp_privacy     = 'https://fuenn.co.jp/privacypolicy.html'; }
if ( ! isset( $lp_tokusho ) )     { $lp_tokusho     = '/tokushoho/'; }
if ( ! isset( $lp_company ) )     { $lp_company     = 'https://fuenn.co.jp/'; }
if ( ! isset( $lp_archives ) )    { $lp_archives    = '/archives/'; }
if ( ! isset( $lp_checklist ) )   { $lp_checklist   = ''; }
if ( ! isset( $lp_form_action ) ) { $lp_form_action = '#'; }
if ( ! isset( $lp_pickup ) )      { $lp_pickup      = array(); }
if ( ! isset( $lp_latest ) )      { $lp_latest      = array(); }
if ( ! isset( $lp_form_html ) )   { $lp_form_html   = ""; }
if ( ! isset( $lp_areas ) )       { $lp_areas       = array(); }
if ( ! isset( $lp_area_url ) )    { $lp_area_url    = '/area/'; }

$u_home     = htmlspecialchars( $lp_home, ENT_QUOTES );
$u_img      = htmlspecialchars( rtrim( $lp_img, '/' ), ENT_QUOTES );
$u_privacy  = htmlspecialchars( $lp_privacy, ENT_QUOTES );
$u_tokusho  = htmlspecialchars( $lp_tokusho, ENT_QUOTES );
$u_company  = htmlspecialchars( $lp_company, ENT_QUOTES );
$u_archives  = htmlspecialchars( $lp_archives, ENT_QUOTES );
$u_checklist = htmlspecialchars( $lp_checklist, ENT_QUOTES );
$u_form     = htmlspecialchars( $lp_form_action, ENT_QUOTES );

/* ------------------------------------------------------------------
   繰り返し要素のスタイル断片（同じ文字列を何度も書かないため）
   ------------------------------------------------------------------ */
$s_card_problem  = 'border-radius:8px; box-shadow:inset 0 0 0 1px #DCE0E7; padding:clamp(21px,4.6vw,27px); background:#EFF1F4; display:flex; flex-direction:column; align-items:center; text-align:center; gap:14px; flex:1 1 auto';
$s_card_solution = 'border-radius:8px; box-shadow:inset 0 0 0 1.5px #0F2961; padding:clamp(21px,4.6vw,27px); background:#DCE8FA; color:#333333; display:flex; flex-direction:column; align-items:center; text-align:center; gap:14px; flex:1 1 auto';
$s_card_icon     = 'width:clamp(72px,18vw,92px); height:auto; border-radius:999px; display:block';
$s_card_title    = 'margin:0; font-size:clamp(15px,4.2vw,18px); font-weight:700; line-height:1.6';
$s_card_body     = 'margin:0; font-size:clamp(13px,3.5vw,14.5px); line-height:1.85; color:#5A6376';
$s_flow_row      = 'display:flex; flex-wrap:wrap; gap:6px 24px; align-items:baseline; border-radius:6px; padding:clamp(18px,4vw,24px) clamp(20px,4.5vw,28px)';
$s_flow_label    = 'margin:0; font-size:clamp(15px,4.2vw,18px); font-weight:900; flex:0 0 auto; width:clamp(7em,22%,10em)';
$s_flow_desc     = 'margin:0; font-size:clamp(13.5px,3.7vw,15px); line-height:1.85; flex:1 1 240px; min-width:0';
$s_price_item    = 'margin:0; display:flex; gap:10px; align-items:flex-start; font-size:clamp(13.5px,3.7vw,15.5px); line-height:1.7';
$s_price_check   = 'flex:0 0 auto; width:19px; height:19px; border-radius:999px; font-size:11px; font-weight:700; display:flex; align-items:center; justify-content:center; margin-top:3px';
$s_faq_summary   = 'cursor:pointer; padding:20px 4px; font-size:clamp(14px,3.8vw,16px); line-height:1.7; font-weight:500';
$s_faq_answer    = 'margin:0; padding:20px clamp(16px,4vw,24px); background:#EDF3FC; border-radius:6px; font-size:clamp(13.5px,3.7vw,15px); line-height:1.9; color:#5A6376';
$s_field         = 'width:100%; padding:14px; font-size:16px; border:1px solid #BFCBDE; border-radius:6px; background:#FBFCFE; min-height:48px';
$s_field_label   = 'font-size:14px; font-weight:700';
$s_corp_row      = 'display:flex; flex-wrap:wrap; gap:6px 24px; padding:clamp(16px,3.4vw,22px) 0';
$s_corp_label    = 'margin:0; flex:0 0 auto; width:clamp(6em,26%,9em); font-size:clamp(13px,3.5vw,14.5px); font-weight:700; color:#5A6376';
$s_corp_value    = 'margin:0; flex:1 1 240px; min-width:0; font-size:clamp(13.5px,3.7vw,15.5px); line-height:1.8';
$s_dots          = 'position:absolute; left:-4%; top:-4%; width:108%; height:108%; background-image:radial-gradient(circle,rgba(15,41,97,0.2) 1.4px,transparent 1.6px); background-size:34px 34px; will-change:transform; animation:geoDotA 24s ease-in-out infinite alternate';
$s_h2            = 'font-size:clamp(24px,6.4vw,42px); line-height:1.45; font-weight:900; text-align:center';

/* 02 課題提起（くり返しの作業。型は docs/routine-jigoku-brief.md の6章） */
$lp_problems = array(
	'見積の金額を、発注書や請求書に打ち直している',
	'銀行の明細と請求一覧を、1行ずつ見比べている',
	'各店や各部署から届く数字を、Excelにまとめ直している',
	'そろわない書類を、メールと電話で催促している',
	'FAXや写真で届く注文を、システムに入力している',
	'作った人しか直せないExcelで、仕事が回っている',
);

/* 03 理由→解決の図式（理由カード／解決カードを1列としてペアで持つ） */
$lp_pairs = array(
	array(
		'p_img'   => 'ico-p1.png',
		'p_title' => '変える時間がない',
		'p_body'  => '「1回5分で終わるから」と続けるうちに、見直すきっかけがなくなる',
		's_img'   => 'icon-solution-1.png',
		's_title' => '設計はすべて当社が担当',
		's_body'  => 'どの作業をどう任せるかの設計から、使い始めたあとの改善まで引き受けます。',
	),
	array(
		'p_img'   => 'ico-p2.png',
		'p_title' => '手順を知る人が限られる',
		'p_body'  => '慣れた人がやれば回るので、困っていることが周りから見えない',
		's_img'   => 'icon-solution-2.png',
		's_title' => 'ヒアリングとデータで見える化',
		's_body'  => 'お話と、過去のメールやチャットをもとに、書き残されていない手順を整理します。',
	),
	array(
		'p_img'   => 'ico-p3.png',
		'p_title' => '書類や形式がバラバラ',
		'p_body'  => '紙、Excel、メールが混ざっていて、結局は人が手で直すことになる',
		's_img'   => 'icon-solution-3.png',
		's_title' => 'AIが読み取り、下書きまで作成',
		's_body'  => '形式の違う書類もAIが読み取ってまとめます。人は、確認と判断に集中できます。',
	),
);

/* 03-3 AIでやると、こう変わる（想定例。実在のお客さまの事例ではない）
   [ 手順, いままで, AIでやると, 人がやること ] */
$lp_change = array(
	array( '明細を集める', 'ネットバンキングから明細を落とし、Excelに貼る', '毎朝、AIが明細を取り込む', 'なし' ),
	array( '照らし合わせる', '請求一覧と並べて、1行ずつ目で見て色を塗る', '金額と名義が合う入金を、AIが消し込む', 'なし' ),
	array( '名義が違う入金', '「カ）ヤマダシヨウテン」がどの会社か、記憶で当てる', '過去の照合結果から、取引先の候補を出す', '候補を確かめる' ),
	array( '金額が合わない入金', '電卓で組み合わせを探し、営業に聞いて回る', '組み合わせの候補と、差額の理由の候補を出す', 'どれで消し込むか決める' ),
);

/* 04-2 手作業が止まる日 */
$lp_moments = array(
	array( '担当者が急に休んだ日', '手順がその人の頭の中にしかなく、誰も代われない。' ),
	array( '件数が急に増えた月', '1件5分が積み上がり、残業しても終わらない。' ),
	array( '制度や取引先の形式が変わったとき', 'いままでの工夫が効かなくなり、やり方を一から考え直す。' ),
);

/* 06 ご利用の流れ（最終行のみ強調） */
$lp_flow = array(
	array( '活用診断（無料）', 'くり返している作業をお聞きし、AIに任せられるものを見つけます。', false ),
	array( 'ご提案', 'AIに任せる作業と、人が確認・判断する作業に分けて、進め方と費用をご提案します。', false ),
	array( 'ご契約', '範囲と料金にご納得いただいたうえで開始します。ご契約は3ヶ月ごとの更新です。', false ),
	array( '設計・データ提供', 'チャットやメール、資料をお渡しいただきます。AIの設定は当社が行います。', false ),
	array( 'サービス利用開始', '普段の仕事の中で、そのままお使いいただけます。', true ),
);

/* 06-25 価格（$highlight はAIチャットのみ） */
$lp_plans = array(
	array(
		'name'      => '活用診断',
		'price'     => '無料',
		'note'      => '',
		'highlight' => false,
		'items'     => array( 'AIによる業務ヒアリング', 'AIオペレーターによる操作デモ', 'かんたんAI活用診断' ),
	),
	array(
		'name'      => 'AIチャット',
		'price'     => '¥50,000〜',
		'note'      => '税抜／月額／3ヶ月契約',
		'highlight' => true,
		'items'     => array( 'AIチャットボット', '業務データのAI化', '回答精度改善サービス', 'メールサポート' ),
	),
	array(
		'name'      => 'AI自動化',
		'price'     => '¥200,000〜',
		'note'      => '税抜／月額／3ヶ月契約',
		'highlight' => false,
		'items'     => array( 'AI自動化アプリ', 'AIオペレーター（5時間〜）', '自動化改善サービス', '専任担当者メールサポート' ),
	),
);

/* 06-3 よくある質問 */
$lp_faq = array(
	array( 'ITに詳しい担当者がいなくても使えますか。', '設計はすべて当社が行います。ご利用は、普段お使いのチャットに質問を書くだけです。' ),
	array( '社内のやり取りを読ませることに不安があります。', '入力されたデータをAIの学習には使用しません。データはすべて国内で保管し、どの情報にアクセスできるかはチャンネル・フォルダ単位で制御します。' ),
	array( 'どの作業を任せられるか、まだ分かりません。', '決まっていなくても大丈夫です。無料の活用診断で、くり返している作業をお聞きし、AIに向いているものを一緒に見つけます。' ),
	array( 'AIが間違えることはありませんか。', '間違えることはあります。そのため、判断に迷うものは人に確認を回し、最後に人が決める流れで設計します。' ),
	array( '途中でやめることはできますか。', 'ご契約は3ヶ月ごとの更新です。満了日の2週間前までにお申し出いただければ、満了日で終了できます。期間の途中での解約はお受けしていません。ご相談・お見積もりは無料です。' ),
);

/* 10・11 記事カード
   ピックアップ／新着で同じ見た目を使うので1箇所にまとめる。
   require が2回走っても落ちないよう function_exists で囲う。 */
if ( ! function_exists( 'lp_render_post_card' ) ) {
	function lp_render_post_card( array $item ) {
		$title = isset( $item['title'] ) ? $item['title'] : '';
		$url   = isset( $item['url'] ) ? $item['url'] : '#';
		$cat   = isset( $item['cat'] ) ? $item['cat'] : '';
		$date  = isset( $item['date'] ) ? $item['date'] : '';
		$dt    = isset( $item['datetime'] ) ? $item['datetime'] : '';
		$thumb = isset( $item['thumb'] ) ? $item['thumb'] : '';
		$tw    = isset( $item['thumb_w'] ) ? (int) $item['thumb_w'] : 1280;
		$th    = isset( $item['thumb_h'] ) ? (int) $item['thumb_h'] : 670;
		?>
		<a href="<?php echo htmlspecialchars( $url, ENT_QUOTES ); ?>" class="lp-card-post" style="display:flex; flex-direction:column; background:#FFFFFF; box-shadow:inset 0 0 0 1px #D3DDEC; border-radius:10px; overflow:hidden; color:#333333">
			<span style="display:block; aspect-ratio:1280/670; background:#EFF1F4; overflow:hidden">
				<?php if ( '' !== $thumb ) : ?>
					<img src="<?php echo htmlspecialchars( $thumb, ENT_QUOTES ); ?>" alt="" width="<?php echo $tw; ?>" height="<?php echo $th; ?>" loading="lazy" decoding="async" style="width:100%; height:100%; object-fit:cover; display:block">
				<?php endif; ?>
			</span>
			<span style="flex:1 1 auto; display:flex; flex-direction:column; gap:9px; padding:clamp(16px,3.4vw,20px)">
				<?php if ( '' !== $cat ) : ?>
					<span style="font-size:clamp(10.5px,2.9vw,12px); font-weight:700; letter-spacing:0.12em; color:#0F2961"><?php echo htmlspecialchars( $cat, ENT_QUOTES ); ?></span>
				<?php endif; ?>
				<span style="font-size:clamp(14px,3.8vw,16px); font-weight:700; line-height:1.65"><?php echo htmlspecialchars( $title, ENT_QUOTES ); ?></span>
				<?php if ( '' !== $date ) : ?>
					<time datetime="<?php echo htmlspecialchars( $dt, ENT_QUOTES ); ?>" style="margin-top:auto; padding-top:4px; font-size:clamp(11.5px,3.1vw,12.5px); color:#79839A"><?php echo htmlspecialchars( $date, ENT_QUOTES ); ?></time>
				<?php endif; ?>
			</span>
		</a>
		<?php
	}
}

$s_post_grid = 'display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr)); gap:clamp(16px,3vw,24px)';

/* ピックアップが無いときは新着セクションが会社概要（白面）の直下に来るので、
   面の色と上罫線を引き継いで境目が消えないようにする */
$lp_has_pickup  = ! empty( $lp_pickup );
$s_latest_shell = $lp_has_pickup
	? 'background:#FFFFFF'
	: 'background:#EDF3FC; border-top:1px solid #DFE7F3';

/* 09 会社概要（値は改行タグを含むので出力時にエスケープしない） */
$lp_corp = array(
	array( '商号', '株式会社 ふえん' ),
	array( '代表', '安藤 昭太' ),
	array( '顧問弁護士', '小野田総合法律事務所　代表弁護士　小野田峻' ),
	array( '所在地', '〒2230051<br />神奈川県横浜市港北区箕輪町２−７−６０−２−E' ),
	array( '事業内容', 'DX内製化支援・市民開発／プロコード開発・AIシステム実装／DX推進・業務再設計コンサルティング' ),
	array( '設立', '2023年 8月 8日' ),
);
?>

<div style="width:100%; overflow-x:clip">

	<!-- ============================================================
	     ヘッダー（sticky・スクロール24px超で白レイヤーをかぶせる）
	     ============================================================ -->
	<header style="position:sticky; top:0; z-index:40; background:#E4EEFB">
		<div aria-hidden="true" style="position:absolute; inset:0; overflow:hidden; pointer-events:none">
			<div class="sky-layer" style="position:absolute; left:-4%; top:-40%; width:108%; height:220%; background-image:radial-gradient(circle,rgba(15,41,97,0.2) 1.4px,transparent 1.6px); background-size:34px 34px; will-change:transform; animation:geoDotA 24s ease-in-out infinite alternate"></div>
			<div class="lp-header-veil" style="position:absolute; inset:0; background:rgba(255,255,255,0.8); backdrop-filter:blur(8px); -webkit-backdrop-filter:blur(8px); border-bottom:1px solid #DFE7F3"></div>
		</div>
		<div style="position:relative; max-width:1080px; margin:0 auto; padding:14px clamp(20px,5vw,40px); display:flex; align-items:center; justify-content:space-between; gap:16px">
			<a href="#top" style="display:flex; align-items:center"><img src="<?php echo $u_img; ?>/logo-trim.png" alt="かんたんAI" width="885" height="155" style="height:clamp(21px,5.6vw,30px); width:auto; max-width:min(48vw,180px); object-fit:contain; display:block"></a>
			<div style="display:flex; align-items:center; gap:clamp(12px,3vw,24px)">
				<a href="#form" class="lp-hv-navy" style="background:#0F2961; color:#FFFFFF; font-size:clamp(13px,3.4vw,15.5px); font-weight:700; border-radius:6px; padding:13px 24px; line-height:1.4">お問い合わせ</a>
			</div>
		</div>
	</header>

	<!-- ============================================================
	     01 ファーストビュー
	     ============================================================ -->
	<section id="top" style="position:relative; overflow:hidden; background:linear-gradient(180deg,#E4EEFB 0%,#F1F6FD 52%,#FFFFFF 100%)">
		<div aria-hidden="true" style="position:absolute; inset:0; pointer-events:none; overflow:hidden">
			<div class="sky-layer" style="<?php echo $s_dots; ?>"></div>
			<div class="sky-layer" style="position:absolute; right:-6%; top:6%; width:min(46vw,420px); aspect-ratio:1; border:1px solid rgba(15,41,97,0.14); border-radius:999px; will-change:transform; animation:geoSpin 90s linear infinite"><span style="position:absolute; left:50%; top:-5px; width:9px; height:9px; margin-left:-4.5px; background:#0F2961; opacity:0.4; border-radius:999px; display:block"></span></div>
			<div class="sky-layer" style="position:absolute; left:5%; bottom:14%; width:min(16vw,104px); aspect-ratio:1; border:1px solid rgba(15,41,97,0.14); background:rgba(255,255,255,0.55); will-change:transform; animation:geoFloat 14s ease-in-out infinite alternate"></div>
			<div style="position:absolute; inset:0; background:linear-gradient(180deg,rgba(255,255,255,0) 58%,#FFFFFF 100%)"></div>
		</div>
		<div style="position:relative; max-width:1080px; margin:0 auto; padding:clamp(40px,9vw,88px) clamp(20px,5vw,40px) clamp(48px,10vw,96px); display:flex; flex-wrap:wrap; align-items:center; gap:clamp(32px,6vw,56px)">

			<!-- container-type: 見出しの cqw 単位はこのテキスト列の幅を基準にする -->
			<div style="flex:1 1 400px; min-width:0; container-type:inline-size">
				<h1 style="margin:0; font-size:clamp(16px,6cqw,32px); line-height:1.62; font-weight:900; letter-spacing:-0.01em"><span style="background:#0F2961; color:#FFFFFF; padding:0.16em 0.26em; box-decoration-break:clone; -webkit-box-decoration-break:clone; white-space:nowrap">毎月くり返すその作業、</span><br><span style="background:#0F2961; color:#FFFFFF; padding:0.16em 0.26em; box-decoration-break:clone; -webkit-box-decoration-break:clone; white-space:nowrap">AIに任せませんか。</span></h1>

				<!-- 断定と解説を切り離すための余白。詰めないこと -->
				<div style="height:clamp(48px,11vw,88px)" aria-hidden="true"></div>

				<p style="margin:0; font-size:clamp(16px,4.3vw,22px); line-height:1.75; font-weight:500; color:#333333"><img src="<?php echo $u_img; ?>/logo-hikitsugiai.png" alt="かんたんAI" width="1000" height="250" style="height:1.5em; width:auto; vertical-align:-0.35em; margin-right:0.05em">なら<span style="display:block; font-size:clamp(24px,8.8cqw,50px); font-weight:900; line-height:1.3; color:#333333; white-space:nowrap; letter-spacing:-0.01em; margin:0.1em 0">AIを覚えなくていい。</span>転記も、照合も、集計も引き受けます。</p>

				<div style="margin-top:clamp(32px,7vw,48px); display:flex; flex-direction:column; align-items:flex-start; gap:16px">
					<a href="#form" class="lp-hv-navy" style="background:#0F2961; color:#FFFFFF; font-weight:700; font-size:clamp(15px,4vw,18px); padding:20px 30px; border-radius:6px; box-shadow:0 10px 24px rgba(15,41,97,0.24); line-height:1.4">無料の活用診断を申し込む</a>
				</div>
			</div>

			<div style="flex:1.25 1 420px; min-width:0">
				<img src="<?php echo $u_img; ?>/schreen.png?v=20261229" alt="かんたんAIが過去のやり取りをもとに質問に答えている画面" width="1920" height="1080" fetchpriority="high" decoding="async" style="width:100%; height:auto; display:block">
			</div>

		</div>
	</section>

	<!-- ============================================================
	     01-2 チェックリスト配布バナー（LINEカラーの帯）
	     ============================================================ -->
	<?php
	/* 別サイト（checklist.hikitsugi.jp）への導線。帯全体がリンク。
	   2026-12-26 配布サイトがHTTPSで開けないため止めている。直ったら $lp_checklist にURLを入れる。 */
	if ( '' !== $lp_checklist ) :
		?>
	<a href="<?php echo $u_checklist; ?>" class="lp-hv-line" style="display:flex; flex-wrap:wrap; align-items:center; justify-content:center; gap:8px 12px; min-height:65px; padding:12px clamp(20px,5vw,40px); background:#06C755; color:#FFFFFF; font-size:clamp(14px,3.7vw,18px); font-weight:700; line-height:1.6; text-align:center">
		<span style="flex:0 0 auto; display:inline-flex; align-items:center; gap:5px; background:#FFFFFF; color:#04803B; border-radius:4px; padding:5px 10px; font-size:clamp(11px,2.9vw,13px); font-weight:700; letter-spacing:0.04em; line-height:1">
			<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex:0 0 auto; display:block"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3.5 2"></path></svg>期間限定
		</span>
		<!-- 下線が行またぎで途切れないよう、この語だけは折り返さない -->
		<span>業種別・職種別の業務チェックリストを無料で<span style="text-decoration:underline; text-underline-offset:3px; text-decoration-thickness:2px; white-space:nowrap">ダウンロード</span>する</span>
	</a>
	<?php endif; ?>

	<!-- ============================================================
	     02 課題提起
	     ============================================================ -->
	<section style="background:#EDF3FC">
		<div style="max-width:1080px; margin:0 auto; padding:clamp(48px,10vw,96px) clamp(20px,5vw,40px)">
			<h2 style="margin:0 0 clamp(28px,6vw,48px); font-size:clamp(20px,5.6vw,40px); line-height:1.45; font-weight:900; text-align:center"><span style="display:inline-block">こんな作業、</span><span style="display:inline-block">毎月続いていませんか？</span></h2>
			<div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,280px),1fr)); gap:14px">
				<?php foreach ( $lp_problems as $i => $text ) : ?>
					<div style="background:#FFFFFF; border:1px solid #DFE7F3; border-radius:8px; padding:24px; display:flex; gap:14px; align-items:flex-start">
						<span style="flex:0 0 auto; width:26px; height:26px; border-radius:999px; background:#0C1E3F; color:#FFFFFF; font-size:13px; font-weight:700; display:flex; align-items:center; justify-content:center"><?php echo (int) $i + 1; ?></span>
						<p style="margin:0; font-size:clamp(14px,3.9vw,16px); line-height:1.75; font-weight:500"><?php echo htmlspecialchars( $text, ENT_QUOTES ); ?></p>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<!-- ============================================================
	     03 理由→解決の図式
	     subgrid で「課題カード／矢印帯／解決カード」の高さを3列で揃える。
	     スマホの1列表示でも各ペアは必ず隣接する。
	     ============================================================ -->
	<section id="approach" style="background:#FFFFFF; color:#333333; border-top:1px solid #DFE7F3; border-bottom:1px solid #DFE7F3">
		<div style="max-width:1080px; margin:0 auto; padding:clamp(56px,11vw,112px) clamp(20px,5vw,40px)">
			<h2 style="margin:0 0 clamp(32px,7vw,56px); <?php echo $s_h2; ?>; color:#333333">手作業がなくならないのには、<br>理由があります。</h2>

			<div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr)); grid-template-rows:auto auto auto; column-gap:clamp(16px,3vw,20px); row-gap:0">
				<?php foreach ( $lp_pairs as $i => $pair ) : ?>
					<div style="display:grid; grid-row:span 3; grid-template-rows:subgrid; margin-bottom:clamp(16px,3vw,20px)">
						<div style="<?php echo $s_card_problem; ?>">
							<img src="<?php echo $u_img . '/' . $pair['p_img']; ?>" alt="<?php echo htmlspecialchars( $pair['p_title'], ENT_QUOTES ); ?>" width="194" height="194" loading="lazy" decoding="async" style="<?php echo $s_card_icon; ?>">
							<p style="<?php echo $s_card_title; ?>; color:#333333"><?php echo htmlspecialchars( $pair['p_title'], ENT_QUOTES ); ?></p>
							<p style="<?php echo $s_card_body; ?>"><?php echo htmlspecialchars( $pair['p_body'], ENT_QUOTES ); ?></p>
						</div>

						<?php if ( 1 === $i ) : /* 中央の列だけ下向き矢印。左右は高さを合わせるだけのスペーサー */ ?>
							<div style="height:clamp(28px,6vw,44px); display:flex; align-items:center; justify-content:center" aria-hidden="true"><span style="width:0; height:0; border-left:clamp(12px,3vw,16px) solid transparent; border-right:clamp(12px,3vw,16px) solid transparent; border-top:clamp(13px,3.2vw,17px) solid #0F2961; display:block"></span></div>
						<?php else : ?>
							<div style="height:clamp(28px,6vw,44px)" aria-hidden="true"></div>
						<?php endif; ?>

						<div style="<?php echo $s_card_solution; ?>">
							<span style="font-size:11px; font-weight:700; letter-spacing:0.12em; color:#0F2961">かんたんAI</span>
							<img src="<?php echo $u_img . '/' . $pair['s_img']; ?>" alt="<?php echo htmlspecialchars( $pair['s_title'], ENT_QUOTES ); ?>" width="194" height="194" loading="lazy" decoding="async" style="<?php echo $s_card_icon; ?>">
							<p style="<?php echo $s_card_title; ?>"><?php echo htmlspecialchars( $pair['s_title'], ENT_QUOTES ); ?></p>
							<p style="<?php echo $s_card_body; ?>"><?php echo htmlspecialchars( $pair['s_body'], ENT_QUOTES ); ?></p>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<!-- ============================================================
	     03-2 かんたんAIとは（導入前 → AI自動化アプリ → 導入後。図はすべてHTML/CSS/SVGで描画）
	     ============================================================ -->
	<section style="background:#E4ECF9; border-top:1px solid #C9D6EE; border-bottom:1px solid #C9D6EE">
		<div style="max-width:1080px; margin:0 auto; padding:clamp(56px,11vw,112px) clamp(20px,5vw,40px)">
			<h2 style="margin:0 0 14px; <?php echo $s_h2; ?>; color:#333333"><img src="<?php echo $u_img; ?>/logo-hikitsugiai.png" alt="かんたんAI" width="1000" height="250" loading="lazy" decoding="async" style="height:1.5em; width:auto; vertical-align:-0.34em; margin-right:0.06em">とは</h2>
			<p style="margin:0 0 clamp(28px,6vw,44px); font-size:clamp(14px,3.9vw,17px); line-height:1.85; color:#333333; text-align:center">くり返す作業をAIに任せるサービスです。<br>業務の整理から、AI自動化アプリの作成、動かしたあとの改善まで続けて支えます。</p>

			<?php
			/* 左右の図。SVG は 64x48。色はモックに合わせる（紺＝選ばれた・決まったもの、淡色＝それ以外、緑＝動いているもの） */
			$about_before = array(
				'title' => '導入前の整理',
				'lead'  => 'AIに任せる業務と手順を決めます。',
				'steps' => array(
					array( '業務全体の整理', '<rect x="4" y="5" width="16" height="10" rx="2" fill="#A9BCE0"/><rect x="24" y="5" width="16" height="10" rx="2" fill="#A9BCE0"/><rect x="44" y="5" width="16" height="10" rx="2" fill="#A9BCE0"/><rect x="4" y="19" width="16" height="10" rx="2" fill="#A9BCE0"/><rect x="24" y="19" width="16" height="10" rx="2" fill="#A9BCE0"/><rect x="44" y="19" width="16" height="10" rx="2" fill="#A9BCE0"/><rect x="4" y="33" width="16" height="10" rx="2" fill="#A9BCE0"/><rect x="24" y="33" width="16" height="10" rx="2" fill="#A9BCE0"/><rect x="44" y="33" width="16" height="10" rx="2" fill="#A9BCE0"/>' ),
					array( 'AI化業務の選定', '<rect x="4" y="5" width="16" height="10" rx="2" fill="#D3DDEC"/><rect x="24" y="5" width="16" height="10" rx="2" fill="#0F2961"/><rect x="44" y="5" width="16" height="10" rx="2" fill="#D3DDEC"/><rect x="4" y="19" width="16" height="10" rx="2" fill="#D3DDEC"/><rect x="24" y="19" width="16" height="10" rx="2" fill="#D3DDEC"/><rect x="44" y="19" width="16" height="10" rx="2" fill="#0F2961"/><rect x="4" y="33" width="16" height="10" rx="2" fill="#0F2961"/><rect x="24" y="33" width="16" height="10" rx="2" fill="#D3DDEC"/><rect x="44" y="33" width="16" height="10" rx="2" fill="#D3DDEC"/>' ),
					array( '業務フローの見える化', '<path d="M18 24H46M32 24V38H46M32 24V10H46" fill="none" stroke="#A9BCE0" stroke-width="2"/><rect x="4" y="18" width="18" height="12" rx="2" fill="#0F2961"/><rect x="44" y="4" width="16" height="11" rx="2" fill="#5B84C9"/><rect x="44" y="18.5" width="16" height="11" rx="2" fill="#5B84C9"/><rect x="44" y="33" width="16" height="11" rx="2" fill="#5B84C9"/>' ),
				),
			);
			$about_after  = array(
				'title' => '導入後の改善',
				'lead'  => '効果を確かめ、直しながら続けます。',
				'steps' => array(
					array( '効果測定', '<path d="M6 43H58" stroke="#A9BCE0" stroke-width="2"/><rect x="10" y="7" width="10" height="35" rx="1.5" fill="#A9BCE0"/><rect x="27" y="19" width="10" height="23" rx="1.5" fill="#5B84C9"/><rect x="44" y="30" width="10" height="12" rx="1.5" fill="#0F2961"/>' ),
					array( '例外業務フローの反映', '<path d="M16 13H48" fill="none" stroke="#A9BCE0" stroke-width="2"/><path d="M32 13V36H44" fill="none" stroke="#0F2961" stroke-width="2" stroke-dasharray="3 3"/><rect x="4" y="7" width="16" height="12" rx="2" fill="#A9BCE0"/><rect x="44" y="7" width="16" height="12" rx="2" fill="#A9BCE0"/><rect x="44" y="30" width="16" height="12" rx="2" fill="#0F2961"/><path d="M52 33v6M49 36h6" stroke="#FFFFFF" stroke-width="1.6"/>' ),
					array( '安定運用サポート', '<path d="M47.6 15A18 18 0 1 0 50 24" fill="none" stroke="#A9BCE0" stroke-width="2.5"/><path d="M41 15.5H49V7.5" fill="none" stroke="#A9BCE0" stroke-width="2.5"/><circle cx="32" cy="24" r="10" fill="#1F7A4D"/><path d="M27.5 24.2l3.2 3.2 5.8-6.2" fill="none" stroke="#FFFFFF" stroke-width="2"/>' ),
				),
			);
			$render_about = function ( $card ) {
				?>
				<div class="lp-about-card">
					<p style="margin:0 0 6px; font-size:clamp(15px,4.2vw,18px); font-weight:700"><?php echo htmlspecialchars( $card['title'], ENT_QUOTES ); ?></p>
					<p class="lp-about-lead" style="margin:0 0 18px; font-size:clamp(12.5px,3.4vw,14px); line-height:1.8; color:#5A6376"><?php echo htmlspecialchars( $card['lead'], ENT_QUOTES ); ?></p>
					<ol class="lp-about-steps">
						<?php foreach ( $card['steps'] as $i => $step ) : ?>
							<li>
								<span class="lp-about-label"><span class="lp-about-num"><?php echo $i + 1; ?></span><?php echo htmlspecialchars( $step[0], ENT_QUOTES ); ?></span>
								<svg viewBox="0 0 64 48" width="64" height="48" aria-hidden="true" focusable="false"><?php echo $step[1]; ?></svg>
							</li>
						<?php endforeach; ?>
					</ol>
				</div>
				<?php
			};
			?>
			<div class="lp-about">

				<?php $render_about( $about_before ); ?>
				<span class="lp-about-arrow" aria-hidden="true"></span>

				<!-- AI自動化アプリ -->
				<div class="lp-about-card">
					<p style="margin:0 0 6px; font-size:clamp(15px,4.2vw,18px); font-weight:700">AI自動化アプリ</p>
					<p class="lp-about-lead" style="margin:0 0 18px; font-size:clamp(12.5px,3.4vw,14px); line-height:1.8; color:#5A6376">決めた手順どおりに、毎回自動で実行します。</p>
					<div style="border-radius:8px; background:#FFFFFF; box-shadow:inset 0 0 0 1px #DFE7F3; padding:14px; overflow:hidden; display:flex; flex-direction:column; gap:0">
						<div style="display:flex; align-items:center; gap:10px; padding:10px 12px; border-radius:6px; background:#EDF3FC; box-shadow:inset 0 0 0 1px #DFE7F3">
							<span style="flex:1 1 0; min-width:0; font-size:11.5px; line-height:1.6; color:#333333">銀行の入金明細が届いたら</span>
							<span aria-hidden="true" style="flex:0 0 auto; width:16px; height:16px; border-radius:999px; background:#1F7A4D; animation:mockCheck 6s ease-out infinite; animation-delay:0.2s; display:block"></span>
						</div>
						<span aria-hidden="true" style="height:18px; width:1px; margin:0 auto; background:#BFCBDE; display:block"></span>
						<div style="display:flex; align-items:center; gap:10px; padding:10px 12px; border-radius:6px; background:#EDF3FC; box-shadow:inset 0 0 0 1px #DFE7F3">
							<span style="flex:1 1 0; min-width:0; font-size:11.5px; line-height:1.6; color:#333333">請求一覧と照らし合わせる</span>
							<span aria-hidden="true" style="flex:0 0 auto; width:16px; height:16px; border-radius:999px; background:#1F7A4D; animation:mockCheck 6s ease-out infinite; animation-delay:0.8s; display:block"></span>
						</div>
						<span aria-hidden="true" style="height:18px; width:1px; margin:0 auto; background:#BFCBDE; display:block"></span>
						<div style="display:flex; align-items:center; gap:10px; padding:10px 12px; border-radius:6px; background:#EDF3FC; box-shadow:inset 0 0 0 1px #DFE7F3">
							<span style="flex:1 1 0; min-width:0; font-size:11.5px; line-height:1.6; color:#333333">合わない入金だけを抜き出す</span>
							<span aria-hidden="true" style="flex:0 0 auto; width:16px; height:16px; border-radius:999px; background:#1F7A4D; animation:mockCheck 6s ease-out infinite; animation-delay:1.4s; display:block"></span>
						</div>
						<span aria-hidden="true" style="height:18px; width:1px; margin:0 auto; background:#BFCBDE; display:block"></span>
						<div style="display:flex; align-items:center; gap:10px; padding:10px 12px; border-radius:6px; background:#F1F5FD; box-shadow:inset 0 0 0 1px #A9BCE0">
							<span style="flex:1 1 0; min-width:0; font-size:11.5px; line-height:1.6; color:#333333">担当者に確認を依頼する</span>
							<span aria-hidden="true" style="flex:0 0 auto; width:16px; height:16px; border-radius:999px; background:#1F7A4D; animation:mockCheck 6s ease-out infinite; animation-delay:2s; display:block"></span>
						</div>
						<p style="margin:14px 0 0; font-size:11px; line-height:1.6; color:#79839A; animation:mockIn 6s ease-out infinite; animation-delay:2.5s">実行完了</p>
					</div>
				</div>

				<span class="lp-about-arrow" aria-hidden="true"></span>
				<?php $render_about( $about_after ); ?>

			</div>
		</div>
	</section>

	<!-- ============================================================
	     03-3 AIでやると、こう変わる（想定例）
	     ============================================================ -->
	<section style="background:#FFFFFF">
		<div style="max-width:1080px; margin:0 auto; padding:clamp(56px,11vw,112px) clamp(20px,5vw,40px)">
			<h2 style="margin:0 0 14px; <?php echo $s_h2; ?>">AIでやると、こう変わります</h2>
			<p style="margin:0 0 clamp(28px,6vw,44px); font-size:clamp(14px,3.9vw,17px); line-height:1.85; text-align:center">例：従業員30人の食品卸で、経理担当が月末に行う入金の確認</p>
			<div style="display:flex; flex-direction:column; gap:clamp(14px,3vw,20px)">
				<?php foreach ( $lp_change as $i => $row ) : ?>
					<div style="background:#FFFFFF; box-shadow:inset 0 0 0 1px #D3DDEC; border-radius:10px; padding:clamp(18px,4vw,28px)">
						<h3 style="margin:0 0 14px; font-size:clamp(15px,4.2vw,18px); font-weight:900; line-height:1.6; color:#0F2961"><?php echo (int) $i + 1; ?>. <?php echo htmlspecialchars( $row[0], ENT_QUOTES ); ?></h3>
						<div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr)); gap:10px">
							<?php foreach ( array( 'いままで', 'AIでやると', '人がやること' ) as $k => $label ) : ?>
								<div style="border-radius:8px; padding:clamp(14px,3vw,18px); <?php echo 1 === $k ? 'background:#DCE8FA; box-shadow:inset 0 0 0 1.5px #0F2961' : 'background:#EFF1F4'; ?>">
									<p style="margin:0 0 6px; font-size:12px; font-weight:700; letter-spacing:0.08em; color:<?php echo 1 === $k ? '#0F2961' : '#5A6376'; ?>"><?php echo $label; ?></p>
									<p style="margin:0; font-size:clamp(13.5px,3.7vw,15px); line-height:1.8"><?php echo htmlspecialchars( $row[ $k + 1 ], ENT_QUOTES ); ?></p>
								</div>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
			<p style="margin:18px 0 0; font-size:clamp(12px,3.2vw,13.5px); line-height:1.8; color:#5A6376; text-align:center">※よくある業務をもとにした想定例です。実際のお客さまの事例ではありません。</p>
		</div>
	</section>

	<!-- ============================================================
	     04 サービスの特長（図解はすべてHTML/CSS。画像ではない）
	     ============================================================ -->
	<section style="background:#FFFFFF; border-top:1px solid #DFE7F3">
		<div style="max-width:1080px; margin:0 auto; padding:clamp(56px,11vw,112px) clamp(20px,5vw,40px)">
		<h2 style="margin:0 0 clamp(36px,8vw,64px); <?php echo $s_h2; ?>">サービスの特長</h2>

		<div style="display:flex; flex-direction:column; gap:clamp(36px,8vw,64px)">

			<!-- 特長1：業務データをAIデータベースに -->
			<div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr)); gap:clamp(20px,4vw,40px); align-items:center">
				<div>
					<h3 style="margin:0 0 14px; font-size:clamp(17px,4.6vw,23px); font-weight:900; line-height:1.6">社内のやり取りを、聞けば答えるAIに</h3>
					<p style="margin:0; font-size:clamp(14px,3.8vw,16px); line-height:1.95; color:#5A6376">TeamsやSlackなどのビジネスチャット、メール、オフィス文書をAIデータベースに保存します。探さなくても、質問すれば答えが返ってきます。</p>
				</div>
				<div aria-hidden="true" style="border-radius:10px; background:#F4F8FD; box-shadow:inset 0 0 0 1px #D3DDEC; aspect-ratio:16/10; display:flex; align-items:center; gap:clamp(10px,2.4vw,20px); padding:clamp(16px,3.4vw,28px)">
					<div style="flex:1 1 0; min-width:0; display:flex; flex-direction:column; gap:clamp(7px,1.6vw,11px)">
						<div style="background:#FFFFFF; box-shadow:inset 0 0 0 1px #D3DDEC; border-radius:6px; padding:clamp(8px,1.8vw,12px) clamp(9px,2vw,13px)">
							<p style="margin:0 0 5px; font-size:clamp(9px,2vw,11.5px); font-weight:700; color:#0F2961">ビジネスチャット</p>
							<span style="display:block; height:3px; border-radius:2px; background:#DFE7F3; margin-bottom:4px"></span>
							<span style="display:block; height:3px; width:64%; border-radius:2px; background:#DFE7F3"></span>
						</div>
						<div style="background:#FFFFFF; box-shadow:inset 0 0 0 1px #D3DDEC; border-radius:6px; padding:clamp(8px,1.8vw,12px) clamp(9px,2vw,13px)">
							<p style="margin:0 0 5px; font-size:clamp(9px,2vw,11.5px); font-weight:700; color:#0F2961">メール</p>
							<span style="display:block; height:3px; border-radius:2px; background:#DFE7F3; margin-bottom:4px"></span>
							<span style="display:block; height:3px; width:48%; border-radius:2px; background:#DFE7F3"></span>
						</div>
						<div style="background:#FFFFFF; box-shadow:inset 0 0 0 1px #D3DDEC; border-radius:6px; padding:clamp(8px,1.8vw,12px) clamp(9px,2vw,13px)">
							<p style="margin:0 0 5px; font-size:clamp(9px,2vw,11.5px); font-weight:700; color:#0F2961">オフィス文書</p>
							<span style="display:block; height:3px; border-radius:2px; background:#DFE7F3; margin-bottom:4px"></span>
							<span style="display:block; height:3px; width:72%; border-radius:2px; background:#DFE7F3"></span>
						</div>
					</div>
					<span style="flex:0 0 auto; width:0; height:0; border-top:clamp(7px,1.5vw,10px) solid transparent; border-bottom:clamp(7px,1.5vw,10px) solid transparent; border-left:clamp(9px,1.9vw,13px) solid #0F2961; display:block"></span>
					<div style="flex:1 1 0; min-width:0; background:#0F2961; border-radius:8px; padding:clamp(12px,2.6vw,20px); display:flex; flex-direction:column; gap:clamp(7px,1.5vw,10px)">
						<p style="margin:0; font-size:clamp(10px,2.2vw,13px); font-weight:700; color:#FFFFFF; line-height:1.5">AIデータベース</p>
						<span style="display:block; height:1px; background:#3D5786"></span>
						<div style="display:flex; flex-direction:column; gap:clamp(5px,1.2vw,8px)">
							<span style="display:block; height:clamp(7px,1.5vw,10px); border-radius:3px; background:#93AEDD"></span>
							<span style="display:block; height:clamp(7px,1.5vw,10px); border-radius:3px; background:#6C8CC4; width:88%"></span>
							<span style="display:block; height:clamp(7px,1.5vw,10px); border-radius:3px; background:#93AEDD; width:72%"></span>
							<span style="display:block; height:clamp(7px,1.5vw,10px); border-radius:3px; background:#6C8CC4; width:94%"></span>
						</div>
						<p style="margin:auto 0 0; font-size:clamp(8.5px,1.9vw,11px); color:#C6D3EA; line-height:1.5">聞けば答えられる状態で保存</p>
					</div>
				</div>
			</div>

			<!-- 特長2：現場は打ち合わせをするだけ -->
			<div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr)); gap:clamp(20px,4vw,40px); align-items:center">
				<div>
					<h3 style="margin:0 0 14px; font-size:clamp(17px,4.6vw,23px); font-weight:900; line-height:1.6">現場の方は、打ち合わせをするだけ</h3>
					<p style="margin:0; font-size:clamp(14px,3.8vw,16px); line-height:1.95; color:#5A6376">一番手間がかかるのは、いまの作業を整理して資料にするところ。お話とデータをもとに、当社がAIで見える化します。</p>
				</div>
				<div aria-hidden="true" style="border-radius:10px; background:#F4F8FD; box-shadow:inset 0 0 0 1px #D3DDEC; aspect-ratio:16/10; display:flex; flex-direction:column; gap:clamp(10px,2.2vw,16px); padding:clamp(16px,3.4vw,28px)">
					<div style="position:relative; background:#FFFFFF; box-shadow:inset 0 0 0 1px #DFE7F3; border-radius:6px; padding:clamp(10px,2.2vw,15px) clamp(11px,2.4vw,16px); overflow:hidden">
						<p style="margin:0 0 7px; font-size:clamp(9px,2vw,11.5px); font-weight:700; color:#79839A">現場での資料作成</p>
						<span style="display:block; height:3px; border-radius:2px; background:#E8ECF2; margin-bottom:4px"></span>
						<span style="display:block; height:3px; width:76%; border-radius:2px; background:#E8ECF2; margin-bottom:4px"></span>
						<span style="display:block; height:3px; width:58%; border-radius:2px; background:#E8ECF2"></span>
						<span style="position:absolute; left:8%; right:8%; top:50%; height:1.5px; background:#B4322A; transform:rotate(-9deg); display:block"></span>
						<span style="position:absolute; right:clamp(9px,2vw,14px); top:50%; transform:translateY(-50%); font-size:clamp(8.5px,1.9vw,11px); font-weight:700; color:#B4322A; background:#FFFFFF; padding:2px 5px; border-radius:3px">不要</span>
					</div>
					<div style="display:flex; align-items:center; gap:clamp(8px,1.8vw,12px)">
						<span style="flex:1 1 0; height:1px; background:#D3DDEC; display:block"></span>
						<span style="flex:0 0 auto; width:0; height:0; border-left:clamp(6px,1.3vw,9px) solid transparent; border-right:clamp(6px,1.3vw,9px) solid transparent; border-top:clamp(8px,1.7vw,11px) solid #0F2961; display:block"></span>
						<span style="flex:1 1 0; height:1px; background:#D3DDEC; display:block"></span>
					</div>
					<div style="flex:1 1 auto; display:flex; gap:clamp(9px,2vw,14px); align-items:stretch">
						<div style="flex:0 0 auto; width:clamp(58px,13vw,84px); display:flex; flex-direction:column; gap:clamp(5px,1.1vw,7px); justify-content:center">
							<span style="display:block; font-size:clamp(8px,1.8vw,10.5px); color:#5A6376; background:#FFFFFF; box-shadow:inset 0 0 0 1px #DFE7F3; border-radius:4px; padding:4px 6px; text-align:center">打ち合わせ</span>
							<span style="display:block; font-size:clamp(8px,1.8vw,10.5px); color:#5A6376; background:#FFFFFF; box-shadow:inset 0 0 0 1px #DFE7F3; border-radius:4px; padding:4px 6px; text-align:center">既存データ</span>
						</div>
						<span style="flex:0 0 auto; align-self:center; width:0; height:0; border-top:clamp(6px,1.3vw,9px) solid transparent; border-bottom:clamp(6px,1.3vw,9px) solid transparent; border-left:clamp(8px,1.7vw,11px) solid #0F2961; display:block"></span>
						<div style="flex:1 1 0; min-width:0; background:#0F2961; border-radius:8px; padding:clamp(11px,2.4vw,17px); display:flex; flex-direction:column; gap:clamp(6px,1.3vw,9px)">
							<p style="margin:0; font-size:clamp(9.5px,2.1vw,12.5px); font-weight:700; color:#FFFFFF; line-height:1.5">AIが業務を可視化</p>
							<div style="display:flex; flex-direction:column; gap:clamp(4px,1vw,6px)">
								<span style="display:block; height:clamp(6px,1.3vw,9px); border-radius:3px; background:#93AEDD"></span>
								<span style="display:block; height:clamp(6px,1.3vw,9px); border-radius:3px; background:#6C8CC4; width:84%"></span>
								<span style="display:block; height:clamp(6px,1.3vw,9px); border-radius:3px; background:#93AEDD; width:66%"></span>
							</div>
						</div>
					</div>
				</div>
			</div>

			<!-- 特長3：月次・年次の作業も忘れずに -->
			<div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr)); gap:clamp(20px,4vw,40px); align-items:center">
				<div>
					<h3 style="margin:0 0 14px; font-size:clamp(17px,4.6vw,23px); font-weight:900; line-height:1.6">月次や年次の作業も忘れずに実行</h3>
					<p style="margin:0; font-size:clamp(14px,3.8vw,16px); line-height:1.95; color:#5A6376">間が空いて忘れがちな作業も、AIが覚えて期日どおりに実行します。</p>
				</div>
				<div aria-hidden="true" style="border-radius:10px; background:#F4F8FD; box-shadow:inset 0 0 0 1px #D3DDEC; aspect-ratio:16/10; display:flex; flex-direction:column; gap:clamp(8px,1.8vw,12px); padding:clamp(16px,3.4vw,28px)">
					<div style="display:flex; align-items:center; justify-content:space-between; gap:10px">
						<p style="margin:0; font-size:clamp(10px,2.2vw,13px); font-weight:700; color:#0F2961">実行カレンダー</p>
						<span style="font-size:clamp(8.5px,1.9vw,11px); color:#5A6376">AIが自動で実行</span>
					</div>
					<div style="flex:1 1 auto; display:flex; flex-direction:column; gap:clamp(7px,1.6vw,11px)">
						<div style="display:flex; align-items:center; gap:clamp(8px,1.8vw,12px); background:#FFFFFF; box-shadow:inset 0 0 0 1px #D3DDEC; border-radius:6px; padding:clamp(8px,1.8vw,12px) clamp(9px,2vw,13px)">
							<span style="flex:0 0 auto; font-size:clamp(8.5px,1.9vw,11px); font-weight:700; color:#0F2961; background:#DCE8FA; border-radius:4px; padding:3px 7px">毎月</span>
							<span style="flex:1 1 0; min-width:0; font-size:clamp(9px,2vw,11.5px); color:#333333; line-height:1.5">請求書の発行と送付</span>
							<span style="flex:0 0 auto; width:clamp(12px,2.6vw,16px); height:clamp(12px,2.6vw,16px); border-radius:999px; background:#1F7A4D; display:block"></span>
						</div>
						<div style="display:flex; align-items:center; gap:clamp(8px,1.8vw,12px); background:#FFFFFF; box-shadow:inset 0 0 0 1px #D3DDEC; border-radius:6px; padding:clamp(8px,1.8vw,12px) clamp(9px,2vw,13px)">
							<span style="flex:0 0 auto; font-size:clamp(8.5px,1.9vw,11px); font-weight:700; color:#0F2961; background:#DCE8FA; border-radius:4px; padding:3px 7px">四半期</span>
							<span style="flex:1 1 0; min-width:0; font-size:clamp(9px,2vw,11.5px); color:#333333; line-height:1.5">定例レポートの作成</span>
							<span style="flex:0 0 auto; width:clamp(12px,2.6vw,16px); height:clamp(12px,2.6vw,16px); border-radius:999px; background:#1F7A4D; display:block"></span>
						</div>
						<div style="display:flex; align-items:center; gap:clamp(8px,1.8vw,12px); background:#FFFFFF; box-shadow:inset 0 0 0 1.5px #0F2961; border-radius:6px; padding:clamp(8px,1.8vw,12px) clamp(9px,2vw,13px)">
							<span style="flex:0 0 auto; font-size:clamp(8.5px,1.9vw,11px); font-weight:700; color:#FFFFFF; background:#0F2961; border-radius:4px; padding:3px 7px">毎年</span>
							<span style="flex:1 1 0; min-width:0; font-size:clamp(9px,2vw,11.5px); color:#333333; line-height:1.5; font-weight:700">年次の更新手続き</span>
							<span style="flex:0 0 auto; font-size:clamp(8px,1.8vw,10.5px); font-weight:700; color:#0F2961; white-space:nowrap">3日後</span>
						</div>
					</div>
					<p style="margin:0; font-size:clamp(8.5px,1.9vw,11px); color:#5A6376; line-height:1.5">1年に一度の作業も、期日どおりに実行します</p>
				</div>
			</div>

			<!-- 特長4：定額制 -->
			<div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr)); gap:clamp(20px,4vw,40px); align-items:center">
				<div>
					<h3 style="margin:0 0 14px; font-size:clamp(17px,4.6vw,23px); font-weight:900; line-height:1.6">AIなのに安心の定額制</h3>
					<p style="margin:0; font-size:clamp(14px,3.8vw,16px); line-height:1.95; color:#5A6376">使った量で料金が変わらないので、必要なだけお使いいただけます。</p>
				</div>
				<div aria-hidden="true" style="border-radius:10px; background:#F4F8FD; box-shadow:inset 0 0 0 1px #D3DDEC; aspect-ratio:16/10; display:flex; flex-direction:column; gap:clamp(10px,2.2vw,16px); padding:clamp(16px,3.4vw,28px)">
					<div style="display:flex; align-items:baseline; justify-content:space-between; gap:10px">
						<p style="margin:0; font-size:clamp(10px,2.2vw,13px); font-weight:700; color:#0F2961">使う量と料金</p>
						<span style="font-size:clamp(8.5px,1.9vw,11px); color:#5A6376">1ヶ月目 → 6ヶ月目</span>
					</div>
					<div style="flex:1 1 auto; display:flex; flex-direction:column; gap:clamp(12px,2.6vw,18px); justify-content:center">
						<div>
							<p style="margin:0 0 6px; font-size:clamp(8.5px,1.9vw,11px); color:#5A6376; line-height:1.5">依頼した作業の量</p>
							<div style="display:flex; align-items:flex-end; gap:clamp(4px,1vw,7px); height:clamp(34px,7.5vw,56px)">
								<span style="flex:1 1 0; height:32%; background:#93AEDD; border-radius:3px 3px 0 0; display:block"></span>
								<span style="flex:1 1 0; height:46%; background:#93AEDD; border-radius:3px 3px 0 0; display:block"></span>
								<span style="flex:1 1 0; height:58%; background:#6C8CC4; border-radius:3px 3px 0 0; display:block"></span>
								<span style="flex:1 1 0; height:72%; background:#6C8CC4; border-radius:3px 3px 0 0; display:block"></span>
								<span style="flex:1 1 0; height:88%; background:#3D5786; border-radius:3px 3px 0 0; display:block"></span>
								<span style="flex:1 1 0; height:100%; background:#0F2961; border-radius:3px 3px 0 0; display:block"></span>
							</div>
						</div>
						<div>
							<p style="margin:0 0 6px; font-size:clamp(8.5px,1.9vw,11px); color:#5A6376; line-height:1.5">お支払い</p>
							<div style="display:flex; align-items:center; gap:clamp(4px,1vw,7px)">
								<?php for ( $i = 0; $i < 6; $i++ ) : ?>
									<span style="flex:1 1 0; height:clamp(9px,2vw,13px); background:#DCE8FA; box-shadow:inset 0 0 0 1px #A9BCE0; border-radius:3px; display:block"></span>
								<?php endfor; ?>
							</div>
						</div>
					</div>
					<p style="margin:0; font-size:clamp(8.5px,1.9vw,11px); font-weight:700; color:#0F2961; line-height:1.5">量が増えても毎月同じ料金です</p>
				</div>
			</div>

		</div>
		</div>
	</section>

	<!-- ============================================================
	     04-2 手作業が止まる日
	     ============================================================ -->
	<section style="background:#EDF3FC; border-top:1px solid #DFE7F3">
		<div style="max-width:1080px; margin:0 auto; padding:clamp(56px,11vw,112px) clamp(20px,5vw,40px)">
			<h2 style="margin:0 0 clamp(28px,6vw,48px); <?php echo $s_h2; ?>"><span style="display:inline-block">手作業は、</span><span style="display:inline-block">ある日急に回らなくなります</span></h2>
			<div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,280px),1fr)); gap:14px">
				<?php foreach ( $lp_moments as $row ) : ?>
					<div style="background:#FFFFFF; border:1px solid #DFE7F3; border-radius:8px; padding:24px">
						<h3 style="margin:0 0 10px; font-size:clamp(15px,4.2vw,18px); font-weight:700; line-height:1.6; color:#0F2961"><?php echo htmlspecialchars( $row[0], ENT_QUOTES ); ?></h3>
						<p style="margin:0; font-size:clamp(13.5px,3.7vw,15px); line-height:1.85; color:#5A6376"><?php echo htmlspecialchars( $row[1], ENT_QUOTES ); ?></p>
					</div>
				<?php endforeach; ?>
			</div>
			<p style="margin:clamp(24px,5vw,36px) 0 0; font-size:clamp(14px,3.9vw,17px); font-weight:700; line-height:1.85; text-align:center"><span style="display:inline-block">まだ回っているうちに、</span><span style="display:inline-block">任せられる作業から見直しませんか。</span></p>
		</div>
	</section>

	<!-- ============================================================
	     05 活用診断の案内（唯一の反転面）
	     ============================================================ -->
	<section id="materials" style="background:#0F2961; color:#FFFFFF">
		<div style="max-width:1080px; margin:0 auto; padding:clamp(48px,9vw,88px) clamp(20px,5vw,40px)">
			<div style="text-align:center">
				<h2 style="margin:0 0 clamp(24px,5vw,36px); font-size:clamp(20px,5.2vw,30px); line-height:1.6; font-weight:900; color:#FFFFFF"><span style="display:inline-block">どの作業を任せられるか、</span><span style="display:inline-block">無料で診断します</span></h2>
				<a href="#form" class="lp-hv-navy-pale" style="display:inline-block; background:#FFFFFF; color:#0F2961; font-weight:700; font-size:clamp(15px,4vw,17px); padding:19px 34px; border-radius:6px; line-height:1.4">無料の活用診断を申し込む</a>
			</div>
		</div>
	</section>

	<!-- ============================================================
	     06 ご利用の流れ
	     ============================================================ -->
	<section style="max-width:1080px; margin:0 auto; padding:clamp(56px,11vw,112px) clamp(20px,5vw,40px)">
		<h2 style="margin:0 0 clamp(32px,7vw,56px); <?php echo $s_h2; ?>">ご利用の流れ</h2>
		<div style="display:flex; flex-direction:column; gap:0">
			<?php foreach ( $lp_flow as $i => $step ) : ?>
				<?php if ( $i > 0 ) : ?>
					<span aria-hidden="true" style="display:block; text-align:center; color:#0F2961; font-size:16px; line-height:1; padding:12px 0">▼</span>
				<?php endif; ?>
				<div style="<?php echo $s_flow_row; ?>; <?php echo $step[2] ? 'background:#DCE8FA; box-shadow:inset 0 0 0 1.5px #0F2961' : 'background:#EDF3FC'; ?>">
					<p style="<?php echo $s_flow_label; ?><?php echo $step[2] ? '; color:#0F2961' : ''; ?>"><?php echo htmlspecialchars( $step[0], ENT_QUOTES ); ?></p>
					<p style="<?php echo $s_flow_desc; ?>; color:<?php echo $step[2] ? '#333333' : '#5A6376'; ?>"><?php echo htmlspecialchars( $step[1], ENT_QUOTES ); ?></p>
				</div>
			<?php endforeach; ?>
		</div>
	</section>

	<!-- ============================================================
	     06-25 価格
	     subgrid でヘッダー部／機能リストの境界を3枚で揃える
	     （無料プランには注記行が無いので、subgrid なしだと段差ができる）
	     ============================================================ -->
	<section style="background:#FFFFFF">
		<div style="max-width:1080px; margin:0 auto; padding:clamp(56px,11vw,112px) clamp(20px,5vw,40px)">
			<h2 style="margin:0 0 clamp(32px,7vw,56px); <?php echo $s_h2; ?>">価格</h2>

			<div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,280px),1fr)); grid-template-rows:auto auto; gap:clamp(16px,3vw,24px); align-items:stretch">
				<?php foreach ( $lp_plans as $plan ) : ?>
					<div style="background:#FFFFFF; box-shadow:<?php echo $plan['highlight'] ? 'inset 0 0 0 2px #0F2961, 0 10px 26px rgba(15,41,97,0.12)' : 'inset 0 0 0 1px #D3DDEC, 0 6px 18px rgba(15,41,97,0.05)'; ?>; border-radius:14px; padding:clamp(26px,5vw,36px) clamp(22px,4.4vw,32px); display:grid; grid-row:span 2; grid-template-rows:subgrid">
						<div>
							<p style="margin:0 0 16px; font-size:clamp(13px,3.4vw,15px); font-weight:700; letter-spacing:0.1em; text-align:center; color:<?php echo $plan['highlight'] ? '#0F2961' : '#333333'; ?>"><?php echo htmlspecialchars( $plan['name'], ENT_QUOTES ); ?></p>
							<p style="margin:0 0 <?php echo '' === $plan['note'] ? 'clamp(22px,4.4vw,30px)' : '12px'; ?>; font-size:clamp(30px,7.6vw,42px); font-weight:900; line-height:1.2; text-align:center"><?php echo htmlspecialchars( $plan['price'], ENT_QUOTES ); ?></p>
							<?php if ( '' !== $plan['note'] ) : ?>
								<p style="margin:0 0 clamp(22px,4.4vw,30px); font-size:clamp(12px,3.2vw,13.5px); color:#79839A; text-align:center"><?php echo htmlspecialchars( $plan['note'], ENT_QUOTES ); ?></p>
							<?php endif; ?>
						</div>
						<div style="border-top:1px solid #DFE7F3; padding-top:clamp(20px,4.2vw,28px); display:flex; flex-direction:column; gap:14px">
							<?php foreach ( $plan['items'] as $item ) : ?>
								<p style="<?php echo $s_price_item; ?>"><span aria-hidden="true" style="<?php echo $s_price_check; ?>; <?php echo $plan['highlight'] ? 'background:#0F2961; color:#FFFFFF' : 'background:#DCE8FA; color:#0F2961'; ?>">✓</span><?php echo htmlspecialchars( $item, ENT_QUOTES ); ?></p>
							<?php endforeach; ?>
							<p style="margin:0 0 0 29px; font-size:clamp(13.5px,3.7vw,15.5px); line-height:1.7; color:#79839A">など</p>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<p style="margin:clamp(28px,6vw,44px) 0 0; font-size:clamp(13.5px,3.7vw,16px); font-weight:700; line-height:1.85; text-align:center">※初期導入費用（AIチャットセットアップ／AI自動化アプリ設計）が別途かかります。個別のお見積となります。</p>
		</div>
	</section>

	<!-- ============================================================
	     06-3 よくある質問
	     ============================================================ -->
	<section style="background:#FFFFFF">
		<div style="max-width:1080px; margin:0 auto; padding:clamp(56px,11vw,112px) clamp(20px,5vw,40px)">
			<h2 style="margin:0 0 clamp(24px,5vw,40px); <?php echo $s_h2; ?>">よくある質問</h2>
			<div style="display:flex; flex-direction:column; border-top:1px solid #D3DDEC">
				<?php foreach ( $lp_faq as $qa ) : ?>
					<details style="border-bottom:1px solid #D3DDEC">
						<summary style="<?php echo $s_faq_summary; ?>"><?php echo htmlspecialchars( $qa[0], ENT_QUOTES ); ?></summary>
						<p style="<?php echo $s_faq_answer; ?>"><?php echo htmlspecialchars( $qa[1], ENT_QUOTES ); ?></p>
					</details>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<!-- ============================================================
	     07 先行導入募集（カウントダウン・点滅などの煽り演出は使わない）
	     ============================================================ -->
	<section style="border-top:1px solid #DFE7F3; background:#EDF3FC">
		<div style="max-width:1080px; margin:0 auto; padding:clamp(56px,11vw,112px) clamp(20px,5vw,40px)">
			<div style="border:1px solid #0C1E3F; border-radius:10px; background:#FFFFFF; padding:clamp(28px,6.5vw,56px)">
				<h2 style="margin:0 0 clamp(24px,5vw,36px); font-size:clamp(22px,5.8vw,36px); line-height:1.5; font-weight:900">先行導入3社を募集しています。</h2>
				<p style="margin:0 0 18px; font-size:clamp(16px,4.4vw,20px); line-height:1.8; font-weight:700">初期設計費を半額でご提供します。</p>
				<p style="margin:0 0 clamp(24px,5vw,36px); font-size:clamp(14px,3.9vw,16px); line-height:1.95; color:#333333; max-width:34em">その代わり、導入後の効果を事例として公開させていただきます。</p>
				<div style="display:flex; flex-wrap:wrap; gap:12px 32px; border-top:1px solid #DFE7F3; padding-top:clamp(20px,4.5vw,28px)">
					<p style="margin:0; font-size:clamp(13.5px,3.7vw,15px); line-height:1.8"><span style="color:#79839A; margin-right:10px">対象</span>3社</p>
					<p style="margin:0; font-size:clamp(13.5px,3.7vw,15px); line-height:1.8"><span style="color:#79839A; margin-right:10px">条件</span>導入プロセスと効果測定へのご協力</p>
				</div>
			</div>
		</div>
	</section>

	<!-- ============================================================
	     08-3 クロージング・フォーム
	     ============================================================ -->
	<section id="form" style="background:#0C1E3F; color:#FFFFFF">
		<div style="max-width:1080px; margin:0 auto; padding:clamp(56px,11vw,112px) clamp(20px,5vw,40px); text-align:center">
			<h2 style="margin:0; font-size:clamp(22px,5.6vw,40px); line-height:1.45; font-weight:900; color:#FFFFFF">毎月くり返すその作業、<br>AIに任せませんか。</h2>
			<div style="height:clamp(40px,9vw,72px)" aria-hidden="true"></div>
			<p style="margin:0; font-size:clamp(15px,4.2vw,20px); line-height:1.9; color:#C6D3EA; font-weight:500">任せたい作業が決まっていなくても大丈夫です。<br>無料の活用診断で、一緒に見つけます。</p>
			<p style="margin:clamp(20px,4.5vw,32px) 0 0; font-size:clamp(14px,3.9vw,16px); line-height:1.9; color:#FFFFFF; font-weight:700">活用診断・お問い合わせ（無料）<br>会社名・お名前・メールだけで送れます。</p>

			<?php if ( '' !== $lp_form_html ) : ?>

				<?php
				/* 本番：Contact Form 7 が出力する。見た目は assets/lp.css の
				   「3-2. クロージングフォーム」で design に合わせ直している。 */
				echo $lp_form_html;
				?>

			<?php else : ?>

			<!-- フォールバック：CF7が使えない環境（tools/ のプレビュー等）向けの静的フォーム。
			     送信はできない。項目・見た目はCF7版と揃えてある。 -->
			<form action="<?php echo $u_form; ?>" method="post" style="margin:clamp(36px,8vw,64px) auto 0; text-align:left; background:#FFFFFF; color:#333333; border-radius:10px; padding:clamp(24px,6vw,44px); width:100%; max-width:640px; display:flex; flex-direction:column; gap:22px">

				<div style="display:flex; flex-direction:column; gap:8px">
					<label for="lp-company" style="<?php echo $s_field_label; ?>">会社名 <span style="color:#0F2961">必須</span></label>
					<input id="lp-company" name="company" type="text" required autocomplete="organization" style="<?php echo $s_field; ?>">
				</div>

				<div style="display:flex; flex-direction:column; gap:8px">
					<label for="lp-name" style="<?php echo $s_field_label; ?>">お名前 <span style="color:#0F2961">必須</span></label>
					<input id="lp-name" name="name" type="text" required autocomplete="name" style="<?php echo $s_field; ?>">
				</div>

				<div style="display:flex; flex-direction:column; gap:8px">
					<label for="lp-email" style="<?php echo $s_field_label; ?>">メールアドレス <span style="color:#0F2961">必須</span></label>
					<!-- font-size:16px は必須（iOS Safari の自動ズーム防止） -->
					<input id="lp-email" name="email" type="email" required autocomplete="email" inputmode="email" style="<?php echo $s_field; ?>">
				</div>

				<div style="display:flex; flex-direction:column; gap:8px">
					<label for="lp-size" style="<?php echo $s_field_label; ?>">従業員数 <span style="color:#5A6376">任意</span></label>
					<select id="lp-size" name="size" style="<?php echo $s_field; ?>">
						<option value="">選択してください</option>
						<option value="10">〜10名</option>
						<option value="50">11〜50名</option>
						<option value="100">51〜100名</option>
						<option value="101+">101名以上</option>
					</select>
				</div>

				<div style="display:flex; flex-direction:column; gap:8px">
					<label for="lp-task" style="<?php echo $s_field_label; ?>">気になっている作業 <span style="color:#5A6376">任意</span></label>
					<select id="lp-task" name="task" style="<?php echo $s_field; ?>">
						<option value="">選択してください</option>
						<option value="transcribe">転記・入力</option>
						<option value="check">照合・確認</option>
						<option value="report">集計・報告</option>
						<option value="remind">催促・連絡</option>
						<option value="undecided">まだ決まっていない</option>
					</select>
				</div>

				<div>
					<span style="<?php echo $s_field_label; ?>; display:block; margin-bottom:8px">ご希望</span>
					<?php
					$lp_requests = array(
						'lp-request-shindan' => '無料の活用診断を受けたい',
						'lp-request-talk'    => '話を聞いてみたい',
					);
					$lp_first = true;
					foreach ( $lp_requests as $rid => $rlabel ) :
						?>
						<label for="<?php echo $rid; ?>" style="display:flex; align-items:flex-start; gap:12px; font-size:15px; line-height:1.7; padding:14px; border:1px solid #DFE7F3; border-radius:6px; background:#FBFCFE; cursor:pointer<?php echo $lp_first ? '' : '; margin-top:12px'; ?>">
							<input id="<?php echo $rid; ?>" name="request-type[]" type="checkbox" value="<?php echo htmlspecialchars( $rlabel, ENT_QUOTES ); ?>" style="width:20px; height:20px; margin:2px 0 0; accent-color:#0F2961">
							<span><?php echo htmlspecialchars( $rlabel, ENT_QUOTES ); ?></span>
						</label>
						<?php
						$lp_first = false;
					endforeach;
					?>
				</div>

				<label for="lp-acceptance" style="display:flex; align-items:flex-start; gap:12px; font-size:15px; line-height:1.7; padding:14px; border:1px solid #DFE7F3; border-radius:6px; background:#FBFCFE; cursor:pointer">
					<input id="lp-acceptance" name="acceptance" type="checkbox" value="1" required style="width:20px; height:20px; margin:2px 0 0; accent-color:#0F2961">
					<span><a href="<?php echo $u_privacy; ?>" target="_blank" rel="noopener">個人情報保護方針</a>に同意する<span style="white-space:nowrap">（必須）</span></span>
				</label>

				<button type="submit" class="lp-hv-navy" style="width:100%; background:#0F2961; color:#FFFFFF; font-weight:700; font-size:clamp(15px,4vw,18px); padding:20px; border:none; border-radius:6px; cursor:pointer; min-height:56px">この内容で申し込む</button>
				<p style="margin:0; font-size:12.5px; line-height:1.8; color:#5A6376">2営業日以内にメールでご返信します。しつこい営業はしません。</p>
			</form>

			<?php endif; ?>

			<!-- 送信完了のお礼。既定は非表示で、CF7の wpcf7mailsent を
			     受けてページ下部のスクリプトが hidden を外す。 -->
			<div id="lp-form-done" hidden style="margin:clamp(28px,6vw,44px) auto 0; max-width:640px; text-align:left; background:#FFFFFF; color:#333333; border-radius:10px; padding:clamp(24px,5vw,36px)">
				<p style="margin:0 0 10px; font-size:clamp(16px,4.3vw,19px); line-height:1.6; font-weight:900; color:#0F2961">お問い合わせありがとうございます。</p>
				<p style="margin:0; font-size:clamp(13.5px,3.7vw,15px); line-height:1.95">担当より2営業日以内にご連絡いたします。</p>
			</div>
		</div>
	</section>

	<!-- ============================================================
	     09 会社概要
	     ============================================================ -->
	<section id="company" style="background:#FFFFFF">
		<div style="max-width:1080px; margin:0 auto; padding:clamp(56px,11vw,112px) clamp(20px,5vw,40px)">
			<h2 style="margin:0 0 clamp(28px,6vw,44px); <?php echo $s_h2; ?>">会社概要</h2>
			<p style="margin:0 auto; max-width:44em; font-size:clamp(14px,3.9vw,16.5px); line-height:2.05; color:#333333">株式会社ふえんは、これまでDX内製化支援、とくにノーコードで従業員が自分で業務アプリを開発する「市民開発」の導入研修を行なってきました。ノーコードからAIにツールが変化する中で、AIを活用したいものの、技術進歩が早くなかなか自社で活用できないというお悩みやご相談を多くいただき、業務の一部を私たちのかんたんAIで行うことで、AIを業務で活用でき、より本業に注力することができると考えています。</p>

			<div style="margin:clamp(40px,8vw,72px) 0 0; background:#F4F8FD; box-shadow:inset 0 0 0 1px #D3DDEC; border-radius:10px; padding:clamp(20px,4.4vw,32px) clamp(20px,4.4vw,40px)">
				<?php foreach ( $lp_corp as $i => $row ) : ?>
					<div style="<?php echo $s_corp_row; ?><?php echo $i > 0 ? '; border-top:1px solid #DFE7F3' : ''; ?>">
						<p style="<?php echo $s_corp_label; ?>"><?php echo htmlspecialchars( $row[0], ENT_QUOTES ); ?></p>
						<p style="<?php echo $s_corp_value; ?>"><?php echo $row[1]; /* 改行タグを含むので意図的にエスケープしない */ ?></p>
					</div>
				<?php endforeach; ?>
			</div>

			<h3 style="margin:clamp(40px,8vw,72px) 0 clamp(18px,4vw,26px); font-size:clamp(15px,4.2vw,18px); font-weight:900; letter-spacing:0.06em">書籍出版</h3>
			<div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,320px),1fr)); gap:clamp(16px,3vw,24px)">
				<div style="display:flex; gap:clamp(16px,3.4vw,24px); align-items:flex-start; background:#F4F8FD; box-shadow:inset 0 0 0 1px #D3DDEC; border-radius:10px; padding:clamp(20px,4.4vw,28px)">
					<img src="<?php echo $u_img; ?>/book-nocodeshift.png" alt="ノーコードシフト" width="204" height="296" loading="lazy" decoding="async" style="flex:0 0 auto; width:clamp(76px,17vw,104px); height:auto; border-radius:3px; box-shadow:0 4px 12px rgba(15,41,97,0.14); display:block">
					<div style="flex:1 1 0; min-width:0">
						<p style="margin:0 0 10px; font-size:11.5px; font-weight:700; color:#0F2961; background:#DCE8FA; border-radius:4px; padding:4px 9px; display:inline-block">2021.06</p>
						<p style="margin:0 0 10px; font-size:clamp(15px,4vw,17px); font-weight:700; line-height:1.6">ノーコードシフト</p>
						<p style="margin:0; font-size:clamp(13px,3.5vw,14.5px); line-height:1.85; color:#5A6376">日本で初のノーコードをテーマにしたビジネス書。Amazonビジネス＋ITカテゴリで1位。</p>
					</div>
				</div>
				<div style="display:flex; gap:clamp(16px,3.4vw,24px); align-items:flex-start; background:#F4F8FD; box-shadow:inset 0 0 0 1px #D3DDEC; border-radius:10px; padding:clamp(20px,4.4vw,28px)">
					<img src="<?php echo $u_img; ?>/book-genba-dx.png" alt="現場が動くDX ノーコードから始める市民開発実践ガイド" width="224" height="296" loading="lazy" decoding="async" style="flex:0 0 auto; width:clamp(76px,17vw,104px); height:auto; border-radius:3px; box-shadow:0 4px 12px rgba(15,41,97,0.14); display:block">
					<div style="flex:1 1 0; min-width:0">
						<p style="margin:0 0 10px; font-size:11.5px; font-weight:700; color:#0F2961; background:#DCE8FA; border-radius:4px; padding:4px 9px; display:inline-block">2026.03</p>
						<p style="margin:0 0 10px; font-size:clamp(15px,4vw,17px); font-weight:700; line-height:1.6">現場が動くDX<br>ノーコードから始める市民開発実践ガイド</p>
						<p style="margin:0; font-size:clamp(13px,3.5vw,14.5px); line-height:1.85; color:#5A6376">「ふえん式 市民開発フレームワーク」に基づき、市民開発を企業内に浸透・定着させるための実践知と体系的アプローチ。</p>
					</div>
				</div>
			</div>
		</div>
	</section>

	<?php if ( $lp_has_pickup ) : ?>
	<!-- ============================================================
	     10 ピックアップ記事
	     プラグイン ai-bpo-pickup で指定した投稿。0件なら丸ごと出さない。
	     ============================================================ -->
	<section style="background:#EDF3FC; border-top:1px solid #DFE7F3">
		<div style="max-width:1080px; margin:0 auto; padding:clamp(56px,11vw,112px) clamp(20px,5vw,40px)">
			<h2 style="margin:0 0 clamp(32px,7vw,56px); <?php echo $s_h2; ?>">ピックアップ記事</h2>
			<div style="<?php echo $s_post_grid; ?>">
				<?php foreach ( $lp_pickup as $item ) : ?>
					<?php lp_render_post_card( $item ); ?>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<?php if ( ! empty( $lp_latest ) ) : ?>
	<!-- ============================================================
	     11 新着記事
	     ============================================================ -->
	<section style="<?php echo $s_latest_shell; ?>">
		<div style="max-width:1080px; margin:0 auto; padding:clamp(56px,11vw,112px) clamp(20px,5vw,40px)">
			<h2 style="margin:0 0 clamp(32px,7vw,56px); <?php echo $s_h2; ?>">新着記事</h2>
			<div style="<?php echo $s_post_grid; ?>">
				<?php foreach ( $lp_latest as $item ) : ?>
					<?php lp_render_post_card( $item ); ?>
				<?php endforeach; ?>
			</div>
			<p style="margin:clamp(32px,7vw,52px) 0 0; text-align:center">
				<a href="<?php echo $u_archives; ?>" class="lp-hv-navy-pale" style="display:inline-block; background:#FFFFFF; color:#0F2961; box-shadow:inset 0 0 0 1.5px #0F2961; border-radius:6px; padding:17px 34px; font-weight:700; font-size:clamp(14px,3.8vw,16px); line-height:1.4">記事一覧を見る</a>
			</p>
		</div>
	</section>
	<?php endif; ?>

	<?php if ( ! empty( $lp_areas ) ) : ?>
	<!-- ============================================================
	     12 地域別のAI導入（都道府県・市区町村ページへのリンクだけ）
	     ============================================================ -->
	<section style="background:#F7F9FC; border-top:1px solid #DFE7F3">
		<div style="max-width:1080px; margin:0 auto; padding:clamp(48px,9vw,88px) clamp(20px,5vw,40px)">
			<h2 style="margin:0 0 clamp(24px,5vw,40px); <?php echo $s_h2; ?>"><a href="<?php echo htmlspecialchars( $lp_area_url, ENT_QUOTES ); ?>" style="color:inherit">地域別のAI導入</a></h2>
			<div style="display:flex; flex-direction:column; gap:clamp(20px,4vw,28px)">
				<?php foreach ( $lp_areas as $pref ) : ?>
					<div>
						<h3 style="margin:0 0 10px; font-size:clamp(15px,4vw,17px); font-weight:700; line-height:1.5">
							<a href="<?php echo htmlspecialchars( $pref['url'], ENT_QUOTES ); ?>" style="color:#0F2961"><?php echo htmlspecialchars( $pref['name'], ENT_QUOTES ); ?></a>
						</h3>
						<?php if ( ! empty( $pref['cities'] ) ) : ?>
							<p style="margin:0; font-size:clamp(13px,3.5vw,14px); line-height:2; color:#5A6376">
								<?php foreach ( $pref['cities'] as $i => $city ) : ?><?php echo $i ? '<span aria-hidden="true" style="margin:0 6px; color:#B8C1D1">|</span>' : ''; ?><a href="<?php echo htmlspecialchars( $city['url'], ENT_QUOTES ); ?>" style="color:#2A4A8A; white-space:nowrap"><?php echo htmlspecialchars( $city['name'], ENT_QUOTES ); ?></a><?php endforeach; ?>
							</p>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<!-- ============================================================
	     08-4 フッター
	     下パディングが大きいのは追従CTAバーに隠れないため
	     ============================================================ -->
	<footer style="background:#081428; color:#A3AFC4">
		<div style="max-width:1080px; margin:0 auto; padding:clamp(40px,8vw,64px) clamp(20px,5vw,40px) clamp(96px,18vw,120px); display:flex; flex-wrap:wrap; gap:32px; justify-content:space-between">
			<div>
				<p style="margin:0 0 16px"><img src="<?php echo $u_img; ?>/logo-trim.png" alt="かんたんAI" width="885" height="155" loading="lazy" decoding="async" style="height:28px; width:auto; display:block; filter:brightness(0) invert(1)"></p>
				<p style="margin:0 0 6px; font-size:13px; line-height:1.9">株式会社ふえん</p>
			</div>
			<div style="display:flex; flex-direction:column; gap:12px">
				<a href="<?php echo $u_privacy; ?>" target="_blank" rel="noopener" class="lp-hv-white" style="color:#A3AFC4; font-size:13px">プライバシーポリシー</a>
				<a href="<?php echo $u_tokusho; ?>" class="lp-hv-white" style="color:#A3AFC4; font-size:13px">特定商取引法に基づく表記</a>
				<a href="#company" class="lp-hv-white" style="color:#A3AFC4; font-size:13px">会社概要</a>
				<a href="<?php echo $u_archives; ?>" class="lp-hv-white" style="color:#A3AFC4; font-size:13px">記事一覧</a>
				<a href="<?php echo $u_company; ?>" class="lp-hv-white" style="color:#A3AFC4; font-size:13px">運営会社サイト</a>
			</div>
		</div>
	</footer>

	<!-- ============================================================
	     追従CTAバー（スクロール進捗30%以上で表示）
	     ============================================================ -->
	<div class="lp-sticky-cta" style="position:fixed; left:0; right:0; bottom:0; z-index:50; background:rgba(255,255,255,0.97); backdrop-filter:blur(8px); -webkit-backdrop-filter:blur(8px); border-top:1px solid #D3DDEC; padding:12px clamp(16px,5vw,40px) calc(12px + env(safe-area-inset-bottom))">
		<div style="max-width:1080px; margin:0 auto">
			<a href="#form" class="lp-hv-navy" style="display:block; text-align:center; background:#0F2961; color:#FFFFFF; font-weight:700; font-size:clamp(14.5px,3.9vw,17px); padding:17px 20px; border-radius:6px; line-height:1.4">無料の活用診断を申し込む</a>
		</div>
	</div>

</div>

<script>
/* スクロール連動はこの2つの真偽値だけ。値が変わったときだけ class を書き換える。
     scrolled … ヘッダーの白レイヤーの opacity（> 24px）
     showBar  … 追従CTAバーの表示（スクロール進捗 >= 30%） */
(function () {
	var body = document.body;
	var scrolled = null;
	var showBar = null;
	var ticking = false;

	function update() {
		var d = document.documentElement;
		var max = (d.scrollHeight - d.clientHeight) || 1;
		var y = window.pageYOffset || d.scrollTop || 0;
		var nextScrolled = y > 24;
		var nextShowBar = (y / max) >= 0.3;

		if (nextScrolled !== scrolled) {
			scrolled = nextScrolled;
			body.classList.toggle('lp-is-scrolled', scrolled);
		}
		if (nextShowBar !== showBar) {
			showBar = nextShowBar;
			body.classList.toggle('lp-is-cta', showBar);
		}
	}

	function onScroll() {
		if (ticking) return;
		ticking = true;
		window.requestAnimationFrame(function () {
			ticking = false;
			update();
		});
	}

	window.addEventListener('scroll', onScroll, { passive: true });
	window.addEventListener('resize', onScroll, { passive: true });
	update();
})();

/* 送信成功時にお礼のブロックを出す。
     wpcf7mailsent は CF7 が document まで bubble させるカスタムイベント。
     CF7が無い環境（tools/ のプレビュー）では単に何も起きない。 */
(function () {
	var done = document.getElementById('lp-form-done');
	if (!done) return;

	document.addEventListener('wpcf7mailsent', function () {
		done.hidden = false;
		done.scrollIntoView({ behavior: 'smooth', block: 'center' });
	});
})();
</script>
