(() => {
'use strict';
const root=document.querySelector('#hub'),meta=JSON.parse(root.dataset.sheets);
const el=s=>root.querySelector(s),op=k=>el('[data-op="'+k+'"]'),note=el('#hub-note'),review=el('#hub-review'),ref=el('#hub-ref');
const checks=[...root.querySelectorAll('input[type=checkbox]')];
let file,payload,errors=[],busy=false;
function say(text,bad=false){note.textContent=text;note.classList.toggle('bad',bad)}
function reset(){payload=null;review.hidden=true;say('')}
async function api(task,rows){
    const body=new FormData();
    body.set('csrf',el('[name=csrf]').value);body.set('task',task);
    body.set('ref',ref.value.trim().toUpperCase());
    const json=JSON.stringify(rows);
    if(new Blob([json]).size>3200000)throw Error('Dữ liệu quá lớn. Chia nhỏ phiếu.');
    body.set('payload',json);
    const res=await fetch(location.href,{method:'POST',body});
    if(!res.headers.get('content-type')?.includes('application/json'))throw Error('Kiểm tra phiên đăng nhập, giới hạn máy chủ và lịch sử trước khi thử lại.');
    const result=await res.json();
    if(!res.ok||result.error)throw Error(result.error||'Không thể xử lý.');
    return result;
}
function action(key,fn){
    op(key).onclick=async()=>{
        if(busy)return;
        busy=true;
        const controls=[...root.querySelectorAll('input,button')];
        controls.forEach(x=>x.disabled=true);
        say('Đang xử lý…');
        try{await fn()}catch(e){say(e.message,true)}
        finally{busy=false;controls.forEach(x=>x.disabled=false);op('commit').disabled=!payload}
    };
}
function sheet(book,name,fields,rows){
    const tab=book.addWorksheet(name,{views:[{state:'frozen',ySplit:1,xSplit:1}]});
    tab.columns=fields.map((header,i)=>({header,width:header==='Hướng dẫn'?94:Math.max(19,Math.min(45,...rows.slice(0,100).map(r=>String(r[i]??'').length+4)))}));
    tab.columns.forEach((col,i)=>{
        if(!['Số lượng','Giá bán','Giá gốc','Đã thu','Đã hoàn','Thuần','Tiền hàng trước giảm','Tồn thực','Đang giữ','Khả dụng','Đơn vị đã bán','Thay đổi'].includes(fields[i]))col.numFmt='@';
    });
    tab.addRows(rows);
    tab.getRow(1).eachCell(c=>{c.font={bold:true,color:{argb:'FFFFFFFF'}};c.fill={type:'pattern',pattern:'solid',fgColor:{argb:'FF146352'}}});
    tab.getRow(1).height=26;
    tab.autoFilter={from:{row:1,column:1},to:{row:1,column:fields.length}};
    if(name==='HuongDan')tab.eachRow(r=>{r.height=39;r.alignment={vertical:'middle',wrapText:true}});
}
async function download(book,name){
    const url=URL.createObjectURL(new Blob([await book.xlsx.writeBuffer()]));
    const a=document.createElement('a');a.href=url;a.download=name+'.xlsx';a.click();
    setTimeout(()=>URL.revokeObjectURL(url),30000);say('Đã tạo '+name+'.xlsx');
}
action('template',async()=>{
    const book=new ExcelJS.Workbook(),keys=Object.keys(meta).filter(k=>meta[k].hint);
    if(!keys.length)throw Error('Bạn chỉ có quyền xuất báo cáo.');
    sheet(book,'HuongDan',['Sheet','Hướng dẫn'],[['Cách dùng','Giữ hàng tiêu đề. Xóa các dòng ví dụ nếu có. Không dùng công thức. Mỗi phiếu chỉ dùng một lần.'],['Lưu ý','Dùng slug sản phẩm, SKU, mã kho có sẵn. Xuất Mã thuộc tính để tra cứu. Giá và tồn kho là số nguyên.'],...keys.map(k=>[k,meta[k].hint])]);
    keys.forEach(k=>sheet(book,k,meta[k].fields,[]));
    await download(book,'Mau-BadmintonStore');
});
op('all').onclick=()=>{const select=checks.some(x=>!x.checked);checks.forEach(x=>x.checked=select);op('all').textContent=select?'Bỏ chọn':'Chọn tất cả'};
action('export',async()=>{
    const keys=checks.filter(x=>x.checked).map(x=>x.value);
    if(!keys.length)throw Error('Chọn ít nhất một mục cần xuất.');
    const book=new ExcelJS.Workbook();
    for(const k of keys){
        say('Đang xuất '+k+'…');
        const {sheets}=await api('export',[k]);
        sheet(book,k,meta[k].fields,sheets[k]);
    }
    await download(book,'Du-lieu-'+new Date().toISOString().slice(0,10));
});
function choose(f){
    if(!f||busy)return;
    reset();file=f;el('#hub-file').textContent=f.name;
}
op('choose').onclick=()=>el('#hub-input').click();
el('#hub-input').onchange=e=>{choose(e.target.files[0]);e.target.value=''};
el('.hub-drop').ondragover=e=>e.preventDefault();
el('.hub-drop').ondrop=e=>{e.preventDefault();choose(e.dataTransfer.files[0])};
ref.oninput=reset;op('reset').onclick=reset;
async function read(){
    if(!file||file.size>3145728||!file.name.toLowerCase().endsWith('.xlsx'))throw Error('Chọn file .xlsx tối đa 3 MB.');
    const book=new ExcelJS.Workbook(),data=Object.create(null);
    await book.xlsx.load(await file.arrayBuffer());
    for(const tab of book.worksheets){
        const k=tab.name;
        if(k==='HuongDan')continue;
        if(!Object.hasOwn(meta,k)||!meta[k].hint)throw Error('Sheet không được nhập: '+k);
        const fields=meta[k].fields;
        if(tab.columnCount>fields.length||fields.some((f,i)=>tab.getRow(1).getCell(i+1).text.trim()!==f))
            throw Error(k+' · Kiểm tra hàng tiêu đề theo mẫu.');
        tab.eachRow((row,i)=>{
            if(i===1)return;
            const cells=fields.map((_,j)=>{
                const v=row.getCell(j+1).value;
                if(v===null||v===undefined)return '';
                if(typeof v==='object'&&v.hyperlink&&v.text===v.hyperlink)return v.text;
                if(!['number','string'].includes(typeof v))throw Error(k+' · Dòng '+i+' cần giá trị thuần, ngày giờ dạng văn bản.');
                return String(v).trim();
            });
            if(!cells.some(Boolean)||k==='TonKho'&&!cells[3])return;
            (data[k]??={})[i]=cells;
        });
    }
    return data;
}
action('preview',async()=>{
    reset();const data=await read();
    const {plan,bad}=await api('preview',data);
    errors=plan.filter(r=>r[4]);op('errors').hidden=!bad;
    const body=el('#hub-review tbody');body.replaceChildren();
    for(const [sheetName,line,code,change,err] of plan){
        const tr=body.insertRow();if(err)tr.className='bad';
        for(const value of [sheetName,line,code,err||change])tr.insertCell().textContent=value;
    }
    el('#hub-result').textContent=Object.keys(data).length+' sheet · '+plan.length+' dòng · '+bad+' lỗi';
    review.hidden=false;
    if(!bad)payload=data;
    say(bad?'Chưa ghi dữ liệu. Sửa các dòng bị đánh dấu và tải lại.':'Phiếu '+ref.value.toUpperCase()+' · Chưa ghi dữ liệu. Kiểm tra từng dòng trước khi xác nhận.',!!bad);
    note.scrollIntoView({block:'start'});
});
action('errors',async()=>{
    const book=new ExcelJS.Workbook();sheet(book,'Loi',['Sheet','Dòng','Mã','Lỗi'],errors.map(r=>[r[0],r[1],r[2],r[4]]));
    await download(book,'Loi-nhap-lieu');
});
action('commit',async()=>{
    const data=payload;payload=null;
    const {saved}=await api('commit',data);
    review.hidden=true;say('Đã ghi '+saved+' dòng. Đang cập nhật lịch sử…');
    setTimeout(()=>location.reload(),1200);
});
})();
