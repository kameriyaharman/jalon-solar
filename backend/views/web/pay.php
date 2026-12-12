<section><div class="container center" style="max-width:520px">
  <div class="panel"><h2>Pay <?= money($o['total']) ?></h2><p class="mut">Order <?= e($o['order_no']) ?></p>
  <button class="btn btn-g btn-block" id="rzpBtn">Pay securely</button>
  <form id="rzpForm" method="post" action="/pay/<?= e($o['order_no']) ?>/verify"><?= csrf_field() ?><input type="hidden" name="razorpay_payment_id"><input type="hidden" name="razorpay_signature"></form>
  <p class="small mut"><a href="/account/orders?id=<?= $o['id'] ?>">Pay later / view order</a></p></div>
</div></section>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
document.getElementById('rzpBtn').onclick = function () {
  fetch('/api/payments/razorpay/order', {method: 'POST', headers: {'Content-Type': 'application/json'}, credentials: 'same-origin', body: JSON.stringify({order_id: <?= (int)$o['id'] ?>})}).then(r => r.json()).then(j => {
    if (!j.ok) { alert(j.error || 'Payment not available'); return; }
    const f = document.getElementById('rzpForm');
    new Razorpay({key: j.key_id, amount: j.amount, currency: 'INR', name: 'Jalon Solar Energy', order_id: j.razorpay_order_id, prefill: {contact: <?= json_encode($user['mobile']) ?>, name: <?= json_encode($user['name'] ?? '') ?>}, theme: {color: '#15803d'},
      handler: r => { f.razorpay_payment_id.value = r.razorpay_payment_id; f.razorpay_signature.value = r.razorpay_signature; f.submit(); }}).open();
  });
};
</script>
