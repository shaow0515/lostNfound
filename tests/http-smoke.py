"""Loopback-only acceptance checks for Ng Shao Wei’s module.

These checks never connect to a database or mutate records.
"""
import http.cookiejar
import re
import urllib.error
import urllib.parse
import urllib.request

base = 'http://127.0.0.1:18889'
cookie_jar = http.cookiejar.CookieJar()
opener = urllib.request.build_opener(
    urllib.request.HTTPCookieProcessor(cookie_jar)
)

def get(path):
    with opener.open(base + path, timeout=30) as response:
        assert response.status == 200, path
        return response.read().decode()

for path in (
    '/found-items',
    '/found-items/create',
    '/found-items/demo-umbrella',
    '/found-items/demo-umbrella/edit',
    '/found-items/demo-umbrella/matches',
    '/module-guide',
    '/css/module.css',
    '/js/module.js',
):
    get(path)
    print('PASS GET ' + path)

try:
    request = urllib.request.Request(
        base + '/demo/identity',
        data=urllib.parse.urlencode({'identity': 'demo-admin'}).encode(),
    )
    opener.open(request, timeout=30)
    raise AssertionError('CSRF request unexpectedly accepted')
except urllib.error.HTTPError as error:
    assert error.code == 419, error.code
    print('PASS missing CSRF rejected with 419')

page = get('/found-items')
token = re.search(r'name="_token" value="([^"]+)"', page).group(1)
request = urllib.request.Request(
    base + '/demo/identity',
    data=urllib.parse.urlencode({
        '_token': token,
        'identity': 'demo-admin',
    }).encode(),
)
with opener.open(request, timeout=30) as response:
    assert response.status == 200
    assert b'Demo administrator' in response.read()
page = get('/unclaimed-items?status=overdue')
assert 'Keys with a red fabric tag' in page
assert 'Stainless steel water bottle' in page
print('PASS real session, CSRF-protected identity switch and admin overdue page')

page = get('/found-items')
token = re.search(r'name="_token" value="([^"]+)"', page).group(1)
request = urllib.request.Request(
    base + '/demo/identity',
    data=urllib.parse.urlencode({
        '_token': token,
        'identity': 'demo-ng',
    }).encode(),
)
with opener.open(request, timeout=30) as response:
    assert response.status == 200
try:
    get('/found-items/demo-tote/edit')
    raise AssertionError('Unauthorized edit unexpectedly accepted')
except urllib.error.HTTPError as error:
    assert error.code == 403
    print('PASS real HTTP owner authorization')
