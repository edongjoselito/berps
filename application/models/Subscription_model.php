<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Free trial and subscription access for individual (self-signup) workspaces.
 *
 * Access is stored per workspace on `pos_settings`:
 *   - trial_ends_at         end of the free trial
 *   - subscription_ends_at  end of the paid period
 *   - subscription_price    this workspace's own monthly price; NULL uses the
 *                           default price from the super admin settings
 *
 * A workspace is locked once the later of the two has passed. A workspace with
 * neither date is not limited at all: that is every company account, plus the
 * individual accounts that signed up before trials existed.
 */
class Subscription_model extends CI_Model
{
    const DEFAULT_TRIAL_DAYS = 30;
    const MAX_TRIAL_DAYS = 365;
    const DUPLICATE_COLUMN = 1060; // MySQL error number

    private static $schemaReady = false;

    /**
     * Create or update every table and column this feature needs, so deploying
     * the code is enough and no manual database change is required.
     */
    public function ensure_schema()
    {
        if (self::$schemaReady) {
            return;
        }
        self::$schemaReady = true;

        if (!$this->db->table_exists('subscription_settings')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `subscription_settings` (
                  `id` int(11) UNSIGNED NOT NULL,
                  `trial_days` int(11) UNSIGNED NOT NULL DEFAULT " . self::DEFAULT_TRIAL_DAYS . ",
                  `monthly_price` decimal(10,2) NOT NULL DEFAULT 0.00,
                  `updated_at` datetime DEFAULT NULL,
                  PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }

        if (!$this->db->table_exists('online_payment')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `online_payment` (
                  `id` INT(11) NOT NULL AUTO_INCREMENT,
                  `settingsID` INT(11) NOT NULL,
                  `orderID` INT(11) DEFAULT NULL,
                  `InvoiceNo` VARCHAR(100) DEFAULT NULL,
                  `CustID` VARCHAR(100) DEFAULT NULL,
                  `Customer` VARCHAR(255) DEFAULT NULL,
                  `provider` VARCHAR(50) NOT NULL DEFAULT 'paymongo',
                  `payment_method` VARCHAR(50) DEFAULT 'qrph',
                  `amount` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                  `currency` VARCHAR(10) NOT NULL DEFAULT 'PHP',
                  `source_id` VARCHAR(255) DEFAULT NULL,
                  `payment_intent_id` VARCHAR(255) DEFAULT NULL,
                  `payment_method_id` VARCHAR(255) DEFAULT NULL,
                  `checkout_id` VARCHAR(255) DEFAULT NULL,
                  `checkout_url` TEXT DEFAULT NULL,
                  `qr_code_url` TEXT DEFAULT NULL,
                  `qr_code_data` LONGTEXT DEFAULT NULL,
                  `status` VARCHAR(50) NOT NULL DEFAULT 'pending',
                  `paymongo_payment_id` VARCHAR(255) DEFAULT NULL,
                  `paid_at` DATETIME DEFAULT NULL,
                  `expires_at` DATETIME DEFAULT NULL,
                  `reference_no` VARCHAR(255) DEFAULT NULL,
                  `raw_create_response` LONGTEXT DEFAULT NULL,
                  `raw_webhook_payload` LONGTEXT DEFAULT NULL,
                  `client_ip` VARCHAR(64) DEFAULT NULL,
                  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                  PRIMARY KEY (`id`),
                  KEY `idx_online_payment_invoice` (`settingsID`, `InvoiceNo`),
                  KEY `idx_online_payment_order` (`settingsID`, `orderID`),
                  KEY `idx_online_payment_source` (`source_id`),
                  KEY `idx_online_payment_intent` (`payment_intent_id`),
                  KEY `idx_online_payment_status` (`status`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8
            ");
        }

        $this->add_missing_columns('pos_settings', array(
            'trial_ends_at' => 'datetime DEFAULT NULL',
            'subscription_ends_at' => 'datetime DEFAULT NULL',
            'subscription_price' => 'decimal(10,2) DEFAULT NULL',
        ));
        $this->add_missing_columns('online_payment', array(
            'purpose' => "varchar(30) NOT NULL DEFAULT 'invoice'",
            'subscription_applied_at' => 'datetime DEFAULT NULL',
        ));

        // CodeIgniter remembers table and column lists for the whole request.
        $this->db->data_cache = array();
    }

    private function add_missing_columns($table, array $columns)
    {
        // Two visitors can arrive together right after a deploy. The slower one
        // gets "duplicate column", which only means the work is already done.
        $debug = $this->db->db_debug;
        $this->db->db_debug = false;

        foreach ($columns as $column => $definition) {
            if ($this->db->field_exists($column, $table)) {
                continue;
            }

            try {
                $added = $this->db->query("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
                $error = $added ? array('code' => 0) : $this->db->error();
            } catch (mysqli_sql_exception $e) {
                $error = array('code' => $e->getCode(), 'message' => $e->getMessage());
            }

            if ((int) $error['code'] !== 0 && (int) $error['code'] !== self::DUPLICATE_COLUMN) {
                log_message('error', "Could not add {$table}.{$column}: " . ($error['message'] ?? ''));
            }
        }

        $this->db->db_debug = $debug;
    }

    // ------------------------------------------------------------------
    // Global settings (managed by the super admin)
    // ------------------------------------------------------------------

    public function get_settings()
    {
        $row = $this->db->table_exists('subscription_settings')
            ? $this->db->where('id', 1)->get('subscription_settings')->row()
            : null;

        return array(
            'trial_days' => $row ? (int) $row->trial_days : self::DEFAULT_TRIAL_DAYS,
            'monthly_price' => $row ? round((float) $row->monthly_price, 2) : 0.00,
        );
    }

    public function save_settings($trialDays, $monthlyPrice)
    {
        $this->ensure_schema();

        return (bool) $this->db->replace('subscription_settings', array(
            'id' => 1,
            'trial_days' => (int) $trialDays,
            'monthly_price' => round((float) $monthlyPrice, 2),
            'updated_at' => date('Y-m-d H:i:s'),
        ));
    }

    /** What one month costs for this workspace: its own price or the default. */
    public function get_monthly_price($settingsID)
    {
        $this->ensure_schema();
        $row = $this->db
            ->select('subscription_price')
            ->where('settingsID', (int) $settingsID)
            ->get('pos_settings')
            ->row();

        return $row && $row->subscription_price !== null
            ? round((float) $row->subscription_price, 2)
            : $this->get_settings()['monthly_price'];
    }

    // ------------------------------------------------------------------
    // Workspace access
    // ------------------------------------------------------------------

    /** Trial end date for a trial that starts right now. */
    public function new_trial_end()
    {
        $settings = $this->get_settings();

        return date('Y-m-d H:i:s', strtotime('+' . $settings['trial_days'] . ' days'));
    }

    /**
     * Restart the trial clock when a pending signup becomes active, so days
     * spent waiting for confirmation are not lost. Never shortens a trial and
     * never puts an unlimited workspace on one.
     */
    public function start_trial_on_activation($settingsID)
    {
        $this->ensure_schema();
        $trialEnd = $this->new_trial_end();

        $this->db
            ->where('settingsID', (int) $settingsID)
            ->where('account_type', 'individual')
            ->where('trial_ends_at <', $trialEnd)
            ->update('pos_settings', array('trial_ends_at' => $trialEnd));
    }

    public function get_state($settingsID)
    {
        $row = null;
        if ((int) $settingsID > 0 && $this->db->field_exists('trial_ends_at', 'pos_settings')) {
            $row = $this->db
                ->select('trial_ends_at, subscription_ends_at')
                ->where('settingsID', (int) $settingsID)
                ->get('pos_settings')
                ->row();
        }

        return $this->build_state($row->trial_ends_at ?? null, $row->subscription_ends_at ?? null);
    }

    /**
     * status: unlimited | trial | subscribed | expired
     */
    public function build_state($trialEndsAt, $subscriptionEndsAt)
    {
        $now = time();
        $trialEnd = !empty($trialEndsAt) ? (int) strtotime((string) $trialEndsAt) : 0;
        $subscriptionEnd = !empty($subscriptionEndsAt) ? (int) strtotime((string) $subscriptionEndsAt) : 0;
        $accessEnd = max($trialEnd, $subscriptionEnd);

        if ($accessEnd === 0) {
            $status = 'unlimited';
        } elseif ($accessEnd <= $now) {
            $status = 'expired';
        } else {
            $status = $subscriptionEnd > $now ? 'subscribed' : 'trial';
        }

        return array(
            'status' => $status,
            'is_locked' => $status === 'expired',
            'had_subscription' => $subscriptionEnd > 0,
            'access_ends_at' => $accessEnd > 0 ? date('Y-m-d H:i:s', $accessEnd) : null,
            'days_left' => $accessEnd > $now ? (int) ceil(($accessEnd - $now) / 86400) : 0,
        );
    }

    /** Super admin override for one account. A null price means the default. */
    public function set_account_terms($settingsID, $trialEndsAt, $subscriptionEndsAt, $price)
    {
        $this->ensure_schema();

        return (bool) $this->db
            ->where('settingsID', (int) $settingsID)
            ->where('account_type', 'individual')
            ->update('pos_settings', array(
                'trial_ends_at' => $trialEndsAt,
                'subscription_ends_at' => $subscriptionEndsAt,
                'subscription_price' => $price,
            ));
    }

    /**
     * Give a workspace one month for a paid subscription payment. The webhook
     * and the status polling can both get here for the same payment, so the
     * payment is claimed first and can only ever be applied once.
     */
    public function apply_payment($onlinePaymentId)
    {
        $this->ensure_schema();
        $onlinePaymentId = (int) $onlinePaymentId;

        $this->db->trans_begin();

        $this->db
            ->where('id', $onlinePaymentId)
            ->where('purpose', 'subscription')
            ->where('status', 'paid')
            ->where('subscription_applied_at IS NULL', null, false)
            ->update('online_payment', array('subscription_applied_at' => date('Y-m-d H:i:s')));

        if ($this->db->affected_rows() !== 1) {
            $this->db->trans_rollback();
            return false;
        }

        $payment = $this->db->select('settingsID')->where('id', $onlinePaymentId)->get('online_payment')->row();
        $workspace = $this->db->query(
            'SELECT trial_ends_at, subscription_ends_at FROM pos_settings WHERE settingsID = ? FOR UPDATE',
            array((int) $payment->settingsID)
        )->row();

        if ($workspace) {
            // Paying early keeps the days that are still left.
            $state = $this->build_state($workspace->trial_ends_at, $workspace->subscription_ends_at);
            $from = $state['days_left'] > 0 ? strtotime($state['access_ends_at']) : time();

            $this->db
                ->where('settingsID', (int) $payment->settingsID)
                ->update('pos_settings', array(
                    'subscription_ends_at' => date('Y-m-d H:i:s', strtotime('+1 month', $from)),
                ));
        }

        if (!$workspace || !$this->db->trans_status()) {
            $this->db->trans_rollback();
            log_message('error', 'Subscription payment could not be applied. online_payment_id=' . $onlinePaymentId);
            return false;
        }

        $this->db->trans_commit();
        return true;
    }

    /**
     * Ask PayMongo about subscription payments that are still open, so someone
     * who paid and closed the page gets access even if no webhook arrived.
     * Pass a settingsID to check one workspace, or null for all of them.
     */
    public function sync_open_payments($settingsID = null)
    {
        $this->ensure_schema();

        if ($settingsID !== null) {
            $this->db->where('settingsID', (int) $settingsID);
        }
        $rows = $this->db
            ->select('id, payment_intent_id, created_at')
            ->where('purpose', 'subscription')
            ->where_in('status', array('pending', 'failed'))
            ->where('payment_intent_id IS NOT NULL', null, false)
            ->order_by('id', 'DESC')
            ->limit(10)
            ->get('online_payment')
            ->result();
        if (!$rows) {
            return;
        }

        $this->config->load('paymongo', true);
        $this->load->library('Paymongo_client');
        $this->paymongo_client->configure(array(
            'secret_key' => $this->config->item('paymongo_secret_key', 'paymongo'),
        ));

        foreach ($rows as $row) {
            $response = $this->paymongo_client->retrieve_payment_intent($row->payment_intent_id);
            if (!$response['ok']) {
                log_message('error', 'Subscription payment check failed. online_payment_id=' . $row->id . ' ' . $response['error']);
                if ($response['status_code'] === 0) {
                    return; // PayMongo is unreachable; do not wait on every row.
                }
                continue;
            }

            $payment = $this->find_paid_payment($response['body']);
            if ($payment) {
                $this->db->where('id', $row->id)->where('status !=', 'paid')->update('online_payment', array(
                    'status' => 'paid',
                    'paid_at' => date('Y-m-d H:i:s', $payment['paid_at']),
                    'paymongo_payment_id' => $payment['id'],
                ));
                $this->apply_payment($row->id);
            } elseif (strtotime((string) $row->created_at) < strtotime('-1 day')) {
                // The QR code is long dead, so stop asking about it.
                $this->db->where('id', $row->id)->update('online_payment', array('status' => 'expired'));
            }
        }
    }

    /** The paid payment inside a payment intent response, or null if unpaid. */
    private function find_paid_payment($body)
    {
        foreach ($body['data']['attributes']['payments'] ?? array() as $payment) {
            if (($payment['attributes']['status'] ?? '') === 'paid') {
                return array(
                    'id' => (string) ($payment['id'] ?? ''),
                    'paid_at' => (int) ($payment['attributes']['paid_at'] ?? 0) ?: time(),
                );
            }
        }

        return null;
    }

    /** Received subscription payments, newest first. Null lists every workspace. */
    public function get_paid_payments($settingsID = null, $limit = 50)
    {
        $this->ensure_schema();

        if ($settingsID !== null) {
            $this->db->where('settingsID', (int) $settingsID);
        }

        return $this->db
            ->select('id, settingsID, Customer, amount, paid_at, paymongo_payment_id')
            ->where('purpose', 'subscription')
            ->where('status', 'paid')
            ->order_by('paid_at', 'DESC')
            ->order_by('id', 'DESC')
            ->limit($limit)
            ->get('online_payment')
            ->result();
    }
}
