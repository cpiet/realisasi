<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Public / Pimpinan (Read-Only)
$routes->get('/', 'Dashboard::index');
$routes->get('dashboard', 'Dashboard::index');
$routes->get('api/dashboard-data', 'Dashboard::getData');
$routes->get('set-year/(:num)', 'Dashboard::switchYear/$1');
$routes->match(['get', 'post'], 'api/set-year', 'Dashboard::apiSetYear');

// Standar Biaya SBM (publik, hanya baca)
$routes->get('sbm', 'Sbm::index');
$routes->get('sbm/cari', 'Sbm::cari');
$routes->get('sbm/item/(:num)', 'Sbm::item/$1');

// Kamus Kode Akun Belanja (Modul Belajar RKAKL TA 2027 Divhumas Polri)
$routes->get('akun', 'AccountCodes::index');
$routes->get('akun/api/search', 'AccountCodes::apiSearch');
$routes->get('akun/(:segment)', 'AccountCodes::detail/$1');
$routes->get('kamus-akun', 'AccountCodes::index');

// Buku Panduan Aplikasi (Manual Book Interaktif)
$routes->get('panduan', 'Panduan::index');

// Data Kegiatan & Uraian Kegiatan (Dinamis per-user module access)
$routes->get('kegiatan', 'Activities::index', ['filter' => ['auth', 'module:kegiatan']]);
$routes->get('kegiatan/detail/(:num)', 'Activities::detail/$1', ['filter' => ['auth', 'module:kegiatan']]);
$routes->get('kegiatan/uraian', 'ActivityDescriptions::index', ['filter' => ['auth', 'module:kegiatan']]);
$routes->get('kegiatan/uraian/detail/(:num)', 'ActivityDescriptions::detail/$1', ['filter' => ['auth', 'module:kegiatan']]);
$routes->get('api/kegiatan/search', 'Activities::search', ['filter' => ['auth', 'module:kegiatan']]);

// Authentication
$routes->get('login', 'Auth::login');
$routes->post('auth/process', 'Auth::process');
$routes->get('logout', 'Auth::logout');
$routes->group('account', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Account::index');
    $routes->post('change-password', 'Account::changePassword');
});

