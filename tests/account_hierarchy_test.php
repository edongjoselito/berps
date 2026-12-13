<?php
$root = dirname(__DIR__);
$login = file_get_contents($root . '/application/controllers/Login.php');
$page = file_get_contents($root . '/application/controllers/Page.php');
$users = file_get_contents($root . '/application/controllers/Users.php');
$userModel = file_get_contents($root . '/application/models/User_model.php');
$companiesView = file_get_contents($root . '/application/views/super_admin_companies.php');
$sidebar = file_get_contents($root . '/application/views/includes/sidebar.php');

$checks = array(
    'public signup is classified as individual' => strpos($login, "'account_type' => 'individual'") !== false,
    'public signup allocates a dedicated workspace' => strpos($login, "'settingsID' => \$this->_next_signup_settings_id()") !== false,
    'legacy fixed settings ID was removed' => strpos($login, '$settingsID = 6;') === false,
    'company and first admin use one transaction' => strpos($page, 'Company and first administrator created successfully') !== false
        && strpos($page, '$this->db->trans_begin();') !== false,
    'company admin fields are present in company creation' => strpos($companiesView, 'name="admin_email"') !== false
        && strpos($companiesView, 'name="admin_password_confirm"') !== false,
    'individual signup page has a dedicated route' => strpos($page, 'function superAdminIndividuals()') !== false
        && strpos($sidebar, 'Page/superAdminIndividuals') !== false,
    'company admin user lookup is tenant scoped' => strpos($users, '_get_manageable_company_user') !== false
        && strpos($userModel, 'get_by_id_and_settings') !== false,
    'individual accounts cannot manage company users' => strpos($users, "->where('account_type', 'company')") !== false,
    'new settings IDs account for all tenant tables' => strpos($page, "COLUMN_NAME = 'settingsID'") !== false
        && strpos($login, "COLUMN_NAME = 'settingsID'") !== false,
);

foreach ($checks as $label => $passed) {
    if (!$passed) {
        throw new RuntimeException('Failed: ' . $label);
    }
}

echo 'Passed ' . count($checks) . " account hierarchy checks.\n";
