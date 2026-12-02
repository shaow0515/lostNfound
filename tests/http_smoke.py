"""Generated HTTP integration checks. Run against a disposable local DEMO database.

Usage: python tests/http_smoke.py http://127.0.0.1:8000
Read the API key interactively (input is hidden). Creates its own test report.
"""
import base64
import getpass
import http.cookiejar
import json
import re
import sys
import urllib.error
import urllib.parse
import urllib.request


class Client:
    def __init__(self, base):
        self.base = base.rstrip('/')
        self.opener = urllib.request.build_opener(
            urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))

    def call(self, route='reports', query=None, fields=None, file=None, headers=None, method=None):
        query = {'route': route, **(query or {})}
        url = self.base + '/index.php?' + urllib.parse.urlencode(query)
        headers = dict(headers or {})
        data = None
        if file:
            boundary = 'TULFMSBoundary9b4242'
            chunks = []
            for k, v in (fields or {}).items():
                chunks.append(f'--{boundary}\r\nContent-Disposition: form-data; name="{k}"\r\n\r\n{v}\r\n'.encode())
            filename, mime, payload = file
            chunks.extend([
                f'--{boundary}\r\nContent-Disposition: form-data; name="photo"; filename="{filename}"\r\nContent-Type: {mime}\r\n\r\n'.encode(),
                payload, f'\r\n--{boundary}--\r\n'.encode()])
            data = b''.join(chunks)
            headers['Content-Type'] = 'multipart/form-data; boundary=' + boundary
        elif fields is not None:
            data = urllib.parse.urlencode(fields).encode()
        req = urllib.request.Request(url, data=data, headers=headers, method=method)
        try:
            response = self.opener.open(req, timeout=10)
        except urllib.error.HTTPError as error:
            response = error
        return response.status, response.read(), response.headers, response.url


def csrf(body):
    token = re.search(rb'name="csrf" value="([a-f0-9]+)"', body)
    assert token, 'CSRF token missing'
    return token[1].decode()


