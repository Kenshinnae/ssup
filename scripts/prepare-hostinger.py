"""Prepare the hostinger branch from committed releases or a clean CI build."""
import argparse
import hashlib
import io
import os
import stat
from pathlib import Path
import subprocess
import tempfile
import zipfile


def git(*args, data=None, env=None):
    return subprocess.check_output(["git", *args], input=data, env=env).decode().strip()


os.chdir(Path(__file__).resolve().parents[1])
parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument("--built", action="store_true", help="Use the freshly packaged working tree in CI")
built = parser.parse_args().built
if git("branch", "--show-current") != "main" or (not built and git("status", "--porcelain")):
    raise SystemExit("Commit the build on main before preparing the Hostinger branch.")
if "branch refs/heads/hostinger" in git("worktree", "list", "--porcelain").splitlines():
    raise SystemExit("The hostinger branch is checked out in another worktree.")

source = git("rev-parse", "HEAD")
content = Path("app/public/wp-content")

# Use only files selected by the release packager. Keep tests and source assets out of wp-content.
selected = []
for group, name, entry in [("themes", "ssup-innovation", "style.css"), ("plugins", "ssup-core", "ssup-core.php")]:
    release = f"releases/{name}.zip"
    marker = f"{group}/{name}/ssup-release.txt"
    entries = []
    archive = Path(release).read_bytes() if built else subprocess.check_output(["git", "show", f"{source}:{release}"])
    with zipfile.ZipFile(io.BytesIO(archive)) as package:
        if f"{name}/{entry}" not in package.namelist():
            raise SystemExit(f"Missing entry point for {name}")
        for file in package.infolist():
            if file.is_dir():
                continue
            path = f"{group}/{file.filename}"
            if (path == marker or not path.startswith(f"{group}/{name}/") or ".." in Path(path).parts
                    or stat.S_ISLNK(file.external_attr >> 16) or (content / path).is_symlink()):
                raise SystemExit(f"Unexpected release file: {path}")
            data = package.read(file)
            if data != (content / path).read_bytes():
                raise SystemExit(f"Rebuild the release for {path}")
            oid = git("hash-object", "-w", "--stdin", data=data)
            if not built and git("rev-parse", f"{source}:{content}/{path}") != oid:
                raise SystemExit(f"Uncommitted release file: {path}")
            entries.append(f"100644 blob {oid}\t{path}\0")

    # Expose a stable package identifier without publishing host or build information.
    selected.extend(entries)
    digest = hashlib.sha256("".join(sorted(entries)).encode()).hexdigest()
    oid = git("hash-object", "-w", "--stdin", data=f"{digest}\n".encode())
    selected.append(f"100644 blob {oid}\t{marker}\0")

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
