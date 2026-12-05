"""Convierte el texto (pdftotext -layout) de un examen SERUMS del MINSA en JSON.

Uso: python3 parse_exam.py examen.txt salida.json
Cada pregunta: {"n": int, "enunciado": str, "A": str, "B": str, "C": str, "D": str}
"""
import json
import re
import sys

src, out = sys.argv[1], sys.argv[2]
lines = open(src, encoding="utf-8").read().splitlines()

skip = re.compile(r"Evaluación para el Servicio Rural|Página \d+ de \d+|^\s*$")
qstart = re.compile(r"^\s*(\d{1,3})\.\s+(.*)$")
two_col = re.compile(r"^\s*([AB])\.\s+(.*?)\s{3,}([CD])\.\s+(.*)$")
one_opt = re.compile(r"^\s*([A-D])\.\s+(.*)$")

questions = []
cur = None
last_opts = []  # opciones abiertas en la última línea, para continuar texto
for raw in lines:
    if skip.search(raw):
        continue
    m2 = two_col.match(raw)
    m1 = one_opt.match(raw) if not m2 else None
    mq = qstart.match(raw)
    if cur is not None and m2:
        cur[m2.group(1)] = m2.group(2).strip()
        cur[m2.group(3)] = m2.group(4).strip()
        last_opts = [m2.group(1), m2.group(3)]
        continue
    if cur is not None and m1 and not (mq and int(mq.group(1)) == cur["n"] + 1):
        cur[m1.group(1)] = m1.group(2).strip()
        last_opts = [m1.group(1)]
        continue
    if mq and (cur is None or int(mq.group(1)) == cur["n"] + 1):
        cur = {"n": int(mq.group(1)), "enunciado": mq.group(2).strip()}
        questions.append(cur)
        last_opts = []
        continue
    if cur is None:
        continue
    text = raw.strip()
    if last_opts:
        # línea de continuación de una opción larga (columna izquierda o única)
        cur[last_opts[0]] += " " + text
    else:
        cur["enunciado"] += " " + text

for q in questions:
    for k in ("enunciado", "A", "B", "C", "D"):
        q[k] = re.sub(r"\s+", " ", q.get(k, "")).strip()

bad = [q["n"] for q in questions if not all(q.get(k) for k in "ABCD")]
nums = [q["n"] for q in questions]
assert nums == list(range(1, len(nums) + 1)), nums
print(f"{len(questions)} preguntas; incompletas: {bad}")
json.dump(questions, open(out, "w", encoding="utf-8"), ensure_ascii=False, indent=1)
