"""Exercise the integrated site on the dedicated loopback test server."""

import struct
import zlib
import datetime
import html
import http.cookiejar
import json
import re
import sys
import urllib.error
import urllib.parse
import urllib.request
import uuid

base = sys.argv[1] if len(sys.argv) > 1 else "http://127.0.0.1:18892/lostNfound/public"
parsed = urllib.parse.urlsplit(base)
assert parsed.scheme == "http" and parsed.hostname == "127.0.0.1" and parsed.port == 18892
team = base + "/team/index.php?route="
claims = base + "/claim"
password = "Local-Test-Only-402!"
name = "Field recorder " + uuid.uuid4().hex[:9]
today = datetime.date.today()
def png_chunk(tag, data):
    return struct.pack(">I", len(data)) + tag + data + struct.pack(">I", zlib.crc32(tag + data))


png = (bytes.fromhex("89504e470d0a1a0a") +
       png_chunk(b"IHDR", struct.pack(">IIBBBBB", 40, 40, 8, 2, 0, 0, 0)) +
       png_chunk(b"IDAT", zlib.compress((b"\x00" + b"\x70\xa0\xc0" * 40) * 40)) +
       png_chunk(b"IEND", b""))


def browser():
    return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))


def open_page(client, url, fields=None, upload=None, headers=None):
    headers = headers or {}
    if upload:
        boundary = uuid.uuid4().hex
        chunks = []
        for key, value in fields.items():
            chunks.extend([f"--{boundary}\r\nContent-Disposition: form-data; name=\"{key}\"\r\n\r\n".encode(),
                           str(value).encode(), b"\r\n"])
        for key, filename, content in upload:
            chunks.extend([f"--{boundary}\r\nContent-Disposition: form-data; name=\"{key}\"; filename=\"{filename}\"\r\nContent-Type: image/png\r\n\r\n".encode(),
                           content, b"\r\n"])
        chunks.append(f"--{boundary}--\r\n".encode())
        data = b"".join(chunks)
        headers = headers | {"Content-Type": f"multipart/form-data; boundary={boundary}"}
    else:
        data = urllib.parse.urlencode(fields).encode() if fields is not None else None
    try:
        with client.open(urllib.request.Request(url, data=data, headers=headers), timeout=35) as response:
            return response.status, response.geturl(), response.read().decode("utf-8", errors="replace")
    except urllib.error.HTTPError as error:
        return error.code, error.geturl(), error.read().decode("utf-8", errors="replace")


def check_page(response, expected=None):
    status, url, page = response
    if status != 200 or (expected and expected not in page):
        excerpt = re.sub(r"<[^>]+>", " ", page)
        raise AssertionError(f"{status} {url}, expected {expected!r}: {' '.join(excerpt.split())[-1000:]}")
    return url, page


def token(page, field):
    result = re.search(r'name="' + field + r'"\s+value="([^"]+)"', page)
    assert result, f"missing {field}"
    return html.unescape(result[1])


def login(identifier):
    client = browser()
    _, page = check_page(open_page(client, team + "login"), "Sign in")
    check_page(open_page(client, team + "login", {
        "csrf": token(page, "csrf"), "identifier": identifier, "password": password,
    }), "Sign out")
    return client


lost_user = login("TESTLOST")
finder = login("TESTFINDER")
admin = login("TESTADMIN")
check_page(open_page(admin, claims + "/admin/claims"), "Claim")
assert open_page(lost_user, claims + "/admin/claims")[0] == 403
print("PASS shared campus login and claim role enforcement")

_, page = check_page(open_page(lost_user, team + "reports/create"), 'name="lost_date"')
report_url, _ = check_page(open_page(lost_user, team + "reports/create", {
    "csrf": token(page, "csrf"), "title": name,
    "category": "Electronics", "location": "Main Library level 2",
    "lost_date": str(today - datetime.timedelta(days=1)),
    "description": "Portable field recorder with a black protective cover.",
}), name)
assert "reports%2Fshow" in report_url or "reports/show" in report_url
print("PASS Ji Yuan report saved in MySQL")

_, page = check_page(open_page(finder, base + "/found-items/create"), "Register found item")
item_url, _ = check_page(open_page(finder, base + "/found-items", {
    "_token": token(page, "_token"), "name": name,
    "category": "Electronics", "colour": "Black", "location": "Library",
    "location_detail": "Main Library reading desk", "found_date": str(today),
    "description": "Portable field recorder with a black protective cover.",
    "storage_location": "Service desk cabinet",
}), name)
item_id = item_url.rsplit("/", 1)[-1]
assert item_id.isdigit()
check_page(open_page(finder, item_url + "/matches?strategy=strict"), "Lost Item Reporting API")
_, match_page = check_page(open_page(finder, item_url + "/matches?strategy=strict"), "Same campus location")
assert name in match_page
assert open_page(finder, base + "/api/team/found-items/" + item_id)[0] == 401
print("PASS Shao Wei found record and real Ji Yuan HTTP match")

