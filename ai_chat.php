<?php
/**
 * Hawwi AI - full-page chat.
 * A bigger, persistent version of the floating AI assistant widget.
 * Conversations are stored per user (api/ai_chat.php) and answers come from
 * the same rule-based engine (includes/ai_core.php) the widget uses.
 */
define('ELMS_SKIP_WIDGETS', 1);
require_once 'db.php';

$u = function_exists('elms_current_user') ? elms_current_user() : null;
if (!$u) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Hawwi AI Assistant</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
*{box-sizing:border-box;margin:0;padding:0}
html,body{height:100%}
body{font-family:'Inter',system-ui,-apple-system,sans-serif;background:#eef1f7;color:#0f172a}
.chat-app{display:flex;flex-direction:column;height:100vh;height:100dvh}
.chat-head{background:linear-gradient(135deg,#6d28d9,#7c3aed);color:#fff;display:flex;align-items:center;gap:12px;padding:0 18px;flex-shrink:0;min-height:64px;box-shadow:0 2px 14px rgba(109,40,217,0.35)}
.chat-head .logo{width:40px;height:40px;border-radius:50%;background:rgba(255,255,255,0.18);display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0}
.chat-head .titles{flex:1;min-width:0}
.chat-head .titles h1{font-size:16px;font-weight:800;line-height:1.2}
.chat-head .titles p{font-size:11.5px;opacity:.85;display:flex;align-items:center;gap:6px}
.chat-head .dot{width:8px;height:8px;border-radius:50%;background:#4ade80;display:inline-block}
.chat-head .head-btn{background:rgba(255,255,255,0.14);border:none;color:#fff;border-radius:9px;padding:9px 14px;font-size:13px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:8px;text-decoration:none;transition:background .2s;flex-shrink:0}
.chat-head .head-btn:hover{background:rgba(255,255,255,0.26)}
.chat-head .burger{display:none;background:rgba(255,255,255,0.14);border:none;color:#fff;width:38px;height:38px;border-radius:9px;font-size:16px;cursor:pointer;flex-shrink:0}
.chat-body{flex:1;display:flex;overflow:hidden}
.chat-side{width:280px;flex-shrink:0;background:#fff;border-right:1px solid #e2e8f0;display:flex;flex-direction:column;transition:margin-left .28s ease}
.chat-side .side-new{padding:14px}
.chat-side .side-new button{width:100%;background:linear-gradient(135deg,#6d28d9,#7c3aed);color:#fff;border:none;border-radius:11px;padding:11px;font-size:13.5px;font-weight:800;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:8px;transition:transform .18s,box-shadow .18s}
.chat-side .side-new button:hover{transform:translateY(-1px);box-shadow:0 8px 20px rgba(109,40,217,0.35)}
.chat-side .side-list{flex:1;overflow-y:auto;padding:0 10px 12px}
.chat-side .side-list::-webkit-scrollbar{width:6px}
.chat-side .side-list::-webkit-scrollbar-thumb{background:#c9d2e3;border-radius:4px}
.side-item{position:relative;padding:11px 12px;border-radius:11px;cursor:pointer;margin-bottom:4px;transition:background .15s;border:1px solid transparent}
.side-item:hover{background:#f4f0ff}
.side-item.active{background:#eee9ff;border-color:#d9ccff}
.side-item .si-title{font-size:13.5px;font-weight:700;color:#1e293b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;padding-right:20px}
.side-item .si-meta{font-size:11px;color:#94a3b8;margin-top:3px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.side-item .si-del{position:absolute;top:8px;right:8px;background:none;border:none;color:#94a3b8;cursor:pointer;font-size:13px;padding:3px;opacity:0;transition:opacity .15s}
.side-item:hover .si-del{opacity:1}
.side-item .si-del:hover{color:#ef4444}
.side-empty{color:#94a3b8;font-size:13px;text-align:center;padding:24px 10px}
.chat-main{flex:1;display:flex;flex-direction:column;min-width:0}
.chat-msgs{flex:1;overflow-y:auto;padding:20px 22px;display:flex;flex-direction:column;gap:14px}
.chat-msgs::-webkit-scrollbar{width:6px}
.chat-msgs::-webkit-scrollbar-thumb{background:#c9d2e3;border-radius:4px}
.msg{display:flex;gap:9px;max-width:100%;animation:msgIn .22s ease}
@keyframes msgIn{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:none}}
.msg .m-av{width:30px;height:30px;border-radius:50%;background:linear-gradient(135deg,#6d28d9,#7c3aed);color:#fff;display:flex;align-items:center;justify-content:center;font-size:12px;flex-shrink:0;margin-top:2px}
.msg .m-bub{background:#fff;border:1px solid #e2e8f0;border-radius:14px;border-top-left-radius:4px;padding:11px 14px;font-size:13.5px;color:#0f172a;line-height:1.6;white-space:pre-wrap;word-break:break-word;max-width:760px;box-shadow:0 1px 3px rgba(15,23,42,0.05)}
.msg .m-time{font-size:10.5px;color:#94a3b8;margin-top:4px}
.msg.user{justify-content:flex-end}
.msg.user .m-bub{background:linear-gradient(135deg,#6d28d9,#7c3aed);color:#fff;border:none;border-top-right-radius:4px;border-top-left-radius:14px}
.msg.user .m-time{text-align:right}
.typing{display:flex;gap:4px;padding:12px 15px}
.typing span{width:7px;height:7px;border-radius:50%;background:#9aa6c4;animation:blink 1.2s infinite}
.typing span:nth-child(2){animation-delay:.2s}
.typing span:nth-child(3){animation-delay:.4s}
@keyframes blink{0%,80%,100%{opacity:.3}40%{opacity:1}}
.chat-chips{display:flex;gap:8px;padding:10px 18px;background:#f6f8fc;border-top:1px solid #eef2f7;overflow-x:auto;flex-shrink:0;scrollbar-width:thin}
.chat-chips::-webkit-scrollbar{height:5px}
.chat-chips::-webkit-scrollbar-thumb{background:#c9d2e3;border-radius:4px}
.chip{white-space:nowrap;display:inline-flex;align-items:center;gap:6px;padding:8px 14px;border:1px solid #d8dce8;border-radius:999px;background:#fff;color:#334155;font-size:12px;font-weight:600;cursor:pointer;text-decoration:none;transition:all .18s;flex-shrink:0}
.chip:hover{background:#7c3aed;color:#fff;border-color:#7c3aed}
.chat-foot{display:flex;align-items:center;gap:9px;padding:12px 18px;border-top:1px solid #e2e8f0;flex-shrink:0;background:#fff}
.chat-foot input{flex:1;border:1px solid #d8dce8;border-radius:12px;padding:12px 15px;font-size:14px;font-family:inherit;outline:none;color:#0f172a;transition:border-color .2s}
.chat-foot input:focus{border-color:#7c3aed}
.chat-foot button{width:44px;height:44px;border:none;border-radius:12px;background:linear-gradient(135deg,#6d28d9,#7c3aed);color:#fff;font-size:16px;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:transform .2s,opacity .2s;flex-shrink:0}
.chat-foot button:hover{transform:scale(1.05)}
.chat-foot button:disabled{opacity:.5;cursor:not-allowed;transform:none}
.side-backdrop{display:none}
@media(max-width:820px){
  .chat-head .burger{display:block}
  .chat-side{position:fixed;z-index:60;top:64px;bottom:0;left:0;margin-left:-290px;box-shadow:0 0 40px rgba(15,23,42,0.3)}
  .chat-side.open{margin-left:0}
  .side-backdrop{display:block;position:fixed;inset:0;background:rgba(15,23,42,0.45);opacity:0;visibility:hidden;transition:opacity .25s,visibility .25s;z-index:55}
  .side-backdrop.open{opacity:1;visibility:visible}
  .chat-msgs{padding:14px}
}
</style>
</head>
<body>
<div class="chat-app">
    <header class="chat-head">
        <button class="burger" id="burgerBtn" title="Conversations"><i class="fas fa-bars"></i></button>
        <div class="logo"><i class="fas fa-robot"></i></div>
        <div class="titles">
            <h1>Hawwi AI Assistant</h1>
            <p><span class="dot"></span> Online &middot; answers from your live school data</p>
        </div>
        <a class="head-btn" href="index.php" id="dashLink"><i class="fas fa-th-large"></i><span>Dashboard</span></a>
        <button class="head-btn" onclick="newChat()" title="New conversation"><i class="fas fa-plus"></i></button>
    </header>

    <div class="chat-body">
        <div class="side-backdrop" id="sideBackdrop"></div>
        <aside class="chat-side" id="sideBar">
            <div class="side-new">
                <button onclick="newChat()"><i class="fas fa-plus"></i> New chat</button>
            </div>
            <div class="side-list" id="sideList"></div>
        </aside>

        <main class="chat-main">
            <div class="chat-msgs" id="msgList"></div>
            <div class="chat-chips" id="chipsRow"></div>
            <div class="chat-foot">
                <input id="msgInput" type="text" placeholder="Ask me anything about your school..." onkeydown="if(event.key==='Enter'){sendMsg();}" autocomplete="off">
                <button id="sendBtn" onclick="sendMsg()" title="Send"><i class="fas fa-paper-plane"></i></button>
            </div>
        </main>
    </div>
</div>

<script>
(function(){
    var API = 'api/ai_chat.php';
    var state = { chats: [], currentId: null, busy: false, home: 'index.php', first: '' };
    var msgList = document.getElementById('msgList');
    var chipsRow = document.getElementById('chipsRow');
    var sideList = document.getElementById('sideList');
    var input = document.getElementById('msgInput');
    var sendBtn = document.getElementById('sendBtn');
    var sideBar = document.getElementById('sideBar');
    var backdrop = document.getElementById('sideBackdrop');
    var dashLink = document.getElementById('dashLink');

    function esc(s){ s=String(s==null?'':s); return s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
    function fmtTime(ts){
        if(!ts) return '';
        var d = new Date(ts.replace(' ', 'T') + 'Z');
        if (isNaN(d)) { d = new Date(ts); }
        var diff = (Date.now() - d.getTime()) / 1000;
        if (diff < 60) return 'just now';
        if (diff < 3600) return Math.floor(diff/60) + 'm ago';
        if (diff < 86400) return Math.floor(diff/3600) + 'h ago';
        return d.toLocaleDateString(undefined, {month:'short', day:'numeric'});
    }
    function portalDir(){ return state.home.replace(/[^/]*$/, ''); }
    function setBusy(b){
        state.busy = b;
        sendBtn.disabled = b;
        input.disabled = b;
        if(!b) input.focus();
    }
    function addMsg(text, sender, ts){
        var div = document.createElement('div');
        div.className = 'msg ' + sender;
        var inner = '';
        if (sender !== 'user') inner += '<div class="m-av"><i class="fas fa-robot"></i></div>';
        inner += '<div><div class="m-bub">' + esc(text) + '</div>' +
                 (ts ? '<div class="m-time">' + esc(fmtTime(ts)) + '</div>' : '') + '</div>';
        div.innerHTML = inner;
        msgList.appendChild(div);
        scrollBottom();
    }
    function setTyping(on){
        var t = document.getElementById('typingRow');
        if (t) t.remove();
        if (!on) return;
        var div = document.createElement('div');
        div.className = 'msg bot';
        div.id = 'typingRow';
        div.innerHTML = '<div class="m-av"><i class="fas fa-robot"></i></div><div><div class="m-bub typing"><span></span><span></span><span></span></div></div>';
        msgList.appendChild(div);
        scrollBottom();
    }
    function scrollBottom(){ msgList.scrollTop = msgList.scrollHeight; }
    function renderChips(chips){
        chipsRow.innerHTML = '';
        if (!chips || !chips.length) return;
        var dir = portalDir();
        for (var i=0;i<chips.length;i++){
            var c = chips[i];
            var el;
            if (c.ask) {
                el = document.createElement('button');
                el.className = 'chip';
                (function(q){ el.onclick = function(){ ask(q); }; })(c.ask);
            } else {
                el = document.createElement('a');
                el.className = 'chip';
                el.href = c.url ? c.url : (c.page.charAt(0) === '/' ? c.page : dir + c.page);
                el.target = '_top';
                el.title = 'Open ' + c.label;
            }
            el.innerHTML = (c.icon ? '<i class="fas ' + c.icon + '"></i>' : '') + '<span>' + esc(c.label) + '</span>';
            chipsRow.appendChild(el);
        }
    }
    function renderSidebar(){
        sideList.innerHTML = '';
        if (!state.chats.length) {
            sideList.innerHTML = '<div class="side-empty">No conversations yet.<br>Start a new chat!</div>';
            return;
        }
        for (var i=0;i<state.chats.length;i++){
            var c = state.chats[i];
            var div = document.createElement('div');
            div.className = 'side-item' + (c.id === state.currentId ? ' active' : '');
            div.innerHTML =
                '<div class="si-title">' + esc(c.title) + '</div>' +
                '<div class="si-meta">' + esc(c.last || '') + ' &middot; ' + esc(fmtTime(c.updated_at)) + '</div>' +
                '<button class="si-del" title="Delete chat"><i class="fas fa-trash"></i></button>';
            div.addEventListener('click', function(e){
                if (e.target.closest('.si-del')) return;
                openChat(parseInt(this.getAttribute('data-id')));
            });
            div.setAttribute('data-id', c.id);
            div.querySelector('.si-del').addEventListener('click', function(e){
                e.stopPropagation();
                delChat(parseInt(this.closest('.side-item').getAttribute('data-id')));
            });
            sideList.appendChild(div);
        }
    }
    function refreshSidebar(cb){
        fetch(API + '?action=list').then(function(r){ return r.json(); }).then(function(d){
            if (d.ok) state.chats = d.chats;
            renderSidebar();
            if (cb) cb();
        }).catch(function(){});
    }
    function selectChat(id){
        state.currentId = id;
        renderSidebar();
        closeSide();
    }
    function openChat(id){
        selectChat(id);
        msgList.innerHTML = '';
        chipsRow.innerHTML = '';
        setTyping(true);
        fetch(API + '?action=history&id=' + id).then(function(r){ return r.json(); }).then(function(d){
            setTyping(false);
            if (!d.ok) { addMsg('Could not load this conversation.', 'bot'); return; }
            var ms = d.messages || [];
            if (!ms.length) { addMsg('This conversation is empty. Ask me anything!', 'bot'); return; }
            for (var i=0;i<ms.length;i++) addMsg(ms[i].message, ms[i].sender, ms[i].created_at);
        }).catch(function(){ setTyping(false); addMsg('Network error - could not load the conversation.', 'bot'); });
    }
    function newChat(){
        if (state.busy) return;
        setBusy(true);
        msgList.innerHTML = '';
        chipsRow.innerHTML = '';
        addMsg('Hi! I\'m Hawwi AI - starting a new chat for you…', 'bot');
        setTyping(true);
        var form = new URLSearchParams();
        form.append('action', 'create');
        fetch(API + '?action=create', {method:'POST', body: form}).then(function(r){ return r.json(); }).then(function(d){
            setTyping(false);
            if (!d.ok) { addMsg(d.error || 'Could not start a new chat.', 'bot'); setBusy(false); return; }
            state.home = d.home || state.home;
            dashLink.href = d.home || 'index.php';
            state.first = d.first || '';
            selectChat(d.chat.id);
            addMsg(d.reply, 'bot');
            renderChips(d.chips);
            refreshSidebar();
            setBusy(false);
        }).catch(function(){
            setTyping(false);
            addMsg('Network error - could not reach the assistant. Please try again.', 'bot');
            setBusy(false);
        });
    }
    function sendMsg(){
        if (state.busy) return;
        var q = input.value.trim();
        if (!q) return;
        if (!state.currentId) { newChat(); return; }
        setBusy(true);
        input.value = '';
        addMsg(q, 'user');
        setTyping(true);
        var form = new URLSearchParams();
        form.append('action', 'send');
        form.append('id', state.currentId);
        form.append('message', q);
        fetch(API + '?action=send&id=' + state.currentId, {method:'POST', body: form}).then(function(r){ return r.json(); }).then(function(d){
            setTyping(false);
            if (!d.ok) {
                addMsg(d.error || 'Sorry, I could not get an answer right now.', 'bot');
                setBusy(false);
                return;
            }
            state.home = d.home || state.home;
            dashLink.href = d.home || 'index.php';
            addMsg(d.reply, 'bot');
            renderChips(d.chips);
            refreshSidebar();
            setBusy(false);
        }).catch(function(){
            setTyping(false);
            addMsg('Network error - could not reach the assistant. Please try again.', 'bot');
            setBusy(false);
        });
    }
    function ask(q){
        input.value = q;
        sendMsg();
    }
    function delChat(id){
        if (!confirm('Delete this conversation?')) return;
        var form = new URLSearchParams();
        form.append('action', 'delete');
        form.append('id', id);
        fetch(API + '?action=delete&id=' + id, {method:'POST', body: form}).then(function(r){ return r.json(); }).then(function(d){
            refreshSidebar(function(){
                if (state.currentId === id) {
                    state.currentId = null;
                    if (state.chats.length) openChat(state.chats[0].id);
                    else { msgList.innerHTML=''; chipsRow.innerHTML=''; newChat(); }
                }
            });
        });
    }
    function closeSide(){ sideBar.classList.remove('open'); backdrop.classList.remove('open'); }
    document.getElementById('burgerBtn').addEventListener('click', function(){
        var open = sideBar.classList.toggle('open');
        backdrop.classList.toggle('open', open);
    });
    backdrop.addEventListener('click', closeSide);

    // Boot: load conversations; create one if none exist.
    refreshSidebar(function(){
        if (state.chats.length) openChat(state.chats[0].id);
        else newChat();
    });

    window.sendMsg = sendMsg;
    window.newChat = newChat;
    window.openChat = openChat;
})();
</script>
</body>
</html>
