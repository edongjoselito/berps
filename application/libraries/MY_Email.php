<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Email library with backup accounts.
 *
 * When the SMTP account in use cannot send, the same message is sent through
 * the next account in `smtp_fallbacks` (see config/email.php). Callers keep
 * using $this->email->send() and need no changes.
 */
class MY_Email extends CI_Email
{
    /** Backup accounts: smtp_host, smtp_user, smtp_pass, smtp_port, smtp_crypto */
    public $smtp_fallbacks = array();

    /** Accounts that already failed during this request; these are tried last. */
    private $failedAccounts = array();

    public function send($auto_clear = TRUE)
    {
        // Batch mode sends several messages and reports no result to act on.
        if ($this->protocol !== 'smtp' || $this->bcc_batch_mode || !isset($this->_headers['From'])) {
            return parent::send($auto_clear);
        }

        $original = $this->currentAccount();
        $originalFrom = $this->_headers['From'];
        $originalReturnPath = $this->_headers['Return-Path'];

        // Replies keep going to the original sender, whichever account sends.
        if ($this->_replyto_flag === FALSE) {
            $this->reply_to($originalFrom);
        }

        $sent = FALSE;
        foreach ($this->accountsToTry($original) as $account) {
            $this->useAccount($account);

            // Servers only accept mail sent from their own address.
            $isOriginal = $account === $original;
            $this->set_header('From', $isOriginal ? $originalFrom : preg_replace('/<[^>]*>$/', '<' . $account['smtp_user'] . '>', $originalFrom));
            $this->set_header('Return-Path', $isOriginal ? $originalReturnPath : '<' . $account['smtp_user'] . '>');

            if (parent::send(FALSE)) {
                $sent = TRUE;
                break;
            }

            $this->failedAccounts[$account['smtp_user']] = TRUE;
            log_message('error', 'Email account ' . $account['smtp_user'] . ' could not send: ' . trim(strip_tags(str_replace('<br />', "\n", $this->print_debugger(array())))));
        }

        $this->useAccount($original);
        if ($sent && $auto_clear) {
            $this->clear();
        }

        return $sent;
    }

    /** A server that cannot be reached is handled here, not shown as a PHP warning. */
    protected function _smtp_connect()
    {
        return @parent::_smtp_connect();
    }

    private function currentAccount()
    {
        return array(
            'smtp_host' => $this->smtp_host,
            'smtp_user' => $this->smtp_user,
            'smtp_pass' => $this->smtp_pass,
            'smtp_port' => $this->smtp_port,
            'smtp_crypto' => $this->smtp_crypto,
        );
    }

    private function accountsToTry(array $original)
    {
        $working = array();
        $failed = array();
        foreach (array_merge(array($original), $this->smtp_fallbacks) as $account) {
            if (isset($this->failedAccounts[$account['smtp_user']])) {
                $failed[$account['smtp_user']] = $account;
            } elseif (!isset($working[$account['smtp_user']])) {
                $working[$account['smtp_user']] = $account;
            }
        }

        return array_merge(array_values($working), array_values($failed));
    }

    private function useAccount(array $account)
    {
        // A failed sign-in leaves its connection open; never reuse it.
        if (is_resource($this->_smtp_connect)) {
            fclose($this->_smtp_connect);
        }
        $this->_smtp_connect = '';

        foreach ($account as $key => $value) {
            $this->$key = $value;
        }
        $this->_smtp_auth = $this->smtp_user !== '' && $this->smtp_pass !== '';
    }
}
