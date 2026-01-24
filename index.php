<?php
// Front controller for the Smart Gas Cylinder and Water Bottle Exchange System
// Routes basic requests to the appropriate controllers.

require_once __DIR__ . '/src/bootstrap.php';

use App\Core\Router;

session_start();

$router = new Router();

// Public routes
$router->get('/', 'AuthController@loginForm');
$router->get('/login', 'AuthController@loginForm');
$router->post('/login', 'AuthController@login');
$router->get('/logout', 'AuthController@logout');

// Protected routes (staff/admin)
$router->get('/dashboard', 'DashboardController@index', true);
$router->get('/dashboard/vouchers', 'DashboardController@vouchers', true);
$router->get('/dashboard/vouchers/used', 'DashboardController@usedVouchers', true);
$router->get('/dashboard/companies', 'DashboardController@companies', true);
$router->get('/dashboard/branches', 'DashboardController@branches', true);
$router->get('/vouchers/create', 'VoucherController@createForm', true);
$router->post('/vouchers/create', 'VoucherController@create', true);
$router->get('/vouchers/redeem', 'VoucherController@redeemForm', true);
$router->post('/vouchers/redeem', 'VoucherController@redeem', true);
$router->get('/vouchers/view', 'VoucherController@view', true);
$router->get('/vouchers/list', 'VoucherController@list', true);
$router->get('/api/vouchers/details', 'VoucherController@getVoucherDetails', true);

// User management routes (platform admin only)
$router->get('/users/create', 'UserController@createForm', true);
$router->post('/users/create', 'UserController@create', true);
$router->get('/users/list', 'UserController@list', true);
$router->get('/users/customers', 'UserController@customers', true);
$router->get('/users/edit', 'UserController@editForm', true);
$router->post('/users/update', 'UserController@update', true);
$router->get('/users/toggle', 'UserController@toggleStatus', true);
$router->post('/users/change-role', 'UserController@changeRole', true);

// Payment routes (staff/admin)
$router->get('/payments/list', 'PaymentController@list', true);
$router->get('/payments/view', 'PaymentController@view', true);
$router->get('/payments/process', 'PaymentController@processForm', true);
$router->post('/payments/cash', 'PaymentController@processCash', true);
$router->post('/payments/mobile', 'PaymentController@processMobile', true);
$router->get('/payments/waiting', 'PaymentController@waiting', true);
$router->get('/payments/cancel', 'PaymentController@cancel', true);

// Payment webhook (for HdevPayment callbacks)
$router->post('/payments/webhook', 'PaymentController@webhook', false);

// Payment status API (for AJAX polling)
$router->get('/api/payments/status', 'PaymentController@checkStatus', true);
$router->get('/api/payments/check-pending', 'PaymentController@checkAllPending', true);

// Company Admin routes
$router->get('/company/dashboard', 'CompanyAdminController@dashboard', true);
$router->get('/company/branches', 'CompanyAdminController@branches', true);
$router->get('/company/branches/create', 'CompanyAdminController@createBranchForm', true);
$router->post('/company/branches/create', 'CompanyAdminController@createBranch', true);
$router->get('/company/branches/edit', 'CompanyAdminController@editBranchForm', true);
$router->post('/company/branches/update', 'CompanyAdminController@updateBranch', true);
$router->get('/company/branches/delete', 'CompanyAdminController@deleteBranch', true);
$router->get('/company/staff', 'CompanyAdminController@staff', true);
$router->get('/company/staff/create', 'CompanyAdminController@createStaffForm', true);
$router->post('/company/staff/create', 'CompanyAdminController@createStaff', true);
$router->get('/company/staff/edit', 'CompanyAdminController@editStaffForm', true);
$router->post('/company/staff/update', 'CompanyAdminController@updateStaff', true);
$router->get('/company/staff/toggle', 'CompanyAdminController@toggleStaff', true);
$router->get('/company/profile', 'CompanyAdminController@companyProfile', true);
$router->post('/company/profile', 'CompanyAdminController@updateCompanyProfile', true);
$router->get('/company/customers', 'CompanyAdminController@customers', true);
$router->get('/company/payments', 'CompanyAdminController@payments', true);
$router->get('/company/payments/pay', 'CompanyAdminController@payPayment', true);
$router->get('/company/payments/cancel', 'CompanyAdminController@cancelPayment', true);
$router->get('/company/payments/receipt', 'CompanyAdminController@receipt', true);

// Simple router dispatch
$router->dispatch($_SERVER['REQUEST_URI'], $_SERVER['REQUEST_METHOD']);


