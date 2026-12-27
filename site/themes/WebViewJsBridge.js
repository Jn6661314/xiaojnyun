/* 轻量 WebView 桥桩：页面若引用此文件，提供空实现避免 404 / 报错 */
(function(){
  if (window.WebViewJsBridge) return;
  window.WebViewJsBridge = {
    call: function(){ return false; },
    postMessage: function(){ return false; },
    isAvailable: function(){ return false; }
  };
})();
