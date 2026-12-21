<?php
declare(strict_types=1);
header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet', true);
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
?><!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow,noarchive,nosnippet"><meta name="theme-color" content="#fff">
<link rel="icon" href="https://i.postimg.cc/0Qm3PLw5/1771700279759-2.jpg">
<title>Connect platform — Flexi Educational Consult</title>
<style>
*{box-sizing:border-box}html,body{margin:0;min-height:100%;background:#fff;color:#243244;font-family:'Segoe UI',system-ui,sans-serif}
body{min-height:100vh;display:grid;place-items:center;padding:18px 14px}main{width:min(100%,430px);text-align:center}
.brand-row{display:flex;align-items:center;justify-content:center;gap:16px;margin:0 auto 18px}
.logo-wrap{width:68px;height:68px;border-radius:13px;background:#fff;border:1px solid #e5eaf0;display:grid;place-items:center;overflow:hidden;flex:0 0 68px}
.logo-wrap img{width:100%;height:100%;object-fit:contain;padding:5px}.initials{font-size:17px;font-weight:800;color:#003366}
.exchange{font-size:23px;color:#81909e}h1{font-size:clamp(21px,4.5vw,26px);line-height:1.2;color:#003366;margin:0 0 18px;font-weight:750}
.permissions{background:#fff;border:1px solid #e5eaf0;border-radius:12px;padding:18px 20px;text-align:left}
.permissions h2{font-size:13px;letter-spacing:.4px;text-transform:uppercase;color:#003366;margin:0 0 12px}
ul{padding-left:19px;margin:0;display:grid;gap:9px}li{font-size:13px;line-height:1.45}
.account{margin:10px 2px 0;color:#64748b;font-size:12px;min-height:18px}
button{width:100%;margin-top:16px;border:0;border-radius:9px;background:#003366;color:#fff;min-height:49px;padding:12px 16px;font:700 15px 'Segoe UI',system-ui,sans-serif;cursor:pointer}
button:disabled{opacity:.65;cursor:wait}#notice{display:none;margin-top:14px;padding:12px;border-radius:9px;background:#fff4df;color:#765116;font-size:13px;line-height:1.5}
@media(max-width:480px){.logo-wrap{width:62px;height:62px;flex-basis:62px}.brand-row{gap:14px;margin-bottom:16px}.permissions{padding:16px 17px}}
</style></head><body><main>
<div class="brand-row"><div class="logo-wrap" id="platform-logo"><span class="initials">APP</span></div><span class="exchange">⇄</span><div class="logo-wrap"><img src="https://i.postimg.cc/0Qm3PLw5/1771700279759-2.jpg" alt="Flexi Educational Consult"></div></div>
<h1 id="heading">Connect platform</h1>
<section class="permissions"><h2>What this connection can access</h2><ul id="scope-list"><li>Loading registered permissions…</li></ul></section>
<p class="account" id="account-status">Checking your Flexi account…</p><button id="connect-button" disabled>Connect platform</button><div id="notice" role="status"></div>
</main>
<script type="module">
import{initializeApp}from'https://www.gstatic.com/firebasejs/10.7.1/firebase-app.js';
import{getAuth,onAuthStateChanged}from'https://www.gstatic.com/firebasejs/10.7.1/firebase-auth.js';
const app=initializeApp({apiKey:"AIzaSyA0bM6pk1T1peGSS7quvFPEMOMuplnNRNM",authDomain:"auth.flexieduconsult.com.ng",projectId:"waec2026jamb2027"});
const auth=getAuth(app),params=new URLSearchParams(location.search);
const clientId=params.get('client_id')||'',redirectUri=params.get('redirect_uri')||'',state=params.get('state')||'';
const challenge=params.get('code_challenge')||'',method=params.get('code_challenge_method')||'',responseType=params.get('response_type')||'',scope=params.get('scope')||'';
const status=document.getElementById('account-status'),button=document.getElementById('connect-button'),notice=document.getElementById('notice');
let client=null,user=null,valid=false;
function showError(s){notice.textContent=s;notice.style.display='block';button.disabled=true;}
async function loadClient(){
 if(!clientId||!redirectUri||responseType!=='code'||method!=='S256'||!/^[A-Za-z0-9_-]{43}$/.test(challenge)){showError('This connection request is incomplete or invalid. Please return to the platform and try again.');return;}
 const r=await fetch('/oauth-client-info.php?client_id='+encodeURIComponent(clientId),{cache:'no-store'}),j=await r.json();
 if(!r.ok)throw Error(j.error_description||'This platform is not registered or has been disabled.');
 client=j;if(!client.scopes?.length)throw Error('This platform has no approved permissions.');
 if(!client.scopes.includes('profile:read')&&!client.scopes.includes('results:read')&&!client.scopes.includes('attempts:read'))throw Error('No supported permissions were requested.');
 const requested=scope.split(/\s+/).filter(Boolean);if(!requested.length||requested.some(s=>!client.scopes.includes(s)))throw Error('The platform requested permissions that have not been approved.');
 document.getElementById('heading').textContent='Connect '+client.name;
 button.textContent='Connect '+client.name;
 const logo=document.getElementById('platform-logo');logo.innerHTML='';
 if(client.logo_url){const img=document.createElement('img');img.src=client.logo_url;img.alt=client.name+' logo';logo.append(img);}else{const span=document.createElement('span');span.className='initials';span.textContent=client.name.slice(0,2).toUpperCase();logo.append(span);}
 const descriptions={'profile:read':'Read your basic Flexi account profile.','results:read':'Read your own CBT result summaries.','attempts:read':'Read your own submitted CBT attempts, including questions presented, your answers, correct answers where available, scores and subject breakdowns.'};
 const ul=document.getElementById('scope-list');ul.innerHTML='';requested.forEach(s=>{const li=document.createElement('li');li.textContent=descriptions[s]||s;ul.append(li);});
 valid=true;if(user)button.disabled=false;
}
button.addEventListener('click',async()=>{
 if(!user||!valid)return;button.disabled=true;button.textContent='Connecting…';
 try{
  const idToken=await user.getIdToken(true);
  const r=await fetch('/oauth-authorize.php',{method:'POST',headers:{Authorization:'Bearer '+idToken,'Content-Type':'application/json'},body:JSON.stringify({client_id:clientId,redirect_uri:redirectUri,response_type:responseType,scope,code_challenge:challenge,code_challenge_method:method,state})});
  const j=await r.json();if(!r.ok)throw Error(j.error_description||'Authorization failed.');
  const destination=new URL(redirectUri);destination.searchParams.set('code',j.code);if(state)destination.searchParams.set('state',state);
  location.assign(destination.toString());
 }catch(e){showError(e.message);button.disabled=false;button.textContent='Try again';}
});
loadClient().catch(e=>showError(e.message));
onAuthStateChanged(auth,u=>{user=u;if(!u){const login=new URL('/login.php',location.origin);login.searchParams.set('redirect',location.href);location.replace(login.toString());return;}status.textContent='Signed in as '+(u.email||'your Flexi account');if(valid)button.disabled=false;});
</script></body></html>