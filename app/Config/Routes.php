<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// Routes for Index controller
$routes->get('/', 'Index::index');
$routes->get('products', 'Products::index');
$routes->get('how-it-works', 'Howitwork::index');
$routes->get('contact', 'Contact::index');
$routes->get('custom-order', 'Index::customOrder');
$routes->get('admin', 'Admin::index');
$routes->get('employee', 'Employee::index');
$routes->get('admin/gallery/files', 'Admin::galleryFiles');
$routes->get('admin/gallery/file/(:any)', 'Admin::galleryFile/$1');

// Trello task management embedded app
$routes->get('trello-task/index.html', 'Admin::trelloTaskIndex');
$routes->get('trello-task/lib/(:any)', 'Admin::trelloTaskLibAsset/$1');
$routes->get('trello-task/(:any)', 'Admin::trelloTaskAsset/$1');

// Support prefixed paths when app is accessed via /Printopia
$routes->get('printopia', 'Index::index');
$routes->get('Printopia', 'Index::index');
$routes->get('printopia/products', 'Products::index');
$routes->get('Printopia/products', 'Products::index');
$routes->get('printopia/how-it-works', 'Howitwork::index');
$routes->get('Printopia/how-it-works', 'Howitwork::index');
$routes->get('printopia/contact', 'Contact::index');
$routes->get('Printopia/contact', 'Contact::index');
$routes->get('custom-prints', 'Index::customPrints');
$routes->get('paper-prints', 'Index::paperPrints');
$routes->get('printopia/custom-tshirts', 'Index::customTshirt');
$routes->get('Printopia/custom-tshirts', 'Index::customTshirt');
$routes->get('custom-mugs', 'Index::customMug');
$routes->get('printopia/custom-plaques', 'Index::customPlaque');
$routes->get('Printopia/custom-plaques', 'Index::customPlaque');
$routes->get('printopia/custom-totebags', 'Index::customTotebag');
$routes->get('Printopia/custom-totebags', 'Index::customTotebag');
$routes->get('printopia/custom-posters', 'Index::customPoster');
$routes->get('Printopia/custom-posters', 'Index::customPoster');
$routes->get('printopia/admin', 'Admin::index');
$routes->get('Printopia/admin', 'Admin::index');
$routes->get('printopia/employee', 'Employee::index');
$routes->get('Printopia/employee', 'Employee::index');
$routes->get('printopia/admin/gallery/files', 'Admin::galleryFiles');
$routes->get('Printopia/admin/gallery/files', 'Admin::galleryFiles');
$routes->get('printopia/admin/gallery/file/(:any)', 'Admin::galleryFile/$1');
$routes->get('Printopia/admin/gallery/file/(:any)', 'Admin::galleryFile/$1');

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