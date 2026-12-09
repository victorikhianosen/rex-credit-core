// Asks, as the applicant fills in a loan form, whether the phone, BVN or NIN would be refused because it belongs
// to another customer, so they do not write the whole form first. The server still decides on submit.
(function () {
    var NAMES = {
        phone: ['phone', 'mobile', 'mobile_number', 'official_phone_1'],
        bvn: ['bvn', 'rep_bvn'],
        nin: ['nin'],
    };
    var url = (document.querySelector('meta[name="quick-form-check-url"]') || {}).content || '/loans/check-contact';

    function token() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        var input = document.querySelector('input[name="_token"]');
        return meta ? meta.content : input ? input.value : '';
    }

    function field(kind) {
        for (var i = 0; i < NAMES[kind].length; i++) {
            var el = document.querySelector('[name="' + NAMES[kind][i] + '"]');
            if (el) return el;
        }
        return null;
    }

    function show(el, message) {
        var note = el.parentNode.querySelector('.qf-check-msg');
        if (!message) { if (note) note.remove(); return; }
        if (!note) {
            note = document.createElement('p');
            note.className = 'qf-check-msg';
            note.style.cssText = 'color:#b91c1c;font-size:12px;margin-top:4px;';
            el.insertAdjacentElement('afterend', note);
        }
        note.textContent = message;
    }

    function check(changed) {
        var body = {};
        Object.keys(NAMES).forEach(function (kind) {
            var el = field(kind);
            var value = el ? String(el.value || '').replace(/\s+/g, '') : '';
            if (value.length >= (kind === 'phone' ? 10 : 11)) body[kind] = value;
        });
        if (!Object.keys(body).length) return;

        fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token() },
            body: JSON.stringify(body),
        }).then(function (r) { return r.json(); }).then(function (r) {
            Object.keys(NAMES).forEach(function (kind) { var el = field(kind); if (el) show(el, null); });
            if (!r.ok && r.field && field(r.field)) show(field(r.field), r.message);
        }).catch(function () { /* the server check on submit still applies */ });
    }

    document.addEventListener('focusout', function (e) {
        var name = e.target && e.target.name;
        if (name && Object.keys(NAMES).some(function (k) { return NAMES[k].indexOf(name) !== -1; })) check(name);
    });
})();
