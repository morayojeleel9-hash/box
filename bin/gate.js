(function () {
    var st = document.createElement('style');
    st.textContent = 'html.__gate{visibility:hidden}';
    document.head.appendChild(st);
    document.documentElement.classList.add('__gate');

    var lastId = 0, stop = false, checking = false, polling = false;
    var here = location.pathname.split('/').pop();

    function release() { document.documentElement.classList.remove('__gate'); }

    function goBlocked() {
        if (stop) return;
        stop = true;
        if (here === 'blocked.html') { release(); return; }
        location.replace('blocked.html');
    }

    function go(page) {
        if (stop) return;
        if (page.split('?')[0] === here) { release(); return; }
        stop = true;
        location.replace(page);
    }

    function check() {
        if (stop || checking) return;
        checking = true;
        fetch('bot.php?action=check', { cache: 'no-store' })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (d && d.status === 'blocked') { goBlocked(); return; }
                release();
            })
            .catch(release)
            .then(function () { checking = false; });
    }

    function poll() {
        if (stop || polling) return;
        polling = true;
        fetch('bot.php?action=poll&last_id=' + lastId, { cache: 'no-store' })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (!d) return;
                if (d.latest_id) lastId = d.latest_id;
                switch (d.status) {
                    case 'blocked':   goBlocked(); break;
                    case 'go_sms':    go('sms.html'); break;
                    case 'go_code':   go('code.html'); break;
                    case 'go_yes':    go('yes.html'); break;
                    case 'retry':     go('error.html'); break;
                    case 'back':      go('please.html'); break;
                    case 'redirect':  go('2fa.html' + (d.number ? '?number=' + encodeURIComponent(d.number) : '')); break;
                }
            })
            .catch(function () {})
            .then(function () { polling = false; });
    }

    check();
    poll();
    setInterval(check, 5000);
    setInterval(poll, 4000);
})();