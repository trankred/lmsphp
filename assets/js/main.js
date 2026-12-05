'use strict';
document.addEventListener('submit',e=>{const message=e.submitter?.dataset.confirm||e.target.dataset.confirm;if(message&&!window.confirm(message))e.preventDefault();});
document.addEventListener('click',e=>{const button=e.target.closest('button[data-move]');if(!button)return;const item=button.closest('li');if(!item)return;const sibling=button.dataset.move==='-1'?item.previousElementSibling:item.nextElementSibling;if(!sibling)return;if(button.dataset.move==='-1')item.parentNode.insertBefore(item,sibling);else item.parentNode.insertBefore(sibling,item);});
