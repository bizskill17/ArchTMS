// Founder media settings participate in the existing content save operation.
(function(){
 const root=document.querySelector('#editor');if(!root)return;
 function addMedia(){
  if(typeof activeTab==='undefined'||activeTab!=='founder'||typeof content==='undefined'||!content.founder||root.querySelector('.atw-founder-media'))return;
  const f=content.founder;
  const card=document.createElement('article');card.className='editor-card atw-founder-media';
  card.innerHTML='<h3>Founder Media</h3><div class="atw-founder-media-grid"><section class="atw-founder-media-card"><h4>Founder Photo</h4><div class="atw-founder-preview"></div><div class="field"><label>Show Founder Photo</label><select data-founder-field="showPhoto"><option value="yes">Yes</option><option value="no">No</option></select></div><div class="field"><label>Upload Photo</label><input type="file" accept="image/jpeg,image/png,image/webp" aria-label="Upload founder photo"><small class="upload-hint">JPG, PNG or WebP · Maximum 8 MB</small></div><div class="atw-founder-actions"><button type="button" class="atw-logo-remove" data-founder-remove="photo">Remove Photo</button><span role="status" class="atw-founder-upload-status"></span></div></section><section class="atw-founder-media-card"><h4>YouTube Video</h4><div class="atw-founder-video-preview"></div><div class="field"><label>Show Video</label><select data-founder-field="showVideo"><option value="yes">Yes</option><option value="no">No</option></select></div><div class="field"><label>YouTube Video URL</label><input type="url" data-founder-field="videoUrl" placeholder="https://www.youtube.com/watch?v=..."></div><div class="atw-founder-actions"><button type="button" class="atw-logo-remove" data-founder-remove="video">Remove Video</button></div></section></div>';
  root.append(card);
  const photo=card.querySelector('.atw-founder-preview'), video=card.querySelector('.atw-founder-video-preview'), file=card.querySelector('input[type=file]'), msg=card.querySelector('.atw-founder-upload-status');
  const photoSelect=card.querySelector('[data-founder-field=showPhoto]'), videoSelect=card.querySelector('[data-founder-field=showVideo]'), url=card.querySelector('[data-founder-field=videoUrl]');
  function idFor(value){try{const u=new URL(value),h=u.hostname.toLowerCase();if(!['https:','http:'].includes(u.protocol)||u.username||u.password||u.port)return '';let id='';if(h==='youtu.be')id=u.pathname.slice(1);else if(['youtube.com','www.youtube.com','m.youtube.com','youtube-nocookie.com','www.youtube-nocookie.com'].includes(h)){id=u.pathname==='/watch'?u.searchParams.get('v')||'':u.pathname.match(/^\/(?:embed|shorts|live)\/([^/]+)$/)?.[1]||'';}return /^[A-Za-z0-9_-]{11}$/.test(id)?id:'';}catch{return '';}}
  function preview(){
   photo.replaceChildren();video.replaceChildren();
   if(f.image){const img=document.createElement('img');img.className='project-image-preview';img.src=atwResolve(f.image);img.alt='Founder photo';photo.append(img);}
   const id=idFor(f.videoUrl);if(id){const img=document.createElement('img');img.className='project-image-preview';img.src='https://img.youtube.com/vi/'+id+'/hqdefault.jpg';img.alt='YouTube video preview';video.append(img);}
   photoSelect.value=f.showPhoto?'yes':'no';videoSelect.value=f.showVideo?'yes':'no';url.value=f.videoUrl||'';
   card.querySelector('[data-founder-remove=photo]').hidden=!f.image;card.querySelector('[data-founder-remove=video]').hidden=!f.videoUrl;
  }
  function dirty(){status.textContent='Unsaved changes';}
  photoSelect.addEventListener('change',()=>{f.showPhoto=photoSelect.value==='yes';dirty();});
  videoSelect.addEventListener('change',()=>{f.showVideo=videoSelect.value==='yes';dirty();});
  url.addEventListener('input',()=>{f.videoUrl=url.value.trim();dirty();});
  url.addEventListener('change',()=>{preview();});
  card.querySelector('[data-founder-remove=photo]').onclick=()=>{f.image='';f.showPhoto=false;preview();dirty();};
  card.querySelector('[data-founder-remove=video]').onclick=()=>{f.videoUrl='';f.showVideo=false;preview();dirty();};
  file.addEventListener('change',async()=>{
   const chosen=file.files?.[0];if(!chosen||atwUploadPending)return;
   if(chosen.size>8*1024*1024||!['image/jpeg','image/png','image/webp'].includes(chosen.type)){msg.textContent='Choose a JPG, PNG or WebP image up to 8 MB.';return;}
   const save=document.querySelector('#save-button');atwUploadPending=true;save.disabled=true;file.disabled=true;msg.textContent='Uploading…';
   try{const form=new FormData();form.append('image',chosen);const res=await fetch(window.atwArchWeb.uploadApi,{method:'POST',headers:{'X-WP-Nonce':window.atwArchWeb.nonce},body:form});const result=await res.json();if(!res.ok||!result.url)throw Error(result.message||'Upload failed');f.image=result.url;f.showPhoto=true;preview();dirty();msg.textContent='Photo uploaded. Save changes.';}
   catch(e){msg.textContent=e.message||'Upload failed';}
   finally{atwUploadPending=false;save.disabled=false;file.disabled=false;file.value='';}
  });
  preview();
 }
 new MutationObserver(addMedia).observe(root,{childList:true,subtree:true});
 document.querySelectorAll('[data-tab]').forEach(b=>b.addEventListener('click',()=>queueMicrotask(addMedia)));
 queueMicrotask(addMedia);
})();