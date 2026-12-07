<?php
namespace Config;

use CodeIgniter\Config\AutoloadConfig;

class Autoload extends AutoloadConfig
{
    public $psr4 = [
        APP_NAMESPACE => APPPATH,
        'Config' => APPPATH . 'Config',
    ];
    public $classmap = [];
    public $files = [];
    // Security helper menyediakan csrf_token(), csrf_hash(), dan csrf_header().
    // Muat secara global agar endpoint API maupun filter keamanan selalu tersedia.
    public $helpers = ['url', 'form', 'security'];
}
