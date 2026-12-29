"""Keep each page's "last changed" date right. The sitemap shows it to Google.

Run this after editing pages and before publishing:
    python3 .github/scripts/page_dates.py          set the dates
    python3 .github/scripts/page_dates.py --check  only report wrong dates

A page's date is the day its own content last changed. Changing only the date
line doesn't count, so pages never look newer than they are.
"""
import datetime, re, subprocess, sys

LINE = re.compile(r"^last_modified_at:.*\n", re.M)
FRONT = re.compile(r"\A---\n(.*?)^---\n", re.S | re.M)


def git(*a):
    return subprocess.run(["git", *a], capture_output=True, text=True, check=True).stdout


def bare(text):
    """The page without its date line."""
    m = FRONT.match(text)
    return LINE.sub("", m[0]) + text[m.end():] if m else text


def at(commit, path):
    r = subprocess.run(["git", "show", f"{commit}:{path}"], capture_output=True, text=True)
    return bare(r.stdout) if r.returncode == 0 else None


def last_changed(path, text):
    now = bare(text)
    log = [l.split() for l in git("log", "--format=%H %as", "--", path).splitlines()]
    if not log or at(log[0][0], path) != now:
        return datetime.date.today().isoformat()  # Edited but not saved to history yet.
    for i, (commit, day) in enumerate(log):
        older = at(log[i + 1][0], path) if i + 1 < len(log) else None
        if older != now:
            return day


def main():
    check, wrong = "--check" in sys.argv, []
    pages = git("ls-files", "-co", "--exclude-standard", "docs").splitlines()
    for path in pages:
        if not re.search(r"(^|/)index\.(md|html)$", path):
            continue
        try:
            text = open(path, encoding="utf-8").read()
        except FileNotFoundError:
            continue
        m = FRONT.match(text)
        if not m:
            print("No settings block at the top:", path)
            continue
        day = last_changed(path, text)
        line = f"last_modified_at: {day}\n"
        old = LINE.search(m[0])
        if old and old[0] == line:
            continue
        wrong.append(path)
        if not check:
            front = LINE.sub("", m[0])[:-4] + line + "---\n"
            open(path, "w", encoding="utf-8").write(front + text[m.end():])
    print(f"{len(wrong)} page(s) {'need a new date' if check else 'updated'}")
    if check and wrong:
        print(*wrong, sep="\n")
        sys.exit(1)


main()
