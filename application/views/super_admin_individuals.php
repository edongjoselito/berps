<?php
$individuals = isset($individuals) && is_array($individuals) ? $individuals : array();
$activeCount = 0;
$pendingCount = 0;

foreach ($individuals as $individual) {
    $status = strtolower(trim((string) ($individual->acctStat ?? '')));
    if ($status === 'active') {
        $activeCount++;
    } else {
        $pendingCount++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<?php include('includes/head.php'); ?>

<style>
    .individual-signups-page .signup-hero {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 18px;
        flex-wrap: wrap;
        margin: 24px 0 20px;
        padding: 26px;
        border-radius: 16px;
        color: #fff;
        background: linear-gradient(135deg, #172554, #1d4ed8);
        box-shadow: 0 16px 34px rgba(29, 78, 216, .18);
    }
    .individual-signups-page .signup-hero h1 { margin: 0 0 6px; color: #fff; font-size: 1.8rem; font-weight: 800; }
    .individual-signups-page .signup-hero p { margin: 0; color: rgba(255,255,255,.78); }
    .individual-signups-page .signup-summary { display: flex; gap: 10px; flex-wrap: wrap; }
    .individual-signups-page .summary-pill { min-width: 104px; padding: 10px 14px; border: 1px solid rgba(255,255,255,.2); border-radius: 12px; background: rgba(255,255,255,.1); }
    .individual-signups-page .summary-pill strong { display: block; font-size: 1.25rem; }
    .individual-signups-page .summary-pill span { color: rgba(255,255,255,.72); font-size: .75rem; }
    .individual-signups-page .panel { overflow: hidden; border: 1px solid #e5e7eb; border-radius: 14px; background: #fff; box-shadow: 0 10px 28px rgba(15,23,42,.05); }
    .individual-signups-page .panel-head { display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap; padding: 20px; border-bottom: 1px solid #eef2f7; }
    .individual-signups-page .search-box { position: relative; width: min(100%, 330px); }
    .individual-signups-page .search-box i { position: absolute; top: 50%; left: 13px; transform: translateY(-50%); color: #94a3b8; }
    .individual-signups-page .search-box input { padding-left: 38px; }
    .individual-signups-page .identity-name { color: #111827; font-weight: 700; }
    .individual-signups-page .identity-email, .individual-signups-page .workspace-meta { color: #64748b; font-size: .8rem; }
    .individual-signups-page .status-badge { display: inline-flex; align-items: center; gap: 5px; padding: 5px 9px; border-radius: 999px; font-size: .75rem; font-weight: 700; }
    .individual-signups-page .status-active { color: #166534; background: #dcfce7; }
    .individual-signups-page .status-pending { color: #92400e; background: #fef3c7; }
    .individual-signups-page .status-inactive { color: #991b1b; background: #fee2e2; }
    .individual-signups-page .empty-state { padding: 54px 20px; color: #64748b; text-align: center; }
    .individual-signups-page .empty-state i { display: block; margin-bottom: 8px; color: #cbd5e1; font-size: 2.5rem; }
    .individual-signups-page .settings-form { display: flex; align-items: flex-end; gap: 16px; flex-wrap: wrap; padding: 20px; }
    .individual-signups-page .settings-form .form-group { width: 200px; margin: 0; }
    @media (max-width: 767px) {
        .individual-signups-page .signup-hero { padding: 22px 18px; }
        .individual-signups-page .table-responsive table { min-width: 760px; }
    }
</style>

<body>
<div id="wrapper">
    <?php include('includes/top-nav-bar.php'); ?>
    <?php include('includes/sidebar.php'); ?>

    <div class="content-page">
        <div class="content">
            <div class="container-fluid individual-signups-page">
                <section class="signup-hero">
                    <div>
                        <h1>Individual Signups</h1>
                        <p>Public self-signups are kept here, separate from company accounts and their users.</p>
                    </div>
                    <div class="signup-summary">
                        <div class="summary-pill"><strong><?= number_format(count($individuals)); ?></strong><span>Total signups</span></div>
                        <div class="summary-pill"><strong><?= number_format($activeCount); ?></strong><span>Active</span></div>
                        <div class="summary-pill"><strong><?= number_format($pendingCount); ?></strong><span>Pending / inactive</span></div>
                    </div>
                </section>

                <section class="panel mb-3">
                    <div class="panel-head">
                        <div>
                            <h4 class="mb-1">Default Free Trial &amp; Price</h4>
                            <p class="text-muted mb-0">Used for everyone unless you set a different price or date for one account with Edit plan below. Trial days apply to new signups only. If the price is 0, accounts without their own price cannot pay online.</p>
                        </div>
                    </div>
                    <form class="settings-form" id="subscriptionSettingsForm">
                        <div class="form-group">
                            <label for="trialDays">Free trial (days)</label>
                            <input type="number" class="form-control" id="trialDays" name="trial_days" min="1" max="<?= Subscription_model::MAX_TRIAL_DAYS; ?>" step="1" value="<?= (int) $subscriptionSettings['trial_days']; ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="monthlyPrice">Price per month (PHP)</label>
                            <input type="number" class="form-control" id="monthlyPrice" name="monthly_price" min="0" max="1000000" step="0.01" value="<?= htmlspecialchars(number_format($subscriptionSettings['monthly_price'], 2, '.', ''), ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Save settings</button>
                    </form>
                </section>

                <section class="panel">
                    <div class="panel-head">
                        <div>
                            <h4 class="mb-1">Individual Accounts</h4>
                            <p class="text-muted mb-0">These accounts own one personal workspace and can manage users inside that workspace.</p>
                        </div>
                        <div class="search-box">
                            <i class="mdi mdi-magnify"></i>
                            <input type="search" id="individualSearch" class="form-control" placeholder="Search name or email">
                        </div>
                    </div>

                    <?php if (!empty($individuals)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0" id="individualsTable">
                            <thead class="thead-light">
                                <tr>
                                    <th>Individual</th>
                                    <th>Personal Workspace</th>
                                    <th>Signed Up</th>
                                    <th>Status</th>
                                    <th>Access</th>
                                    <th>Price / month</th>
                                    <th class="text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($individuals as $individual): ?>
                                <?php
                                $fullName = trim((string) ($individual->fName ?? '') . ' ' . (string) ($individual->lName ?? ''));
                                $email = trim((string) ($individual->email ?? $individual->username ?? ''));
                                $workspaceName = trim((string) ($individual->workspace_name ?? ''));
                                $status = strtolower(trim((string) ($individual->acctStat ?? 'pending')));
                                $statusClass = $status === 'active' ? 'status-active' : ($status === 'inactive' ? 'status-inactive' : 'status-pending');
                                $nextStatus = $status === 'active' ? 'inactive' : 'active';
                                $access = $individual->access;
                                $accessLabels = array('unlimited' => 'No limit', 'trial' => 'Free trial', 'subscribed' => 'Subscribed', 'expired' => 'Expired');
                                $accessClasses = array('unlimited' => 'status-active', 'trial' => 'status-pending', 'subscribed' => 'status-active', 'expired' => 'status-inactive');
                                $signupTimestamp = !empty($individual->signup_date) ? strtotime((string) $individual->signup_date) : false;
                                ?>
                                <tr data-search="<?= htmlspecialchars(strtolower($fullName . ' ' . $email . ' ' . $workspaceName), ENT_QUOTES, 'UTF-8'); ?>">
                                    <td>
                                        <div class="identity-name"><?= htmlspecialchars($fullName !== '' ? $fullName : $email, ENT_QUOTES, 'UTF-8'); ?></div>
                                        <div class="identity-email"><?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?></div>
                                    </td>
                                    <td>
                                        <div><?= htmlspecialchars($workspaceName !== '' ? $workspaceName : 'Legacy signup (workspace not assigned)', ENT_QUOTES, 'UTF-8'); ?></div>
                                        <div class="workspace-meta">Settings ID: <?= (int) ($individual->settingsID ?? 0); ?> · Package <?= htmlspecialchars((string) ($individual->package_id ?? '2'), ENT_QUOTES, 'UTF-8'); ?></div>
                                    </td>
                                    <td><?= $signupTimestamp ? htmlspecialchars(date('M j, Y g:i A', $signupTimestamp), ENT_QUOTES, 'UTF-8') : '—'; ?></td>
                                    <td><span class="status-badge <?= $statusClass; ?>"><?= htmlspecialchars(ucfirst($status !== '' ? $status : 'pending'), ENT_QUOTES, 'UTF-8'); ?></span></td>
                                    <td>
                                        <span class="status-badge <?= $accessClasses[$access['status']]; ?>"><?= $accessLabels[$access['status']]; ?></span>
                                        <?php if ($access['access_ends_at'] !== null): ?>
                                        <div class="workspace-meta"><?= $access['is_locked'] ? 'Ended' : 'Until'; ?> <?= date('M j, Y', strtotime($access['access_ends_at'])); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-nowrap">
                                        <?php $ownPrice = $individual->subscription_price; ?>
                                        <?php if ($access['status'] === 'unlimited'): ?>
                                        &mdash;
                                        <?php else: ?>
                                        &#8369;<?= number_format((float) ($ownPrice ?? $subscriptionSettings['monthly_price']), 2); ?>
                                        <div class="workspace-meta"><?= $ownPrice !== null ? 'Own price' : 'Default'; ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-right text-nowrap">
                                        <button type="button" class="btn btn-sm btn-outline-primary edit-individual-access"
                                            data-settings-id="<?= (int) ($individual->settingsID ?? 0); ?>"
                                            data-name="<?= htmlspecialchars($fullName !== '' ? $fullName : $email, ENT_QUOTES, 'UTF-8'); ?>"
                                            data-trial-ends="<?= htmlspecialchars(substr((string) $individual->trial_ends_at, 0, 10), ENT_QUOTES, 'UTF-8'); ?>"
                                            data-subscription-ends="<?= htmlspecialchars(substr((string) $individual->subscription_ends_at, 0, 10), ENT_QUOTES, 'UTF-8'); ?>"
                                            data-price="<?= htmlspecialchars((string) $individual->subscription_price, ENT_QUOTES, 'UTF-8'); ?>">
                                            Edit plan
                                        </button>
                                        <button type="button" class="btn btn-sm <?= $nextStatus === 'active' ? 'btn-success' : 'btn-outline-danger'; ?> update-individual-status" data-user-id="<?= (int) ($individual->user_id ?? 0); ?>" data-status="<?= $nextStatus; ?>">
                                            <?= $nextStatus === 'active' ? 'Activate' : 'Deactivate'; ?>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="empty-state"><i class="mdi mdi-account-search-outline"></i>No individual signups yet.</div>
                    <?php endif; ?>
                </section>

                <section class="panel mt-3">
                    <div class="panel-head">
                        <div>
                            <h4 class="mb-1">Subscription Payments</h4>
                            <p class="text-muted mb-0">Payments received online, newest first. Access is extended automatically.</p>
                        </div>
                    </div>
                    <?php if ($subscriptionPayments): ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0" id="subscriptionPaymentsTable">
                            <thead class="thead-light">
                                <tr><th>Paid</th><th>Individual</th><th>Reference</th><th class="text-right">Amount</th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($subscriptionPayments as $payment): ?>
                                <tr>
                                    <td><?= date('M j, Y g:i A', strtotime((string) $payment->paid_at)); ?></td>
                                    <td>
                                        <div class="identity-name"><?= htmlspecialchars((string) $payment->Customer, ENT_QUOTES, 'UTF-8'); ?></div>
                                        <div class="workspace-meta">Settings ID: <?= (int) $payment->settingsID; ?></div>
                                    </td>
                                    <td><?= htmlspecialchars((string) ($payment->paymongo_payment_id ?: 'OP-' . $payment->id), ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td class="text-right">&#8369;<?= number_format((float) $payment->amount, 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="empty-state">No subscription payments yet.</div>
                    <?php endif; ?>
                </section>
            </div>
        </div>
        <?php include('includes/footer.php'); ?>
    </div>
</div>

<div class="modal fade" id="accessModal" tabindex="-1" role="dialog" aria-labelledby="accessModalTitle" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form class="modal-content" id="accessForm">
            <div class="modal-header">
                <h5 class="modal-title" id="accessModalTitle">Edit plan</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="settingsID" id="accessSettingsID">
                <div class="form-group">
                    <label for="accessTrialEnds">Free trial ends on</label>
                    <input type="date" class="form-control" name="trial_ends_on" id="accessTrialEnds">
                </div>
                <div class="form-group">
                    <label for="accessSubscriptionEnds">Subscription ends on</label>
                    <input type="date" class="form-control" name="subscription_ends_on" id="accessSubscriptionEnds">
                </div>
                <p class="text-muted">The workspace stays open until the later date. Leave both empty for access with no limit.</p>
                <div class="form-group mb-0">
                    <label for="accessPrice">Price per month for this account (PHP)</label>
                    <input type="number" class="form-control" name="subscription_price" id="accessPrice" min="1" max="1000000" step="0.01" placeholder="Default: <?= htmlspecialchars(number_format($subscriptionSettings['monthly_price'], 2), ENT_QUOTES, 'UTF-8'); ?>">
                    <small class="form-text text-muted">Leave empty to use the default price.</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save plan</button>
            </div>
        </form>
    </div>
</div>

<?php include('includes/themecustomizer.php'); ?>
<script src="<?= base_url(); ?>assets/js/vendor.min.js"></script>
<script src="<?= base_url(); ?>assets/js/app.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const search = document.getElementById('individualSearch');
    if (search) {
        search.addEventListener('input', function () {
            const query = this.value.trim().toLowerCase();
            document.querySelectorAll('#individualsTable tbody tr').forEach(function (row) {
                row.style.display = (row.dataset.search || '').includes(query) ? '' : 'none';
            });
        });
    }

    function postForm(form, url, onSuccess) {
        const button = $(form).find('[type="submit"]').prop('disabled', true);
        $.post(url, $(form).serialize(), function (response) {
            if (response.success) {
                onSuccess(response);
                return;
            }
            alert(response.message || 'Unable to save.');
        }, 'json').fail(function () {
            alert('Unable to save.');
        }).always(function () {
            button.prop('disabled', false);
        });
    }

    $('#subscriptionSettingsForm').on('submit', function (event) {
        event.preventDefault();
        postForm(this, '<?= site_url('Page/saveSubscriptionSettings'); ?>', function (response) {
            alert(response.message);
            window.location.reload();
        });
    });

    $(document).on('click', '.edit-individual-access', function () {
        const button = $(this);
        $('#accessModalTitle').text('Edit plan for ' + button.attr('data-name'));
        $('#accessSettingsID').val(button.attr('data-settings-id'));
        $('#accessTrialEnds').val(button.attr('data-trial-ends'));
        $('#accessSubscriptionEnds').val(button.attr('data-subscription-ends'));
        $('#accessPrice').val(button.attr('data-price'));
        $('#accessModal').modal('show');
    });

    $('#accessForm').on('submit', function (event) {
        event.preventDefault();
        postForm(this, '<?= site_url('Page/saveIndividualAccess'); ?>', function () {
            window.location.reload();
        });
    });

    $(document).on('click', '.update-individual-status', function () {
        const button = $(this);
        const status = button.data('status');
        const actionLabel = status === 'active' ? 'activate' : 'deactivate';
        if (!window.confirm('Are you sure you want to ' + actionLabel + ' this individual account?')) return;

        button.prop('disabled', true);
        $.post('<?= site_url('Page/updateIndividualStatus'); ?>', {
            user_id: button.data('user-id'),
            status: status
        }, function (response) {
            if (response.success) {
                window.location.reload();
                return;
            }
            alert(response.message || 'Unable to update the account.');
            button.prop('disabled', false);
        }, 'json').fail(function () {
            alert('Unable to update the account.');
            button.prop('disabled', false);
        });
    });
});
</script>
</body>
</html>
