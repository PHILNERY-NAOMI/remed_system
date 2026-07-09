(() => {
let history=[];
let box;
function initAI(){
 const btn=document.createElement('div');
 btn.id='phAIButton'; btn.innerHTML='AI';
 document.body.appendChild(btn);
 box=document.createElement('div');
 box.id='phAIChat';
 box.innerHTML=`<div class="ph-ai-head">Pharmacy AI <span><button id="phMin">_</button><button id="phClose">×</button></span></div><div id="phMsgs"></div><div class="ph-ai-input"><input id="phAIText" placeholder="Ask pharmacy assistant..."><button id="phSend">Send</button></div>`;
 document.body.appendChild(box);
 btn.onclick=()=>box.classList.toggle('open');
 document.getElementById('phClose').onclick=()=>box.classList.remove('open');
 document.getElementById('phMin').onclick=()=>box.classList.toggle('mini');
 document.getElementById('phSend').onclick=send;
 document.getElementById('phAIText').addEventListener('keydown',e=>{if(e.key==='Enter')send()});
 drag(btn);
}
function drag(el){
 let x=0,y=0,down=false;
 el.onpointerdown=e=>{down=true;x=e.clientX-el.offsetLeft;y=e.clientY-el.offsetTop;el.setPointerCapture(e.pointerId)};
 el.onpointermove=e=>{if(down){el.style.left=(e.clientX-x)+'px';el.style.top=(e.clientY-y)+'px';el.style.right='auto';el.style.bottom='auto'}};
 el.onpointerup=()=>down=false;
}
function add(role,text){let m=document.getElementById('phMsgs');m.innerHTML+=`<div class="${role}"><b>${role}:</b> ${text}</div>`;m.scrollTop=m.scrollHeight;}
async function send(){
 let i=document.getElementById('phAIText'),t=i.value.trim(); if(!t)return;i.value='';
 add('user',t); history.push({role:'user',text:t});
 add('assistant','Typing...');
 let r=await fetch('api/pharmacy_ai.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({message:t,history})});
 let d=await r.json(); document.querySelector('.assistant:last-child').remove();
 add('assistant',d.message||'Unable to respond.');
 history.push({role:'assistant',text:d.message||''});
}
document.addEventListener('DOMContentLoaded',initAI);
})();