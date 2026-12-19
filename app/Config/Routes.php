<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('install', 'InstallController::index');
$routes->post('install', 'InstallController::run');
$routes->get('login', 'AuthController::login');
$routes->post('login', 'AuthController::attempt');
$routes->post('captcha', 'AuthController::captcha');
$routes->get('forgot', 'AuthController::forgot');
$routes->post('forgot', 'AuthController::sendReset');
$routes->get('reset/(:hash)', 'AuthController::reset/$1');
$routes->post('reset/(:hash)', 'AuthController::doReset/$1');

$routes->group('', ['filter' => 'auth'], static function (RouteCollection $r) {
    $p = static fn (string $perm) => ['filter' => ['auth', "perm:{$perm}"]];

    $r->post('logout', 'AuthController::logout');
    $r->get('profile', 'ProfileController::index');
    $r->post('profile', 'ProfileController::save');

    $r->get('/', 'DashboardController::index');
    $r->get('dashboard/data', 'DashboardController::data', $p('dashboard.view'));
    $r->post('dashboard/poll', 'DashboardController::poll', $p('dashboard.view'));

    $r->get('live', 'LiveController::index', $p('live.view'));
    $r->get('live/feed', 'LiveController::feed', $p('live.view'));

    $r->get('visits', 'VisitController::index', $p('visits.view'));
    $r->get('visits/new', 'VisitController::create', $p('visits.create'));
    $r->post('visits', 'VisitController::store', $p('visits.create'));
    $r->post('visits/batch', 'VisitController::batch', $p('visits.create'));
    $r->get('visits/lookup', 'VisitController::lookup', $p('visits.create'));
    $r->get('visits/(:num)/edit', 'VisitController::edit/$1', $p('visits.edit'));
    $r->post('visits/(:num)', 'VisitController::update/$1', $p('visits.edit'));
    $r->post('visits/(:num)/delete', 'VisitController::delete/$1', $p('visits.delete'));

    $r->get('members', 'MemberController::index', $p('members.view'));
    $r->get('members/new', 'MemberController::form', $p('members.manage'));
    $r->get('members/(:num)/edit', 'MemberController::form/$1', $p('members.manage'));
    $r->post('members/save', 'MemberController::save', $p('members.manage'));
    $r->post('members/(:num)/delete', 'MemberController::delete/$1', $p('members.manage'));

    // Izin import diperiksa di controller sesuai jenisnya
    $r->get('import/(:alpha)', 'ImportController::index/$1');
    $r->get('import/(:alpha)/template', 'ImportController::template/$1');
    $r->post('import/(:alpha)/upload', 'ImportController::upload/$1');
    $r->get('import/(:alpha)/(:hash)', 'ImportController::preview/$1/$2');
    $r->post('import/(:alpha)/(:hash)', 'ImportController::confirm/$1/$2');

    $r->get('reports', 'ReportController::index', $p('reports.view'));
    $r->get('reports/print', 'ReportController::print', $p('reports.export'));
    $r->get('reports/export', 'ReportController::export', $p('reports.export'));

    $r->get('templates', 'TemplateController::index', $p('templates.manage'));
    $r->get('templates/new', 'TemplateController::form', $p('templates.manage'));
    $r->get('templates/(:num)/edit', 'TemplateController::form/$1', $p('templates.manage'));
    $r->post('templates/save', 'TemplateController::save', $p('templates.manage'));
    $r->post('templates/(:num)/default', 'TemplateController::setDefault/$1', $p('templates.manage'));
    $r->post('templates/(:num)/delete', 'TemplateController::delete/$1', $p('templates.manage'));
    $r->get('media/(:segment)', 'TemplateController::media/$1', $p('reports.view'));

    $r->get('sources', 'SourceController::index', $p('sources.manage'));
    $r->get('sources/new', 'SourceController::form', $p('sources.manage'));
    $r->get('sources/(:num)/edit', 'SourceController::form/$1', $p('sources.manage'));
    $r->post('sources/save', 'SourceController::save', $p('sources.manage'));
    $r->post('sources/(:num)/test', 'SourceController::test/$1', $p('sources.manage'));
    $r->post('sources/(:num)/delete', 'SourceController::delete/$1', $p('sources.manage'));
    $r->get('sync', 'SourceController::sync', $p('sync.run'));
    $r->post('sync/(:num)', 'SourceController::run/$1', $p('sync.run'));

    $r->get('settings', 'SettingController::index', $p('settings.manage'));
    $r->post('settings', 'SettingController::save', $p('settings.manage'));
    $r->post('settings/mail-test', 'SettingController::mailTest', $p('settings.manage'));

    $r->get('backups', 'DatabaseController::backups', $p('database.manage'));
    $r->post('backups', 'DatabaseController::createBackup', $p('database.manage'));
    $r->get('backups/(:segment)/download', 'DatabaseController::download/$1', $p('database.manage'));
    $r->post('backups/(:segment)/delete', 'DatabaseController::deleteBackup/$1', $p('database.manage'));
    $r->post('backups/schedule', 'DatabaseController::schedule', $p('database.manage'));
    $r->post('backups/(:segment)/restore', 'DatabaseController::restore/$1', $p('database.manage'));
    $r->get('audit', 'AuditController::index', $p('audit.view'));
    $r->get('audit/export', 'AuditController::export', $p('audit.view'));
    $r->get('audit/(:num)', 'AuditController::show/$1', $p('audit.view'));
    $r->get('migrations', 'DatabaseController::migrations', $p('database.manage'));
    $r->post('migrations/run', 'DatabaseController::migrate', $p('database.manage'));

    $r->get('users', 'UserController::index', $p('users.manage'));
    $r->get('users/new', 'UserController::form', $p('users.manage'));
    $r->get('users/(:num)/edit', 'UserController::form/$1', $p('users.manage'));
    $r->post('users/save', 'UserController::save', $p('users.manage'));
    $r->post('users/(:num)/delete', 'UserController::delete/$1', $p('users.manage'));

    $r->get('roles', 'RoleController::index', $p('roles.manage'));
    $r->get('roles/new', 'RoleController::form', $p('roles.manage'));
    $r->get('roles/(:num)/edit', 'RoleController::form/$1', $p('roles.manage'));
    $r->post('roles/save', 'RoleController::save', $p('roles.manage'));
    $r->post('roles/(:num)/delete', 'RoleController::delete/$1', $p('roles.manage'));
});
