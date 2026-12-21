"""
Section-aware re-importer for CIVIL-SERVICE-EXAM-REVIEWER (1).pdf.
Matches every section (Grammar, Vocabulary, Idioms, Analogy & Logic,
Paragraph Organization, Numerical Reasoning, Clerical Operations,
General Information) strictly to its own Answer Key on pages 44-51.
"""

from __future__ import annotations

import hashlib
import re
import sqlite3
from datetime import datetime, timezone
from pathlib import Path

import pdfplumber

BASE_DIR = Path(__file__).resolve().parent.parent
PDF_PATH = BASE_DIR / "database" / "data" / "CIVIL-SERVICE-EXAM-REVIEWER (1).pdf"
DB_PATH = BASE_DIR / "database" / "database.sqlite"
SOURCE_NAME = "CIVIL-SERVICE-EXAM-REVIEWER (1).pdf"

NUM_TO_LETTER = {"1": "A", "2": "B", "3": "C", "4": "D"}
DOMAIN_PREFIX = {
    "Numerical Reasoning": "NUM",
    "Verbal Ability": "VERB",
    "Analytical/Clerical": "ANA",
    "General Information": "GEN",
}

VOCAB_WORDS = {
    1: "ambivalent",
    2: "ominous",
    3: "susceptible",
    4: "adamant",
    5: "futile",
    6: "ostentatious",
    7: "grotesque",
    8: "clandestine",
    9: "fleeting",
    10: "sordid",
    11: "euphoria",
    12: "blurb",
    13: "labyrinth",
    14: "mundane",
    15: "penchant",
    16: "obsolete",
    17: "vivaciously",
    18: "dogmatic",
    19: "plethoric",
    20: "haphazard",
}

IDIOM_PHRASES = {
    1: "spill the beans",
    2: "barking up the wrong tree",
    3: "Achilles heel",
    4: "costs an arm and a leg",
    5: "born with a silver spoon in her mouth",
    6: "put all eggs in one basket",
    7: "having butterflies on his stomach",
    8: "bury the hatchet",
    9: "don’t count your chickens before the eggs have hatched",
    10: "jumped on the bandwagon",
}


def norm_stem(text: str) -> str:
    return re.sub(r"[^a-z0-9]", "", text.lower())


def clean_pdf_lines(pages_slice: list) -> list[str]:
    lines: list[str] = []
    for p in pages_slice:
        raw = p.extract_text() or ""
        for ln in raw.splitlines():
            s = ln.strip()
            if not s:
                continue
            # Drop standalone page numbers
            if re.fullmatch(r"\d{1,2}", s):
                continue
            lines.append(s)
    return lines


def parse_key_section(text: str) -> dict[int, tuple[str, str]]:
    """Parse lines like '1. (3) Legislative, Executive, Judicial'."""
    result: dict[int, tuple[str, str]] = {}
    entry_re = re.compile(r"^\s*(\d{1,2})\.\s*\(([1-4])\)\s*(.*)$")
    cur_num: int | None = None
    cur_ans = ""
    buf: list[str] = []

    def flush():
        nonlocal cur_num, cur_ans, buf
        if cur_num is not None:
            joined = re.sub(r"\s+", " ", " ".join(buf)).strip()
            # Drop trailing inspirational quote
            joined = re.sub(r"Math is never difficult.*$", "", joined).strip()
            result[cur_num] = (cur_ans, joined)
        cur_num = None
        cur_ans = ""
        buf = []

    for raw in text.splitlines():
        s = raw.strip()
        if not s or re.fullmatch(r"\d{1,2}", s):
            continue
        m = entry_re.match(s)
        if m:
            flush()
            cur_num = int(m.group(1))
            cur_ans = NUM_TO_LETTER[m.group(2)]
            rest = m.group(3).strip()
            buf = [rest] if rest else []
        elif cur_num is not None:
            buf.append(s)
    flush()
    return result


