"""引き継ぎ書のExcelを作る。使い方: python3 build_xlsx.py（文面は content.json）"""
import json, math, os
from openpyxl import Workbook
from openpyxl.styles import Alignment, Border, Font, PatternFill, Side
from openpyxl.worksheet.datavalidation import DataValidation

HERE = os.path.dirname(os.path.abspath(__file__))
C = json.load(open(os.path.join(HERE, "content.json"), encoding="utf-8"))
FONT = "Yu Gothic"
NAVY, PALE, INPUT, GRAY = "1A2F5E", "E8EDF4", "FFFBE6", "5A6376"
line = Side(style="thin", color="B8C2D2")
BOX = Border(left=line, right=line, top=line, bottom=line)
WRAP = Alignment(wrap_text=True, vertical="top")
MID = Alignment(wrap_text=True, vertical="center")
fill = lambda c: PatternFill("solid", fgColor=c)
wb = Workbook()


def sheet(title, widths, landscape=False):
    ws = wb.create_sheet(title)
    ws.sheet_view.showGridLines = False
    for col, w in zip("ABCDEFGH", widths):
        ws.column_dimensions[col].width = w
    ws.page_setup.paperSize = ws.PAPERSIZE_A4
    ws.page_setup.orientation = "landscape" if landscape else "portrait"
    ws.page_setup.fitToWidth, ws.page_setup.fitToHeight = 1, 1
    ws.sheet_properties.pageSetUpPr.fitToPage = True
    ws.print_options.horizontalCentered = True
    ws.page_margins.left = ws.page_margins.right = 0.5
    return ws


def put(ws, ref, v, bold=False, size=11, color="000000", bg=None, box=True, al=WRAP):
    c = ws[ref]
    c.value, c.font, c.alignment = v, Font(name=FONT, size=size, bold=bold, color=color), al
    if bg:
        c.fill = fill(bg)
    if box:
        c.border = BOX
    return c


def lines(text, width):
    """全角を2として、その列幅で何行になるか"""
    return sum(max(1, math.ceil(sum(2 if ord(ch) > 255 else 1 for ch in t) / (width - 3))) for t in text.split("\n"))


def form(title, example=None):
    ws = sheet(title, [24, 28, 19, 28])
    ws.merge_cells("A1:D1")
    put(ws, "A1", "業務引き継ぎ書" + (f"　記入例：{example['title']}" if example else ""), True, 16, NAVY, box=False, al=MID)
    ws.row_dimensions[1].height = 32
    ws.merge_cells("A2:D2")
    put(ws, "A2", "この記入例の会社・人物・取引先は、説明のために作った架空のものです。" if example
        else "黄色の欄に記入します。1つの業務につき1枚。シートをコピーして使ってください。", size=10, color=GRAY, box=False, al=MID)
    ws.row_dimensions[2].height = 20
    head = example["head"] if example else [["作成日", ""], ["前任者", ""], ["後任者", ""], ["引き継ぎ完了予定日", ""]]
    for i, (k, v) in enumerate(head):
        r, (a, b) = 3 + i // 2, (("A", "B"), ("C", "D"))[i % 2]
        put(ws, f"{a}{r}", k, True, bg=PALE, al=MID)
        put(ws, f"{b}{r}", v or None, bg=None if example else INPUT, al=MID)
        ws.row_dimensions[r].height = 24
    for i, (name, hint) in enumerate(C["fields"]):
        r = 6 + i
        put(ws, f"A{r}", name if example else f"{name}\n（{hint}）", True, 10.5, bg=PALE)
        ws.merge_cells(f"B{r}:D{r}")
        text = "\n".join(example["body"][i]) if example else None
        put(ws, f"B{r}", text, bg=None if example else INPUT)
        for col in "CD":
            ws[f"{col}{r}"].border = BOX
        ws.row_dimensions[r].height = max(40, 19 * lines(text, 75) + 10) if example else (120 if i in (2, 6, 7) else 66)
    ws.print_area = "A1:D13"
    return ws


