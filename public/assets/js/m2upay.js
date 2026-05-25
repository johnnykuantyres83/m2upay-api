var m2upay = {
  initPayment: function(encString, actionUrl, subService) {
    var holder = document.getElementById('m2upay');
    if (!holder) {
      holder = document.createElement('div');
      holder.id = 'm2upay';
      document.body.appendChild(holder);
    }

    var html = '';
    html += '<form action="" name="M2UPayment" id="M2UPayment" target="M2UPayment" method="post" onsubmit="return false;">';
    html += '<input type="hidden" name="q" value="" id="m2upay-q">';
    html += '<input type="hidden" name="i" value="OT" id="m2upay-i">';
    html += '</form>';

    holder.innerHTML = html;

    document.getElementById('m2upay-q').value = encString;
    document.getElementById('m2upay-i').value = subService || 'OT';

    document.M2UPayment.target = 'M2UPayment';
    document.M2UPayment.action = actionUrl;

    window.open('about:blank', 'M2UPayment', 'width=420,height=520,resizable=yes,scrollbars=yes');
    document.M2UPayment.submit();

    holder.innerHTML = '';
  }
};
