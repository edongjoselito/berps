<?php
$isLocked = $state['is_locked'];
$isTrial = $state['status'] === 'trial';
$canPay = $isOwner && $monthlyPrice > 0;
$accessEnds = date('F j, Y', strtotime((string) $state['access_ends_at']));
$daysLeft = $state['days_left'] . ' day' . ($state['days_left'] === 1 ? '' : 's');

if ($isLocked) {
    $heading = $state['had_subscription'] ? 'Your subscription has ended' : 'Your free trial has ended';
    $intro = $isOwner
        ? 'Access ended on ' . $accessEnds . '. Your data is safe. Subscribe to unlock your workspace again.'
        : 'Access ended on ' . $accessEnds . '. Please ask your workspace owner to subscribe. Your data is safe.';
} elseif ($isTrial) {
    $heading = $daysLeft . ' left in your free trial';
    $intro = 'Your trial runs until ' . $accessEnds . '. If you subscribe now, you keep your remaining trial days.';
} else {
    $heading = 'Your subscription is active';
    $intro = 'You have access until ' . $accessEnds . '. Paying again adds another month.';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php include_once APPPATH . 'views/includes/page-experience.php'; ?>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Subscription - BERPS</title>
    <link rel="icon" type="image/png" href="<?= base_url('assets/images/logo-sm1.png'); ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/fonts.css'); ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/berps-design-system.css'); ?>?v=20260722-5">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        [hidden] { display: none !important; }
        body { min-height: 100vh; background: var(--berps-surface-soft); color: var(--berps-text); font-family: var(--font-primary, Montserrat, Segoe UI, Arial, sans-serif); line-height: 1.6; }
        .sub-bar { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 12px clamp(20px, 4vw, 56px); border-bottom: 1px solid var(--berps-border); background: var(--berps-surface); }
        .sub-brand { display: flex; align-items: center; gap: 12px; color: var(--berps-primary); font-size: 22px; font-weight: 700; }
        .sub-brand img { width: 40px; height: 40px; }
        .sub-links { display: flex; gap: 20px; }
        .sub-links a { color: var(--berps-text-muted); font-weight: 600; text-decoration: none; }
        .sub-links a:hover { color: var(--berps-primary); }
        .sub-main { width: 100%; max-width: 560px; margin: 0 auto; padding: 48px 20px 64px; }
        .sub-main h1 { margin-bottom: 8px; font-size: clamp(24px, 5vw, 30px); font-weight: 700; line-height: 1.25; }
        .sub-intro { margin-bottom: 28px; color: var(--berps-text-muted); }
        .sub-plan { padding: 28px; border: 1px solid var(--berps-border); border-radius: var(--berps-radius-lg); background: var(--berps-surface); box-shadow: var(--berps-shadow-sm); }
        .sub-price { margin-bottom: 16px; font-size: 32px; font-weight: 700; }
        .sub-price small { color: var(--berps-text-muted); font-size: 15px; font-weight: 500; }
        .sub-plan ul { margin: 0 0 24px 20px; }
        .sub-plan li { margin-bottom: 4px; }
        .sub-btn { width: 100%; padding: 14px; border: 0; border-radius: var(--berps-radius-md); background: var(--berps-primary); color: #fff; font: inherit; font-weight: 700; cursor: pointer; }
        .sub-btn:hover { background: var(--berps-primary-hover); }
        .sub-btn:disabled { opacity: .65; cursor: default; }
        a.sub-btn { display: block; margin-bottom: 20px; text-align: center; text-decoration: none; }
        .sub-payments { margin-top: 32px; }
        .sub-payments h2 { margin-bottom: 8px; font-size: 18px; }
        .sub-payment { display: flex; justify-content: space-between; gap: 16px; padding: 12px 0; border-top: 1px solid var(--berps-border); }
        .sub-payment strong { white-space: nowrap; }
        .sub-payment .sub-muted { overflow-wrap: anywhere; }
        .sub-message { margin-top: 16px; padding: 12px 14px; border-radius: var(--berps-radius-md); background: var(--berps-danger-soft); color: var(--berps-danger); }
        .sub-qr { text-align: center; }
        .sub-qr img { width: min(280px, 100%); margin: 16px auto; display: block; }
        .sub-muted { color: var(--berps-text-muted); font-size: 14px; }
    </style>
</head>

<body>
    <header class="sub-bar">
        <div class="sub-brand"><img src="<?= base_url('assets/images/logo-sm1.png'); ?>" alt=""> BERPS</div>
        <nav class="sub-links">
            <?php if (!$isLocked): ?><a href="<?= site_url('login'); ?>">Back to dashboard</a><?php endif; ?>
            <a href="<?= site_url('login/logout'); ?>">Log out</a>
        </nav>
    </header>

    <main class="sub-main">
        <h1><?= htmlspecialchars($heading, ENT_QUOTES, 'UTF-8'); ?></h1>
        <p class="sub-intro"><?= htmlspecialchars($intro, ENT_QUOTES, 'UTF-8'); ?></p>

        <?php if ($state['status'] === 'subscribed'): ?>
        <a class="sub-btn" href="<?= site_url('login'); ?>">Go to dashboard</a>
        <?php endif; ?>

        <?php if ($isOwner): ?>
        <section class="sub-plan">
            <div id="planView">
                <?php if ($monthlyPrice > 0): ?>
                <div class="sub-price">&#8369;<?= number_format($monthlyPrice, 2); ?> <small>per month</small></div>
                <?php endif; ?>
                <?php if ($features): ?>
                <ul>
                    <?php foreach ($features as $feature): ?>
                    <li><?= htmlspecialchars((string) $feature, ENT_QUOTES, 'UTF-8'); ?></li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
                <?php if ($canPay): ?>
                <button type="button" class="sub-btn" id="payBtn">Pay with QR Ph</button>
                <p class="sub-muted" style="margin-top: 12px;">One payment covers one month. It does not renew automatically.</p>
                <?php else: ?>
                <p>To subscribe, please contact <a href="mailto:support@berps.online">support@berps.online</a>.</p>
                <?php endif; ?>
                <div class="sub-message" id="payError" role="alert" hidden></div>
            </div>

            <div class="sub-qr" id="qrView" aria-live="polite" hidden>
                <strong>Scan to pay &#8369;<span id="qrAmount"></span></strong>
                <img id="qrImage" alt="QR Ph payment code">
                <p id="qrStatus">Waiting for your payment&hellip;</p>
                <p class="sub-muted">Open your bank or e-wallet app and scan this code. Keep this page open and your access will update once the payment is confirmed.</p>
            </div>
        </section>
        <?php endif; ?>

        <?php if ($payments): ?>
        <section class="sub-payments">
            <h2>Payments received</h2>
            <?php foreach ($payments as $payment): ?>
            <div class="sub-payment">
                <div>
                    <div><?= date('F j, Y g:i A', strtotime((string) $payment->paid_at)); ?></div>
                    <div class="sub-muted">Ref: <?= htmlspecialchars((string) ($payment->paymongo_payment_id ?: 'OP-' . $payment->id), ENT_QUOTES, 'UTF-8'); ?></div>
                </div>
                <strong>&#8369;<?= number_format((float) $payment->amount, 2); ?></strong>
            </div>
            <?php endforeach; ?>
        </section>
        <?php endif; ?>
    </main>

    <?php if ($canPay): ?>
    <script>
        (function () {
            const payBtn = document.getElementById('payBtn');
            const payError = document.getElementById('payError');
            const qrStatus = document.getElementById('qrStatus');

            function pollStatus(paymentId) {
                setTimeout(async function () {
                    try {
                        const response = await fetch(<?= json_encode(site_url('PayMongo/status')); ?> + '/' + paymentId, { cache: 'no-store' });
                        const data = await response.json();
                        if (data.ok && data.status === 'paid') {
                            qrStatus.textContent = 'Payment received. Updating your access…';
                            window.location.href = <?= json_encode(site_url('Subscription')); ?>;
                            return;
                        }
                        if (data.ok && data.status === 'failed') {
                            qrStatus.textContent = 'The payment did not go through. Reload this page to try again.';
                            return;
                        }
                    } catch (error) {
                        // Connection hiccup: keep checking.
                    }
                    pollStatus(paymentId);
                }, 4000);
            }

            payBtn.addEventListener('click', async function () {
                payBtn.disabled = true;
                payBtn.textContent = 'Preparing QR code…';
                payError.hidden = true;

                let message = 'Could not start the payment. Please try again.';
                try {
                    const response = await fetch(<?= json_encode(site_url('PayMongo/createSubscriptionCheckout')); ?>, { method: 'POST' });
                    const data = await response.json();
                    if (data.ok) {
                        document.getElementById('qrImage').src = data.qr_code_url;
                        document.getElementById('qrAmount').textContent = Number(data.amount).toLocaleString('en-PH', { minimumFractionDigits: 2 });
                        document.getElementById('planView').hidden = true;
                        document.getElementById('qrView').hidden = false;
                        pollStatus(data.online_payment_id);
                        return;
                    }
                    message = data.error || message;
                } catch (error) {
                    // Falls through to the message below.
                }

                payError.textContent = message;
                payError.hidden = false;
                payBtn.disabled = false;
                payBtn.textContent = 'Pay with QR Ph';
            });
        })();
    </script>
    <?php endif; ?>
</body>

</html>
