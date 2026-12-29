"""Tell Bing and other IndexNow search engines which pages changed.

Usage: indexnow.py OLD_COMMIT NEW_COMMIT
The key is public by design: it only proves that the sender controls the site.
"""
import json, os, re, subprocess, sys, time, urllib.error, urllib.request

SITE = "https://plainlyplugins.com"
DRY = os.environ.get("DRY_RUN") == "1"


def git(*a):
    return subprocess.run(["git", *a], capture_output=True, text=True, check=True).stdout


def key():
    names = [n for n in os.listdir("docs") if re.fullmatch(r"[0-9a-f]{32}\.txt", n)]
    if len(names) != 1:
        sys.exit(f"Expected one key file in docs, found {len(names)}")
    return names[0][:-4]


def page_url(path, commit):
    """The web address of a page file, or None if the file isn't a page."""
    m = re.fullmatch(r"docs/((?:[^_/][^/]*/)*)index\.(?:md|html)", path)
    if not m:
        return None
    text = git("show", f"{commit}:{path}")
    front = re.match(r"---\n(.*?)\n---\n", text, re.S)
    link = front and re.search(r"^permalink:\s*(\S+)", front[1], re.M)
    return SITE + (link[1].strip("\"'") if link else "/" + m[1])


def bare(commit, path):
    return re.sub(r"^last_modified_at:.*\n", "", git("show", f"{commit}:{path}"), count=1, flags=re.M)


def changed(old, new):
    urls = []
    for line in git("diff", "--name-status", "--no-renames", old, new, "--", "docs").splitlines():
        status, path = line.split("\t", 1)
        u = page_url(path, old if status == "D" else new)
        if u and status == "M" and bare(old, path) == bare(new, path):
            continue  # Only the date line changed, so there's nothing new to read.
        if u and u not in [x for x, _ in urls]:
            urls.append((u, status == "D"))
    return urls


def fetch(url):
    try:
        with urllib.request.urlopen(urllib.request.Request(url, headers={"User-Agent": "plainlyplugins-indexnow"}), timeout=20) as r:
            return r.status, r.read().decode("utf-8", "replace")
    except urllib.error.HTTPError as e:
        return e.code, ""
    except OSError:
        return 0, ""


def main():
    old, new = sys.argv[1:3]
    if not old.strip("0"):
        old = new + "~1"
    k = key()
    first = f"docs/{k}.txt" in git("diff", "--name-only", old, new)
    if first:  # First run: include the pages changed in the last day.
        base = git("rev-list", "-1", "--before=1 day ago", new).strip()
        old = base or old
    urls = changed(old, new)
    if not urls:
        print("No pages changed, so there is nothing to send.")
        return
    print("Pages to send:", *[u + (" (removed)" if d else "") for u, d in urls], sep="\n  ")
    if DRY:
        return
    # Give the website time to update, then check that the pages are there.
    time.sleep(120)
    for _ in range(20):
        ok = fetch(f"{SITE}/{k}.txt")[1].strip() == k
        waiting = [u for u, d in urls if not d and fetch(u)[0] != 200]
        if ok and not waiting:
            break
        time.sleep(30)
    else:
        sys.exit(f"The website isn't ready. Key file found: {ok}. Still waiting for: {waiting}")
    body = json.dumps({"host": "plainlyplugins.com", "key": k,
                       "keyLocation": f"{SITE}/{k}.txt", "urlList": [u for u, _ in urls]}).encode()
    req = urllib.request.Request("https://api.indexnow.org/indexnow", data=body,
                                 headers={"Content-Type": "application/json; charset=utf-8"})
    try:
        with urllib.request.urlopen(req, timeout=30) as r:
            print(f"Sent. The search engines answered {r.status}.")
    except urllib.error.HTTPError as e:
        sys.exit(f"Not accepted: {e.code} {e.read()[:300]!r}")


main()
