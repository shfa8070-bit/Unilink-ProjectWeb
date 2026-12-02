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
        const result=await adminAPI();
        const annRes = await fetch('announcements.php', {cache:'no-store'}).then(r=>r.json());
        const anns = (annRes && annRes.announcements) ? annRes.announcements : [];

        tableRows('announcements-table',['العنوان','الجامعة','النص'],anns,['title','university','body'],a=>[
            actionButton('حذف','btn-delete-red',async()=>{
                if(!confirm('حذف الإعلان؟')) return;
                await fetch('announcements.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'delete',id:a.id})});
                await loadAdmin();
            })
        ]);

        cachedUsers = result.users || [];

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

        tableRows('shares',['الجامعة','المقرر','التصنيف','العنوان'],result.shares,['university','course_code','category','title'],s=>[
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
    var title = document.getElementById('ann-title').value.trim();
    var uni = document.getElementById('ann-uni').value;
    var body = document.getElementById('ann-body').value.trim();
    try {
        var r = await fetch('announcements.php', {
            method:'POST',
            headers:{'Content-Type':'application/json'},
            body:JSON.stringify({action:'add', title:title, university:uni, body:body})
        });
        var d = await r.json();
        if (!r.ok || !d.ok) { alert(d.error || 'تعذر نشر الإعلان'); return; }
        alert('تم نشر الإعلان وإرساله للبريد الجامعي (' + (d.notified_emails || 0) + ' مستخدم)');
        document.getElementById('announcement-form').reset();
        await loadAdmin();
    } catch (err) {
        alert('حدث خطأ أثناء إرسال الإعلان');
    }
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
    try {
        await adminAPI(Object.assign({action:editAction,id:editId},Object.fromEntries(new FormData(editForm))));
        editor.hidden=true;
        await loadAdmin();
    } catch(error){alert(error.message);}finally{button.disabled=false;}
};

async function removeRecord(action,id,message) {
    if(!confirm(message))return;
    try{
        if(action==='delete_group') await groupAPI('delete',{id:id});
        else await adminAPI({action:action,id:id});
        await loadAdmin();
    }catch(error){alert(error.message);}
}

loadAdmin();
