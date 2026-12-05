"""Lee las claves de un PDF del MINSA donde la alternativa correcta está resaltada en amarillo."""
import re, sys, json
import pymupdf as fitz  # pip install pymupdf

doc = fitz.open(sys.argv[1])
keys = {}
cur = None
for page in doc:
    yellows = [d["rect"] for d in page.get_drawings()
               if d.get("fill") and d["fill"][0] > 0.9 and d["fill"][1] > 0.85 and d["fill"][2] < 0.3]
    # líneas de texto en orden de lectura con su caja
    words = page.get_text("words")  # x0,y0,x1,y1,word,block,line,wn
    lines = {}
    for w in words:
        lines.setdefault((w[5], w[6]), []).append(w)
    items = []
    for ws in lines.values():
        ws.sort(key=lambda w: w[0])
        items.append(ws)
    items.sort(key=lambda ws: (round(ws[0][1]), ws[0][0]))
    for ws in items:
        first = ws[0][4]
        m = re.match(r"^(\d{1,3})\.$", first)
        if m and ws[0][0] < 120:
            cur = int(m.group(1))
        for i, w in enumerate(ws):
            lm = re.match(r"^([A-D])\.$", w[4])
            if not lm or cur is None:
                continue
            box = fitz.Rect(w[:4])
            if any(fitz.Rect(r).intersects(box) and fitz.Rect(r).contains(box.tl + (1, 1)) for r in yellows):
                keys.setdefault(cur, set()).add(lm.group(1))
out = {n: "".join(sorted(v)) for n, v in sorted(keys.items())}
bad = [n for n in range(1, 101) if len(out.get(n, "")) != 1]
print(json.dumps({"n": len(out), "problemas": bad}))
print("".join(out.get(n, "?") for n in range(1, 101)))
