(function () {
    var select = document.getElementById('payment-method');
    if (!select || select.querySelector('option[value="on_account"]')) return;
    var option = document.createElement('option');
    option.value = 'on_account';
    option.textContent = 'A prazo';
    select.appendChild(option);
}());

(function () {
    document.querySelectorAll('.item-quantity').forEach(function (input) {
        var value = Number(input.value);
        if (!Number.isFinite(value)) return;
        if (Number.isInteger(value)) {
            input.value = String(value);
            input.step = '1';
            input.min = '1';
        }
    });
}());
