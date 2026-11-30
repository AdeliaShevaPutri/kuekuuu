document.addEventListener('click',e=>{const b=e.target.closest('[data-confirm]');if(b&&!confirm(b.dataset.confirm))e.preventDefault();});
// Kue-kue lucu melayang di latar belakang
(()=>{const l=document.getElementById('fl');if(!l||matchMedia('(prefers-reduced-motion:reduce)').matches)return;
const k=['🧁','🍰','🍩','🍪','🎂','🥮','🍮','🍡'];
for(let i=0;i<16;i++){const s=document.createElement('span');s.textContent=k[i%k.length];
s.style.cssText=`left:${Math.random()*96}%;font-size:${18+Math.random()*26}px;animation-duration:${14+Math.random()*16}s;animation-delay:${-Math.random()*28}s`;l.appendChild(s);}})();
// Titip jual: banyak kue sekaligus + cek stok + waktu input mengikuti sistem realtime
(()=>{const f=document.getElementById('fadd');if(!f)return;
const box=document.getElementById('lines'),hint=document.getElementById('hint');
const cek=()=>{const m=[];box.querySelectorAll('.line').forEach(l=>{const o=l.querySelector('select').selectedOptions[0],n=l.querySelector('input');if(!o)return;const s=+o.dataset.sisa;n.max=s;if(+n.value>s)m.push('Stok '+o.dataset.nama+' hanya sisa '+s+'.');});hint.textContent=m.join(' ');};
document.getElementById('addline').onclick=()=>{const c=box.firstElementChild.cloneNode(true);c.querySelector('input').value='';box.appendChild(c);cek();};
box.addEventListener('click',e=>{if(e.target.closest('.x')&&box.children.length>1){e.target.closest('.line').remove();cek();}});
f.addEventListener('input',cek);f.addEventListener('change',cek);cek();
f.addEventListener('submit',()=>{
    const d=new Date(),p=n=>n<10?'0'+n:n;
    const w=`${d.getFullYear()}-${p(d.getMonth()+1)}-${p(d.getDate())} ${p(d.getHours())}:${p(d.getMinutes())}:${p(d.getSeconds())}`;
    const inp=document.getElementById('waktuInput');
    if(inp)inp.value=w;
});})();
// Edit titipan: retur & pendapatan otomatis saat mengetik jumlah terjual
(()=>{const rows=document.querySelectorAll('#fedit tr[data-jml]');if(!rows.length)return;
const rp=n=>'Rp '+n.toLocaleString('id-ID');
const hitung=()=>{let tot=0,ada=false;rows.forEach(r=>{const i=r.querySelector('.tj'),j=+r.dataset.jml,h=+r.dataset.harga;
 if(i.value===''){r.querySelector('.rt').textContent='–';r.querySelector('.pd').textContent='–';return;}
 const v=Math.min(j,Math.max(0,+i.value));ada=true;r.querySelector('.rt').textContent=j-v;r.querySelector('.pd').textContent=rp(v*h);tot+=v*h;});
 document.getElementById('tot').textContent=ada?rp(tot):'–';};
rows.forEach(r=>r.querySelector('.tj').addEventListener('input',hitung));hitung();})();
// Dialog konfirmasi hapus mitra
(()=>{const m=document.getElementById('modalHapus');if(!m)return;
const id=document.getElementById('delId'),nm=document.getElementById('delNama'),inf=document.getElementById('delInfoTransaksi'),safe=document.getElementById('optSafe'),dan=document.getElementById('optDanger'),sub=document.getElementById('optDangerSub');
let trx=0;
document.addEventListener('click',e=>{const b=e.target.closest('.btn-del-mitra');if(!b)return;e.preventDefault();
id.value=b.dataset.id;nm.textContent=b.dataset.nama;trx=parseInt(b.dataset.transaksi||'0',10);
if(trx>0){inf.innerHTML='Mitra ini memiliki <b>'+trx+' riwayat transaksi titip-jual</b>. Pilih cara penghapusan:';safe.style.display='block';dan.querySelector('.opt-title span').textContent='🗑️ Hapus Bersama Semua Datanya';sub.innerHTML='Mitra beserta <b>seluruh '+trx+' riwayat transaksi miliknya akan dihapus permanen</b> dari database.';}
else{inf.innerHTML='Mitra ini <b>belum memiliki riwayat transaksi</b>.';safe.style.display='none';dan.querySelector('.opt-title span').textContent='🗑️ Hapus Mitra dari Daftar';sub.innerHTML='Hapus mitra ini dari database secara permanen.';}
m.showModal();});
dan.addEventListener('click',e=>{if(trx>0&&!confirm('PERINGATAN: Semua riwayat transaksi milik "'+nm.textContent+'" akan hilang permanen dari laporan dan dashboard. Yakin ingin melanjutkan?'))e.preventDefault();});
m.addEventListener('click',e=>{const r=m.getBoundingClientRect();if(e.clientY<r.top||e.clientY>r.bottom||e.clientX<r.left||e.clientX>r.right)m.close();});})();
// Toggle menu navigasi mobile
(()=>{const t=document.getElementById('navToggle'),c=document.getElementById('navCollapse');if(!t||!c)return;
t.addEventListener('click',()=>{const o=c.classList.toggle('open');t.textContent=o?'✕':'☰';t.setAttribute('aria-expanded',o);});})();
