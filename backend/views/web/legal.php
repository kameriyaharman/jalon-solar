<section><div class="container" style="max-width:800px">
<?php if ($kind === 'privacy'): ?>
<h1 class="h2">Privacy policy</h1>
<p>Jalon Solar Energy collects your name, mobile number, address and product details to process orders, register warranties, and provide service. Warranty registrations include an installation video recorded by your installer, which is used only to verify the installation.</p>
<p>We send order, warranty and service updates on WhatsApp / SMS to the number you provide. We do not sell your data. You can ask us to delete your account by writing to <?= e(setting('company_email')) ?>.</p>
<?php else: ?>
<h1 class="h2">Terms &amp; conditions</h1>
<p>Prices include GST unless stated. Delivery charges depend on pincode. Warranty is as per company warranty policy and starts from the verified installation date. Warranty registration requires the mandatory installation checklist (ACDB, DCDB, voltage protector, DC MCB on battery, earthing kit) and an installation video of at least 1 minute.</p>
<p>Final text to be provided by the company.</p>
<?php endif ?>
</div></section>
