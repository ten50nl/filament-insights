#!/usr/bin/env python3
"""Creates a Umami website, team and view-only API user per client. Run as root on ten50-web; idempotent.
Usage: accounts.py <key> "<name>" <domain>   prints the INSIGHTS_* lines for the client's .env
Admin login in /root/umami/admin.pass (the default password is replaced on the first run)."""
import json, os, secrets, sys, urllib.request

API = "http://127.0.0.1:3010/api"
ADMIN = "/root/umami/admin.pass"
STORE = "/root/umami/accounts.json"


def call(method, path, body=None, token=None):
    req = urllib.request.Request(API + path, method=method, data=json.dumps(body).encode() if body is not None else None)
    req.add_header("Content-Type", "application/json")
    if token:
        req.add_header("Authorization", "Bearer " + token)
    with urllib.request.urlopen(req, timeout=20) as r:
        raw = r.read()
        return json.loads(raw) if raw else None


def admin_token():
    if not os.path.exists(ADMIN):
        token = call("POST", "/auth/login", {"username": "admin", "password": "umami"})["token"]
        new = secrets.token_urlsafe(24)
        call("POST", "/me/password", {"currentPassword": "umami", "newPassword": new}, token)
        with os.fdopen(os.open(ADMIN, os.O_WRONLY | os.O_CREAT, 0o600), "w") as f:
            f.write(new + "\n")
    return call("POST", "/auth/login", {"username": "admin", "password": open(ADMIN).read().strip()})["token"]


def main(key, name, domain):
    token = admin_token()
    store = json.load(open(STORE)) if os.path.exists(STORE) else {}
    entry = store.get(key, {})

    if "team_id" not in entry:
        teams = call("GET", "/teams?pageSize=200", token=token)
        teams = teams.get("data", teams) if isinstance(teams, dict) else teams
        found = [t for t in teams if t.get("name") == name]
        if found:
            entry["team_id"] = found[0]["id"]
        else:
            created = call("POST", "/teams", {"name": name}, token)
            entry["team_id"] = (created[0] if isinstance(created, list) else created)["id"]
    if "website_id" not in entry:
        entry["website_id"] = call("POST", "/websites", {"name": name, "domain": domain, "teamId": entry["team_id"]}, token)["id"]
    if "user_id" not in entry:
        entry["username"] = "klant-" + key
        entry["password"] = secrets.token_urlsafe(24)
        entry["user_id"] = call("POST", "/users", {"username": entry["username"], "password": entry["password"], "role": "view-only"}, token)["id"]
        call("POST", f"/teams/{entry['team_id']}/users", {"userId": entry["user_id"], "role": "team-view-only"}, token)

    store[key] = entry
    with os.fdopen(os.open(STORE, os.O_WRONLY | os.O_CREAT | os.O_TRUNC, 0o600), "w") as f:
        json.dump(store, f, indent=2)

    user_token = call("POST", "/auth/login", {"username": entry["username"], "password": entry["password"]})["token"]
    call("GET", f"/websites/{entry['website_id']}/stats?startAt=0&endAt=1", token=user_token)

    print(f"INSIGHTS_ENABLED=true\nINSIGHTS_WEBSITE_ID={entry['website_id']}\nINSIGHTS_USERNAME={entry['username']}\nINSIGHTS_PASSWORD={entry['password']}")


if __name__ == "__main__":
    main(*sys.argv[1:4])
