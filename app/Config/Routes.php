<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// Routes for Index controller
$routes->get('/', 'Index::index');
$routes->get('dashboard', 'Index::index');
$routes->get('printopia/dashboard', 'Index::index');
$routes->get('products', 'Products::index');
$routes->get('how-it-works', 'Howitwork::index');
$routes->get('contact', 'Contact::index');
$routes->get('custom-order', 'Index::customOrder');

$routes->get('admin', 'Admin::index');
$routes->get('employee', 'Employee::index');
$routes->get('employee/dashbaord1_function', 'employee_employee_function\\dashbaord1_function::dashbaord1_function');
$routes->get('employee/task1_function', 'employee_employee_function\\task1_function::task1_function');
$routes->get('employee/notification1_function', 'employee_employee_function\\notification1_function::notification1_function');
$routes->get('employee/notifaction_Function', 'employee_employee_function\\notification1_function::notifaction_Function');
$routes->get('employee/employee_DashboardFC', 'employee_employee_function\\dashbaord1_function::employee_DashboardFC');
$routes->get('employee/employee_taskFC', 'employee_employee_function\\task1_function::employee_taskFC');
$routes->get('employee/employee_notifactionFC', 'employee_employee_function\\notification1_function::employee_notifactionFC');
$routes->get('employee/employee_notificationFC', 'employee_employee_function\\notification1_function::employee_notificationFC');
$routes->get('admin/gallery/files', 'Gallery::files');
$routes->get('admin/gallery/open/(:num)', 'Gallery::open/$1');
$routes->post('admin/gallery/save_to_db', 'Gallery::save_to_db');
$routes->post('admin/gallery/delete/(:num)', 'Gallery::delete/$1');
$routes->get('admin/inventory/list', 'Inventory::list');
$routes->post('admin/inventory/save', 'Inventory::save');
$routes->post('admin/inventory/delete/(:num)', 'Inventory::delete/$1');
$routes->get('admin/account/list', 'Account::list');
$routes->post('admin/account/save', 'Account::save');
$routes->post('admin/account/delete/(:num)', 'Account::delete/$1');
$routes->get('admin/discount/list', 'Discount::list');
$routes->get('admin/discount/users', 'Discount::users');
$routes->post('admin/discount/save', 'Discount::save');
$routes->post('admin/discount/delete/(:num)', 'Discount::delete/$1');
$routes->post('admin/discount/save-shipping', 'Discount::saveShipping');
// Server-side admin orders API (bypass Supabase RLS for admin UI)
$routes->get('api/admin/orders', 'AdminOrders::list');
$routes->post('api/admin/orders/update', 'AdminOrders::update');
$routes->get('debug/orders', 'DebugOrders::check');

// Trello task management embedded app
$routes->get('trello-task/index.html', 'Admin::trelloTaskIndex');
$routes->post('trello-task/proxy', 'Admin::trelloTaskProxy');
$routes->get('trello-task/lib/(:any)', 'Admin::trelloTaskLibAsset/$1');
$routes->get('trello-task/(:any)', 'Admin::trelloTaskAsset/$1');
// Trello-task Supabase proxy for task_status_tbl (employee use)
$routes->post('trello-task/task_status/load', 'Admin::taskStatusLoad');
$routes->post('trello-task/task_status/get', 'Admin::taskStatusGet');
$routes->post('trello-task/task_status/save', 'Admin::taskStatusSave');
$routes->post('trello-task/task_status/delete', 'Admin::taskStatusDelete');

// Support prefixed paths when app is accessed via /Printopia
$routes->get('printopia', 'Index::index');
$routes->get('Printopia', 'Index::index');
$routes->get('printopia/products', 'Products::index');
$routes->get('Printopia/products', 'Products::index');
$routes->get('printopia/how-it-works', 'Howitwork::index');
$routes->get('Printopia/how-it-works', 'Howitwork::index');
$routes->get('printopia/contact', 'Contact::index');
$routes->get('Printopia/contact', 'Contact::index');

