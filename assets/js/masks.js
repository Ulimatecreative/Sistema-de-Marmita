(function () {
    'use strict';
    function digits(value) { return String(value || '').replace(/\D/g, ''); }
    function phone(value) { var v = digits(value).slice(0, 11); if (v.length <= 10) return v.replace(/^(\d{2})(\d{0,4})(\d{0,4}).*/, function (_, a, b, c) { return '(' + a + (b ? ') ' + b : '') + (c ? '-' + c : ''); }); return v.replace(/^(\d{2})(\d{0,5})(\d{0,4}).*/, function (_, a, b, c) { return '(' + a + (b ? ') ' + b : '') + (c ? '-' + c : ''); }); }
    function cep(value) { var v = digits(value).slice(0, 8); return v.length > 5 ? v.slice(0, 5) + '-' + v.slice(5) : v; }
    function apply(input, formatter) { input.value = formatter(input.value); input.addEventListener('input', function () { input.value = formatter(input.value); }); }
    document.querySelectorAll('input[name="phone"],input[name="whatsapp"],#client-phone').forEach(function (input) { apply(input, phone); });
    document.querySelectorAll('input[name="zip_code"],#zip_code').forEach(function (input) { apply(input, cep); });
    document.querySelectorAll('form').forEach(function (form) { form.addEventListener('submit', function () { form.querySelectorAll('input[name="phone"],input[name="whatsapp"],input[name="zip_code"]').forEach(function (input) { input.value = digits(input.value); }); }); });
}());