// Operational routes: Administrator and Operator.
$routes->group('admin', ['filter' => 'auth'], static function ($routes) {
    // Realisasi Bulanan
    $routes->get('realisasi', 'Admin\Realizations::index', ['filter' => 'module:realisasi']);
    $routes->post('realisasi/update-cell', 'Admin\Realizations::updateCell', ['filter' => 'module:realisasi']);

    // Import LRA / SP2D
    $routes->get('import', 'Admin\Imports::index', ['filter' => 'module:import_lra']);
    $routes->post('import/preview', 'Admin\Imports::preview', ['filter' => 'module:import_lra']);
    $routes->post('import/commit', 'Admin\Imports::commit', ['filter' => 'module:import_lra']);
    $routes->get('import/history', 'Admin\Imports::history', ['filter' => 'module:import_lra']);
    $routes->get('import/template', 'Admin\Imports::downloadTemplate', ['filter' => 'module:import_lra']);

    // Rencana Penarikan Anggaran (RPA)
    $routes->get('rpa', 'Admin\Rpa::index', ['filter' => 'module:rpa']);
    $routes->get('rpa/detail/(:num)', 'Admin\Rpa::detail/$1', ['filter' => 'module:rpa']);
    $routes->post('rpa/import', 'Admin\Rpa::import', ['filter' => 'module:rpa_import']);

    // Rincian Kertas Kerja (RKAKL) — Tree SAKTI & Upload Revisi Terarsip
    $routes->get('rkakl', 'Admin\Rkakl::index', ['filter' => 'module:rkakl']);
    $routes->post('rkakl/upload', 'Admin\Rkakl::upload', ['filter' => 'module:rkakl_upload']);

    // IKPA Kemenkeu
    $routes->get('ikpa', 'Admin\Ikpa::index', ['filter' => 'module:ikpa']);
    $routes->post('ikpa/save', 'Admin\Ikpa::save', ['filter' => 'module:ikpa']);
    $routes->post('ikpa/import-pdf', 'Admin\Ikpa::importPdf', ['filter' => 'module:ikpa']);

    // Pagu DIPA & Target Triwulan
    $routes->get('pagu', 'Admin\Settings::paguDipa', ['filter' => 'module:pagu']);
    $routes->post('settings/save-targets', 'Admin\Settings::saveTargets', ['filter' => 'module:pagu']);
    $routes->post('settings/save-pagu-dipa', 'Admin\Settings::savePaguDipa', ['filter' => 'module:pagu']);
    $routes->get('settings/export-excel', 'Admin\Settings::exportExcel', ['filter' => 'module:pagu']);

    // Arsip & Komparasi RKAKL Multi-Tahun (ADK SAKTI)
    $routes->get('rkakl-archive', 'Admin\RkaklArchive::index', ['filter' => 'module:rkakl_archive']);
    $routes->post('rkakl-archive/inspect', 'Admin\RkaklArchive::inspect', ['filter' => 'module:rkakl_archive']);
    $routes->post('rkakl-archive/upload', 'Admin\RkaklArchive::upload', ['filter' => 'module:rkakl_archive']);
    $routes->post('rkakl-archive/upload-manual', 'Admin\RkaklArchive::uploadManual', ['filter' => 'module:rkakl_archive']);
    $routes->post('rkakl-archive/set-latest/(:num)', 'Admin\RkaklArchive::setLatest/$1', ['filter' => 'module:rkakl_archive']);
    $routes->post('rkakl-archive/delete/(:num)', 'Admin\RkaklArchive::delete/$1', ['filter' => 'module:rkakl_archive']);
    $routes->get('rkakl-archive/pdf/(:num)', 'Admin\RkaklArchive::downloadPdf/$1', ['filter' => 'module:rkakl_archive']);
    $routes->get('rkakl-archive/diff', 'Admin\RkaklArchive::diff', ['filter' => 'module:rkakl_archive']);
    $routes->get('rkakl-archive/export-excel', 'Admin\RkaklArchive::exportExcel', ['filter' => 'module:rkakl_archive']);

    // Kelola Standar Biaya SBM
    $routes->group('', ['filter' => 'module:sbm_admin'], static function ($routes) {
        $routes->get('sbm', 'Admin\Sbm::index');
        $routes->post('sbm/regulasi/create', 'Admin\Sbm::createRegulasi');
        $routes->get('sbm/regulasi/(:num)', 'Admin\Sbm::regulasi/$1');
        $routes->post('sbm/regulasi/update/(:num)', 'Admin\Sbm::updateRegulasi/$1');
        $routes->post('sbm/regulasi/delete/(:num)', 'Admin\Sbm::deleteRegulasi/$1');
        $routes->post('sbm/regulasi/(:num)/item/create', 'Admin\Sbm::createItem/$1');
        $routes->get('sbm/item/(:num)', 'Admin\Sbm::item/$1');
        $routes->post('sbm/item/update/(:num)', 'Admin\Sbm::updateItem/$1');
        $routes->post('sbm/item/delete/(:num)', 'Admin\Sbm::deleteItem/$1');
        $routes->post('sbm/item/(:num)/harga/create', 'Admin\Sbm::createHarga/$1');
        $routes->post('sbm/harga/update/(:num)', 'Admin\Sbm::updateHarga/$1');
        $routes->post('sbm/harga/delete/(:num)', 'Admin\Sbm::deleteHarga/$1');
    });

    $routes->group('', ['filter' => 'role:admin'], static function ($routes) {
        $routes->get('settings', 'Admin\Settings::index');
        $routes->post('settings/add-year', 'Admin\Settings::addYear');
        $routes->post('settings/set-active-year', 'Admin\Settings::setActiveYear');
        $routes->post('settings/save-general', 'Admin\Settings::saveGeneral');
        $routes->get('settings/backup', 'Admin\Settings::backupDatabase');
        $routes->get('settings/backup-sbm', 'Admin\Settings::backupSbm');
        $routes->get('settings/backup-rkakl', 'Admin\Settings::backupRkaklArchive');
        $routes->get('settings/backup-all', 'Admin\Settings::backupAll');
        $routes->get('users', 'Admin\Users::index');
        $routes->post('users/create', 'Admin\Users::create');
        $routes->post('users/update/(:num)', 'Admin\Users::update/$1');
        $routes->post('users/update-modules/(:num)', 'Admin\Users::updateModules/$1');
        $routes->post('users/update-pin/(:num)', 'Admin\Users::updatePin/$1');
        $routes->post('users/generate-pin/(:num)', 'Admin\Users::generatePin/$1');
        $routes->post('users/reset-password/(:num)', 'Admin\Users::resetPassword/$1');
        $routes->post('users/generate-token/(:num)', 'Admin\Users::generateToken/$1');
        $routes->post('users/delete/(:num)', 'Admin\Users::delete/$1');
        $routes->get('logs', 'Admin\Logs::index');
        $routes->get('logs/export', 'Admin\Logs::exportCsv');
        $routes->post('logs/prune', 'Admin\Logs::prune');
    });
});
