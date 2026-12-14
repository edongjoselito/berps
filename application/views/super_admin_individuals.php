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
                                    <td class="text-right">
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
            </div>
        </div>
        <?php include('includes/footer.php'); ?>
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
