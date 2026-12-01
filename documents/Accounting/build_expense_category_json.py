import json
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
MD = ROOT / "documents/Accounting/enoxsuite-expense-category-tree.md"
OUT = ROOT / "database/seeders/data/expense_categories.json"


def parse_tags(s: str) -> dict:
    tags = re.findall(r"`([^`]+)`", s)
    attrs = {
        "type": "opex",
        "default_settlement": "cash_out",
        "is_recurring": False,
        "is_system_fed": False,
    }
    for t in tags:
        t = t.strip()
        if t in ("capex", "deposit", "tax", "transfer", "advance"):
            attrs["type"] = t
        elif t == "netted":
            attrs["default_settlement"] = "netted_from_payout"
        elif t == "system-fed":
            attrs["is_system_fed"] = True
        elif t == "rec?":
            attrs["is_recurring"] = True
    return attrs


def clean_leaf_name(line: str) -> str:
    line = re.sub(r"^\s*-\s*", "", line)
    line = re.sub(r"—.*$", "", line)
    line = re.sub(r"--.*$", "", line)
    m = re.match(r"^(\d+(?:\.\d+)*)\s+(.+)$", line.strip())
    if m:
        return m.group(2).strip()
    return line.strip()


def parse_section(text: str) -> list:
    tree: list = []
    stack: list[tuple[int, dict]] = []

    for raw in text.splitlines():
        stripped = raw.strip()
        if not stripped.startswith("-"):
            continue
        if "**BD**" in stripped or "**UK**" in stripped:
            continue

        bold_m = re.match(r"-\s*\*\*(\d+(?:\.\d+)*)\s+(.+?)\*\*", stripped)
        leaf_m = re.match(r"-\s*(\d+(?:\.\d+)+)\s+", stripped)

        if bold_m:
            num, name = bold_m.group(1), bold_m.group(2).strip()
            node = {"name": name, "children": [], **parse_tags(raw)}
            level = num.count(".")
            if level == 0:
                tree.append(node)
                stack = [(0, node)]
            else:
                while len(stack) > level:
                    stack.pop()
                parent = stack[-1][1] if stack else None
                if parent is None:
                    raise RuntimeError(f"orphan sub-group {num} {name}")
                parent["children"].append(node)
                stack.append((level, node))
        elif leaf_m and "**" not in stripped.split(None, 2)[1] if len(stripped.split(None, 2)) > 1 else True:
            name = clean_leaf_name(stripped[1:].strip() if stripped.startswith("-") else stripped)
            node = {"name": name, "children": [], **parse_tags(raw), "leaf": True}
            parent = stack[-1][1] if stack else None
            if parent is None:
                raise RuntimeError(f"orphan leaf {name}")
            parent["children"].append(node)

    return tree


def count_leaves(nodes: list) -> int:
    total = 0
    for n in nodes:
        if n.get("leaf"):
            total += 1
        elif not n["children"]:
            total += 1
        else:
            total += count_leaves(n["children"])
    return total


# Leaf / category names aligned to Expenses 26-27 where the tree doc shortened or corrected spelling.
NAME_OVERRIDES = {
    "Repair & Maintenance": "Repair & Maintinance",
    "Annual Subscription fee GBP": "Annual Subscription fee GBP /-",
    "Mr. Nadeem Khan (Advance) Deductable": "Mr. Nadeem Khan (Advance)Deductable",
    "Office Equipment, Spare Parts & Tools": "Office Equipment,Spare Parts & Tools",
}


def apply_name_overrides(nodes: list) -> None:
    for n in nodes:
        if n["name"] in NAME_OVERRIDES:
            n["name"] = NAME_OVERRIDES[n["name"]]
        apply_name_overrides(n.get("children") or [])


def main() -> None:
    md = MD.read_text(encoding="utf-8")
    bd_m = re.search(r"## 3\. BD office\n(.*?)\n## 4\. UK office", md, re.S)
    uk_m = re.search(r"## 4\. UK office\n(.*?)\n## 5\.", md, re.S)
    assert bd_m and uk_m
    data = {
        "BD": parse_section(bd_m.group(1)),
        "UK": parse_section(uk_m.group(1)),
    }
    apply_name_overrides(data["BD"])
    apply_name_overrides(data["UK"])
    OUT.parent.mkdir(parents=True, exist_ok=True)
    OUT.write_text(json.dumps(data, indent=2, ensure_ascii=False) + "\n", encoding="utf-8")
    print(f"BD roots={len(data['BD'])} leaves={count_leaves(data['BD'])}")
    print(f"UK roots={len(data['UK'])} leaves={count_leaves(data['UK'])}")
    print(f"wrote {OUT}")


if __name__ == "__main__":
    main()