const baris=document.querySelectorAll("tr[data-r]");
function lihat(tr){const r=JSON.parse(tr.dataset.r);
baris.forEach(x=>x.classList.toggle("pilih",x===tr));
document.querySelectorAll("[data-i]").forEach(el=>el.textContent=r[el.dataset.i]??"-");
document.querySelectorAll("[data-dok]").forEach(a=>a.href="dokumen.php?id="+r.id+"&jenis="+a.dataset.dok);
putus.elements.id.value=r.id;
putus.hidden=r.status!=="Menunggu"}baris.forEach(t=>{t.onclick=()=>lihat(t);
t.onkeydown=e=>{if(e.key==="Enter")lihat(t)}});
if(baris[0])lihat(baris[0])
