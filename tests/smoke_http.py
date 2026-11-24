"""HTTP smoke test against `php artisan serve` with the freshly seeded database (real cookies, CSRF, Livewire)."""
import html, http.cookiejar, json, re, sqlite3, sys, urllib.request, urllib.error

BASE = 'http://127.0.0.1:8000'
DB = '/home/claude/fw/database/database.sqlite'
results = []
db = sqlite3.connect(DB)
q = lambda sql: db.execute(sql).fetchone()[0]


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k):
        return None


def session():
    jar = http.cookiejar.CookieJar()
    return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar), NoRedirect())


def fetch(op, path, data=None, headers=None):
    req = urllib.request.Request(BASE + path, data=data, headers=headers or {})
    try:
        r = op.open(req, timeout=60)
        return r.status, r.read().decode('utf-8', 'replace'), dict(r.headers)
    except urllib.error.HTTPError as e:
        return e.code, e.read().decode('utf-8', 'replace'), dict(e.headers)


def check(op, who, path, expect=200):
    code, body, hdr = fetch(op, path)
    ok = code == expect
    extra = ''
    if code >= 500:
        m = re.search(r'<title>(.*?)</title>', body, re.S)
        extra = ' ' + (m.group(1).strip()[:120] if m else body[:200])
    results.append((ok, who, code, path, extra))
    return body


def livewire_login(op, page, fields, component_hint=None):
    code, body, _ = fetch(op, page)
    snaps = re.findall(r'wire:snapshot="([^"]+)"', body)
    token = re.search(r'<meta name="csrf-token" content="([^"]+)"', body)
    token = token.group(1) if token else re.search(r'data-csrf="([^"]+)"', body).group(1)
    snap = None
    for s in snaps:
        d = html.unescape(s)
        if component_hint is None or component_hint in d:
            snap = d
            break
    update_uri = re.search(r'data-update-uri="([^"]+)"', body)
    uri = update_uri.group(1).replace(BASE, '') if update_uri else '/livewire/update'
    payload = json.dumps({'_token': token, 'components': [{
        'snapshot': snap, 'updates': fields, 'calls': [{'path': '', 'method': 'authenticate', 'params': []}],
    }]}).encode()
    code, body, _ = fetch(op, uri, payload, {'Content-Type': 'application/json', 'X-Livewire': '1', 'X-CSRF-TOKEN': token})
    try:
        redirect = json.loads(body)['components'][0]['effects'].get('redirect')
    except Exception:
        redirect = None
    results.append((code == 200 and bool(redirect), 'login', code, f'{page} → {redirect}', '' if redirect else ' ' + body[:200]))
    return redirect


# ----------------------------------------------------------------- guest
g = session()
for p in ['/', '/help', '/safety', '/terms', '/privacy', '/login', '/register', '/coach/login', '/coach/register', '/admin/login']:
    check(g, 'guest', p)
home = check(g, 'guest', '/')
for asset in re.findall(r'(/build/assets/[^"\']+)', home)[:4]:
    check(g, 'asset', asset)
check(g, 'guest', '/locale/en', 302)
en = check(g, 'guest-en', '/')
results.append(('dir="ltr"' in en, 'locale', 200, '/ in English (dir=ltr)', ''))
check(g, 'guest', '/locale/ar', 302)
ar = check(g, 'guest-ar', '/')
results.append(('dir="rtl"' in ar, 'locale', 200, '/ in Arabic (dir=rtl)', ''))
for p in ['/member', '/coach', '/admin']:
    check(g, 'guest', p, 302)

# ----------------------------------------------------------------- admin
a = session()
livewire_login(a, '/admin/login', {'data.email': 'admin@laghouatcycle.com', 'data.password': 'StrongSecurePassword2026!'})
admin_page = check(a, 'admin', '/admin')
for css in re.findall(r'(/css/filament/[^"\'?]+|/js/filament/[^"\'?]+)', admin_page)[:5]:
    check(a, 'asset', css)
ex = q("select id from exercises where slug='bodyweight-squat'")
sub = q("select id from subscriptions where status='pending'")
rev = q("select id from coach_reviews limit 1")
uid = q("select id from users where email='admin@laghouatcycle.com'")
for p in ['/admin/users', '/admin/users/create', f'/admin/users/{uid}/edit', '/admin/exercises', '/admin/exercises/create',
          f'/admin/exercises/{ex}/edit', '/admin/safety-screenings', '/admin/settings', '/admin/coach-reviews',
          f'/admin/coach-reviews/{rev}/edit', '/admin/subscriptions', f'/admin/subscriptions/{sub}',
          '/admin/subscription-plans', '/admin/subscription-plans/create', f'/billing/receipts/{sub}']:
    check(a, 'admin', p)

# ----------------------------------------------------------------- coach
c = session()
livewire_login(c, '/coach/login', {'login': 'coach@fitwizz.test', 'password': 'password123'})
member_id = q("select id from users where email='demo@fitwizz.test'")
free_id = q("select id from users where email='karim@fitwizz.test'")
for p in ['/coach', f'/coach/clients/{member_id}', '/coach/profile', f'/coach/chat/{member_id}', f'/coach/chat/{free_id}']:
    check(c, 'coach', p)

# ----------------------------------------------------------------- member (Pro)
m = session()
livewire_login(m, '/login', {'login': 'demo@fitwizz.test', 'password': 'password123'})
coach_id = q("select id from users where email='coach@fitwizz.test'")
plan_day = q(f"select d.id from plan_days d join workout_plans p on p.id=d.workout_plan_id join plan_day_exercises e on e.plan_day_id=d.id where p.user_id={member_id} limit 1")
for p in ['/member', '/member/plan', f'/member/workout/{plan_day}', '/member/progress', '/member/exercises', '/member/learn',
          '/member/reminders', '/member/reports', '/member/safety', '/member/settings', '/member/coach', '/member/chat',
          f'/member/chat/{coach_id}', '/member/assistant', '/member/health', '/member/upgrade']:
    check(m, 'member', p)

# ----------------------------------------------------------------- member (free)
f = session()
livewire_login(f, '/login', {'login': 'karim@fitwizz.test', 'password': 'password123'})
check(f, 'free', '/member/chat', 302)
for p in ['/member', '/member/upgrade?feature=coach_chat', '/member/health', '/member/assistant']:
    check(f, 'free', p)

bad = [r for r in results if not r[0]]
for ok, who, code, path, extra in results:
    print(f"{'OK  ' if ok else 'FAIL'} {who:<8} {code:<4} {path}{extra}")
print(f"\n{len(results) - len(bad)}/{len(results)} passed")
sys.exit(1 if bad else 0)
