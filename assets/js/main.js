'use strict';
document.addEventListener('submit',e=>{const message=e.submitter?.dataset.confirm||e.target.dataset.confirm;if(message&&!window.confirm(message))e.preventDefault();});
document.addEventListener('click',e=>{const button=e.target.closest('button[data-move]');if(!button)return;const item=button.closest('li');if(!item)return;const sibling=button.dataset.move==='-1'?item.previousElementSibling:item.nextElementSibling;if(!sibling)return;if(button.dataset.move==='-1')item.parentNode.insertBefore(item,sibling);else item.parentNode.insertBefore(sibling,item);});

document.querySelectorAll('textarea[data-rich]').forEach(field=>{
 const editor=document.createElement('div');editor.contentEditable='true';editor.className='rich-editor';editor.setAttribute('role','textbox');editor.setAttribute('aria-label','Форматированный текст');editor.setAttribute('aria-multiline','true');
 const parsed=new DOMParser().parseFromString(field.value,'text/html');
 const allowed=new Set(['B','STRONG','I','EM','U','P','BR','DIV','UL','OL','LI']);
 function safe(node){if(node.nodeType===3)return document.createTextNode(node.textContent);const frag=document.createDocumentFragment();if(node.nodeType!==1||['SCRIPT','STYLE','IFRAME','OBJECT'].includes(node.tagName))return frag;const target=allowed.has(node.tagName)?document.createElement(node.tagName):frag;for(const child of node.childNodes)target.append(safe(child));return target;}
 for(const child of parsed.body.childNodes)editor.append(safe(child));
 const bar=document.createElement('div');bar.className='tabs';
 for(const [label,cmd] of [['Ж','bold'],['К','italic'],['Ч','underline']]){const b=document.createElement('button');b.type='button';b.textContent=label;b.setAttribute('aria-label',cmd);b.addEventListener('mousedown',e=>e.preventDefault());b.addEventListener('click',()=>{editor.focus();document.execCommand(cmd,false,null);});bar.append(b);}
 editor.addEventListener('paste',e=>{e.preventDefault();document.execCommand('insertText',false,e.clipboardData.getData('text/plain'));});
 field.before(bar,editor);field.hidden=true;field.form.addEventListener('submit',()=>{field.value=editor.innerHTML;});
});
