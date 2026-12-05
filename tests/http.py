import urllib.request as u
import urllib.parse as p
import urllib.error
import http.cookiejar
import re

base = 'http://127.0.0.1:8080/'
def client():
    return u.build_opener(u.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def request(c, path, data=None, expected=200):
    try:
        r=c.open(base+path, None if data is None else p.urlencode(data).encode(), timeout=10)
    except urllib.error.HTTPError as e:
        r=e
    body=r.read().decode()
    assert r.code==expected, (path,r.code,expected)
    assert not re.search(r'(Fatal error|Warning:|Parse error)',body),path
    return body
def token(body):
    return re.search(r'name="csrf_token" value="([^"]+)"',body).group(1)
def login(name):
    c=client()
    t=token(request(c,'login.php'))
    request(c,'login.php',dict(username=name,password='test-only-123',csrf_token=t))
    return c
a=login('admin')
for path in ['index.php','profile.php','admin.php','admin.php?tab=users','admin.php?tab=courses','admin_editor.php?type=course&id=1','admin_editor.php?type=quiz&id=1','course.php?id=1','quiz.php?id=1']:
    request(a,path)
request(a,'admin.php',{'action':'create_user'},403)
badges=request(a,'admin.php?tab=badges')
assert 'Renamed award' in badges
t=token(badges)
assert 'Сохранено.' in request(a,'admin.php?tab=badges',dict(csrf_token=t,action='create_badge',title='HTTP award',description='HTTP description',icon='medal'))
assert 'HTTP award' in request(a,'admin.php?tab=badges')
request(a,'admin.php?tab=badges',dict(action='award_badge',badge_id=1,student_id=2),403)
s=login('student')
assert 'Renamed award' in request(s,'profile.php')
request(s,'admin.php?tab=badges',expected=403)
page=request(s,'course.php?id=1&slide=0')
assert 'Отметить как изученный' in page
sid=re.search(r'name="slide_id" value="(\d+)"',page).group(1)
page=request(s,'course.php?id=1',dict(csrf_token=token(page),action='complete_slide',slide_id=sid,slide_index=0))
assert 'Материал изучен' in page
assert 'Материалы: 2 / 2' in request(s,'index.php')

request(s,'admin.php',expected=403)
request(s,'admin_editor.php?type=course&id=1',expected=403)
request(s,'course.php?id=1')
assert 'Результат' in request(s,'quiz.php?id=1')
t=token(request(s,'profile.php'))
request(s,'logout.php',{'csrf_token':t})
assert 'Вход в LMS' in request(s,'profile.php')
print('HTTP checks passed')
