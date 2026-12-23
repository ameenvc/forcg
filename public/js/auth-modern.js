(function(){'use strict';
 document.querySelectorAll('[data-auth-password]').forEach(button=>button.addEventListener('click',()=>{
  const field=document.getElementById(button.dataset.authPassword);if(!field)return;
  const showing=field.type==='password';field.type=showing?'text':'password';button.textContent=showing?'Hide':'Show';button.setAttribute('aria-pressed',String(showing));button.setAttribute('aria-label',(showing?'Hide':'Show')+(field.name==='password_confirmation'?' confirm password':' password'));
 }));
 const form=document.querySelector('[data-auth-register]');if(!form)return;
 const password=form.elements.password,confirmation=form.elements.password_confirmation,photo=form.elements.profile_pic;
 function match(){confirmation.setCustomValidity(confirmation.value&&confirmation.value!==password.value?'Passwords do not match. Please enter the same password.':'');}
 password.addEventListener('input',match);confirmation.addEventListener('input',match);
 photo.addEventListener('change',()=>photo.setCustomValidity(photo.files[0]&&photo.files[0].size>4*1024*1024?'Choose a photo smaller than 4 MB.':''));
 const employee=form.elements.employeeid,feedback=document.createElement('p');feedback.className='auth-field-error';feedback.id='auth-employee-feedback';feedback.setAttribute('aria-live','polite');employee.after(feedback);employee.setAttribute('aria-describedby',feedback.id);
 let timer,controller;
 employee.addEventListener('input',()=>{
  clearTimeout(timer);if(controller)controller.abort();employee.setCustomValidity('');employee.removeAttribute('aria-invalid');feedback.textContent='';const value=employee.value.trim();if(!value)return;
  timer=setTimeout(async()=>{controller=new AbortController();try{
   const response=await fetch('/check-employee-id?employeeid='+encodeURIComponent(value),{signal:controller.signal,headers:{Accept:'application/json'},credentials:'same-origin'});if(!response.ok)return;const data=await response.json();if(employee.value.trim()!==value)return;
   if(data.available===false){feedback.textContent='This Employee ID is already in use. Please check your ID.';employee.setCustomValidity(feedback.textContent);employee.setAttribute('aria-invalid','true');}
  }catch(error){/* Server validation remains authoritative when a live lookup is unavailable. */}},500);
 });
})();
