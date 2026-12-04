"""
Extract, parse, deduplicate, and load Philippine Civil Service Exam MCQs
from database/data/*.pdf and *.docx into database/database.sqlite.
"""

from __future__ import annotations

import hashlib
import json
import os
import re
import sqlite3
from datetime import datetime, timezone
from pathlib import Path

import docx
import pdfplumber


BASE_DIR = Path(__file__).resolve().parent.parent
DATA_DIR = BASE_DIR / "database" / "data"
DB_PATH = BASE_DIR / "database" / "database.sqlite"
PROCESSED_DIR = BASE_DIR / "database" / "processed"

BOILERPLATE_MARKERS = [
    "examinee's descriptive questionnaire",
    "examinee descriptive questionnaire",
    "length of experience in present job",
    "for what reason are you taking this examination",
    "how many times have you taken the career service",
    "table of contents",
    "sample answer sheet",
    "mock examination links",
]

NOISE_LINE_PATTERNS = [
    re.compile(r"^\s*https?://\S+\s*$", re.I),
    re.compile(r"not\s+for\s+sale", re.I),
    re.compile(r"free\s+reviewer\s+for\s+all", re.I),
    re.compile(r"no\s*[–-]\s*copying", re.I),
    re.compile(r"no\s*[–-]\s*duplication", re.I),
    re.compile(r"arranged\s+by\s*:?\s*leonalyn", re.I),
    re.compile(r"prepared\s+by\s*:?\s*pinoyeinstein", re.I),
    re.compile(r"must\s+watch\s+tutorial\s+video", re.I),
    re.compile(r"or\s+search\s+on\s+youtube", re.I),
    re.compile(r"^-+\s*free/leonalyn", re.I),
]

DOMAIN_PREFIX = {
    "Numerical Reasoning": "NUM",
    "Verbal Ability": "VERB",
    "Analytical/Clerical": "ANA",
    "General Information": "GEN",
}


def is_boilerplate_page(text: str) -> bool:
    low = text.lower()
    if "test begins here" in low:
        return False
    hits = sum(1 for m in BOILERPLATE_MARKERS if m in low)
    return hits >= 1


def clean_lines(text: str) -> list[str]:
    out: list[str] = []
    for raw in text.splitlines():
        line = raw.strip()
        if not line:
            continue
        if any(p.search(line) for p in NOISE_LINE_PATTERNS):
            continue
        out.append(line)
    return out


def extract_text_from_pdf(path: Path) -> str:
    pages_text: list[str] = []
    with pdfplumber.open(path) as pdf:
        past_intro = False
        for page in pdf.pages:
            txt = page.extract_text() or ""
            if not txt.strip():
                continue
            low = txt.lower()
            if "test begins here" in low:
                past_intro = True
                idx = low.find("test begins here")
                txt = txt[idx:]
            elif not past_intro and is_boilerplate_page(txt):
                continue
            pages_text.append("\n".join(clean_lines(txt)))
    return "\n".join(pages_text)


def extract_text_from_docx(path: Path) -> str:
    doc = docx.Document(path)
    lines: list[str] = []
    skip_intro = False
    for p in doc.paragraphs:
        t = p.text.strip()
        if not t:
            continue
        low = t.lower()
        if "examinee descriptive questionnaire" in low or "examinee's descriptive questionnaire" in low:
            skip_intro = True
            continue
        if "test begins here" in low or ("vocabulary" in low and len(t) < 60):
            skip_intro = False
        if skip_intro:
            continue
        if any(pat.search(t) for pat in NOISE_LINE_PATTERNS):
            continue
        lines.append(t)

    for table in doc.tables:
        for row in table.rows:
            cells = [c.text.strip() for c in row.cells if c.text.strip()]
            if cells:
                lines.append(" | ".join(cells))
    return "\n".join(lines)


