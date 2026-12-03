const adminStatus = document.getElementById('status');
const dashboard = document.getElementById('dashboard');
const editor = document.getElementById('edit-box');
const editForm = document.getElementById('edit-form');
const editFields = document.getElementById('edit-fields');
const universities = ['جامعة الأمير سطام بن عبدالعزيز','جامعة الملك سعود','جامعة الأميرة نورة بنت عبدالرحمن'];
let editAction = '';
let editId = 0;
let cachedUsers = [];
let selectedUserRoleFilter = 'all';

function adminRoleText(role) {
    if (role === 'leader') return 'مشرف';
    if (role === 'doctor') return 'دكتور';
    return 'طالب';
}

function readAdminStore() {
    try {
        var raw = localStorage.getItem('unilink_admin_store');
        var parsed = raw ? JSON.parse(raw) : null;
        if (parsed && typeof parsed === 'object') {
            return {
                users: Array.isArray(parsed.users) ? parsed.users : [],
                deletedUserIds: Array.isArray(parsed.deletedUserIds) ? parsed.deletedUserIds : [],
                shares: Array.isArray(parsed.shares) ? parsed.shares : [],
                deletedShareIds: Array.isArray(parsed.deletedShareIds) ? parsed.deletedShareIds : [],
                announcements: Array.isArray(parsed.announcements) ? parsed.announcements : [],
                deletedAnnIds: Array.isArray(parsed.deletedAnnIds) ? parsed.deletedAnnIds : []
            };
        }
    } catch (e) {}
    return { users: [], deletedUserIds: [], shares: [], deletedShareIds: [], announcements: [], deletedAnnIds: [] };
}

function writeAdminStore(st) {
    try {
        localStorage.setItem('unilink_admin_store', JSON.stringify(st));
    } catch (e) {}
}

function applyLocalAdminMutation(action, id, payload) {
    var st = readAdminStore();
    var p = payload || {};
    var targetId = String(id || p.id || '');

    if (action === 'add_user') {
        var newUser = Object.assign({
            id: 'adm-u-' + Date.now() + '-' + Math.floor(Math.random() * 1000),
            student_name: '',
            role: 'doctor',
            university: universities[0],
            major: '',
            email: ''
        }, p);
        st.users.unshift(newUser);
    } else if (action === 'edit_user' || action === 'edit_student') {
        var foundU = false;
        st.users = st.users.map(function(u) {
            if (String(u.id) === targetId) {
                foundU = true;
                return Object.assign({}, u, p, { id: u.id });
            }
            return u;
        });
        if (!foundU && targetId) {
            st.users.unshift(Object.assign({}, p, { id: id || targetId }));
        }
    } else if (action === 'delete_user' || action === 'delete_student') {
        st.users = st.users.filter(function(u) { return String(u.id) !== targetId; });
        if (targetId && st.deletedUserIds.indexOf(targetId) === -1) st.deletedUserIds.push(targetId);
    } else if (action === 'edit_share') {
        var foundS = false;
        st.shares = st.shares.map(function(s) {
            if (String(s.id) === targetId) {
                foundS = true;
                return Object.assign({}, s, p, { id: s.id });
            }
            return s;
        });
        if (!foundS && targetId) {
            st.shares.unshift(Object.assign({}, p, { id: id || targetId }));
        }
    } else if (action === 'delete_share') {
        st.shares = st.shares.filter(function(s) { return String(s.id) !== targetId; });
        if (targetId && st.deletedShareIds.indexOf(targetId) === -1) st.deletedShareIds.push(targetId);
    } else if (action === 'add_announcement') {
        st.announcements.unshift(Object.assign({
            id: 'adm-a-' + Date.now() + '-' + Math.floor(Math.random() * 1000),
            title: p.title || '',
            university: p.university || 'كل الجامعات',
            body: p.body || ''
        }, p));
    } else if (action === 'delete_announcement') {
        st.announcements = st.announcements.filter(function(a) { return String(a.id) !== targetId; });
        if (targetId && st.deletedAnnIds.indexOf(targetId) === -1) st.deletedAnnIds.push(targetId);
    }

    writeAdminStore(st);
}

async function adminAPI(data) {
    const options = {cache:'no-store'};
    if (data) Object.assign(options,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(data)});
    const response = await fetch('admin.php',options);
    const result = await response.json();
    if (!response.ok || !result.ok) { const error = new Error(result.error || 'تعذر تنفيذ العملية'); error.status=response.status; throw error; }
    return result;
}

function actionButton(label,css,fn) {
    const button=document.createElement('button'); button.type='button'; button.textContent=label; button.className=css; button.onclick=fn; return button;
}

function tableRows(id,headings,rows,keys,actions) {
    const table=document.getElementById(id); table.replaceChildren();
    const head=table.createTHead().insertRow();
    const cols = actions ? headings.concat('إجراءات') : headings;
    cols.forEach(label=>{const th=document.createElement('th');th.textContent=label;head.appendChild(th);});
    const body=table.createTBody();
    if (!rows.length) {const cell=body.insertRow().insertCell();cell.colSpan=cols.length;cell.textContent='لا توجد بيانات';return;}
    rows.forEach(item=>{
        const row=body.insertRow();
        keys.forEach(key=>{
            var val = item[key];
            if (key === 'role') val = adminRoleText(val);
            row.insertCell().textContent = val || '—';
        });
        if (actions) {
            const cell=row.insertCell();
            actions(item).forEach(b=>cell.appendChild(b));
        }
    });
}

