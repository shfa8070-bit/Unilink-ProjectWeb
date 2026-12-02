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
function applyNavVisibility(user) {
    var navList = document.querySelector('header nav ul');
    if (!navList) return;
    var pages = [
        { href: 'index.html', label: 'الرئيسية' },
        { href: 'universities.html', label: 'الجامعات' },
        { href: 'add-group-form.html', label: 'أضف مجموعة' },
        { href: 'my-groups.html', label: 'مجموعاتي' },
        { href: 'announcements.html', label: 'الإعلان' },
        { href: 'community.html', label: 'المجتمع' }
    ];
    if (user && user.role === 'leader') {
        pages.push({ href: 'admin.html', label: 'لوحة التحكم' });
    }
    var currentPage = window.location.pathname.split('/').pop() || 'index.html';
    var rolePrefix = user ? '<li><span class="badge">' + escapeHtml(roleLabel(user.role)) + '</span></li>' : '';
    var authSuffix = user ? '<li><a href="#" id="logout-link">تسجيل الخروج</a></li>' : '';

    navList.innerHTML = rolePrefix + pages.map(function(p) {
        var extraClass = (p.href === 'announcements.html') ? ' class="nav-cta' + (p.href === currentPage ? ' active' : '') + '"' : (p.href === currentPage ? ' class="active"' : '');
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
    var href = link.getAttribute('href') || '';
    var targetPage = href.split('?')[0];
    var loginRequiredPages = ['add-group-form.html', 'add-share-form.html', 'group-files.html'];
    if (loginRequiredPages.indexOf(targetPage) !== -1 && !getCurrentUser()) {
        e.preventDefault();
        window.location.href = 'login.html?next=' + encodeURIComponent(href);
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
    var res = await fetch(url, opts), out = await res.json();
    if (!res.ok || !out.ok) { var err = new Error(out.error || 'تعذر تنفيذ الطلب'); err.status = res.status; throw err; }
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
    window.location.href = 'login.html?next=' + encodeURIComponent(location.pathname.split('/').pop() + location.search);
}
function groupFilesUrl(g) {
    return 'group-files.html?' + new URLSearchParams({ id: g.id, title: g.group_name, code: g.course_code, uni: g.university });
}
