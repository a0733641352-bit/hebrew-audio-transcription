<!doctype html>
<html lang="he" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>תמלול הקלטות בעברית</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#0b1220;color:#eef3ff;font-family:Arial,sans-serif;min-height:100vh;display:grid;place-items:center;padding:22px}
main{width:min(720px,100%);background:#121d30;border:1px solid #263650;border-radius:22px;padding:28px;box-shadow:0 20px 60px #0006}
h1{margin-top:0;font-size:27px}.muted{color:#aebbd0;line-height:1.7}.upload{display:block;margin:22px 0;padding:24px;border:1px dashed #6682aa;border-radius:14px;background:#0d1728}
input{display:block;margin-top:14px;max-width:100%}button{border:0;border-radius:12px;padding:13px 22px;background:#3978df;color:white;font-size:16px;font-weight:bold;cursor:pointer}button:disabled{opacity:.5}
#status{margin:18px 0;color:#bcd2f6;white-space:pre-wrap}textarea{width:100%;min-height:220px;background:#0b1424;color:#fff;border:1px solid #344866;border-radius:12px;padding:14px;font:17px/1.7 Arial;direction:rtl}
a{color:#9fc4ff}small{color:#91a2bb}
</style></head>
<body><main>
<h1>תמלול הקלטות בעברית</h1>
<p class="muted">העלה קובץ הקלטה. המערכת תנסה לזהות את הדיבור בעברית, ותשמור את ההקלטה ואת התמלול בשרת.</p>
<form id="form">
<label class="upload">בחירת קובץ שמע
<input type="file" name="audio" accept="audio/*,.wav,.mp3,.m4a,.ogg,.webm" required>
</label>
<button id="send">העלה ותמלל</button>
</form>
<div id="status" role="status"></div>
<label for="result">תמלול שהתקבל</label>
<textarea id="result" readonly placeholder="התמלול יופיע כאן..."></textarea>
<p id="download"></p>
<small>המערכת משתמשת ב־faster-whisper. זמן התמלול תלוי באורך ההקלטה ובמשאבי השרת.</small>
</main>
<script>
const form=document.getElementById('form'), btn=document.getElementById('send');
form.addEventListener('submit',async e=>{
 e.preventDefault(); if(!form.audio.files.length)return;
 btn.disabled=true;document.getElementById('status').textContent='הקובץ נשלח. התמלול עשוי להימשך מספר דקות...';
 document.getElementById('result').value='';document.getElementById('download').textContent='';
 try{
  const r=await fetch('/transcribe.php',{method:'POST',body:new FormData(form)});
  const data=await r.json();
  if(!r.ok||!data.success)throw new Error(data.error||'שגיאה בביצוע התמלול');
  document.getElementById('result').value=data.text;
  document.getElementById('status').textContent='התמלול הושלם ונשמר בהצלחה.';
  if(data.text_url)document.getElementById('download').innerHTML='<a href="'+data.text_url+'" download>הורדת קובץ הטקסט</a>';
 }catch(err){document.getElementById('status').textContent='שגיאה: '+err.message}
 finally{btn.disabled=false}
});
</script></body></html>