def classify_domain(text: str, current_section: str) -> tuple[str, str]:
    low = text.lower()
    sec = current_section.lower()

    def has_word(words: list[str]) -> bool:
        return any(re.search(rf"\b{re.escape(w)}\b", low) for w in words)

    if has_word([
        "constitution", "ra 6713", "republic act", "senate", "congress",
        "president", "bill of rights", "impeach", "impeached", "impeachment",
        "commission on", "greenhouse", "code of conduct", "saln", "supreme court",
        "barangay", "philippine", "philippines", "pagasa", "phivolcs", "disaster",
        "human rights", "environment", "environmental", "climate", "usb", "thermal radiation",
    ]) or "ra 6713" in low or "r.a. 6713" in low:
        if "6713" in low or "saln" in low or "code of conduct" in low or "ethical standard" in low:
            sub = "R.A. 6713"
        elif has_word(["environment", "environmental", "greenhouse", "climate", "pagasa", "phivolcs", "disaster", "human rights", "peace", "pollution", "thermal radiation"]):
            sub = "Environmental Protection, Peace & Human Rights, Disaster Preparedness"
        else:
            sub = "1987 Philippine Constitution"
        return "General Information", sub

    has_math_signal = (
        "%" in low
        or bool(re.search(r"\b\d+(?:\.\d+)?\b", low))
        or bool(re.search(r"\b\d+\s*[+\-*/=]\s*\d+", low))
    )

    if (
        has_word([
            "how many", "percent", "percentage", "ratio", "sum", "equation",
            "solve for", "years old", "speed", "distance", "series", "perimeter",
            "area", "profit", "discount", "original price", "average", "fraction",
            "interest", "venn", "slope", "consecutive", "integer", "integers",
        ])
        or (has_math_signal and has_word(["age", "ages", "work", "hours", "hour", "minutes", "pipe", "tank", "train", "car", "price", "cost", "total", "number", "numbers", "twice", "half"]))
        or bool(re.search(r"\b\d+\s*[+\-*/=]\s*\d+", low))
    ):
        if "series" in low or re.search(r"\d+,\s*\d+,\s*\d+", low):
            sub = "Number & Letter Series"
        elif has_word(["age", "ages", "years old", "ratio", "proportion", "speed", "distance", "interest", "discount", "venn", "together", "fill", "scrub", "finish", "work", "train", "car", "pipe", "tank"]):
            sub = "Word Problems"
        else:
            sub = "Basic Arithmetic & Decimals/Fractions/Percents"
        return "Numerical Reasoning", sub

    if has_word([
        "analogy", "logical", "conclusion", "statement", "assumption",
        "syllogism", "alphabetical", "filing", "clerical", "office procedure",
    ]) or "::" in low or "is to" in low:
        if has_word(["alphabetical", "alphabetizing", "filing", "clerical", "office procedure"]):
            sub = "Sub-Professional: Clerical Operations"
        else:
            sub = "Professional: Word Analogy & Logical Reasoning"
        return "Analytical/Clerical", sub

    if has_word([
        "synonym", "synonyms", "antonym", "antonyms", "closest in meaning",
        "opposite in meaning", "idiom", "idioms", "correctly spelled",
        "grammatically", "underlined", "paragraph", "sentence", "passage",
        "author", "main idea", "inference", "pronoun", "verb", "subject",
    ]):
        if has_word(["paragraph", "pronoun", "topic sentence"]):
            sub = "Paragraph Organization"
        elif has_word(["passage", "main idea", "inference", "author"]):
            sub = "Reading Comprehension"
        elif has_word(["synonym", "synonyms", "antonym", "antonyms", "idiom", "idioms"]) or "meaning" in low:
            sub = "Vocabulary, Synonyms & Antonyms, Idioms"
        else:
            sub = "Grammar & Correct Usage"
        return "Verbal Ability", sub

    if "numerical" in sec or "math" in sec:
        return "Numerical Reasoning", "Basic Arithmetic & Decimals/Fractions/Percents"
    if "general" in sec or "constitution" in sec:
        return "General Information", "1987 Philippine Constitution"
    if "analytical" in sec or "clerical" in sec or "logic" in sec:
        return "Analytical/Clerical", "Professional: Word Analogy & Logical Reasoning"
    if "vocabulary" in sec:
        return "Verbal Ability", "Vocabulary, Synonyms & Antonyms, Idioms"
    if "reading" in sec:
        return "Verbal Ability", "Reading Comprehension"

    return "Verbal Ability", "Grammar & Correct Usage"


