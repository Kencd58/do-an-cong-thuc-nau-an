"""Update an existing Laravel installation. Never mirror or delete remote files."""
import os
import ssl
import time
from ftplib import FTP_TLS, error_perm
from pathlib import Path, PurePosixPath


def required(name):
    value = os.getenv(name)
    if not value or "\r" in value or "\n" in value:
        raise ValueError(f"Missing or invalid GitHub Actions setting: {name}")
    return value


def directory(name):
    path = PurePosixPath(required(name))
    if not path.is_absolute() or ".." in path.parts or "htdocs" not in path.parts:
        raise ValueError(f"{name} must be an absolute FTP path under htdocs")
    return path


def files(app, public):
    for folder in ("public/build/assets", "public/images", "app", "config",
                   "lang", "resources/views"):
        for source in sorted(Path(folder).rglob("*")):
            # The hosting account already has its own copy of the demo photos.
            if source.is_relative_to("public/images/recipe-samples"):
                continue
            if not source.is_file() or any(p.startswith(".") for p in source.parts):
                continue
            if source.parts[0] == "public":
                yield source, public / source.relative_to("public").as_posix()
            elif source.suffix in (".php", ".json"):
                yield source, app / source.as_posix()
    for name in ("bootstrap/providers.php", "bootstrap/app.php", "routes/console.php",
                 "routes/web.php"):
        yield Path(name), app / name
    yield Path("public/build/manifest.json"), public / "build/manifest.json"


def upload(ftp, app, public):
    ftp.voidcmd("TYPE I")
    for marker in (app / "routes/web.php", app / "vendor/autoload.php",
                   public / "index.php", public / "build/manifest.json"):
        if not ftp.size(str(marker)):
            raise ValueError(f"Missing Laravel file: {marker}")

    known = {app, public}

    def ensure(path):
        if path in known:
            return
        ensure(path.parent)
        try:
            ftp.cwd(str(path))
        except error_perm as exc:
            if not str(exc).startswith("550"):
                raise
            ftp.mkd(str(path))
        known.add(path)

    for source, target in files(app, public):
        ensure(target.parent)
        print(f"Uploading {target}", flush=True)
        with source.open("rb") as stream:
            ftp.storbinary(f"STOR {target}", stream)
        expected = source.stat().st_size
        for delay in (0, 1, 3):
            time.sleep(delay)
            if ftp.size(str(target)) == expected:
                break
        else:
            # A stale SIZE response must not silently mask a truncated upload.
            received = bytearray()
            ftp.retrbinary(f"RETR {target}", received.extend)
            if received != source.read_bytes():
                raise IOError(f"{target}: expected {expected} bytes, read {len(received)}")


if __name__ == "__main__":
    app = directory("FTP_APP_DIR")
    public = directory("FTP_PUBLIC_DIR")
    username, password = required("FTP_USERNAME"), required("FTP_PASSWORD")
    with FTP_TLS(context=ssl.create_default_context(), timeout=60) as ftp:
        ftp.connect(required("FTP_HOST"), 21)
        ftp.login(username, password)
        ftp.prot_p()
        upload(ftp, app, public)
