"""Check the server-rendered Finder using whatever has been published on this local site."""
import re
import subprocess
from urllib.parse import urlencode

BASE = "http://ssup.local/ingredient-finder/"


def page(params=()):
    url = BASE + ("?" + urlencode(params) if params else "")
    html = subprocess.run(["curl", "--fail", "--location", "--silent", "--show-error", "--max-time", "15", url], capture_output=True, text=True, check=True).stdout
    assert "Fatal error" not in html and "<b>Warning</b>" not in html
    count = int(re.search(r'data-result-count="(\d+)"', html)[1])
    return html, count


html, total = page()
assert 'method="get"' in html and 'class="button apply-filters"' in html
assert html.count('<article class="ingredient-card">') == min(total, 9)
assert 'data-finder' in html
last, same = page([('ingredient_page', '9999')])
assert same == total
assert last.count('<article class="ingredient-card">') == (1 + (total - 1) % 9 if total else 0)
malformed, same = page([('filters', '<script>alert(1)</script>'), ('ingredient_page[]', 'invalid')])
assert '<script>alert(1)</script>' not in malformed and same == total
filters = [('filters[ssup_function][]', 'brightening')]
one, first = page(filters)
_, second = page([('filters[ssup_function][]','anti-aging')])
either, union = page(filters + [('filters[ssup_function][]','anti-aging')])
if all(f'value="{slug}"' in either for slug in ['brightening','anti-aging']):
    assert max(first, second) <= union <= first + second
_, intersection = page(filters + [('filters[ssup_technology][]','double-biofermentation')])
assert intersection <= first <= total
assert page([('function','brightening,anti-aging')])[1] == union
assert page([('function','brightening'), ('technology','double-biofermentation')])[1] == intersection
assert page([('function[]','brightening'), ('sort[]','desc'), ('pg[]','2')])[1] == total
print(f'Finder HTTP checks passed on {total} public ingredients.')