def normalize_stem(stem: str) -> str:
    return re.sub(r"[^a-z0-9]", "", stem.lower())


def split_inline_options(line: str, allow_numeric: bool = False) -> list[tuple[str, str]]:
    """Split lines like 'A. foo   B. bar' or (when allow_numeric) '1. foo   2. bar'."""
    alpha_pat = re.compile(r"(?:^|\s)(?:\(([A-Ea-e])\)|([A-Ea-e])[\.\)])\s+")
    matches = list(alpha_pat.finditer(line))
    if matches:
        results: list[tuple[str, str]] = []
        for idx, m in enumerate(matches):
            letter = (m.group(1) or m.group(2)).upper()
            start = m.end()
            end = matches[idx + 1].start() if idx + 1 < len(matches) else len(line)
            val = line[start:end].strip(" \t|")
            if val:
                results.append((letter, val))
        return results

    if allow_numeric:
        num_map = {"1": "A", "2": "B", "3": "C", "4": "D", "5": "E"}
        num_pat = re.compile(r"(?:^|\s)([1-5])[\.\)]\s+")
        nmatches = list(num_pat.finditer(line))
        if nmatches:
            results = []
            for idx, m in enumerate(nmatches):
                letter = num_map[m.group(1)]
                start = m.end()
                end = nmatches[idx + 1].start() if idx + 1 < len(nmatches) else len(line)
                val = line[start:end].strip(" \t|")
                if val:
                    results.append((letter, val))
            return results

    return []


def parse_answer_key_block(lines: list[str]) -> dict[int, tuple[str, str]]:
    """Extract {question_number: (answer_letter, explanation)} from Answer Key sections."""
    answers: dict[int, tuple[str, str]] = {}
    in_key = False
    current_num: int | None = None
    expl_buf: list[str] = []
    num_to_alpha = {"1": "A", "2": "B", "3": "C", "4": "D", "5": "E"}

    key_header_re = re.compile(r"(answer\s*key|answers\s*and\s*explanations|correct\s*answers|answers\s*:)", re.I)
    entry_re = re.compile(r"^\s*(\d{1,3})[\.\):]+\s*(?:\(([A-Ea-e1-5])\)|([A-Ea-e])[\.\):]?)(?:\s+(.*))?$")
    multi_entry_re = re.compile(r"\b(\d{1,3})[\.\):]+\s*\(?([A-Ea-e1-5])\)?\b")

    def to_letter(tok: str) -> str:
        t = tok.upper()
        return num_to_alpha.get(t, t)

    def flush():
        nonlocal current_num, expl_buf
        if current_num is not None and current_num in answers:
            ans, prev = answers[current_num]
            joined = " ".join(expl_buf).strip()
            if len(joined) > len(prev):
                answers[current_num] = (ans, joined)
        current_num = None
        expl_buf = []

    for line in lines:
        if key_header_re.search(line):
            in_key = True
            continue
        if not in_key:
            continue

        # Check multi-column key lines like "1. A   2. C   3. D"
        multi = multi_entry_re.findall(line)
        if len(multi) >= 2:
            flush()
            for num_s, let in multi:
                answers[int(num_s)] = (to_letter(let), "")
            continue

        m = entry_re.match(line)
        if m:
            flush()
            qnum = int(m.group(1))
            ans = to_letter(m.group(2) or m.group(3))
            rest = (m.group(4) or "").strip()
            answers[qnum] = (ans, rest)
            current_num = qnum
            if rest:
                expl_buf = [rest]
        elif current_num is not None:
            if len(expl_buf) < 5:
                expl_buf.append(line)

    flush()
    return answers