def parse_numbered_mcqs(lines: list[str], is_filing: bool = False) -> list[dict]:
    """
    Parse questions formatted as:
      1. Stem text...
      1. Option A
      2. Option B
      3. Option C
      4. Option D
    """
    items: list[dict] = []
    q_re = re.compile(r"^(\d{1,2})\.\s*(.+)$")
    inline_opts_re = re.compile(r"(?:^|\s)([1-4])\.\s+")

    i = 0
    expected = 1
    while i < len(lines):
        m = q_re.match(lines[i])
        if not m:
            i += 1
            continue
        qnum = int(m.group(1))
        # Guard against drifting onto an option line
        if qnum < expected or qnum > expected + 2:
            i += 1
            continue
        expected = qnum + 1

        stem_parts = [m.group(2).strip()]
        i += 1
        opts: dict[str, str] = {}
        in_opts = False

        while i < len(lines):
            ln = lines[i]
            # Stop if next question starts after we have 4 options
            if len(opts) == 4:
                nm = q_re.match(ln)
                if nm and int(nm.group(1)) in (qnum + 1, qnum + 2):
                    break

            # Detect inline options line like "1. CBAD 2. CBDA 3. CDAB 4. CDBA"
            matches = list(inline_opts_re.finditer(ln))
            if len(matches) >= 2 and matches[0].group(1) == "1":
                in_opts = True
                for idx, mm in enumerate(matches):
                    let = NUM_TO_LETTER[mm.group(1)]
                    st = mm.end()
                    en = matches[idx + 1].start() if idx + 1 < len(matches) else len(ln)
                    opts[let] = ln[st:en].strip()
                i += 1
                continue

            # Single option line like "1. foo"
            om = q_re.match(ln)
            if om:
                onum = int(om.group(1))
                # Handle "1.Angeles,MarioP." without space after dot in filing Q6
                if is_filing and qnum == 6 and re.match(r"^[1-4]\.\s*Angeles", ln, re.I) and not in_opts:
                    stem_parts.append(ln)
                    i += 1
                    continue
                # If we haven't seen option 1 yet, only treat '1.' as option 1 (unless filing items use A./B./C./D.)
                if (not in_opts and onum == 1) or (in_opts and onum == len(opts) + 1 and onum <= 4):
                    in_opts = True
                    opts[NUM_TO_LETTER[str(onum)]] = om.group(2).strip()
                    i += 1
                    continue

            if not in_opts:
                stem_parts.append(ln)
                i += 1
            else:
                # Continuation line of last option
                if len(opts) < 4:
                    last_key = NUM_TO_LETTER[str(len(opts))]
                    # Stop if it's obviously a new section heading
                    if re.match(r"^(Instruction|English |Idiomatic|Analogy|Reading|Paragraph|Numerical|Clerical|Civil Service|GENERAL INFORMATION)", ln, re.I):
                        break
                    opts[last_key] = (opts[last_key] + " " + ln).strip()
                    i += 1
                else:
                    break

        if len(opts) == 4:
            if is_filing and any(re.match(r"^[A-D1-4]\.\s*", p) for p in stem_parts[1:]):
                stem = "\n".join(stem_parts)
            else:
                stem = re.sub(r"\s+", " ", " ".join(stem_parts)).strip()
            items.append({"num": qnum, "stem": stem, "opts": opts})
    return items


def parse_paragraph_org(lines: list[str]) -> list[dict]:
    """Parse Paragraph Organization items (1..10) with labeled sentences A./B./C./D."""
    items: list[dict] = []
    block_re = re.compile(r"^(\d{1,2})\.\s*$")
    sent_re = re.compile(r"^([A-D])\.\s*(.+)$")
    opt_inline_re = re.compile(r"(?:^|\s)([1-4])\.\s*([A-D]{4})\b")

    i = 0
    while i < len(lines):
        bm = block_re.match(lines[i])
        if not bm:
            i += 1
            continue
        qnum = int(bm.group(1))
        if not (1 <= qnum <= 10):
            i += 1
            continue
        i += 1
        sentences: list[str] = []
        opts: dict[str, str] = {}
        while i < len(lines):
            ln = lines[i]
            if block_re.match(ln) or ln.lower().startswith("numerical reasoning"):
                break
            matches = list(opt_inline_re.finditer(ln))
            if matches:
                for mm in matches:
                    opts[NUM_TO_LETTER[mm.group(1)]] = mm.group(2)
                i += 1
                continue
            sm = sent_re.match(ln)
            if sm:
                sentences.append(f"{sm.group(1)}. {sm.group(2).strip()}")
                i += 1
                continue
            # Also accept standalone option lines "1. ABCD"
            om = re.match(r"^([1-4])\.\s*([A-D]{4})\s*$", ln)
            if om:
                opts[NUM_TO_LETTER[om.group(1)]] = om.group(2)
                i += 1
                continue
            # Continuation of previous sentence
            if sentences and not opts:
                sentences[-1] = sentences[-1] + " " + ln
            i += 1

        if len(sentences) == 4 and len(opts) == 4:
            items.append({"num": qnum, "stem": "\n".join(sentences), "opts": opts})
    return items