$routes->get('custom-prints', 'Orders::custom_order');
$routes->post('orders/submit_custom', 'Orders::submit_custom');
$routes->post('orders/submit_custom/(:any)', 'Orders::submit_custom/$1');
$routes->get('custom-mug', 'Products::customMug');
$routes->get('custom-mug/purchase-order-form', 'PurchaseOrderForm::index');
$routes->get('custom-tshirts', 'Index::customTshirt');
$routes->get('custom-plaques', 'Index::customPlaque');
$routes->get('custom-totebags', 'Index::customTotebag');
$routes->get('custom-posters', 'Index::customPoster');
$routes->get('custom-pen', 'Index::customPen');
$routes->get('custom-trophy', 'Index::customTrophy');
$routes->get('custom-(:segment)/purchase-order-form', 'Orders::purchase_order_form/$1');
$routes->post('custom-(:segment)/purchase-order-form/submit', 'Orders::submit_custom/$1');
// $routes->post('custom-order/purchase-order-form/submit', 'Orders::submit_custom');


$routes->get('paper-prints', 'Index::paperPrints');
$routes->get('printopia/custom-tshirts', 'Index::customTshirt');
$routes->get('Printopia/custom-tshirts', 'Index::customTshirt');
$routes->get('printopia/custom-plaques', 'Index::customPlaque');
$routes->get('Printopia/custom-plaques', 'Index::customPlaque');
$routes->get('printopia/custom-totebags', 'Index::customTotebag');
$routes->get('Printopia/custom-totebags', 'Index::customTotebag');
$routes->get('printopia/custom-posters', 'Index::customPoster');
$routes->get('Printopia/custom-posters', 'Index::customPoster');
$routes->get('printopia/admin', 'Admin::index');
$routes->get('printopia/employee', 'Employee::index');
$routes->get('Printopia/employee', 'Employee::index');
$routes->get('printopia/employee/dashbaord1_function', 'employee_employee_function\\dashbaord1_function::dashbaord1_function');
$routes->get('Printopia/employee/dashbaord1_function', 'employee_employee_function\\dashbaord1_function::dashbaord1_function');
$routes->get('printopia/employee/task1_function', 'employee_employee_function\\task1_function::task1_function');
$routes->get('Printopia/employee/task1_function', 'employee_employee_function\\task1_function::task1_function');
$routes->get('printopia/employee/notification1_function', 'employee_employee_function\\notification1_function::notification1_function');
$routes->get('Printopia/employee/notification1_function', 'employee_employee_function\\notification1_function::notification1_function');
$routes->get('printopia/employee/notifaction_Function', 'employee_employee_function\\notification1_function::notifaction_Function');
$routes->get('Printopia/employee/notifaction_Function', 'employee_employee_function\\notification1_function::notifaction_Function');
$routes->get('printopia/employee/employee_DashboardFC', 'employee_employee_function\\dashbaord1_function::employee_DashboardFC');
$routes->get('Printopia/employee/employee_DashboardFC', 'employee_employee_function\\dashbaord1_function::employee_DashboardFC');
$routes->get('printopia/employee/employee_taskFC', 'employee_employee_function\\task1_function::employee_taskFC');
$routes->get('Printopia/employee/employee_taskFC', 'employee_employee_function\\task1_function::employee_taskFC');
$routes->get('printopia/employee/employee_notifactionFC', 'employee_employee_function\\notification1_function::employee_notifactionFC');
$routes->get('Printopia/employee/employee_notifactionFC', 'employee_employee_function\\notification1_function::employee_notifactionFC');
$routes->get('printopia/employee/employee_notificationFC', 'employee_employee_function\\notification1_function::employee_notificationFC');
$routes->get('Printopia/employee/employee_notificationFC', 'employee_employee_function\\notification1_function::employee_notificationFC');
// $routes->get('printopia/admin/gallery/files', 'Admin::galleryFiles');
// $routes->get('Printopia/admin/gallery/files', 'Admin::galleryFiles');
// $routes->get('printopia/admin/gallery/file/(:any)', 'Admin::galleryFile/$1');
// $routes->get('Printopia/admin/gallery/file/(:any)', 'Admin::galleryFile/$1');


// Gallery Group
$routes->group('printopia/admin/gallery', function($routes) {
    $routes->get('files', 'Gallery::files');
    $routes->get('open/(:num)', 'Gallery::open/$1');
    $routes->post('save_to_db', 'Gallery::save_to_db');
    $routes->post('delete/(:num)', 'Gallery::delete/$1');
    $routes->post('delete_folder', 'Gallery::delete_folder');
});

$routes->group('printopia/admin/inventory', function($routes) {
    $routes->get('list', 'Inventory::list');
    $routes->post('save', 'Inventory::save');
    $routes->post('delete/(:num)', 'Inventory::delete/$1');
});

$routes->group('printopia/admin/account', function($routes) {
    $routes->get('list', 'Account::list');
    $routes->post('save', 'Account::save');
    $routes->post('delete/(:num)', 'Account::delete/$1');
});

