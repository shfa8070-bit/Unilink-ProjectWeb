
function safeParseGroupsResponse(rawText, uniFilter) {
    try {
        var clean = String(rawText || '').trim();
        var firstBrace = clean.indexOf('{');
        if (firstBrace > 0) clean = clean.slice(firstBrace);
        var parsed = JSON.parse(clean);
        if (parsed && parsed.ok && Array.isArray(parsed.groups)) {
            var list = parsed.groups.slice();
            try {
                var customArr2 = JSON.parse(localStorage.getItem('unilink_custom_groups') || '[]');
                if (Array.isArray(customArr2) && customArr2.length) {
                    customArr2.forEach(function(cg) {
                        var matchesUni = !uniFilter || String(cg.university || '').trim() === String(uniFilter || '').trim();
                        var exists2 = list.some(function(mg) {
                            return String(mg.id) === String(cg.id) ||
                                   (String(mg.group_name || '').trim() === String(cg.group_name || '').trim() &&
                                    String(mg.course_code || '').trim() === String(cg.course_code || '').trim() &&
                                    String(mg.university || '').trim() === String(cg.university || '').trim());
                        });
                        if (matchesUni && !exists2) list.unshift(cg);
                    });
                }
            } catch (e3) {}
            parsed.groups = list.filter(function(g) { return !isExcludedGroup(g); });
            return parsed;
        }
    } catch (e) {}

        function isExcludedGroup(g) {
        var name = String((g && g.group_name) || '').toLowerCase();
        var code = String((g && g.course_code) || '').toLowerCase();
        var bad = [];
        return bad.some(function(k) { return name.indexOf(k) !== -1 || code.indexOf(k) !== -1; });
    }

    var defaultGroups = [
        { id: 'psau-201', group_name: 'هندسة برمجيات', course_code: 'SE201', section_number: '101', university: 'جامعة الأمير سطام بن عبدالعزيز', college: 'كلية الهندسة وعلوم الحاسب', level: 'المستوى الخامس', leader_name: 'د. خالد المنصور', meeting_time: 'الاثنين 8:00 مساءً' },
        { id: 'psau-382', group_name: 'برمجة الويب', course_code: 'CS382', section_number: '102', university: 'جامعة الأمير سطام بن عبدالعزيز', college: 'كلية الهندسة وعلوم الحاسب', level: 'المستوى السادس', leader_name: 'د. طارق الزهراني', meeting_time: 'الأربعاء 6:00 مساءً' },
        { id: 'ksu-204', group_name: 'الفسيولوجيا الطبية', course_code: 'MED204', section_number: '201', university: 'جامعة الملك سعود', college: 'كلية الطب', level: 'المستوى الرابع', leader_name: 'د. عبدالرحمن القحطاني', meeting_time: 'الأحد 5:00 مساءً' },
        { id: 'ksu-201', group_name: 'التشريح العام', course_code: 'MED201', section_number: '202', university: 'جامعة الملك سعود', college: 'كلية الطب', level: 'المستوى الثالث', leader_name: 'د. ماجد الشهري', meeting_time: 'الثلاثاء 5:00 مساءً' },
        { id: 'ksu-101', group_name: 'الإحصاء الحيوي', course_code: 'STAT101', section_number: '203', university: 'جامعة الملك سعود', college: 'كلية العلوم', level: 'المستوى الثالث', leader_name: 'د. ليلى الحربي', meeting_time: 'الخميس 4:00 مساءً' },
        { id: 'pnu-201', group_name: 'المحاسبة المالية', course_code: 'ACC201', section_number: '301', university: 'جامعة الأميرة نورة بنت عبدالرحمن', college: 'كلية إدارة الأعمال', level: 'المستوى الرابع', leader_name: 'د. نورة السبيعي', meeting_time: 'الاثنين 6:30 مساءً' },
        { id: 'pnu-302', group_name: 'محاسبة التكاليف', course_code: 'ACC302', section_number: '302', university: 'جامعة الأميرة نورة بنت عبدالرحمن', college: 'كلية إدارة الأعمال', level: 'المستوى السادس', leader_name: 'د. فهد الدوسري', meeting_time: 'الأربعاء 7:30 مساءً' },
        { id: 'pnu-210', group_name: 'أساسيات التمويل', course_code: 'FIN210', section_number: '303', university: 'جامعة الأميرة نورة بنت عبدالرحمن', college: 'كلية إدارة الأعمال', level: 'المستوى الخامس', leader_name: 'د. ريم الشمري', meeting_time: 'الأحد 7:00 مساءً' }
    ];

    var merged = defaultGroups.slice();
    try {
        var customArr = JSON.parse(localStorage.getItem('unilink_custom_groups') || '[]');
        if (Array.isArray(customArr) && customArr.length) {
            customArr.forEach(function(cg) {
                var exists = merged.some(function(mg) {
                    return String(mg.id) === String(cg.id) ||
                           (String(mg.group_name || '').trim() === String(cg.group_name || '').trim() &&
                            String(mg.course_code || '').trim() === String(cg.course_code || '').trim() &&
                            String(mg.university || '').trim() === String(cg.university || '').trim());
                });
                if (!exists) merged.unshift(cg);
            });
        }
    } catch (e2) {}

    var filtered = uniFilter
        ? merged.filter(function(g) { return g.university === uniFilter; })
        : merged;
    return { ok: true, groups: filtered.filter(function(g) { return !isExcludedGroup(g); }) };
}