function renderUsersTable() {
    const filtered = cachedUsers.filter(u => {
        if (selectedUserRoleFilter === 'all') return true;
        return u.role === selectedUserRoleFilter;
    });
    tableRows('students',['الاسم','التصنيف','الجامعة','التخصص','البريد'],filtered,['student_name','role','university','major','email'],u=>[
        actionButton('تعديل','btn-back',()=>openEdit('edit_user',u,[
            ['student_name','الاسم'],
            ['role','التصنيف','role_select'],
            ['university','الجامعة','select'],
            ['major','التخصص'],
            ['email','البريد','email']
        ])),
        actionButton('حذف','btn-delete-red',()=>removeRecord('delete_user',u.id,'حذف هذا الحساب؟'))
    ]);
}

document.querySelectorAll('.role-filter-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        selectedUserRoleFilter = btn.getAttribute('data-role') || 'all';
        document.querySelectorAll('.role-filter-btn').forEach(b => {
            b.classList.remove('active-filter', 'btn-main');
            b.classList.add('btn-back');
        });
        btn.classList.remove('btn-back');
        btn.classList.add('btn-main', 'active-filter');
        renderUsersTable();
    });
});

async function loadAdmin() {
    try {
        let result = { users: [], groups: [], shares: [], announcements: [], email_logs: [] };
        try {
            result = await adminAPI();
        } catch (eAdminApi) {
            if (eAdminApi && eAdminApi.status === 401) {
                dashboard.hidden = true;
                adminStatus.textContent = eAdminApi.message;
                loginForPage();
                return;
            }
        }
        let annRes = { announcements: [] };
        try {
            annRes = await fetch('announcements.php', {cache:'no-store'}).then(r=>r.json());
        } catch (eAnnFetch) {}

        const st = readAdminStore();
        const rawAnns = (annRes && Array.isArray(annRes.announcements)) ? annRes.announcements : (Array.isArray(result.announcements) ? result.announcements : []);
        const combinedAnns = st.announcements
            .concat(rawAnns.filter(a => st.deletedAnnIds.indexOf(String(a.id)) === -1 && !st.announcements.some(la => String(la.id) === String(a.id))))
            .filter(a => st.deletedAnnIds.indexOf(String(a.id)) === -1);
        const seenAnnKeys = {};
        const mergedAnns = [];
        combinedAnns.forEach(a => {
            if (!a) return;
            const k = String(a.title || '').trim().toLowerCase() + '|' + String(a.body || '').trim().toLowerCase();
            if (!seenAnnKeys[k]) {
                seenAnnKeys[k] = true;
                mergedAnns.push(Object.assign({}, a, { university: 'كل الجامعات' }));
            }
        });
        const anns = mergedAnns;

        tableRows('announcements-table',['العنوان','الجامعة','النص'],anns,['title','university','body'],a=>[
            actionButton('حذف','btn-delete-red',async()=>{
                if(!confirm('حذف الإعلان؟')) return;
                var curStore = readAdminStore();
                var delKey = String(a.title || '').trim().toLowerCase() + '|' + String(a.body || '').trim().toLowerCase();
                curStore.announcements = curStore.announcements.filter(function(item) {
                    var ik = String((item && item.title) || '').trim().toLowerCase() + '|' + String((item && item.body) || '').trim().toLowerCase();
                    return String(item.id) !== String(a.id) && ik !== delKey;
                });
                if (a.id && curStore.deletedAnnIds.indexOf(String(a.id)) === -1) {
                    curStore.deletedAnnIds.push(String(a.id));
                }
                writeAdminStore(curStore);
                try {
                    await fetch('announcements.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'delete',id:a.id})});
                } catch (eDelAnn) {}
                await loadAdmin();
            })
        ]);

        const baseUsers = Array.isArray(result.users) ? result.users : [];
        cachedUsers = st.users
            .concat(baseUsers.filter(u => st.deletedUserIds.indexOf(String(u.id)) === -1 && !st.users.some(lu => String(lu.id) === String(u.id))))
            .filter(u => st.deletedUserIds.indexOf(String(u.id)) === -1);

        const emailRows = cachedUsers.map(u => {
            const logs = (result.email_logs || []).filter(l => (l.recipient_email || '').toLowerCase() === (u.email || '').toLowerCase());
            return {
                email: u.email,
                student_name: u.student_name,
                role: u.role,
                university: u.university || 'كل الجامعات',
                delivery_status: logs.length ? logs[0].delivery_status : 'مسجل بقاعدة البيانات'
            };
        });
        tableRows('university-emails-table',['البريد الجامعي','الاسم','التصنيف','الجامعة','حالة الإشعار'],emailRows,['email','student_name','role','university','delivery_status'],null);

        renderUsersTable();

        tableRows('groups',['الجامعة','المادة','الشعبة','المجموعة','المشرف','الموعد'],result.groups,['university','course_code','section_number','group_name','leader_name','meeting_time'],g=>[
            actionButton('تعديل','btn-back',()=>location.href='add-group-form.html?id='+encodeURIComponent(g.id)),
            actionButton('حذف','btn-delete-red',()=>removeRecord('delete_group',g.id,'حذف المجموعة؟'))
        ]);

        const baseShares = Array.isArray(result.shares) ? result.shares : [];
        const mergedShares = st.shares
            .concat(baseShares.filter(s => st.deletedShareIds.indexOf(String(s.id)) === -1 && !st.shares.some(ls => String(ls.id) === String(s.id))))
            .filter(s => st.deletedShareIds.indexOf(String(s.id)) === -1);

        tableRows('shares',['الجامعة','المقرر','التصنيف','العنوان'],mergedShares,['university','course_code','category','title'],s=>[
            actionButton('تعديل','btn-back',()=>openEdit('edit_share',s,[
                ['title','العنوان'],
                ['category','التصنيف','cat_select'],
                ['summary','الملخص','textarea'],
                ['text_body','المحتوى النصي','textarea']
            ])),
            actionButton('حذف','btn-delete-red',()=>removeRecord('delete_share',s.id,'حذف المصدر؟'))
        ]);

        adminStatus.textContent='إدارة بيانات المنصة';
        dashboard.hidden=false;
    } catch(error) {
        dashboard.hidden=true;
        adminStatus.textContent=error.message;
        if(error.status===401) loginForPage();
    }
}

document.getElementById('open-add-doctor-btn').onclick = function() {
    openEdit('add_user', {role:'doctor', university:universities[0]}, [
        ['student_name','الاسم الكامل'],
        ['role','التصنيف','role_select'],
        ['university','الجامعة','select'],
        ['major','التخصص / القسم'],
        ['email','البريد الجامعي','email']
    ]);
};

document.getElementById('announcement-form').onsubmit = async function(e) {
    e.preventDefault();
    var titleEl = document.getElementById('ann-title');
    var uniEl = document.getElementById('ann-uni');
    var bodyEl = document.getElementById('ann-body');
    var title = titleEl.value.trim();
    var uni = 'كل الجامعات';
    var body = bodyEl.value.trim();
    if (!title || !body) return;

    titleEl.value = '';
    bodyEl.value = '';
    if (uniEl) uniEl.value = 'كل الجامعات';

    var st = readAdminStore();
    var normKey = title.toLowerCase() + '|' + body.toLowerCase();
    st.announcements = st.announcements.filter(function(a) {
        var k = String((a && a.title) || '').trim().toLowerCase() + '|' + String((a && a.body) || '').trim().toLowerCase();
        return k !== normKey;
    });
    st.announcements.unshift({
        id: 'adm-a-' + Date.now(),
        title: title,
        university: uni,
        body: body
    });
    writeAdminStore(st);

    try {
        var r = await fetch('announcements.php', {
            method:'POST',
            headers:{'Content-Type':'application/json'},
            body:JSON.stringify({action:'add', title:title, university:uni, body:body})
        });
        await r.json().catch(function(){ return null; });
    } catch (err) {}

    await loadAdmin();
};

function openEdit(action,item,fields) {
    editAction=action; editId=item.id || 0; editFields.replaceChildren();
    fields.forEach(([key,label,type])=>{
        const wrap=document.createElement('label'); wrap.textContent=label;
        const input=document.createElement(type==='textarea'?'textarea':(type==='select'||type==='role_select'||type==='cat_select')?'select':'input');
        if(type==='select') universities.forEach(u=>input.add(new Option(u,u)));
        if(type==='role_select') {
            input.add(new Option('طالب','student'));
            input.add(new Option('دكتور','doctor'));
            input.add(new Option('مشرف','leader'));
        }
        if(type==='cat_select') {
            ['أخبار','ملخصات','نماذج اختبارات'].forEach(c=>input.add(new Option(c,c)));
        }
        if(type==='email') input.type='email';
        input.name=key;
        input.required=(key!=='text_body');
        input.value=item[key] || '';
        wrap.appendChild(input);
        editFields.appendChild(wrap);
    });
    editor.hidden=false;
    editFields.querySelector('input,textarea,select').focus();
}

document.getElementById('cancel-edit').onclick=()=>editor.hidden=true;

editForm.onsubmit=async e=>{
    e.preventDefault();const button=editForm.querySelector('[type=submit]');button.disabled=true;
    const formValues = Object.fromEntries(new FormData(editForm));
    applyLocalAdminMutation(editAction, editId, formValues);
    try {
        await adminAPI(Object.assign({action:editAction,id:editId},formValues));
    } catch(error){}
    editor.hidden=true;
    button.disabled=false;
    await loadAdmin();
};

async function removeRecord(action,id,message) {
    if(!confirm(message))return;
    applyLocalAdminMutation(action, id, {});
    try{
        if(action==='delete_group') await groupAPI('delete',{id:id});
        else await adminAPI({action:action,id:id});
    }catch(error){}
    await loadAdmin();
}

loadAdmin();
