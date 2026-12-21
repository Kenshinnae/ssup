"""Prepare the local hostinger branch from the two committed WordPress releases."""
import io
import os
from pathlib import Path
import subprocess
import tempfile
import zipfile


def git(*args, data=None, env=None):
    return subprocess.check_output(["git", *args], input=data, env=env).decode().strip()


os.chdir(Path(__file__).resolve().parents[1])
if git("branch", "--show-current") != "main" or git("status", "--porcelain"):
    raise SystemExit("Commit the build on main before preparing the Hostinger branch.")
if "branch refs/heads/hostinger" in git("worktree", "list", "--porcelain").splitlines():
    raise SystemExit("The hostinger branch is checked out in another worktree.")

source = git("rev-parse", "HEAD")
content = Path("app/public/wp-content")
entries = {}
for line in git("ls-tree", "-r", source + ":" + str(content)).splitlines():
    meta, path = line.split("\t", 1)
    entries[path] = meta

# Use only files selected by the release packager. Keep tests and source assets out of wp-content.
selected = []
for group, name, entry in [("themes", "ssup-innovation", "style.css"), ("plugins", "ssup-core", "ssup-core.php")]:
    archive = subprocess.check_output(["git", "show", f"{source}:releases/{name}.zip"])
    with zipfile.ZipFile(io.BytesIO(archive)) as package:
        if f"{name}/{entry}" not in package.namelist():
            raise SystemExit(f"Missing entry point for {name}")
        for file in package.infolist():
            if file.is_dir():
                continue
            path = f"{group}/{file.filename}"
            meta = entries.get(path, "")
            if not path.startswith(f"{group}/{name}/") or not meta.startswith("100644 blob "):
                raise SystemExit(f"Unexpected release file: {path}")
            if package.read(file) != (content / path).read_bytes():
                raise SystemExit(f"Rebuild the release for {path}")
            selected.append(f"{meta}\t{path}\0")

# Build a separate index without switching branches in the running Local site.
with tempfile.TemporaryDirectory() as tmp:
    env = dict(os.environ, GIT_INDEX_FILE=os.path.join(tmp, "index"))
    git("update-index", "-z", "--index-info", data="".join(selected).encode(), env=env)
    tree = git("write-tree", env=env)

ref = "refs/heads/hostinger"
local = git("for-each-ref", "--format=%(objectname)", ref)
parent = local or git("for-each-ref", "--format=%(objectname)", "refs/remotes/origin/hostinger")
if parent and git("rev-parse", parent + "^{tree}") == tree:
    commit = parent
else:
    parents = ["-p", parent] if parent else []
    commit = git("commit-tree", tree, *parents, "-m", f"Package SSUP theme and plugin from {source[:12]}")
if local != commit:
    git("update-ref", ref, commit, local)
print(f"hostinger {commit[:12]} ({len(selected)} files)")
