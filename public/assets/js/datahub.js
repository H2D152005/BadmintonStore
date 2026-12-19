(() => {
'use strict';
const root=document.querySelector('#hub'),meta=JSON.parse(root.dataset.sheets);
const el=s=>root.querySelector(s),op=k=>el('[data-op="'+k+'"]'),note=el('#hub-note'),review=el('#hub-review'),ref=el('#hub-ref');
const warehouseEl=el('#hub-warehouse');
const checks=[...root.querySelectorAll('.hub-options input[type=checkbox]')];
let file,fileHash='',payload,importMode='multi',errors=[],busy=false;

function say(text,bad=false){note.textContent=text;note.classList.toggle('bad',bad)}
function reset(){payload=null;review.hidden=true;say('')}

function normHeader(v){
    return String(v??'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/đ/g,'d').replace(/Đ/g,'D').trim().toLowerCase().replace(/\s+/g,' ');
}

async function sha256Hex(buffer){
    if(!window.crypto?.subtle)return '';
    const digest=await crypto.subtle.digest('SHA-256',buffer);
    return Array.from(new Uint8Array(digest),b=>b.toString(16).padStart(2,'0')).join('');
}

async function api(task,rows,extra={}){
    const body=new FormData();
    body.set('csrf',el('[name=csrf]').value);
    body.set('task',task);
    body.set('ref',ref.value.trim().toUpperCase());
    if(warehouseEl)body.set('warehouse_id',warehouseEl.value);
    if(fileHash)body.set('file_hash',fileHash);
    for(const [k,v] of Object.entries(extra))body.set(k,String(v));
    if(rows!==null){
        const json=JSON.stringify(rows);
        if(new Blob([json]).size>3200000)throw Error('Dữ liệu quá lớn. Chia nhỏ phiếu.');
        body.set('payload',json);
    }
    const res=await fetch(location.href,{method:'POST',body});
    if(!res.headers.get('content-type')?.includes('application/json'))throw Error('Kiểm tra phiên đăng nhập, giới hạn máy chủ và lịch sử trước khi thử lại.');
    const result=await res.json();
    if(!res.ok||result.error)throw Error(result.error||'Không thể xử lý.');
    return result;
}

function action(key,fn){
    const btn=op(key);
    if(!btn)return;
    btn.onclick=async()=>{
        if(busy)return;
        busy=true;
        const controls=[...root.querySelectorAll('input,select,button')];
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
        if(!['Số lượng','Giá bán','Giá gốc','Đã thu','Đã hoàn','Thuần','Tiền hàng trước giảm','Tồn thực','Đang giữ','Khả dụng','Đơn vị đã bán','Thay đổi','Tồn kho hiện tại'].includes(fields[i]))col.numFmt='@';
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

action('quick-template',async()=>{
    const {rows}=await api('quick-template',null);
    const book=new ExcelJS.Workbook();
    sheet(book,'NhapKhoNhanh',['SKU','Số lượng','Tên sản phẩm','Màu sắc','Kích thước / Quy cách','Tồn kho hiện tại'],rows);
    await download(book,'Mau-Nhap-Kho-Nhanh');
});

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
    reset();file=f;fileHash='';el('#hub-file').textContent=f.name;
}
op('choose').onclick=()=>el('#hub-input').click();
el('#hub-input').onchange=e=>{choose(e.target.files[0]);e.target.value=''};
el('.hub-drop').ondragover=e=>e.preventDefault();
el('.hub-drop').ondrop=e=>{e.preventDefault();choose(e.dataTransfer.files[0])};
ref.oninput=reset;
warehouseEl?.addEventListener('change',reset);
op('reset').onclick=reset;

function cellText(v,tabName,rowIdx){
    if(v===null||v===undefined)return '';
    if(typeof v==='object'&&v.hyperlink&&v.text===v.hyperlink)return String(v.text).trim();
    if(typeof v==='object'&&Array.isArray(v.richText))return v.richText.map(p=>p.text||'').join('').trim();
    if(!['number','string'].includes(typeof v))throw Error(tabName+' · Dòng '+rowIdx+' cần giá trị thuần.');
    return String(v).trim();
}

async function read(){
    if(!file||file.size>3145728||!file.name.toLowerCase().endsWith('.xlsx'))throw Error('Chọn file .xlsx tối đa 3 MB.');
    const buffer=await file.arrayBuffer();
    fileHash=await sha256Hex(buffer);
    const book=new ExcelJS.Workbook();
    await book.xlsx.load(buffer);

    const activeSheets=book.worksheets.filter(w=>w.name!=='HuongDan');
    if(activeSheets.length===1){
        const tab=activeSheets[0];
        const h1=normHeader(tab.getRow(1).getCell(1).text);
        const h2=normHeader(tab.getRow(1).getCell(2).text);
        const h3=normHeader(tab.getRow(1).getCell(3).text);
        const isQuick=h1==='sku' && h2==='so luong' && (tab.name!=='TonKho' || h3!=='thao tac');
        if(isQuick){
            if(root.dataset.quickStock!=='1')throw Error('Bạn không có quyền nhập kho.');
            const rows=Object.create(null);
            tab.eachRow((row,i)=>{
                if(i===1)return;
                const sku=cellText(row.getCell(1).value,tab.name,i);
                const qty=cellText(row.getCell(2).value,tab.name,i);
                if(!sku&&!qty)return;
                if(qty==='')return;
                rows[i]=[sku,qty];
            });
            return {mode:'quick',data:rows};
        }
    }

    const data=Object.create(null);
    for(const tab of activeSheets){
        const k=tab.name;
        if(!Object.hasOwn(meta,k)||!meta[k].hint)throw Error('Sheet không được nhập: '+k);
        const fields=meta[k].fields;
        if(tab.columnCount>fields.length||fields.some((f,i)=>tab.getRow(1).getCell(i+1).text.trim()!==f))
            throw Error(k+' · Kiểm tra hàng tiêu đề theo mẫu.');
        tab.eachRow((row,i)=>{
            if(i===1)return;
            const cells=fields.map((_,j)=>cellText(row.getCell(j+1).value,k,i));
            if(!cells.some(Boolean)||(k==='TonKho'&&!cells[3]))return;
            (data[k]??={})[i]=cells;
        });
    }
    return {mode:'multi',data};
}

function renderTableHeaders(cols){
    const thead=el('#hub-review thead');
    const tr=document.createElement('tr');
    cols.forEach(c=>{const th=document.createElement('th');th.textContent=c;tr.appendChild(th);});
    thead.replaceChildren(tr);
}

action('preview',async()=>{
    reset();
    const parsed=await read();
    importMode=parsed.mode;
    const body=el('#hub-review tbody');
    body.replaceChildren();

    if(importMode==='quick'){
        const res=await api('quick-preview',parsed.data);
        if(!ref.value.trim()&&res.ref)ref.value=res.ref;
        renderTableHeaders(['SKU','Tên sản phẩm','Màu sắc','Kích thước / Quy cách','Kho','Tồn hiện tại','SL nhập','Tồn sau nhập','Trạng thái']);
        errors=res.plan.filter(r=>r.error);
        op('errors').hidden=!res.bad;
        for(const r of res.plan){
            const tr=body.insertRow();
            if(r.error)tr.className='bad';
            for(const val of [r.sku||'—',r.product_name,r.color,r.size,r.warehouse,r.before,r.qty,r.error?'—':r.after,r.error||'Hợp lệ']){
                tr.insertCell().textContent=String(val);
            }
        }
        el('#hub-result').textContent='Nhập kho nhanh · '+res.plan.length+' dòng · '+res.bad+' lỗi';
        review.hidden=false;
        if(!res.bad)payload=parsed.data;
        say(res.bad?'Chưa ghi dữ liệu. Sửa các dòng lỗi và tải lại.':'Phiếu '+res.ref+' · '+res.warehouse+' · Kiểm tra kỹ trước khi xác nhận.',!!res.bad);
        note.scrollIntoView({block:'start'});
        return;
    }

    const {plan,bad}=await api('preview',parsed.data);
    renderTableHeaders(['Sheet','Dòng','Mã / Đối tượng','Kết quả dự kiến']);
    errors=plan.filter(r=>r[4]);
    op('errors').hidden=!bad;
    for(const [sheetName,line,code,change,err] of plan){
        const tr=body.insertRow();if(err)tr.className='bad';
        for(const value of [sheetName,line,code,err||change])tr.insertCell().textContent=value;
    }
    el('#hub-result').textContent=Object.keys(parsed.data).length+' sheet · '+plan.length+' dòng · '+bad+' lỗi';
    review.hidden=false;
    if(!bad)payload=parsed.data;
    say(bad?'Chưa ghi dữ liệu. Sửa các dòng bị đánh dấu và tải lại.':'Phiếu '+ref.value.toUpperCase()+' · Chưa ghi dữ liệu. Kiểm tra từng dòng trước khi xác nhận.',!!bad);
    note.scrollIntoView({block:'start'});
});

action('errors',async()=>{
    const book=new ExcelJS.Workbook();
    if(importMode==='quick'){
        sheet(book,'Loi',['Dòng','SKU','Lỗi'],errors.map(r=>[r.line,r.sku,r.error]));
    }else{
        sheet(book,'Loi',['Sheet','Dòng','Mã','Lỗi'],errors.map(r=>[r[0],r[1],r[2],r[4]]));
    }
    await download(book,'Loi-nhap-lieu');
});

action('commit',async()=>{
    const data=payload;payload=null;
    const task=importMode==='quick'?'quick-commit':'commit';
    const res=await api(task,data);
    review.hidden=true;
    say('Đã ghi '+res.saved+' dòng'+(res.ref?' (Phiếu '+res.ref+')':'')+'. Đang cập nhật lịch sử…');
    setTimeout(()=>location.reload(),1200);
});
})();
