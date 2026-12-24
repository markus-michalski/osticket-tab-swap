<?php

/**
 * PHPUnit Bootstrap File
 */

// Load Composer autoloader
require_once __DIR__ . '/../vendor/autoload.php';

// Define constants that osTicket normally provides
// For unit tests, we don't need the real osTicket - we use mocks below
if (!defined('INCLUDE_DIR')) {
    define('INCLUDE_DIR', __DIR__ . '/../include/');
}

if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', '/');
}

// osTicket's translation function
function __($text) {
    return $text;
}

// Mock osTicket classes for testing (order matters!)

class PluginConfig {
    private $config = [];

    public function get($key, $default = null) {
        return $this->config[$key] ?? $default;
    }

    public function set($key, $value) {
        $this->config[$key] = $value;
        return true;
    }

    public static function translate($plugin) {
        return [
            function($x) { return $x; },
            function($x, $y, $n) { return $n != 1 ? $y : $x; }
        ];
    }
}

class PluginInstance {
    public $vars;
    private $enabled;

    public function __construct($vars, $enabled = true) {
        $this->vars = $vars;
        $this->enabled = $enabled;
    }

    public function isEnabled() {
        return $this->enabled;
    }
}

class Plugin {
    protected $config;

    /** @var PluginInstance[] */
    public $instances = [];

    /** @var bool Whether the update with the settings after the creation works */
    public $updateWorks = true;

    /** @var array<string, string> Errors of that update, empty when only the database fails */
    public $updateErrors = [];

    public function __construct() {
        $this->config = new PluginConfig();
    }

    public function getConfig() {
        return $this->config;
    }

    public function getPluginUrl() {
        return '/include/plugins/tab-swap';
    }

    public function getName() {
        return 'Tab Swap';
    }

    public function getNumInstances() {
        return count($this->instances);
    }

    public function isMultiInstance() {
        return true;
    }

    public function canAddInstance() {
        return !$this->getNumInstances() || $this->isMultiInstance();
    }

    // Like osTicket: does not ask canAddInstance(), and returns the instance even when
    // the update with the settings failed
    public function addInstance($vars, &$errors) {
        if (empty($vars['name'])) {
            $errors['name'] = 'Name Required';
            return false;
        }
        $instance = new PluginInstance($vars, $this->updateWorks && !empty($vars['isactive']));
        $this->instances[] = $instance;
        $errors = array_merge($errors, $this->updateErrors);
        return $instance;
    }
}

class Signal {
    private static $handlers = [];

    public static function connect($signal, $callback) {
        self::$handlers[$signal][] = $callback;
    }

    public static function send($signal, ...$args) {
        if (isset(self::$handlers[$signal])) {
            foreach (self::$handlers[$signal] as $handler) {
                call_user_func_array($handler, $args);
            }
        }
    }

    public static function hasHandler($signal) {
        return isset(self::$handlers[$signal]) && count(self::$handlers[$signal]) > 0;
    }

    public static function reset() {
        self::$handlers = [];
    }
}

class Ticket {
    const PERM_REPLY = 1;
}

class BooleanField {
    public function __construct($config) {}
}

class VisibilityConstraint {
    const HIDDEN = 1;
    public function __construct($query, $type) {}
}

class Q {
    public function __construct($conditions) {}
}
