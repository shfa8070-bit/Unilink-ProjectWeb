const adminStatus = document.getElementById('status');
const dashboard = document.getElementById('dashboard');
const editor = document.getElementById('edit-box');
const editForm = document.getElementById('edit-form');
const editFields = document.getElementById('edit-fields');
const universities = ['جامعة الأمير سطام بن عبدالعزيز','جامعة الملك سعود','جامعة الأميرة نورة بنت عبدالرحمن'];
let editAction = '';
let editId = 0;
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
    headings.concat('إجراءات').forEach(label=>{const th=document.createElement('th');th.textContent=label;head.appendChild(th);});
    const body=table.createTBody();
    if (!rows.length) {const cell=body.insertRow().insertCell();cell.colSpan=headings.length+1;cell.textContent='لا توجد بيانات';return;}
    rows.forEach(item=>{ const row=body.insertRow(); keys.forEach(key=>{row.insertCell().textContent=item[key] || '—';}); const cell=row.insertCell(); actions(item).forEach(b=>cell.appendChild(b)); });
}
async function loadAdmin() {
    try {
        const result=await adminAPI();
        tableRows('students',['الاسم','الجامعة','التخصص','البريد'],result.users,['student_name','university','major','email'],u=>[
            actionButton('تعديل','btn-back',()=>openEdit('edit_student',u,[['student_name','الاسم'],['university','الجامعة','select'],['major','التخصص'],['email','البريد','email']])),
            actionButton('حذف','btn-delete-red',()=>removeRecord('delete_student',u.id,'حذف حساب الطالب؟ ستبقى مجموعاته تحت إدارة المشرف.'))]);
        tableRows('groups',['الجامعة','المجموعة','رمز المقرر','المشرف','الموعد'],result.groups,['university','group_name','course_code','leader_name','meeting_time'],g=>[
            actionButton('تعديل','btn-back',()=>location.href='add-group-form.html?id='+encodeURIComponent(g.id)),
            actionButton('حذف','btn-delete-red',()=>removeRecord('delete_group',g.id,'حذف المجموعة؟'))]);
        tableRows('shares',['الجامعة','المقرر','العنوان','النوع'],result.shares,['university','course_code','title','content_type'],s=>[
            actionButton('تعديل','btn-back',()=>openEdit('edit_share',s,[['title','العنوان'],['summary','الملخص','textarea']].concat(s.content_type==='نص'?[['text_body','المحتوى','textarea']]:[]))),
            actionButton('حذف','btn-delete-red',()=>removeRecord('delete_share',s.id,'حذف المصدر؟'))]);
        adminStatus.textContent='إدارة بيانات المنصة'; dashboard.hidden=false;
    } catch(error) { dashboard.hidden=true; adminStatus.textContent=error.message; if(error.status===401) loginForPage(); }
}
function openEdit(action,item,fields) {
    editAction=action; editId=item.id; editFields.replaceChildren();
    fields.forEach(([key,label,type])=>{
        const wrap=document.createElement('label'); wrap.textContent=label;
        const input=document.createElement(type==='textarea'?'textarea':type==='select'?'select':'input');
        if(type==='select') universities.forEach(u=>input.add(new Option(u,u)));
        if(type==='email') input.type='email';
        input.name=key;input.required=true;input.value=item[key] || '';wrap.appendChild(input);editFields.appendChild(wrap);
    });
    editor.hidden=false; editFields.querySelector('input,textarea,select').focus();
}
document.getElementById('cancel-edit').onclick=()=>editor.hidden=true;
editForm.onsubmit=async e=>{
    e.preventDefault();const button=editForm.querySelector('[type=submit]');button.disabled=true;
    try { await adminAPI(Object.assign({action:editAction,id:editId},Object.fromEntries(new FormData(editForm)))); editor.hidden=true; await loadAdmin(); }
    catch(error){alert(error.message);}finally{button.disabled=false;}
};
async function removeRecord(action,id,message) {
    if(!confirm(message))return;
    try{ if(action==='delete_group')await groupAPI('delete',{id:id}); else await adminAPI({action:action,id:id}); await loadAdmin(); }catch(error){alert(error.message);}
}
loadAdmin();