def run(base, key):
    passed = []

    def check(condition, name):
        assert condition, name
        passed.append(name)
        print('PASS:', name, flush=True)

    a, b = Client(base), Client(base)
    status, body, _, final = a.call()
    if status != 200 or 'login' not in final:
        print('Unexpected initial response:', status, final, body[:500], flush=True)
    check(status == 200 and 'login' in final, 'Protected page redirects to demo login')
    check(a.call('login', fields={'csrf': csrf(body), 'user_id': 'DEMO001'})[0] == 200, 'Demo Student A can enter')
    status, form, _, _ = a.call('reports/create')
    token = csrf(form)
    data = {'csrf': token, 'title': 'HTTP Test <b>100% bottle</b>', 'category': 'Other',
            'description': 'A green bottle. <script>alert(1)</script>',
            'location': 'Test Library', 'lost_date': '2026-01-01'}
    invalid = {**data, 'title': 'ab', 'lost_date': '2099-01-01'}
    status, body, _, _ = a.call('reports/create', fields=invalid)
    check(status == 200 and b'Please check your report' in body, 'Invalid fields are rejected without saving')
    check(b'value="ab"' in body and b'Test Library' in body, 'Validation errors preserve submitted field values')
    status, body, _, _ = a.call('reports/create', fields=data, file=('fake.jpg', 'image/jpeg', b'not an image'))
    check(status == 200 and b'Choose a valid JPG' in body, 'Renamed non-image upload is rejected')
    png = base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jk9sAAAAASUVORK5CYII=')
    status, body, _, final = a.call('reports/create', fields=data, file=('photo.png', 'image/png', png))
    report_id = urllib.parse.parse_qs(urllib.parse.urlparse(final).query).get('id', [''])[0]
    check(status == 200 and report_id.isdigit() and b'Submitted' in body, 'Valid report and photograph are saved with history')
    check(b'&lt;script&gt;alert(1)&lt;/script&gt;' in body and b'<script>alert(1)</script>' not in body, 'HTML is escaped in report output')
    status, picture, headers, _ = a.call('reports/photo', {'id': report_id})
    check(status == 200 and headers['Content-Type'] == 'image/png' and picture == png, 'Photograph is streamed with its validated MIME type')
    check(a.call('reports', {'q': '100%'})[1].count(b'class="report-card"') == 1, 'Search treats percent as a literal character')
    check(a.call('reports', {'q': "' OR 1=1 --"})[1].count(b'class="report-card"') == 0, 'Search binds untrusted text as data')
    status, body, _, _ = b.call('login')
    b.call('login', fields={'csrf': csrf(body), 'user_id': 'DEMO002'})
    check(b.call('reports/edit', {'id': report_id})[0] == 404, 'Another user cannot edit a report')
    other_body = b.call('reports/show', {'id': report_id})[1]
    check(b'REPORT HISTORY' not in other_body and b'Manage this report' not in other_body, 'Another user cannot see private history or management controls')
    btoken = csrf(b.call('reports/create')[1])
    check(b.call('reports/withdraw', {'id': report_id}, {'csrf': btoken, 'reason': 'Unauthorized test'})[0] == 404, 'Another user cannot withdraw a report')
    check(a.call('reports/withdraw', {'id': report_id}, {'csrf': 'invalid', 'reason': 'CSRF test'})[0] == 419, 'Invalid CSRF token is rejected')
    check(a.call('reports/withdraw', {'id': report_id})[0] == 405, 'GET cannot withdraw a report')
    status, body, _, _ = a.call('reports/edit', {'id': report_id})
    check(b'value="HTTP Test &lt;b&gt;100% bottle&lt;/b&gt;"' in body and b'value="2026-01-01"' in body, 'Edit form is prefilled with saved values')
    edited = {**data, 'csrf': csrf(body), 'title': 'Updated HTTP Test 100% bottle'}
    check(a.call('reports/edit', {'id': report_id}, edited)[0] == 200, 'Owner can edit an open report')
    edit_body = a.call('reports/edit', {'id': report_id})[1]
    edited['csrf'] = csrf(edit_body)
    a.call('reports/edit', {'id': report_id}, edited, file=('replacement.png', 'image/png', png))
    check(a.call('reports/photo', {'id': report_id})[0] == 200, 'Owner can replace a photograph')
    edited['remove_photo'] = '1'
    a.call('reports/edit', {'id': report_id}, edited)
    check(a.call('reports/photo', {'id': report_id})[0] == 404, 'Owner can remove a photograph')
    auth = {'Authorization': 'Bearer ' + key}
    status, payload, _, _ = a.call('api/lost-reports', {'requestID': 'httpTest'})
    obj = json.loads(payload)
    check(status == 401 and obj['status'] == 'F' and 'timeStamp' in obj, 'API rejects missing credentials with IFA error fields')
    check(a.call('api/lost-reports', headers=auth)[0] == 422, 'API requires request tracking')
    status, payload, _, _ = a.call('api/lost-reports', {'requestID': 'httpTest', 'limit': '1', 'page': '2'}, headers=auth)
    obj = json.loads(payload)
    check(status == 200 and obj['status'] == 'S' and len(obj['data']) == 1 and obj['pagination']['page'] == 2 and 'timeStamp' in obj, 'Authenticated API returns paginated IFA JSON')
    check(a.call('api/lost-reports', {'requestID': 'httpTest', 'limit': '101'}, headers=auth)[0] == 422, 'API bounds the response size')
    check(a.call('api/lost-reports', {'timeStamp': '2026-02-30 12:00:00'}, headers=auth)[0] == 422, 'API rejects impossible calendar timestamps')
    status, payload, _, _ = a.call('api/lost-reports', {'requestID': 'httpTest', 'reportId': report_id}, headers=auth)
    record = json.loads(payload)['data']
    check(status == 200 and all(k not in record for k in ['user_id', 'reporter', 'photo_path', 'withdrawal_reason', 'events']), 'API excludes private identity, storage paths and history')
    token = csrf(a.call('reports/show', {'id': report_id})[1])
    status, body, _, _ = a.call('reports/withdraw', {'id': report_id}, {'csrf': token, 'reason': 'Test completed; report withdrawn.'})
    check(status == 200 and b'Withdrawn' in body and b'Test completed; report withdrawn.' in body, 'Owner can withdraw a report and retain the reason')
    check(a.call('reports/edit', {'id': report_id})[0] == 409, 'Withdrawn state blocks editing')
    check(a.call('reports/withdraw', {'id': report_id}, {'csrf': token, 'reason': 'Repeat withdrawal'})[0] == 409, 'Withdrawn state blocks a repeated withdrawal')
    check(b.call('reports/show', {'id': report_id})[0] == 404, 'Withdrawn report is private to its owner')
    check(a.call('api/lost-reports', {'requestID': 'httpTest', 'reportId': report_id}, headers=auth)[0] == 404, 'Withdrawn report is excluded from matching API')
    check(a.call('reports', {'q': 'Updated HTTP Test'})[1].count(b'class="report-card"') == 0, 'Withdrawn report is excluded from campus search')
    check(b'Updated HTTP Test' in a.call('reports', {'mine': '1', 'status': 'Withdrawn', 'q': 'Updated HTTP Test'})[1], 'Withdrawn report remains in owner history')
    check(a.opener.open(base.rstrip('/') + '/assets/app.css').status == 200, 'Static stylesheet is available')
    print(f'{len(passed)} HTTP integration checks passed.')
    return passed, a, data


if __name__ == '__main__':
    run(sys.argv[1] if len(sys.argv) > 1 else 'http://127.0.0.1:8000', getpass.getpass('Local lost_api_key (hidden): '))
