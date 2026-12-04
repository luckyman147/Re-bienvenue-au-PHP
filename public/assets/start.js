(function () {
    'use strict';

    var MESSAGES = {
        fr: {
            connecting: 'Connexion au serveur…',
            waking: 'Le serveur se réveille, merci de patienter…',
            database: 'Démarrage de la base de données…',
            slow: 'Le démarrage prend plus de temps que prévu, nous continuons…',
            ready: 'Serveur prêt, redirection…'
        },
        en: {
            connecting: 'Connecting to the server…',
            waking: 'The server is waking up, please wait…',
            database: 'Starting the database…',
            slow: 'Startup is taking longer than expected, still trying…',
            ready: 'Server ready, redirecting…'
        }
    };
    var SLOW_AFTER_MS = 20000;
    var RETRY_MS = 2000;
    var REQUEST_TIMEOUT_MS = 8000;

    var card = document.querySelector('.start-card');
    var stateEl = document.getElementById('start-state');
    var buttons = document.querySelectorAll('[data-lang]');
    var startedAt = Date.now();
    var lastKey = 'connecting';
    var lang = readLang();

    function readLang() {
        try {
            var saved = window.localStorage.getItem('schuman_lang');
            if (saved === 'fr' || saved === 'en') { return saved; }
        } catch (e) { /* storage unavailable */ }
        return (navigator.language || 'fr').slice(0, 2) === 'en' ? 'en' : 'fr';
    }

    function render(key) {
        lastKey = key;
        document.documentElement.lang = lang;
        stateEl.textContent = MESSAGES[lang][key];
        buttons.forEach(function (b) { b.classList.toggle('on', b.dataset.lang === lang); });
    }

    buttons.forEach(function (b) {
        b.addEventListener('click', function () {
            lang = b.dataset.lang;
            try { window.localStorage.setItem('schuman_lang', lang); } catch (e) { /* ignore */ }
            render(lastKey);
        });
    });

    function failureKey(isDatabaseDown) {
        if (Date.now() - startedAt > SLOW_AFTER_MS) { return 'slow'; }
        return isDatabaseDown ? 'database' : 'waking';
    }

    function check() {
        var controller = new AbortController();
        var timer = setTimeout(function () { controller.abort(); }, REQUEST_TIMEOUT_MS);
        fetch('/health', { cache: 'no-store', signal: controller.signal })
            .then(function (res) {
                clearTimeout(timer);
                if (res.ok) { return onReady(); }
                render(failureKey(res.status === 503));
                setTimeout(check, RETRY_MS);
            })
            .catch(function () {
                clearTimeout(timer);
                render(failureKey(false));
                setTimeout(check, RETRY_MS);
            });
    }

    function onReady() {
        card.classList.add('is-ready');
        render('ready');
        setTimeout(function () {
            window.location.replace('/lang?to=' + lang + '&back=/accueil');
        }, 600);
    }

    render('connecting');
    check();
}());