def parse_questions_from_text(text: str, source_file: str) -> list[dict]:
    lines = text.splitlines()
    end_key_map = parse_answer_key_block(lines)

    q_start_re = re.compile(r"^\s*(\d{1,3})[\.\)]\s+(.+)$")
    ans_inline_re = re.compile(r"^\s*(?:correct\s+)?answer\s*[:\-]\s*\(?([A-Ea-e])\)?", re.I)
    expl_start_re = re.compile(r"^\s*(?:explanation|solution|rationale)\s*[:\-]?\s*(.*)$", re.I)
    section_re = re.compile(r"^(?:\d+\.\s*)?(NUMERICAL|VERBAL|ANALYTICAL|CLERICAL|GENERAL INFORMATION|VOCABULARY|GRAMMAR|READING COMPREHENSION|MATHEMATICS)\b", re.I)
    key_header_re = re.compile(r"^(?:answer\s*key|answers\s*and\s*explanations)", re.I)

    current_section = ""
    parsed: list[dict] = []

    cur: dict | None = None
    in_expl = False

    def finalize_current():
        nonlocal cur, in_expl
        if not cur:
            return
        opts = cur["options"]
        # Must have valid stem and at least 4 options (A, B, C, D)
        if len(cur["stem"]) >= 12 and all(k in opts for k in ("A", "B", "C", "D")):
            ans = cur.get("answer")
            expl = cur.get("explanation", "").strip()
            if not ans and cur["num"] in end_key_map:
                ans, key_expl = end_key_map[cur["num"]]
                if len(key_expl) > len(expl):
                    expl = key_expl
            if ans in ("A", "B", "C", "D", "E") and (ans != "E" or "E" in opts):
                domain, subtopic = classify_domain(cur["stem"], cur["section"])
                parsed.append({
                    "domain": domain,
                    "subtopic": subtopic,
                    "question": cur["stem"].strip(),
                    "option_a": opts["A"],
                    "option_b": opts["B"],
                    "option_c": opts["C"],
                    "option_d": opts["D"],
                    "option_e": opts.get("E"),
                    "correct_answer": ans,
                    "explanation": expl or None,
                    "source_file": source_file,
                })
        cur = None
        in_expl = False

    for line in lines:
        if key_header_re.match(line):
            finalize_current()
            break

        if section_re.match(line) and len(line) < 65:
            current_section = line
            continue

        # Inline Answer: X
        am = ans_inline_re.match(line)
        if am and cur is not None:
            cur["answer"] = am.group(1).upper()
            in_expl = False
            continue

        # Explanation: ...
        em = expl_start_re.match(line)
        if em and cur is not None:
            in_expl = True
            first = em.group(1).strip()
            if first:
                cur["explanation"] = (cur["explanation"] + " " + first).strip()
            continue

        # Options on line (allow 1..5 numbered options only when inside an active question)
        allow_num = cur is not None and len(cur["stem"]) >= 12
        inline_opts = split_inline_options(line, allow_numeric=allow_num)
        if inline_opts and cur is not None:
            # Avoid mistaking a brand-new question ("6. ...") for an option if 1..5 already exists
            is_next_question = False
            if allow_num and len(inline_opts) == 1:
                qm_check = q_start_re.match(line)
                if qm_check and int(qm_check.group(1)) == cur["num"] + 1 and all(k in cur["options"] for k in ("A", "B", "C", "D")):
                    is_next_question = True
            if not is_next_question:
                in_expl = False
                for letter, val in inline_opts:
                    cur["options"][letter] = val
                continue

        # New numbered question
        qm = q_start_re.match(line)
        if qm:
            qnum = int(qm.group(1))
            qtext = qm.group(2).strip()
            # Ignore numbered list items inside explanations or tiny fragments
            if not in_expl and 1 <= qnum <= 400 and len(qtext) >= 10:
                finalize_current()
                cur = {
                    "num": qnum,
                    "stem": qtext,
                    "options": {},
                    "answer": None,
                    "explanation": "",
                    "section": current_section,
                }
                continue

        if cur is not None:
            if in_expl:
                if len(cur["explanation"]) < 1200:
                    cur["explanation"] = (cur["explanation"] + " " + line).strip()
            elif not cur["options"]:
                cur["stem"] = (cur["stem"] + " " + line).strip()

    finalize_current()
    return parsed


