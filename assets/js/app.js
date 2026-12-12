// زرار "نسخ" على بلوكات الكود
document.querySelectorAll('.prose pre').forEach(function (block) {
    var button = document.createElement('button');
    button.type = 'button';
    button.className = 'copy-btn';
    button.textContent = 'نسخ';

    button.addEventListener('click', function () {
        var code = block.querySelector('code');
        var text = code ? code.innerText : block.innerText;

        navigator.clipboard.writeText(text).then(function () {
            button.textContent = 'اتنسخ ✓';
            setTimeout(function () { button.textContent = 'نسخ'; }, 1600);
        });
    });

    block.appendChild(button);
});

// ===== المساعد الذكي: الشات والصفحة والويدجت =====
document.querySelectorAll('[data-ai-chat]').forEach(function (root) {
    var form = root.querySelector('[data-ai-form]');
    var log = root.querySelector('[data-ai-log]');
    var input = form ? form.querySelector('input[name="question"]') : null;
    if (!form || !log || !input) { return; }

    function addMessage(text, kind, sources, sourcesLabel) {
        var wrap = document.createElement('div');
        wrap.className = 'ai-msg ai-msg--' + kind;
        var p = document.createElement('p');
        p.textContent = text;
        wrap.appendChild(p);
        if (sources && sources.length) {
            var list = document.createElement('div');
            list.className = 'ai-msg__sources';
            var label = document.createElement('span');
            label.textContent = (sourcesLabel || 'من الدروس:') + ' ';
            list.appendChild(label);
            sources.forEach(function (s, i) {
                if (i) { list.appendChild(document.createTextNode(' · ')); }
                var a = document.createElement('a');
                a.href = s.url;
                a.textContent = s.title;
                list.appendChild(a);
            });
            wrap.appendChild(list);
        }
        log.appendChild(wrap);
        log.scrollTop = log.scrollHeight;
        return wrap;
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        var question = input.value.trim();
        if (question.length < 3) { return; }

        addMessage(question, 'user');
        input.value = '';
        var pending = addMessage('بفكر في الإجابة...', 'bot ai-msg--pending');

        var data = new FormData(form);
        data.set('question', question);

        fetch(form.action, { method: 'POST', body: data, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                pending.remove();
                if (res.ok) {
                    addMessage(res.answer, 'bot', res.sources, res.sources_label);
                } else {
                    addMessage(res.message || 'حصلت مشكلة مؤقتة. جرّبي تاني.', 'bot ai-msg--error', res.sources, res.sources_label);
                }
            })
            .catch(function () {
                pending.remove();
                addMessage('مش قادر أوصل للسيرفر. اتأكدي من الاتصال وجرّبي تاني.', 'bot ai-msg--error');
            });
    });
});

// زر فتح وقفل ويدجت المساعد
document.querySelectorAll('[data-ai-toggle]').forEach(function (btn) {
    var panel = document.getElementById(btn.getAttribute('aria-controls'));
    if (!panel) { return; }
    btn.addEventListener('click', function () {
        var open = panel.hasAttribute('hidden');
        if (open) { panel.removeAttribute('hidden'); } else { panel.setAttribute('hidden', ''); }
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) {
            var input = panel.querySelector('input[name="question"]');
            if (input) { input.focus(); }
        }
    });
    var close = panel.querySelector('[data-ai-close]');
    if (close) {
        close.addEventListener('click', function () {
            panel.setAttribute('hidden', '');
            btn.setAttribute('aria-expanded', 'false');
        });
    }
});
