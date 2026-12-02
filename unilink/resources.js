var GROUP_BOOKS_BY_SUBJECT = {
    'هندسة برمجيات': { title: 'كتاب هندسة البرمجيات', subject: 'هندسة البرمجيات', file: 'psau-se-1.pdf', summary: 'مرجع PDF لمادة هندسة البرمجيات' },
    'برمجة ويب': { title: 'كتاب برمجة الويب', subject: 'برمجة ويب', file: 'psau-se-2.pdf', summary: 'مرجع PDF لمادة برمجة الويب' },
    'فيزياء عامة': { title: 'كتاب الفيزياء العامة', subject: 'فيزياء عامة', file: 'psau-other-1.pdf', summary: 'مرجع PDF لمادة الفيزياء العامة' },
    'تشريح الإنسان': { title: 'كتاب تشريح الإنسان', subject: 'تشريح الإنسان', file: 'ksu-med-1.pdf', summary: 'مرجع PDF لمادة تشريح الإنسان' },
    'فسيولوجيا طبية': { title: 'كتاب الفسيولوجيا الطبية', subject: 'فسيولوجيا طبية', file: 'ksu-med-2.pdf', summary: 'مرجع PDF لمادة الفسيولوجيا الطبية' },
    'مبادئ الاقتصاد': { title: 'كتاب مبادئ الاقتصاد', subject: 'مبادئ الاقتصاد', file: 'ksu-other-1.pdf', summary: 'مرجع PDF لمادة مبادئ الاقتصاد' },
    'المحاسبة المالية': { title: 'كتاب المحاسبة المالية', subject: 'المحاسبة المالية', file: 'pnu-acc-1.pdf', summary: 'مرجع PDF لمادة المحاسبة المالية' },
    'محاسبة التكاليف': { title: 'كتاب محاسبة التكاليف', subject: 'محاسبة التكاليف', file: 'pnu-acc-2.pdf', summary: 'مرجع PDF لمادة محاسبة التكاليف' },
    'مدخل إلى علم النفس': { title: 'كتاب مدخل إلى علم النفس', subject: 'مدخل إلى علم النفس', file: 'pnu-other-1.pdf', summary: 'مرجع PDF لمادة مدخل إلى علم النفس' }
};

function getBookForGroup(groupName, courseCode) {
    var gName = (groupName || '').trim();
    if (GROUP_BOOKS_BY_SUBJECT[gName]) return GROUP_BOOKS_BY_SUBJECT[gName];
    for (var key in GROUP_BOOKS_BY_SUBJECT) {
        if (gName.indexOf(key) !== -1) return GROUP_BOOKS_BY_SUBJECT[key];
    }
    var cleanTitle = gName || courseCode || 'الكتاب الدراسي';
    return {
        title: 'كتاب ' + cleanTitle,
        subject: cleanTitle,
        file: 'psau-se-1.pdf',
        summary: 'مرجع PDF لمادة ' + cleanTitle
    };
}

function renderGroupSubjectBook(container, groupName, courseCode) {
    if (!container) return;
    var book = getBookForGroup(groupName, courseCode);
    container.innerHTML = '<article>' +
        '<h4>' + escapeHtml(book.title) + '</h4>' +
        '<p>المادة: <span class="badge">' + escapeHtml(book.subject) + '</span></p>' +
        '<p>' + escapeHtml(book.summary) + '</p>' +
        '<a class="btn-download-link" href="resources/' + encodeURIComponent(book.file) + '" download>تحميل PDF</a>' +
        '</article>';
}

async function shareAPI(action, data) {
    var opts = { cache: 'no-store' }, url = 'shares.php';
    if (action === 'list') {
        url += '?' + new URLSearchParams(data || {}).toString();
    } else {
        opts.method = 'POST';
        opts.headers = { 'Content-Type': 'application/json' };
        opts.body = JSON.stringify(Object.assign({}, data, { action: action }));
    }
    var res = await fetch(url, opts), out = await res.json();
    if (!res.ok || !out.ok) { var err = new Error(out.error || 'تعذر تنفيذ الطلب'); err.status = res.status; throw err; }
    return out;
}

function renderSharesList(container, items, canDelete, onDeleted) {
    container.innerHTML = '';
    if (!items || !items.length) {
        container.innerHTML = '<div class="empty-data-msg">لا توجد مشاركات بعد</div>';
        return;
    }
    items.forEach(function(item) {
        var card = document.createElement('article');
        var catLabel = item.category || item.content_type || 'ملخص';
        var fileHtml = item.file_name
            ? '<div class="file-item-box">ملف مرفق: ' + escapeHtml(item.file_name) + ' <a class="btn-download-link" href="' + escapeHtml(item.file_path || ('resources/' + item.file_name)) + '" download>تحميل الملف</a></div>'
            : '';
        if (item.text_body) {
            var box = document.createElement('div');
            box.className = 'file-item-box';
            box.style.display = 'none';
            box.textContent = item.text_body;
            var toggleBtn = document.createElement('button');
            toggleBtn.type = 'button';
            toggleBtn.className = 'btn-back';
            toggleBtn.textContent = 'عرض النص الكامل';
            toggleBtn.addEventListener('click', function() {
                var hidden = box.style.display === 'none';
                box.style.display = hidden ? 'block' : 'none';
                toggleBtn.textContent = hidden ? 'إخفاء النص' : 'عرض النص الكامل';
            });
            card.innerHTML = '<h4>' + escapeHtml(item.title) + '</h4>' +
                '<p><span class="badge">' + escapeHtml(item.course_code) + '</span> | <span class="badge">' + escapeHtml(catLabel) + '</span></p>' +
                '<p>الجامعة: ' + escapeHtml(item.university) + '</p>' +
                '<p>' + escapeHtml(item.summary) + '</p>' + fileHtml;
            card.appendChild(box);
            card.appendChild(toggleBtn);
        } else {
            card.innerHTML = '<h4>' + escapeHtml(item.title) + '</h4>' +
                '<p><span class="badge">' + escapeHtml(item.course_code) + '</span> | <span class="badge">' + escapeHtml(catLabel) + '</span></p>' +
                '<p>الجامعة: ' + escapeHtml(item.university) + '</p>' +
                '<p>' + escapeHtml(item.summary) + '</p>' + fileHtml;
        }
        if (canDelete) {
            var del = document.createElement('button');
            del.type = 'button';
            del.className = 'btn-delete-red';
            del.textContent = 'حذف';
            del.addEventListener('click', async function() {
                if (!confirm('هل تريد حذف هذه المشاركة؟')) return;
                try {
                    await shareAPI('delete', { id: item.id });
                    if (onDeleted) onDeleted();
                } catch (e) { alert(e.message); }
            });
            card.appendChild(del);
        }
        container.appendChild(card);
    });
}