$routes->group('printopia/admin/discount', function($routes) {
    $routes->get('list', 'Discount::list');
    $routes->get('users', 'Discount::users');
    $routes->post('save', 'Discount::save');
    $routes->post('delete/(:num)', 'Discount::delete/$1');
    $routes->post('save-shipping', 'Discount::saveShipping');
});

$routes->group('Printopia/admin/inventory', function($routes) {
    $routes->get('list', 'Inventory::list');
    $routes->post('save', 'Inventory::save');
    $routes->post('delete/(:num)', 'Inventory::delete/$1');
});

$routes->group('Printopia/admin/account', function($routes) {
    $routes->get('list', 'Account::list');
    $routes->post('save', 'Account::save');
    $routes->post('delete/(:num)', 'Account::delete/$1');
});

$routes->group('Printopia/admin/discount', function($routes) {
    $routes->get('list', 'Discount::list');
    $routes->get('users', 'Discount::users');
    $routes->post('save', 'Discount::save');
    $routes->post('delete/(:num)', 'Discount::delete/$1');
    $routes->post('save-shipping', 'Discount::saveShipping');
});

$routes->get('printopia/trello-task/index.html', 'Admin::trelloTaskIndex');
$routes->get('Printopia/trello-task/index.html', 'Admin::trelloTaskIndex');
$routes->get('printopia/trello-task/lib/(:any)', 'Admin::trelloTaskLibAsset/$1');
$routes->get('Printopia/trello-task/lib/(:any)', 'Admin::trelloTaskLibAsset/$1');
$routes->get('printopia/trello-task/(:any)', 'Admin::trelloTaskAsset/$1');
$routes->get('Printopia/trello-task/(:any)', 'Admin::trelloTaskAsset/$1');

// Routes for Users controller
$routes->get('users', 'Users::index');
$routes->get('users/add', 'Users::add');
$routes->post('users/insert', 'Users::insert');
$routes->get('users/view/(:num)', 'Users::view/$1');
$routes->get('users/edit/(:num)', 'Users::edit/$1');
$routes->post('users/update/(:num)', 'Users::update/$1');
$routes->get('users/delete/(:num)', 'Users::delete/$1');

// Routes for Customer controller
$routes->group('customer', function($routes) {
    $routes->get('/', 'Customer::index'); // This makes /customer work
    $routes->get('dashboard', 'Customer::index'); // This makes /customer/dashboard work
    $routes->get('my-designs', 'Designs::index');
    $routes->post('update_settings', 'Customer::update_settings');
    $routes->post('update_order', 'Customer::update_order');
    });

// Logic routes for the Designs controller
$routes->group('designs', function($routes) {
    $routes->post('save_info', 'Designs::save_info');
    $routes->post('delete/(:num)', 'Designs::delete/$1');
});

// SIGNUP, LOGIN, LOGOUT
// Web pages
$routes->get('/signup', 'Api\AuthController::showSignupForm');
$routes->get('/login', 'Api\AuthController::showLoginform');
$routes->get('/printopia/login', 'Api\AuthController::showLoginform');
$routes->get('/logout', 'Api\AuthController::logout');
$routes->get('/printopia/logout', 'Api\AuthController::logout');

// API endpoints
$routes->post('api/auth/register', 'Api\AuthController::register');
$routes->post('api/auth/login', 'Api\AuthController::login');

// Chat API endpoint
$routes->post('chat/send', 'Chat::send');
$routes->get('admin/get_unread_chats', 'Admin::get_unread_chats');
$routes->post('admin/toggle_read_status/(:any)', 'Admin::toggle_read_status/$1');$routes->get('admin/get_chat_history/(:num)', 'Admin::get_chat_history/$1');
$routes->post('admin/send_admin_reply', 'Admin::send_admin_reply');
$routes->post('admin/delete_conversation/(:any)', 'Admin::delete_conversation/$1');
$routes->post('admin/mark_all_as_read', 'Admin::mark_all_as_read');

// AI Image Generation API
$routes->post('api/ai-image', 'AiImage::generate');
$routes->post('printopia/api/ai-image', 'AiImage::generate');
$routes->post('Printopia/api/ai-image', 'AiImage::generate');

// FOR TEST
$routes->get('/test', 'Test::index');
$routes->get('/hash', 'Test::hashing');
$routes->get('/testdb', 'Test::testDb');
$routes->get('/getTable', 'Test::getTable');

