'use strict';
// A page transition that the browser skips (fast clicks) is not an error
['pageswap', 'pagereveal'].forEach(type => addEventListener(type, e => {
  const v = e.viewTransition;
  if (v) { [v.ready, v.finished, v.updateCallbackDone].forEach(x => x.catch(() => {})); }
}));
