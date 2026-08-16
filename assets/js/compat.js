/**
 * PanelShop compatibility shims (Elementor / third-party scripts).
 */
(function () {
  if (typeof window.MutationObserver === 'undefined') {
    return;
  }

  var Original = window.MutationObserver;
  var nativeObserve = Original.prototype.observe;

  function safeObserve(observer, target, options) {
    if (!target || typeof target.nodeType !== 'number') {
      return;
    }
    return nativeObserve.call(observer, target, options);
  }

  Original.prototype.observe = function (target, options) {
    return safeObserve(this, target, options);
  };

  function SafeMutationObserver(callback) {
    var observer = new Original(callback);
    observer.observe = function (target, options) {
      return safeObserve(observer, target, options);
    };
    return observer;
  }

  SafeMutationObserver.prototype = Original.prototype;
  window.MutationObserver = SafeMutationObserver;
})();
