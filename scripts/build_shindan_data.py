#!/usr/bin/env python3
"""data/subsidies/*.yml から診断ツール用のJSONを作る

使い方:
    python3 scripts/build_shindan_data.py

出力（plugins/hikitsugi-shindan/data/）:
    subsidies.json      全国分をまとめたもの（確認・テスト用。ページでは読まない）
    index.json          都道府県の一覧。診断ページに埋め込む
    pref/<県>.json      その県の市区町村と、使える制度（国の制度を含む）。県を選んだときに読む
"""

import datetime
import glob
import hashlib
import json
import os
import sys

import yaml

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SRC = os.path.join(ROOT, "data", "subsidies")
OUT = os.path.join(ROOT, "plugins", "hikitsugi-shindan", "data", "subsidies.json")
OUT_INDEX = os.path.join(os.path.dirname(OUT), "index.json")
OUT_PREF = os.path.join(os.path.dirname(OUT), "pref")

REQUIRED = ["id", "name", "org", "area", "targets", "period", "url", "checked", "confidence"]
TARGET_KEYS = {"efficiency", "consulting", "training"}


def to_jsonable(v):
    """YAMLが日付に変換した値を文字列に戻す"""
    if isinstance(v, (datetime.date, datetime.datetime)):
        return v.isoformat()
    if isinstance(v, dict):
        return {k: to_jsonable(x) for k, x in v.items()}
    if isinstance(v, list):
        return [to_jsonable(x) for x in v]
    return v


def dump(data):
    return json.dumps(data, ensure_ascii=False, separators=(",", ":"))


def write_split(data):
    """都道府県ごとのファイルと、その一覧を書き出す。

    制度の並びは subsidies.json と同じにする。補助額が同じ制度は並び順でおすすめが決まるので、
    国の制度を別のファイルに分けると診断結果が変わる。
    """
    os.makedirs(OUT_PREF, exist_ok=True)
    prefs = []
    for pref in data["areas"]:
        code = pref["code"]
        text = dump({
            "cities": pref["cities"],
            "subsidies": [s for s in data["subsidies"]
                          if s["area"] in ("national", code) or s["area"].startswith(code + "/")],
        })
        with open(os.path.join(OUT_PREF, f"{code}.json"), "w", encoding="utf-8") as f:
            f.write(text)
        # v は中身から作る。中身が変わったときだけ、ブラウザに読み直させる
        prefs.append({"code": code, "name": pref["name"], "v": hashlib.sha256(text.encode()).hexdigest()[:10]})
    keep = {f"{p['code']}.json" for p in prefs}
    for path in glob.glob(os.path.join(OUT_PREF, "*.json")):
        if os.path.basename(path) not in keep:
            os.remove(path)
    with open(OUT_INDEX, "w", encoding="utf-8") as f:
        f.write(dump({"generated": data["generated"], "areas": prefs}))


def main():
    areas = yaml.safe_load(open(os.path.join(SRC, "areas.yml"), encoding="utf-8"))
    area_codes = {"national"}
    for pref in areas:
        area_codes.add(pref["code"])
        area_codes.update(c["code"] for c in pref["cities"])

    subsidies, errors = [], []
    for path in sorted(glob.glob(os.path.join(SRC, "*.yml"))):
        if os.path.basename(path) == "areas.yml":
            continue
        for d in yaml.safe_load(open(path, encoding="utf-8")) or []:
            sid = d.get("id", "?")
            missing = [k for k in REQUIRED if k not in d]
            if missing:
                errors.append(f"{sid}: 必須項目がない {missing}")
            if set(d.get("targets", {})) != TARGET_KEYS:
                errors.append(f"{sid}: targets のキーが不正")
            if d.get("area") not in area_codes:
                errors.append(f"{sid}: area {d.get('area')} が areas.yml にない")
            subsidies.append(to_jsonable(d))

    ids = [s["id"] for s in subsidies]
    if len(ids) != len(set(ids)):
        errors.append("id が重複している")
    for s in subsidies:
        for key in ("addon_to", "exclusive_with"):
            for ref in (s.get("stacking") or {}).get(key, []):
                if ref not in ids:
                    errors.append(f"{s['id']}: stacking.{key} の {ref} が存在しない")
    if errors:
        print("\n".join(errors), file=sys.stderr)
        sys.exit(1)

    generated = datetime.date.today().isoformat()
    # 中身が前と同じなら日付も前のままにする。日付だけ変わると、post_changed.py の
    # 「作り直した JSON がコミットと同じか」の確認が、データを変えていない日にも止まる
    try:
        with open(OUT, encoding="utf-8") as f:
            prev = json.load(f)
        if prev.get("areas") == areas and prev.get("subsidies") == subsidies:
            generated = prev.get("generated", generated)
    except (OSError, ValueError):
        pass
    data = {
        "generated": generated,
        "areas": areas,
        "subsidies": subsidies,
    }
    with open(OUT, "w", encoding="utf-8") as f:
        f.write(dump(data))
    write_split(data)
    print(f"{len(subsidies)}制度を書き出しました: {os.path.relpath(OUT, ROOT)}")


if __name__ == "__main__":
    main()
