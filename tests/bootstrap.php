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

/**
 * osTicket's translation function
 *
 * @param string $text
 * @return string
 */
function __($text) {
    return $text;
}

// The stubs below behave like osTicket 1.18.5 (include/class.plugin.php). Do not add
// methods osTicket does not have, except for the marked test helpers.

abstract class PluginConfig {
    /** @var array<string, array<string, mixed>> Saved values per namespace, osTicket's config table */
    public static $table = [];

    /** @var string|null */
    private $namespace;

    /** @var array<string, mixed> */
    private $values = [];

    /**
     * @param string|null $namespace
     * @param array<string, mixed> $defaults
     */
    public function __construct($namespace, $defaults = []) {
        $this->namespace = $namespace;
        $saved = self::$table[(string) $namespace] ?? [];
        foreach ($this->getOptions() as $name => $field) {
            // The default of the option only counts while no value is saved
            $this->values[$name] = $saved[$name] ?? $defaults[$name] ?? $field->get('default');
        }
    }

    /** @return array<string, BooleanField> */
    public function getOptions() {
        return [];
    }

    /**
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function get($key, $default = null) {
        return $this->values[$key] ?? $default;
    }

    /**
     * Hook of osTicket: an error added here keeps the values from being saved
     *
     * @param array<string, mixed> $config
     * @param array<string, string> $errors
     * @return bool
     */
    public function pre_save(&$config, &$errors) {
        return true;
    }

    /**
     * Shortened: osTicket takes the values from a form, where a missing switch is off
     *
     * @param array<string, mixed> $vars
     * @param array<string, string> $errors
     * @return bool
     */
    public function store($vars, &$errors) {
        $data = [];
        foreach ($this->getOptions() as $name => $field) {
            $data[$name] = !empty($vars[$name]);
        }
        if (!$this->pre_save($data, $errors) || $errors) {
            return false;
        }
        self::$table[(string) $this->namespace] = $data;
        return true;
    }
}

class PluginInstance {
    /** @var int */
    private static $lastId = 0;

    /** @var int */
    private $id;

    /** @var Plugin */
    private $plugin;

    /** @var string */
    private $name;

    /** @var bool */
    private $enabled = false;

    /** @var PluginConfig|null */
    private $config;

    /** @param string $name */
    public function __construct(Plugin $plugin, $name) {
        $this->id = ++self::$lastId;
        $this->plugin = $plugin;
        $this->name = $name;
    }

    /** @return string */
    public function getName() {
        return $this->name;
    }

    /** @return bool */
    public function isEnabled() {
        return $this->enabled;
    }

    /** @return string */
    public function getNamespace() {
        return 'plugin.1.instance.' . $this->id;
    }

    /**
     * @param array<string, mixed> $defaults
     * @return PluginConfig
     */
    public function getConfig($defaults = []) {
        if (!isset($this->config)) {
            $class = $this->plugin->config_class;
            $this->config = new $class($this->getNamespace(), $defaults);
        }
        return $this->config;
    }

    /**
     * @param array<string, mixed> $vars
     * @param array<string, string> $errors
     * @return bool
     */
    public function update($vars, &$errors) {
        if (!$this->getConfig()->store($vars, $errors)) {
            return false;
        }
        $this->enabled = !empty($vars['isactive']);
        $this->name = $vars['name'];
        // The next request reads the saved values
        $this->config = null;
        return true;
    }

    /** @return void */
    public function bootstrap() {
        if ($this->isEnabled() && $this->plugin->getConfig($this)) {
            $this->plugin->bootstrap();
        }
    }
}

class Plugin {
    /** @var class-string<PluginConfig>|null */
    public $config_class = null;

    /** @var PluginConfig|null Config of the instance that is being bootstrapped */
    public $config;

    /** @var PluginInstance[] */
    public $instances = [];

    /** @return string */
    public function getName() {
        return 'Tab Swap';
    }

    /** @return int */
    public function getNumInstances() {
        return count($this->instances);
    }

    /** @return bool */
    public function isMultiInstance() {
        return true;
    }

    /** @return bool */
    public function canAddInstance() {
        return !$this->getNumInstances() || $this->isMultiInstance();
    }

    /**
     * Without an instance: the one being bootstrapped, otherwise an empty config
     *
     * @param array<string, mixed> $defaults
     * @return PluginConfig
     */
    public function getConfig(?PluginInstance $instance = null, $defaults = []) {
        if (!isset($this->config) || $instance) {
            $class = $this->config_class;
            $this->config = $instance ? $instance->getConfig($defaults) : new $class(null, $defaults);
        }
        return $this->config;
    }

    /**
     * Does not ask canAddInstance(), and returns the instance even when the update with
     * the settings failed
     *
     * @param array<string, mixed> $vars
     * @param array<string, string> $errors
     * @return PluginInstance|false
     */
    public function addInstance($vars, &$errors) {
        if (empty($vars['name'])) {
            $errors['name'] = 'Name Required';
        } else {
            foreach ($this->instances as $instance) {
                if ($instance->getName() === $vars['name']) {
                    $errors['name'] = 'Name already in use';
                }
            }
        }
        if ($errors) {
            return false;
        }
        $instance = new PluginInstance($this, $vars['name']);
        $this->instances[] = $instance;
        $this->config = null;
        $instance->update($vars, $errors);
        return $instance;
    }

    /** @return bool|array<string, string> */
    public function enable() {
        return true;
    }

    /** @return void */
    public function bootstrap() {
    }

    /**
     * @param string $domain
     * @return array{0: callable, 1: callable}
     */
    public static function translate($domain) {
        return [
            function($x) { return $x; },
            function($x, $y, $n) { return $n != 1 ? $y : $x; }
        ];
    }
}

class PluginManager {
    /**
     * Shortened to one active plugin, which osTicket reads from its database
     *
     * @return void
     */
    public function bootstrap(Plugin $plugin) {
        foreach ($plugin->instances as $instance) {
            $instance->bootstrap();
        }
        // The plugin has no config any more when the signals arrive
        $plugin->config = null;
    }
}

class Signal {
    /** @var array<string, callable[]> */
    private static $handlers = [];

    /**
     * @param string $signal
     * @param callable $callback
     * @return void
     */
    public static function connect($signal, $callback) {
        self::$handlers[$signal][] = $callback;
    }

    /**
     * @param string $signal
     * @param object $object
     * @return void
     */
    public static function send($signal, $object) {
        foreach (self::$handlers[$signal] ?? [] as $handler) {
            $handler($object);
        }
    }

    /**
     * Test helper
     *
     * @param string $signal
     * @return bool
     */
    public static function hasHandler($signal) {
        return !empty(self::$handlers[$signal]);
    }

    /**
     * Test helper
     *
     * @return void
     */
    public static function reset() {
        self::$handlers = [];
    }
}

class Ticket {
}

class BooleanField {
    /** @var array<string, mixed> */
    private $config;

    /** @param array<string, mixed> $config */
    public function __construct($config) {
        $this->config = $config;
    }

    /**
     * @param string $what
     * @param mixed $default
     * @return mixed
     */
    public function get($what, $default = null) {
        return $this->config[$what] ?? $default;
    }
}