function escapeHtml(str) {
    return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}
function roleLabel(role) {
    if (role === 'doctor') return 'دكتور';
    if (role === 'leader') return 'مشرف';
    return 'طالب';
}
function getCurrentUser() {
    try { var u = JSON.parse(localStorage.getItem('unilink_current_user') || 'null'); return u && u.id ? u : null; }
    catch (e) { return null; }
}
function setCurrentUser(u) {
    if (!u) localStorage.removeItem('unilink_current_user');
    else localStorage.setItem('unilink_current_user', JSON.stringify(u));
}

function getUniversityGroupsPageHref(user) {
    if (!user) return 'universities.html';
    var uniText = String(user.university || '').trim();
    if (!uniText || uniText === 'كل الجامعات') return 'universities.html';
    var lower = uniText.toLowerCase();
    if (uniText.indexOf('سطام') !== -1 || lower.indexOf('psau') !== -1 || lower.indexOf('sattam') !== -1) {
        return 'university-groups.html?uni=sattam';
    }
    if (uniText.indexOf('نورة') !== -1 || uniText.indexOf('نوره') !== -1 || lower.indexOf('pnu') !== -1 || lower.indexOf('nourah') !== -1) {
        return 'university-groups.html?uni=nourah';
    }
    if (uniText.indexOf('الملك سعود') !== -1 || uniText.indexOf('سعود') !== -1 || lower.indexOf('ksu') !== -1 || lower.indexOf('saud') !== -1) {
        return 'university-groups.html?uni=saud';
    }
    return 'university-groups.html?uni=' + encodeURIComponent(uniText);
}

