let userPos=null;
if(navigator.geolocation) navigator.geolocation.getCurrentPosition(p=>userPos=p.coords);
const form=document.getElementById('drugSearchForm');
form.addEventListener('submit',e=>{e.preventDefault();let q=form.q.value;let u='api/search_drugs.php?q='+encodeURIComponent(q);if(userPos)u+='&lat='+userPos.latitude+'&lng='+userPos.longitude;fetch(u).then(r=>r.json()).then(data=>{drugResults.innerHTML=data.map(x=>`<div class="drug-card"><b>${x.pharmacy_name}</b><br>${x.drug_name}<br>${x.distance??'Unknown'} km away <button onclick="openOrder(${x.pharmacy_id},'${x.drug_name}',${x.requires_prescription})">Order</button></div>`).join('')||'No pharmacy found';});});
function openOrder(id,drug,rx){document.getElementById('oPharmacy').value=id;document.getElementById('oDrug').value=drug;document.getElementById('rxText').required=!!Number(rx);document.getElementById('orderModal').style.display='flex';}
orderForm.addEventListener('submit',e=>{e.preventDefault();fetch('api/place_order.php',{method:'POST',body:new FormData(orderForm)}).then(r=>r.json()).then(x=>{alert(x.success?'Order sent':'Error');});});
