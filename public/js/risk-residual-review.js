(function(){'use strict';
 function update(card){
  var impact=Number(card.querySelector('.js-impact').value),likelihood=Number(card.querySelector('.js-likelihood').value),summary=card.querySelector('[data-residual-summary]');
  card.querySelectorAll('[data-residual-matrix] td').forEach(function(cell){if(Number(cell.dataset.impact)===impact&&Number(cell.dataset.likelihood)===likelihood&&impact&&likelihood)cell.setAttribute('aria-current','true');else cell.removeAttribute('aria-current');});
  if(!impact||!likelihood){delete summary.dataset.tone;summary.textContent='Select both residual factors after reviewing the evidence.';return;}
  var score=impact*likelihood,rank=score>=6?'High':score>=3?'Moderate':'Low',original=Number(card.dataset.originalScore);
  var change=original?(score<original?'Lower than the current assessment':score===original?'Unchanged from the current assessment':'Higher than the current assessment'):'Current assessment unavailable for comparison';
  summary.textContent=rank+' residual risk · '+score+' / 9. '+change+'. Verify the evidence before closing.';
  summary.dataset.tone=rank.toLowerCase();
 }
 document.addEventListener('change',function(event){var card=event.target.closest('[data-residual-review]');if(card)update(card);});
 function start(){document.querySelectorAll('[data-residual-review]').forEach(update);}
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();
})();
