<?php
namespace Config;

use CodeIgniter\Config\BaseConfig;
use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes = Services::routes();
$routes->get('/', 'PortalController::index');
$routes->get('login', 'PortalController::index');
$routes->get('setup', 'SetupController::index');
$routes->post('setup/configure', 'SetupController::configure');
$routes->post('setup', 'SetupController::create');
$routes->post('setup/repair', 'SetupController::repair');
$routes->post('setup/repair-open-basedir', 'SetupController::repairOpenBasedir');
$routes->get('auth', 'Api\\AuthController::showLoginWithToken');
$routes->post('auth', 'Api\\AuthController::loginWithToken');
// URL login admin dibuat unik saat instalasi dan disimpan di .env.
// Instalasi lama tanpa nilai ini tetap memakai URL sebelumnya sampai dikonfigurasi.
$configuredAdminLoginPath = trim((string) env('admin.loginPath', ''), '/');
if ($configuredAdminLoginPath !== '' && preg_match('/^[A-Za-z0-9_-]{12,64}$/', $configuredAdminLoginPath)) {
    $routes->get($configuredAdminLoginPath, 'AdminController::login');
    // Nonaktifkan alamat login standar setelah URL rahasia dikonfigurasi.
    $routes->get('admin/login', static fn () => service('response')->setStatusCode(404)->setBody('Not Found'));
} else {
    $routes->get('admin/login', 'AdminController::login');
}
$routes->get('admin', static fn () => service('response')->setStatusCode(404)->setBody('Not Found'));
$routes->get('admin/dashboard', 'AdminController::dashboard');
$routes->get('admin/network-map', 'AdminController::networkMap');
$routes->get('admin/onu', 'AdminController::onu');
$routes->get('admin/data-pelanggan', static fn () => redirect()->to(site_url('admin/onu'), 301));
$routes->get('admin/devices/(:segment)', 'AdminController::deviceDetail/$1');
$routes->get('admin/log-otp-wa', 'AdminController::logOtpWa');
$routes->get('admin/log-aplikasi', 'AdminController::logAplikasi');
$routes->get('admin/whatsapp', 'AdminController::whatsapp');
$routes->get('admin/status-sistem', 'AdminController::statusSistem');
$routes->get('admin/monitoring-olt', 'AdminController::monitoringOlt');
$routes->get('admin/pengaturan', 'AdminController::pengaturan');
$routes->get('admin/akun', 'AdminController::akun');
$routes->get('admin/manajemen-admin', 'AdminController::manajemenAdmin');
$routes->get('dashboard', 'PortalController::dashboard');