_, claim_form = check_page(open_page(lost_user, claims + "/claims/create/" + item_id), name)
claim_url, _ = check_page(open_page(lost_user, claims + "/claims", {
    "_token": token(claim_form, "_token"), "found_item_id": item_id,
    "claimant_description": "Black portable field recorder with a clip on the sleeve.",
    "proof_details": "The inner sleeve has a handwritten card with the serial number.",
    "lost_date": str(today - datetime.timedelta(days=1)),
    "lost_location": "Main Library", "contact_phone": "0123456789",
}, [("evidence[]", "synthetic-proof.png", png)]), "has been submitted")
reference = claim_url.rsplit("/", 1)[-1]
assert re.fullmatch(r"CLM-\d{4}-\d{5}", reference)
_, inbox = check_page(open_page(lost_user, team + "api%2Fnotifications&filter=all"), "Ownership claim submitted")
assert any(reference in row["message"] for row in json.loads(inbox)["data"])
print("PASS Zhen Hao claim submission and Zhan Li's real notification API")

admin_url = claims + "/admin/claims/" + reference
_, page = check_page(open_page(admin, admin_url), name)
check_page(open_page(admin, admin_url + "/review", {
    "_token": token(page, "_token"), "remarks": "Evidence reviewed at the service desk.",
}), "Under Review")
_, page = check_page(open_page(admin, admin_url), 'value="approve"')
check_page(open_page(admin, admin_url + "/decision", {
    "_token": token(page, "_token"), "decision": "approve",
    "remarks": "The claimant provided matching details and valid evidence.",
}), "Approved")
check_page(open_page(admin, item_url), "Reserved")
_, page = check_page(open_page(admin, admin_url + "/collection"), 'name="scheduled_at"')
tomorrow = (today + datetime.timedelta(days=1)).isoformat()
check_page(open_page(admin, admin_url + "/collection", {
    "_token": token(page, "_token"), "scheduled_at": tomorrow + "T10:00",
    "location": "Main service desk", "instructions": "Bring your student ID.",
}), "Collection Arranged")
_, page = check_page(open_page(admin, admin_url + "/handover"), 'name="handover_at"')
now = datetime.datetime.now().strftime("%Y-%m-%dT%H:%M")
check_page(open_page(admin, admin_url + "/handover", {
    "_token": token(page, "_token"), "received_by_name": "Synthetic Claimant",
    "received_by_id_number": "", "handover_at": now,
    "remarks": "Item returned after identity verification at the desk.",
}), "Handover recorded")
check_page(open_page(lost_user, claims + "/claims/" + reference + "/status"), "Handed Over")
check_page(open_page(finder, item_url), "Claimed")
_, inbox = check_page(open_page(lost_user, team + "api%2Fnotifications&filter=all"), reference)
assert any(row["title"] == "Item handed over" and row["referenceId"] == reference for row in json.loads(inbox)["data"])
print("PASS review, approval, reservation, collection, handover and claim status")

_, page = check_page(open_page(finder, base + "/found-items/create"), "Register found item")
overdue_url, _ = check_page(open_page(finder, base + "/found-items", {
    "_token": token(page, "_token"), "name": "Overdue test " + name,
    "category": "Electronics", "colour": "Blue", "location": "Library",
    "location_detail": "Library service desk", "found_date": str(today - datetime.timedelta(days=50)),
    "description": "Unclaimed synthetic portable recorder with blue trim.",
    "storage_location": "Service desk",
}, [("photos[]", "synthetic-photo.png", png)]), "days past retention")
_, details = check_page(open_page(admin, overdue_url), "Archive this record")
version = token(details, "version")
check_page(open_page(admin, overdue_url + "/archive", {
    "_token": token(details, "_token"), "version": version, "reason": "Test retention review completed.",
}), "Item archived")
check_page(open_page(admin, base + "/unclaimed-items?status=archived"), "Overdue test " + name)
print("PASS integrated photos, unclaimed tracking and administrator archiving")

for entry in ("/../.env", "/.env", "/claim/.htaccess", "/team/.htaccess", "/../zhenhao/database/schema.sql", "/../shared/Settings.php"):
    status, _, _ = open_page(browser(), base + entry)
    assert status in (403, 404), (entry, status)
print("PASS private folders and configuration are blocked by Apache")
