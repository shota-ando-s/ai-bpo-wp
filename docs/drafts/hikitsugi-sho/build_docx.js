// 引き継ぎ書のWordを作る。使い方: node build_docx.js（要 npm の docx。文面は content.json）
const fs = require('fs'), path = require('path');
const d = require('docx');
const C = JSON.parse(fs.readFileSync(path.join(__dirname, 'content.json'), 'utf8'));
const FONT = 'Yu Gothic', W = [2700, 7300], H = [1900, 3100, 1900, 3100];
const b = { style: d.BorderStyle.SINGLE, size: 4, color: 'B8C2D2' }, borders = { top: b, bottom: b, left: b, right: b };
const run = (text, o = {}) => new d.TextRun({ text, font: FONT, size: 20, ...o });
const p = (text, o = {}, po = {}) => new d.Paragraph({ children: [run(text, o)], spacing: { after: 40, line: 300, lineRule: d.LineRuleType.EXACT }, ...po });
const cell = (kids, w, o = {}) => new d.TableCell({ children: kids, borders, width: { size: w, type: d.WidthType.DXA }, margins: { top: 70, bottom: 70, left: 110, right: 110 }, ...(o.bg ? { shading: { type: d.ShadingType.CLEAR, fill: o.bg } } : {}) });
const table = (cols, rows) => new d.Table({ width: { size: cols.reduce((a, c) => a + c), type: d.WidthType.DXA }, columnWidths: cols, rows });
const row = (children, h) => new d.TableRow({ children, cantSplit: true, ...(h ? { height: { value: h, rule: d.HeightRule.ATLEAST } } : {}) });
function form(ex, breakBefore) {
  const head = ex ? ex.head : [['作成日', ''], ['前任者', ''], ['後任者', ''], ['引き継ぎ完了予定日', '']];
  const hr = i => row([0, 1].flatMap(k => [cell([p(head[i + k][0], { bold: true, size: 19 })], H[0], { bg: 'E8EDF4' }), cell([p(head[i + k][1])], H[1])]));
  return [
    new d.Paragraph({ heading: d.HeadingLevel.HEADING_1, pageBreakBefore: breakBefore, children: [new d.TextRun(ex ? `業務引き継ぎ書　記入例：${ex.title}` : '業務引き継ぎ書')] }),
    p(ex ? 'この記入例の会社・人物・取引先は、説明のために作った架空のものです。' : '1つの業務につき1枚で書きます。パスワードは書かず、保管場所だけを書いてください。', { size: 18, color: '5A6376' }, { spacing: { after: 100, line: 300, lineRule: d.LineRuleType.EXACT } }),
    table(H, [hr(0), hr(2)]), p('', { size: 10 }, { spacing: { after: 0, line: 160, lineRule: d.LineRuleType.EXACT } }),
    table(W, C.fields.map(([n, hint], i) => row([
      cell([p(n, { bold: true }), ...(ex ? [] : [p(hint, { size: 16, color: '5A6376' })])], W[0], { bg: 'E8EDF4' }),
      cell(ex ? ex.body[i].map(t => p(t)) : [p('')], W[1])], ex ? 0 : [2, 6, 7].includes(i) ? 1750 : 1050))),
  ];
}
const doc = new d.Document({
  creator: 'かんたんAI編集部', title: '業務引き継ぎ書テンプレート',
  styles: { default: { document: { run: { font: FONT, size: 21 } }, heading1: { run: { font: FONT, size: 30, bold: true, color: '1A2F5E' }, paragraph: { spacing: { before: 0, after: 100 }, keepNext: true } } } },
  sections: [{ properties: { page: { size: { width: 11906, height: 16838 }, margin: { top: 900, bottom: 800, left: 953, right: 953 } } }, children: [...form(null, false), ...C.examples.flatMap(e => form(e, true))] }],
});
d.Packer.toBuffer(doc).then(x => fs.writeFileSync(path.join(__dirname, 'hikitsugi-sho-template.docx'), x));