def tasks(title, rows=None):
    ws = sheet(title, [5, 32, 10, 28, 14, 14, 16], True)
    ws.merge_cells("A1:G1")
    put(ws, "A1", "業務一覧" + ("　記入例：事務職" if rows else ""), True, 16, NAVY, box=False, al=MID)
    ws.row_dimensions[1].height = 32
    ws.merge_cells("A2:G2")
    put(ws, "A2", "架空の例です。" if rows else "担当している業務をすべて書き出します。頻度・引き継ぎ書・状況は、一覧から選べます。",
        size=10, color=GRAY, box=False, al=MID)
    ws.row_dimensions[2].height = 20
    for col, h in zip("ABCDEFG", ["No.", "業務名", "頻度", "時期・期限", "後任者", "引き継ぎ書", "状況"]):
        put(ws, f"{col}3", h, True, color="FFFFFF", bg=NAVY, al=MID)
    ws.row_dimensions[3].height = 24
    n = len(rows) if rows else 25
    for i in range(n):
        r = 4 + i
        put(ws, f"A{r}", i + 1, al=Alignment(horizontal="center", vertical="center"))
        for j, col in enumerate("BCDEFG"):
            put(ws, f"{col}{r}", rows[i][j] if rows else None, bg=None if rows else INPUT, al=MID)
        ws.row_dimensions[r].height = 24
    if not rows:
        for col, opts in (("C", "日次,週次,月次,年次,不定期"), ("F", "未作成,作成中,作成済み"), ("G", "未着手,引き継ぎ中,引き継ぎ済み")):
            dv = DataValidation(type="list", formula1=f'"{opts}"', allow_blank=True)
            ws.add_data_validation(dv)
            dv.add(f"{col}4:{col}{3 + n}")
        ws.freeze_panes = "A4"
    ws.print_area = f"A1:G{3 + n}"


ws = sheet("使い方", [5, 88])
ws.merge_cells("A1:B1")
put(ws, "A1", "業務引き継ぎ書テンプレート", True, 18, NAVY, box=False, al=MID)
ws.row_dimensions[1].height = 36
for i, t in enumerate([
    "「業務一覧」に、担当している業務をすべて書き出します。",
    "止まると困る業務から順に、「引き継ぎ書」のシートをコピーして、1業務1枚で書きます。",
    "書き方に迷ったら、「例_」で始まるシートを見てください（事務職・営業・経理）。",
    "書いた引き継ぎ書を見ながら、後任者に一度やってもらい、足りない所を書き足します。",
], 1):
    put(ws, f"A{i + 2}", i, True, color="FFFFFF", bg=NAVY, al=Alignment(horizontal="center", vertical="center"))
    put(ws, f"B{i + 2}", t, al=MID)
    ws.row_dimensions[i + 2].height = 28
for r, t, b in ((8, "気をつけること", True), (9, "・記入するのは黄色の欄です。項目は、自社に合わせて増やしたり減らしたりできます。", False),
                (10, "・パスワードは書かず、保管場所だけを書いてください。", False),
                (11, "・お客様の個人情報は必要な分だけにし、ファイルを見られる人を限ってください。", False),
                (13, "自由に書き換えて、社内でお使いいただけます。", False),
                (14, "作成：かんたんAI編集部（運営：株式会社ふえん）　https://kantan-ai.jp/handover-document-template/", False)):
    ws.merge_cells(f"A{r}:B{r}")
    put(ws, f"A{r}", t, b, 12 if b else 10.5, NAVY if b else (GRAY if r > 12 else "000000"), box=False, al=MID)
    ws.row_dimensions[r].height = 22
tasks("業務一覧")
form("引き継ぎ書")
tasks("例_業務一覧", C["tasks"])
for e in C["examples"]:
    form(f"例_{e['key']}", e)
wb.remove(wb["Sheet"])
wb.properties.creator, wb.properties.title = "かんたんAI編集部", "業務引き継ぎ書テンプレート"
wb.save(os.path.join(HERE, "hikitsugi-sho-template.xlsx"))
