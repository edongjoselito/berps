<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Blocks every feature of a workspace whose free trial or subscription has
 * ended. Runs after the controller is constructed and before its method, so
 * pages, AJAX endpoints and the mobile API are all covered in one place.
 */
class SubscriptionHook
{
    public function enforce()
    {
        $CI =& get_instance();
        $class = strtolower((string) $CI->router->fetch_class());
        $method = strtolower((string) $CI->router->fetch_method());
        $isApi = trim(strtolower((string) $CI->router->directory), '/') === 'api';

        if ($this->isAlwaysAllowed($class, $method)) {
            return;
        }

        $settingsID = $isApi ? $this->settingsIdFromToken($CI) : $this->settingsIdFromSession($CI);
        if ($settingsID <= 0) {
            return;
        }

        $CI->load->model('Subscription_model');
        if (!$CI->Subscription_model->get_state($settingsID)['is_locked']) {
            return;
        }

        if ($isApi || $CI->input->is_ajax_request()) {
            $message = 'Your free trial or subscription has ended. Please subscribe on the BERPS website to continue.';
            $CI->output
                ->set_status_header(402)
                ->set_content_type('application/json', 'utf-8')
                ->set_output(json_encode(array(
                    'ok' => false,
                    'success' => false,
                    'code' => 'subscription_required',
                    'message' => $message,
                    'error' => $message,
                )))
                ->_display();
            exit;
        }

        redirect('Subscription');
    }

    /** Signing in/out, subscribing, paying, and the public privacy page. */
    private function isAlwaysAllowed($class, $method)
    {
        if (in_array($class, array('login', 'mobileauth', 'mobile', 'subscription'), true)) {
            return true;
        }

        return $class === 'paymongo' && $method !== 'createcheckout';
    }

    private function settingsIdFromSession($CI)
    {
        if (!isset($CI->session) || $CI->session->userdata('logged_in') !== TRUE) {
            return 0;
        }

        $level = strtolower(trim((string) $CI->session->userdata('level')));
        if ($level === 'super admin' || $level === 'system administrator') {
            return 0;
        }

        return (int) $CI->session->userdata('settingsID');
    }

    /** Missing or invalid tokens are left for the API controller to reject. */
    private function settingsIdFromToken($CI)
    {
        $CI->load->helper('mobile_auth');
        $header = trim((string) $CI->input->get_request_header('Authorization', true));
        if (stripos($header, 'Bearer ') !== 0) {
            return 0;
        }

        $result = mobile_decode_token(trim(substr($header, 7)));

        return empty($result['ok']) ? 0 : (int) ($result['claims']['settingsID'] ?? 0);
    }
}
