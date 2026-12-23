<?php

namespace Stackless\Core;

defined('ABSPATH') || exit;

final class Plugin
{
    /** @var Plugin|null */
    private static $instance;

    /** @var ModuleRegistry */
    private $modules;

    public static function instance(): Plugin
    {
        if (!self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct()
    {
        $this->modules = new ModuleRegistry();
    }

    public function modules(): ModuleRegistry
    {
        return $this->modules;
    }

    public function boot(): void
    {
        Staff::boot();
        Assets::register();
        OrderQuery::boot();
        LiveStore::boot();
        CartUpdates::boot();
        $this->modules->discover();
        Installer::maybeUpgrade($this->modules);
        OptionCache::prime($this->modules);
        $this->modules->bootEnabled();
        Rewrites::boot($this->modules);

        if (is_admin()) {
            (new \Stackless\Admin\SettingsPage($this->modules))->register();
        }

        do_action('stackless_loaded', $this);
    }
}