def main() -> None:
    if not DATA_DIR.exists():
        raise SystemExit(f"Data directory not found: {DATA_DIR}")

    dedup: dict[str, dict] = {}
    total_raw = 0

    for fpath in sorted(DATA_DIR.iterdir()):
        ext = fpath.suffix.lower()
        if ext not in (".pdf", ".docx"):
            continue
        try:
            text = extract_text_from_pdf(fpath) if ext == ".pdf" else extract_text_from_docx(fpath)
        except Exception as exc:
            print(f"[WARN] Failed {fpath.name}: {exc}")
            continue

        items = parse_questions_from_text(text, fpath.name)
        total_raw += len(items)
        print(f"[PARSE] {fpath.name}: {len(items)} valid MCQs")

        for item in items:
            norm = normalize_stem(item["question"])
            if len(norm) < 12:
                continue
            stem_hash = hashlib.sha256(norm.encode("utf-8")).hexdigest()
            existing = dedup.get(stem_hash)
            if existing is None:
                item["stem_hash"] = stem_hash
                dedup[stem_hash] = item
            else:
                # Preserve entry with the most detailed explanation
                old_len = len(existing.get("explanation") or "")
                new_len = len(item.get("explanation") or "")
                if new_len > old_len:
                    item["stem_hash"] = stem_hash
                    dedup[stem_hash] = item

    # Assign clean domain codes (NUM_001, VERB_001, etc.)
    counters = {prefix: 0 for prefix in DOMAIN_PREFIX.values()}
    final_items = list(dedup.values())
    for item in final_items:
        prefix = DOMAIN_PREFIX.get(item["domain"], "GEN")
        counters[prefix] += 1
        item["code"] = f"{prefix}_{counters[prefix]:03d}"

    # Write JSONL backup
    PROCESSED_DIR.mkdir(parents=True, exist_ok=True)
    jsonl_path = PROCESSED_DIR / "questions.jsonl"
    with jsonl_path.open("w", encoding="utf-8") as f:
        for item in final_items:
            f.write(json.dumps(item, ensure_ascii=False) + "\n")

    # Upsert into Laravel SQLite database
    now = datetime.now(timezone.utc).strftime("%Y-%m-%d %H:%M:%S")
    conn = sqlite3.connect(DB_PATH)
    cur = conn.cursor()

    # Initialize domain code counters from existing rows to avoid UNIQUE(code) collisions
    used_codes = set()
    for (existing_code,) in cur.execute("SELECT code FROM questions").fetchall():
        used_codes.add(existing_code)
        if "_" in existing_code:
            pfx, num_part = existing_code.split("_", 1)
            if pfx in counters and num_part.isdigit():
                counters[pfx] = max(counters[pfx], int(num_part))

    inserted = 0
    updated = 0
    for item in final_items:
        cur.execute("SELECT id, explanation FROM questions WHERE stem_hash = ?", (item["stem_hash"],))
        row = cur.fetchone()
        if row is None:
            prefix = DOMAIN_PREFIX.get(item["domain"], "GEN")
            counters[prefix] += 1
            code = f"{prefix}_{counters[prefix]:03d}"
            while code in used_codes:
                counters[prefix] += 1
                code = f"{prefix}_{counters[prefix]:03d}"
            used_codes.add(code)
            item["code"] = code

            cur.execute(
                """
                INSERT INTO questions (
                    code, stem_hash, domain, subtopic, question,
                    option_a, option_b, option_c, option_d, option_e,
                    correct_answer, explanation, source_file,
                    attempts, correct_count, flagged_as_error, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, 0, ?, ?)
                """,
                (
                    item["code"], item["stem_hash"], item["domain"], item["subtopic"],
                    item["question"], item["option_a"], item["option_b"], item["option_c"],
                    item["option_d"], item["option_e"], item["correct_answer"],
                    item["explanation"], item["source_file"], now, now,
                ),
            )
            inserted += 1
        else:
            existing_expl = row[1] or ""
            new_expl = item["explanation"] or ""
            if len(new_expl) > len(existing_expl):
                cur.execute(
                    "UPDATE questions SET explanation = ?, source_file = ?, updated_at = ? WHERE id = ?",
                    (new_expl, item["source_file"], now, row[0]),
                )
                updated += 1

    conn.commit()
    conn.close()

    print("\n--- SUMMARY ---")
    print(f"Raw valid MCQs parsed: {total_raw}")
    print(f"Unique deduplicated MCQs: {len(final_items)}")
    print(f"Inserted into SQLite: {inserted}, Updated explanations: {updated}")
    print(f"Domain counts: {counters}")


if __name__ == "__main__":
    main()