$routes->group('api', static function (RouteCollection $routes): void {
    $routes->get('ping', 'Api\\SystemController::ping');
    $routes->get('config', 'Api\\SystemController::config');
    $routes->post('auth/request-otp', 'Api\\AuthController::requestOtp');
    $routes->post('auth/verify-otp', 'Api\\AuthController::verifyOtp');
    $routes->post('auth/logout', 'Api\\AuthController::logout');

    $routes->get('customer/me', 'Api\\CustomerController::me');
    $routes->get('customer/portal-config', 'Api\\CustomerController::portalConfig');
    $routes->get('customer/device', 'Api\\CustomerController::device');
    $routes->post('customer/device/refresh', 'Api\\CustomerController::refreshDevice');
    $routes->post('customer/wifi/refresh', 'Api\\CustomerController::refreshWifi');
    $routes->get('customer/wifi', 'Api\\CustomerController::wifi');
    $routes->post('customer/wifi/ssid', 'Api\\CustomerController::updateSsid');
    $routes->post('customer/wifi/password', 'Api\\CustomerController::updatePassword');
    $routes->post('customer/device/reboot', 'Api\\CustomerController::reboot');
    $routes->get('customer/refresh-status', 'Api\\CustomerController::refreshStatus');

    $routes->post('admin/auth/login', 'Api\\AdminController::login');
    $routes->post('admin/auth/verify-otp', 'Api\\AdminController::verifyOtp');
    $routes->post('admin/auth/resend-otp', 'Api\\AdminController::resendOtp');
    $routes->post('admin/auth/logout', 'Api\\AdminController::logout');
    $routes->get('admin/status', 'Api\\AdminController::status');
    $routes->get('admin/management', 'Api\\AdminController::adminManagementList');
    $routes->post('admin/management', 'Api\\AdminController::adminManagementCreate');
    $routes->put('admin/management/(:num)', 'Api\\AdminController::adminManagementUpdate/$1');
    $routes->get('admin/health', 'Api\\AdminController::health');
    $routes->get('admin/genieacs/test', 'Api\\AdminController::testGenieacsConnection');
    $routes->get('admin/monitoring/metrics', 'Api\\AdminController::monitoringMetrics');
    $routes->get('admin/monitoring/application-logs', 'Api\\AdminController::applicationLogs');
    $routes->get('admin/settings', 'Api\\AdminController::settings');
    $routes->post('admin/app-update', 'Api\\AdminController::startApplicationUpdate');
    $routes->get('admin/app-update/status', 'Api\\AdminController::applicationUpdateStatus');
    $routes->put('admin/settings', 'Api\\AdminController::saveSettings');
    $routes->post('admin/telegram/test', 'Api\\AdminController::testTelegramBot');
    $routes->get('admin/telegram/token', 'Api\\AdminController::telegramBotToken');
    $routes->post('telegram/webhook', 'Api\\TelegramWebhookController::webhook');
    $routes->get('admin/acs/vendors', 'Api\\AdminController::vendorProfiles');
    $routes->post('admin/acs/vendors', 'Api\\AdminController::saveVendorProfile');
    $routes->delete('admin/acs/vendors/(:num)', 'Api\\AdminController::deleteVendorProfile/$1');
    $routes->get('admin/acs/wifi-security', 'Api\\AdminController::vendorWifiSecurityConfigs');
    $routes->post('admin/acs/wifi-security', 'Api\\AdminController::saveVendorWifiSecurityConfig');
    $routes->delete('admin/acs/wifi-security/(:num)', 'Api\\AdminController::deleteVendorWifiSecurityConfig/$1');
    $routes->post('admin/hioso/test', 'Api\\AdminController::testHiosoConnection');
    $routes->get('admin/hioso/onus', 'Api\\AdminController::hiosoOnus');
    $routes->post('admin/logo', 'Api\\AdminController::uploadLogo');
    $routes->delete('admin/logo', 'Api\\AdminController::deleteLogo');
    $routes->put('admin/credentials', 'Api\\AdminController::credentials');
    $routes->get('admin/network-map', 'Api\\AdminController::networkMapData');
    $routes->post('admin/network-map/sync-genieacs', 'Api\\AdminController::syncNetworkMapGenieacs');
    $routes->post('admin/network-map/nodes', 'Api\\AdminController::saveNetworkMapNode');
    $routes->put('admin/network-map/nodes/(:num)', 'Api\\AdminController::updateNetworkMapNode/$1');
    $routes->delete('admin/network-map/nodes/(:num)', 'Api\\AdminController::deleteNetworkMapNode/$1');
    $routes->post('admin/network-map/lines', 'Api\\AdminController::saveNetworkMapLine');
    $routes->delete('admin/network-map/lines/(:num)', 'Api\\AdminController::deleteNetworkMapLine/$1');
    $routes->put('admin/network-map/settings', 'Api\\AdminController::saveNetworkMapSettings');
    $routes->post('admin/network-map/import', 'Api\\AdminController::importNetworkMap');
    $routes->get('admin/customers', 'Api\\AdminController::customers');
    $routes->get('admin/genieacs/devices', 'Api\\AdminController::genieacsDevices');
    $routes->post('admin/genieacs/device/refresh', 'Api\\AdminController::refreshDeviceDetail');
    $routes->post('admin/genieacs/device/summon', 'Api\\AdminController::refreshDeviceDetail');
    $routes->post('admin/genieacs/devices/summon-bulk', 'Api\\AdminController::summonDevicesBulk');
    $routes->post('admin/genieacs/device/delete', 'Api\\AdminController::deleteGenieacsDevice');
    $routes->post('admin/genieacs/device/tag', 'Api\\AdminController::updateDeviceTag');
    $routes->post('admin/genieacs/device/ssid', 'Api\\AdminController::updateDeviceSsid');
    $routes->post('admin/genieacs/device/system-credentials', 'Api\\AdminController::updateDeviceSystemCredentials');
    $routes->post('admin/genieacs/device/reboot', 'Api\\AdminController::rebootDeviceDetail');
    $routes->get('admin/logs', 'Api\\AdminController::logs');
    $routes->get('admin/otp-delivery-logs', 'Api\\AdminController::otpDeliveryLogs');
    $routes->get('admin/whatsapp/devices', 'Api\\AdminController::whatsappDevices');
    $routes->post('admin/whatsapp/hide', 'Api\\AdminController::whatsappHideDevice');
    $routes->post('admin/whatsapp/restore', 'Api\\AdminController::whatsappRestoreDevice');
    $routes->post('admin/whatsapp/create', 'Api\\AdminController::whatsappCreateDevice');
    $routes->post('admin/whatsapp/cancel-pairing', 'Api\\AdminController::whatsappCancelPairing');
    $routes->post('admin/whatsapp/select', 'Api\\AdminController::whatsappSelectDevice');
    $routes->get('admin/whatsapp/status', 'Api\\AdminController::whatsappStatus');
    $routes->post('admin/whatsapp/qr', 'Api\\AdminController::whatsappQr');
    $routes->post('admin/whatsapp/pair-code', 'Api\\AdminController::whatsappPairCode');
});
