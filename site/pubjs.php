<?php
/* 一键发布的前端小工具：water.php（批量水帖）和 ai.php（AI 写内容）共用一套，
   统一走 pubpost.php，避免两边各写一遍 fetch + 状态提示。 */

function jn_publish_js()
{
    return <<<'HTML'
<script id="jn-pubjs">
/* __JNPUB */
(function () {
  if (window.jnPublish) return;

  var busy = false, seq = 0;

  function copyText(t, cb) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(t).then(function () { cb(true); }, function () { fb(); });
    } else { fb(); }
    function fb() {
      try {
        var ta = document.createElement('textarea');
        ta.value = t; ta.style.position = 'fixed'; ta.style.opacity = '0';
        document.body.appendChild(ta); ta.select();
        var ok = document.execCommand('copy');
        document.body.removeChild(ta); cb(ok);
      } catch (e) { cb(false); }
    }
  }

  function tipEl(o) {
    var btn = o.btn || null;
    var key = o.tipKey || (btn ? (btn.id || (btn.id = 'jnb' + (++seq))) : 'global');
    var id = 'jn_pub_tip_' + key;
    var el = document.getElementById(id);
    if (el) return el;
    el = document.createElement('div');
    el.id = id;
    el.style.cssText = 'margin:8px 0 0;font-size:12.5px;line-height:1.55;word-break:break-word';
    if (o.tipBox) {
      o.tipBox.appendChild(el);
    } else if (btn) {
      var host = btn.closest ? (btn.closest('.jn-row') || btn.parentNode) : btn.parentNode;
      if (host && host.parentNode) host.parentNode.insertBefore(el, host.nextSibling);
      else if (host) host.appendChild(el);
    } else {
      document.body.appendChild(el);
    }
    return el;
  }

  function say(el, type, html) {
    if (!el) return;
    el.innerHTML = html;
    el.style.color = type === 'ok' ? '#5cd08a' : (type === 'err' ? '#e08a8a' : '#9fb3c8');
  }

  window.jnPublish = function (o) {
    o = o || {};
    var title = (o.title || '').trim();
    var body = (o.body || '').trim();
    var el = tipEl(o);
    if (busy) { say(el, 'info', '上一条还在发，等它回来'); return; }
    if (!title || !body) { say(el, 'err', '标题和正文都要有'); return; }

    busy = true;
    var all = document.querySelectorAll('[data-pub]');
    for (var i = 0; i < all.length; i++) all[i].disabled = true;
    if (o.btn) {
      o.btn.dataset.lb = o.btn.dataset.lb || o.btn.textContent.trim();
      o.btn.textContent = '发布中…';
    }
    say(el, 'info', '正在发到「' + (o.catName || '泳池') + '」…');

    var fd = new URLSearchParams();
    fd.append('title', title);
    fd.append('body', body);
    fd.append('cat_id', o.cat || '');

    fetch('pubpost.php', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: fd.toString()
    })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        busy = false;
        var all2 = document.querySelectorAll('[data-pub]');
        for (var k = 0; k < all2.length; k++) all2[k].disabled = false;

        if (j && j.ok) {
          if (o.btn) {
            o.btn.textContent = '已发布';
            o.btn.disabled = true;
            o.btn.style.opacity = '.55';
          }
          var catName = j.cat || o.catName || '泳池';
          var html = '✅ 已发到「' + catName + '」' + (j.pid ? ' · #' + j.pid : '') +
            (j.url ? ' · <a href="' + j.url + '">打开帖子</a>' : '');
          say(el, 'ok', html);
          if (o.after) o.after(j);
        } else {
          if (o.btn) o.btn.textContent = o.btn.dataset.lb || '一键发布';
          var m = (j && j.msg) || '发布失败';
          if (m.indexOf('签名桥') >= 0) m += '（要装 APK，并且在 APK 里打开才发得出去）';
          say(el, 'err', '❌ ' + m);
          var retry = document.createElement('a');
          retry.href = '#';
          retry.textContent = '重试';
          retry.style.cssText = 'margin-left:8px;color:#6fb0ff';
          retry.onclick = function (e) { e.preventDefault(); el.innerHTML = ''; window.jnPublish(o); };
          el.appendChild(retry);
        }
      })
      .catch(function () {
        busy = false;
        var all3 = document.querySelectorAll('[data-pub]');
        for (var k = 0; k < all3.length; k++) all3[k].disabled = false;
        if (o.btn) o.btn.textContent = o.btn.dataset.lb || '一键发布';
        say(el, 'err', '❌ 网络异常，没发出去');
        var retry2 = document.createElement('a');
        retry2.href = '#';
        retry2.textContent = '重试';
        retry2.style.cssText = 'margin-left:8px;color:#6fb0ff';
        retry2.onclick = function (e) { e.preventDefault(); el.innerHTML = ''; window.jnPublish(o); };
        el.appendChild(retry2);
      });
  };
})();
</script>
HTML;
}