function applyNavVisibility(user) {
    var navList = document.querySelector('header nav ul');
    if (!navList) return;
    var uniNavItem = (user && (user.role === 'student' || user.role === 'doctor') && user.university && user.university !== 'كل الجامعات')
        ? { href: getUniversityGroupsPageHref(user), label: 'مجموعات الجامعة', matchPage: 'university-groups.html' }
        : { href: 'universities.html', label: 'الجامعات', matchPage: 'universities.html' };
    var pages = [
        { href: 'index.html', label: 'الرئيسية', matchPage: 'index.html' },
        uniNavItem,
        { href: 'add-group-form.html', label: 'أضف مجموعة', matchPage: 'add-group-form.html' },
        { href: 'my-groups.html', label: 'مجموعاتي', matchPage: 'my-groups.html' },
        { href: 'announcements.html', label: 'الإعلان', matchPage: 'announcements.html' },
        { href: 'community.html', label: 'المجتمع', matchPage: 'community.html' }
    ];
    if (!user) {
        pages.push({ href: 'login.html', label: 'تسجيل دخول', matchPage: 'login.html' });
    }
    if (user && user.role === 'leader') {
        pages.push({ href: 'admin.html', label: 'لوحة التحكم', matchPage: 'admin.html' });
    }
    var currentPage = window.location.pathname.split('/').pop() || 'index.html';
    var rolePrefix = user ? '<li><span class="badge">' + escapeHtml(roleLabel(user.role)) + '</span></li>' : '';
    var authSuffix = user ? '<li><a href="#" id="logout-link">تسجيل الخروج</a></li>' : '';

    navList.innerHTML = rolePrefix + pages.map(function(p) {
        var isActive = (p.matchPage === currentPage) || (p.href.split('?')[0] === currentPage);
        var extraClass = (p.href === 'announcements.html') ? ' class="nav-cta' + (isActive ? ' active' : '') + '"' : (isActive ? ' class="active"' : '');
        return '<li><a href="' + p.href + '"' + extraClass + '>' + p.label + '</a></li>';
    }).join('') + authSuffix;

    var out = document.getElementById('logout-link');
    if (out) out.addEventListener('click', logoutUser);
}
async function logoutUser(e) {
    if (e) e.preventDefault();
    try { await fetch('auth.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'logout' }) }); }
    catch (err) {}
    setCurrentUser(null);
    applyNavVisibility(getCurrentUser());
    window.location.href = 'index.html';
}
async function syncCurrentUser() {
    applyNavVisibility(getCurrentUser());
    try {
        var r = await fetch('auth.php?action=me', { cache: 'no-store' });
        var d = await r.json();
        var u = (r.ok && d.ok && d.user) ? {
            id: d.user.id, name: d.user.student_name, university: d.user.university,
            major: d.user.major, email: d.user.email, role: d.user.role,
            verified: d.user.verified, isAllUniversities: d.user.role === 'leader'
        } : (r.status === 401 ? null : getCurrentUser());
        setCurrentUser(u);
        applyNavVisibility(u);
        return u;
    } catch (err) {
        var fallback = getCurrentUser();
        applyNavVisibility(fallback);
        return fallback;
    }
}
function handleUniversitySelect(uniTitle, isSupported) {
    if (!isSupported) alert('عذراً، الانتقال المباشر متاح حالياً لجامعات: الملك سعود، الأمير سطام بن عبدالعزيز، والأميرة نورة بنت عبدالرحمن فقط.');
}
document.addEventListener('click', function(e) {
    var link = e.target.closest('a[href]');
    if (!link) return;
    if ((link.getAttribute('href') || '').indexOf('login.html') !== -1) {
        try { sessionStorage.setItem('unilink_return_to', window.location.href); } catch (err) {}
    }
    var href = link.getAttribute('href') || '';
    var targetPage = href.split('?')[0];
    var loginRequiredPages = ['add-share-form.html', 'add-course-share.html', 'group-files.html'];
    if (loginRequiredPages.indexOf(targetPage) !== -1 && !getCurrentUser()) {
        e.preventDefault();
        try { sessionStorage.setItem('unilink_return_to', window.location.href); } catch (err) {} window.location.href = 'login.html?next=' + encodeURIComponent(href);
    }
});
document.addEventListener('DOMContentLoaded', function() {
    applyNavVisibility(getCurrentUser());
    syncCurrentUser();
});
async function groupAPI(action, data) {
    var opts = { cache: 'no-store' }, url = 'groups.php';
    if (action === 'list' || action === 'detail' || action === 'edit_data' || action === 'my_groups') {
        var q = new URLSearchParams(data || {});
        if (action === 'edit_data') q.set('action', 'edit');
        if (action === 'my_groups') q.set('action', 'my_groups');
        url += '?' + q.toString();
    } else {
        opts.method = 'POST';
        opts.headers = { 'Content-Type': 'application/json' };
        opts.body = JSON.stringify(Object.assign({}, data, { action: action }));
    }
    var res = await fetch(url, opts);
    var rawText = await res.text();
    if (action === 'list') {
        return safeParseGroupsResponse(rawText, (data && data.university) || '');
    }
    var out;
    try {
        var clean = String(rawText || '').trim();
        var firstBrace = clean.indexOf('{');
        if (firstBrace > 0) clean = clean.slice(firstBrace);
        out = JSON.parse(clean);
    } catch (e) {
        out = { ok: false, error: '' };
    }
    if (!res.ok || !out.ok) { var err = new Error(out.error || ''); err.status = res.status; throw err; }
    return out;
}
async function sessionUser() {
    var res = await fetch('auth.php?action=me', { cache: 'no-store' });
    if (res.status === 401) return null;
    var out = await res.json();
    if (!res.ok || !out.ok) throw new Error('تعذر التحقق من الجلسة');
    return out.user;
}
function loginForPage() {
    try { sessionStorage.setItem('unilink_return_to', window.location.href); } catch (err) {} window.location.href = 'login.html?next=' + encodeURIComponent(location.pathname.split('/').pop() + location.search);
}
function groupFilesUrl(g) {
    return 'group-files.html?' + new URLSearchParams({ id: g.id, title: g.group_name, code: g.course_code, uni: g.university });
}


function toggleGuestLogin(targetId) {
    var el = document.getElementById(targetId);
    if (!el) return;
    el.style.display = (el.style.display === 'none' || !el.style.display) ? 'block' : 'none';
}
async function inlinePageLogin(e, roleId, emailId, passId, onSuccess) {
    e.preventDefault();
    var role = document.getElementById(roleId).value;
    var email = document.getElementById(emailId).value.trim();
    var password = document.getElementById(passId).value;
    try {
        var response = await fetch('auth.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'login', role: role, email: email, password: password })
        });
        var rawText = await response.text();
        var result;
        try { result = JSON.parse(rawText); } catch (parseErr) {
            alert('حدث خطأ في الاتصال بالسيرفر');
            return;
        }
        if (!result.ok) {
            alert(result.error || 'تعذر تسجيل الدخول');
            return;
        }
        var u = result.user;
        setCurrentUser({
            id: u.id, name: u.student_name, university: u.university,
            major: u.major, email: u.email, role: u.role,
            verified: u.verified, isAllUniversities: u.role === 'leader'
        });
        applyNavVisibility(getCurrentUser());
        if (typeof onSuccess === 'function') onSuccess();
    } catch (err) {
        alert('حدث خطأ في الاتصال بالسيرفر');
    }
}
