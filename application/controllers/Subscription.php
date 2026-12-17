<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Subscription page for individual workspaces. This is where an expired
 * workspace lands, and where an owner can subscribe early. Payment itself is
 * handled by PayMongo/createSubscriptionCheckout and PayMongo/status.
 */
class Subscription extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        if ($this->session->userdata('logged_in') !== TRUE) {
            redirect('login');
        }
        $this->load->model('Subscription_model');
    }

    public function index()
    {
        $settingsID = (int) $this->session->userdata('settingsID');
        $this->Subscription_model->sync_open_payments($settingsID);

        $state = $this->Subscription_model->get_state($settingsID);
        if ($state['status'] === 'unlimited') {
            redirect('login'); // sends signed-in users to their dashboard
            return;
        }

        $features = $this->db
            ->select('feature_name')
            ->where('settingsID', $settingsID)
            ->where('is_enabled', 1)
            ->get('company_features')
            ->result();

        $isOwner = $this->session->userdata('level') === 'Admin';
        $this->load->view('subscription', array(
            'state' => $state,
            'payments' => $isOwner ? $this->Subscription_model->get_paid_payments($settingsID) : array(),
            'monthlyPrice' => $this->Subscription_model->get_monthly_price($settingsID),
            'features' => array_column($features, 'feature_name'),
            'isOwner' => $isOwner,
        ));
    }
}