def main() -> None:
    with pdfplumber.open(PDF_PATH) as pdf:
        # Build answer key text from pages 44..51
        ans_text = "\n".join(
            "\n".join(
                ln.strip()
                for ln in (pdf.pages[p].extract_text() or "").splitlines()
                if ln.strip() and not re.fullmatch(r"\d{1,2}", ln.strip())
            )
            for p in range(43, 51)
        )

        # Slice answer key sections precisely
        headers = [
            ("grammar", "English Grammar and Correct Usage Test Answers:"),
            ("vocab", "English Vocabulary Answers:"),
            ("idioms", "Correct Spelling and Idiomatic Expressions Answers:"),
            ("analogy", "Analogy and Logic Answers:"),
            ("reading", "Reading Comprehension Answers:"),
            ("para", "Paragraph Organization Answers:"),
            ("numerical", "Numerical Reasoning Correct Answers with Solutions and Explanations:"),
            ("clerical", "Clerical Operations / Clerical Reasoning Answers:"),
            ("geninfo", "Philippine Constitution, General Information, Current Events Answers:"),
        ]
        positions = []
        for key, hdr in headers:
            idx = ans_text.find(hdr)
            assert idx != -1, f"Missing header: {hdr}"
            positions.append((key, idx + len(hdr), idx))

        keys: dict[str, dict[int, tuple[str, str]]] = {}
        for i, (sec_key, start_idx, _) in enumerate(positions):
            end_idx = positions[i + 1][2] if i + 1 < len(positions) else ans_text.find("GENERAL INFORMATION\n[REPUBLIC ACT")
            keys[sec_key] = parse_key_section(ans_text[start_idx:end_idx])

        # Manual patch for Numerical #28 (omitted in PDF page 49 key)
        keys["numerical"][28] = ("A", "Average = (85 + 87 + 90 + 95 + 100) / 5 = 457 / 5 = 91.40.")

        # Extract question blocks strictly by page ranges + header boundaries
        full_q_lines = {p: clean_pdf_lines([pdf.pages[p - 1]]) for p in range(7, 45)}

        def slice_between(p_start: int, p_end: int, start_marker: str | None, end_marker: str | None) -> list[str]:
            combined: list[str] = []
            for p in range(p_start, p_end + 1):
                combined.extend(full_q_lines[p])
            s_idx = 0
            if start_marker:
                for idx, ln in enumerate(combined):
                    if start_marker.lower() in ln.lower():
                        s_idx = idx + 1
                        break
            e_idx = len(combined)
            if end_marker:
                for idx in range(s_idx, len(combined)):
                    if end_marker.lower() in combined[idx].lower():
                        e_idx = idx
                        break
            return combined[s_idx:e_idx]

        # 1. Grammar (P7-P10)
        gram_lines = slice_between(7, 10, "Instruction:", "English Vocabulary Questions")
        gram_items = parse_numbered_mcqs(gram_lines)

        # 2. Vocabulary (P10-P13)
        vocab_lines = slice_between(10, 14, "most similar in meaning", "Idiomatic Expressions with Meaning")
        vocab_items = parse_numbered_mcqs(vocab_lines)

        # 3. Idioms (P14-P16)
        idiom_lines = slice_between(14, 16, "meaning of the underlined phrases", "Analogy and Logic")
        idiom_items = parse_numbered_mcqs(idiom_lines)

        # 4. Analogy & Logic (P16-P20)
        analogy_lines = slice_between(16, 20, "Analogy and Logic", "Reading Comprehension")
        # Skip intro text until "1."
        for idx, ln in enumerate(analogy_lines):
            if ln.startswith("1."):
                analogy_lines = analogy_lines[idx:]
                break
        analogy_items = parse_numbered_mcqs(analogy_lines)

        # 5. Paragraph Organization (P24-P26)
        para_lines = slice_between(24, 26, "Paragraph Organization", "Numerical Reasoning")
        para_items = parse_paragraph_org(para_lines)

        # 6. Numerical Reasoning (P26-P31)
        num_lines = slice_between(26, 31, "Numerical Reasoning", "Clerical Operations")
        num_items = parse_numbered_mcqs(num_lines)

        # 7. Clerical Operations (P31-P37)
        cler_lines = slice_between(31, 37, "Clerical Operations", "Civil Service Exam 2017")
        cler_items = parse_numbered_mcqs(cler_lines, is_filing=True)

        # 8. General Information (P37-P44)
        gen_lines = slice_between(37, 44, "Civil Service Exam 2017 Philippine Constitution", "Civil Service Exam 2017 Answer Key")
        gen_items = parse_numbered_mcqs(gen_lines)

    # Assemble structured records
    records: list[dict] = []

    def add_section(items: list[dict], sec_key: str, domain: str, subtopic: str, inst_fn, expl_mode: str = "none"):
        kmap = keys[sec_key]
        kept = 0
        for it in items:
            qnum = it["num"]
            if qnum not in kmap:
                continue
            ans, key_text = kmap[qnum]
            stem = it["stem"]

            if sec_key == "vocab" and qnum in VOCAB_WORDS:
                w = VOCAB_WORDS[qnum]
                stem = re.sub(rf"\b{re.escape(w)}\b", w.upper(), stem, flags=re.I)

            if sec_key == "idioms" and qnum in IDIOM_PHRASES:
                ph = IDIOM_PHRASES[qnum]
                if f'"{ph}"' not in stem and f"“{ph}”" not in stem:
                    stem = re.sub(re.escape(ph), f'"{ph}"', stem, flags=re.I)

            # Determine explanation
            expl = None
            if expl_mode == "full" and len(key_text) >= 12:
                expl = key_text
            elif sec_key == "analogy" and qnum == 18:
                expl = "A hammer strikes on an anvil; a pestle crushes or grinds inside a mortar."
            elif sec_key == "numerical" and qnum == 27:
                expl = "Let James's age be x, Sara = x/2, Dad = 5x. In 2 years: (x+2) + (x/2+2) + (5x+2) = 58 -> 6.5x = 52 -> x = 8."

            records.append({
                "domain": domain,
                "subtopic": subtopic,
                "instruction": inst_fn(qnum, stem, it["opts"]),
                "question": stem,
                "option_a": it["opts"]["A"],
                "option_b": it["opts"]["B"],
                "option_c": it["opts"]["C"],
                "option_d": it["opts"]["D"],
                "correct_answer": ans,
                "explanation": expl,
                "source_file": SOURCE_NAME,
            })
            kept += 1
        print(f"Section {sec_key:10s}: parsed={len(items):3d}, keyed={kept:3d}")

    add_section(
        gram_items, "grammar", "Verbal Ability", "Grammar & Correct Usage",
        lambda q, s, o: "Choose the word or phrase that best completes the sentence."
    )
    add_section(
        vocab_items, "vocab", "Verbal Ability", "Vocabulary, Synonyms & Antonyms, Idioms",
        lambda q, s, o: f"Choose the word closest in meaning to the capitalized word ({VOCAB_WORDS.get(q, '').upper()})." if q in VOCAB_WORDS else "Choose the word closest in meaning to the highlighted word."
    )
    add_section(
        idiom_items, "idioms", "Verbal Ability", "Vocabulary, Synonyms & Antonyms, Idioms",
        lambda q, s, o: "Choose the best meaning of the idiomatic expression used in the sentence."
    )
    add_section(
        analogy_items, "analogy", "Analytical/Clerical", "Professional: Word Analogy & Logical Reasoning",
        lambda q, s, o: "Select the word or pair of words that best completes the analogy."
    )
    add_section(
        para_items, "para", "Verbal Ability", "Paragraph Organization",
        lambda q, s, o: "Paragraph Organization: Arrange the four sentences (A–D) in logical order to form a coherent paragraph."
    )
    add_section(
        num_items, "numerical", "Numerical Reasoning", "Basic Arithmetic & Decimals/Fractions/Percents",
        lambda q, s, o: "Find the missing or next term that completes the sequence." if q <= 5 else "Solve the math problem carefully and choose the correct answer.",
        expl_mode="full",
    )
    add_section(
        cler_items, "clerical", "Analytical/Clerical", "Sub-Professional: Clerical Operations",
        lambda q, s, o: "Arrange the given items in proper alphabetical filing order." if ("filing" in s.lower() or "alphabetical" in s.lower()) else "Read the clerical operations item carefully and select the best answer."
    )
    add_section(
        gen_items, "geninfo", "General Information", "1987 Philippine Constitution",
        lambda q, s, o: "Choose the correct answer based on Philippine law, civics, or general information."
    )

    # Filter out any filing question missing its list of items to sort
    clean_records = []
    for rec in records:
        if "alphabetical order" in rec["instruction"].lower() or "filing arrangement" in rec["question"].lower():
            has_items = ("\n" in rec["question"]) or bool(re.search(r"[1A]\.\s*\S+.*[2B]\.\s*\S+", rec["question"]))
            if not has_items:
                print("  [SKIP filing missing items]:", rec["question"][:80])
                continue
        clean_records.append(rec)

    # Insert into SQLite after deleting old 2017/2018 duplicate imports
    conn = sqlite3.connect(DB_PATH)
    cur = conn.cursor()
    cur.execute(
        "DELETE FROM questions WHERE source_file IN (?, 'Cse-Complete-Reviewer-Philippines-2018.pdf')",
        (SOURCE_NAME,),
    )
    print(f"Removed old 2017/2018 rows: {cur.rowcount}")

    existing_hashes = {r[0] for r in cur.execute("SELECT stem_hash FROM questions").fetchall()}
    used_codes = set()
    counters = {pfx: 0 for pfx in DOMAIN_PREFIX.values()}
    for (ec,) in cur.execute("SELECT code FROM questions").fetchall():
        used_codes.add(ec)
        if "_" in ec:
            pfx, np = ec.split("_", 1)
            if pfx in counters and np.isdigit():
                counters[pfx] = max(counters[pfx], int(np))

    now = datetime.now(timezone.utc).strftime("%Y-%m-%d %H:%M:%S")
    inserted = 0
    for rec in clean_records:
        h = hashlib.sha256(norm_stem(rec["question"]).encode("utf-8")).hexdigest()
        if h in existing_hashes:
            continue
        existing_hashes.add(h)

        pfx = DOMAIN_PREFIX.get(rec["domain"], "GEN")
        counters[pfx] += 1
        code = f"{pfx}_{counters[pfx]:03d}"
        while code in used_codes:
            counters[pfx] += 1
            code = f"{pfx}_{counters[pfx]:03d}"
        used_codes.add(code)

        cur.execute(
            """
            INSERT INTO questions (
                code, stem_hash, domain, subtopic, instruction, question, image_url,
                option_a, option_b, option_c, option_d, option_e,
                correct_answer, explanation, source_file,
                attempts, correct_count, flagged_as_error, created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, NULL, ?, ?, ?, ?, NULL, ?, ?, ?, 0, 0, 0, ?, ?)
            """,
            (
                code, h, rec["domain"], rec["subtopic"], rec["instruction"], rec["question"],
                rec["option_a"], rec["option_b"], rec["option_c"], rec["option_d"],
                rec["correct_answer"], rec["explanation"], rec["source_file"], now, now,
            ),
        )
        inserted += 1

    conn.commit()
    print(f"Inserted clean section-keyed 2017 items: {inserted}")
    print("\n=== SPOT CHECKS ===")
    checks = [
        "%Hammer%anvil%pestle%",
        "%James’s dad%",
        "%highest ranking executive manager%",
        "%not a usual document used in a sales company%",
        "%These children%improvise%",
    ]
    for pat in checks:
        row = cur.execute(
            "SELECT code, domain, correct_answer, option_a, option_b, option_c, option_d FROM questions WHERE question LIKE ? AND source_file = ?",
            (pat, SOURCE_NAME),
        ).fetchone()
        print(" ", pat, "->", row)

    conn.close()


if __name__ == "__main__":
    main()
