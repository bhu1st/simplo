<?php
namespace Simplo;

class Simplo
{
    private $VERSION = '0.7.0';
    public $container;

    public function __construct()
    {
        $this->container = new Container();
        $this->bootstrap();
    }

    protected function bootstrap()
    {
        // Bind database configuration (optional if config/database.php does not exist)
        $this->container->set('config.db', function () {
            $dbConfigPath = dirname(__DIR__, 1) . '/config/database.php';
            if (!file_exists($dbConfigPath)) {
                return null;
            }
            $config = require $dbConfigPath;
            return is_array($config) ? $config : null;
        });

        // Bind a single, shared database connection
        $dbInstance = null;
        $dbResolved = false;
        $dbWarning = null;

        $this->container->set('db', function ($c) use (&$dbInstance, &$dbResolved, &$dbWarning) {
            if ($dbResolved) {
                return $dbInstance;
            }
            $dbResolved = true;

            $config = $c->get('config.db');
            if (empty($config) || empty($config['database'])) {
                return null;
            }

            try {
                $driver = $config['driver'] ?? 'mysql';
                $host = $config['host'] ?? 'localhost';
                $database = $config['database'];
                $charset = $config['charset'] ?? 'utf8mb4';
                $username = $config['username'] ?? '';
                $password = $config['password'] ?? '';

                $dsn = "{$driver}:host={$host};dbname={$database};charset={$charset}";
                $dbInstance = new Database($dsn, $username, $password);
            } catch (\PDOException $e) {
                $dbWarning = "Could not connect to database '{$config['database']}'. Please check config/database.php and use the correct database. (" . $e->getMessage() . ")";
                trigger_error($dbWarning, E_USER_WARNING);
                $dbInstance = null;
            }

            return $dbInstance;
        });

        $this->container->set('db.warning', function () use (&$dbWarning) {
            return $dbWarning;
        });

        // Bind the theme configuration
        $this->container->set('config.theme', function () {
            $themeConfigPath = dirname(__DIR__, 1) . '/config/theme.php';
            if (!file_exists($themeConfigPath)) {
                return [];
            }
            return require $themeConfigPath;
        });
    }

    public function run()
    {
        $router = new Router($this->container);

        // Load the routes
        $routes = require dirname(__DIR__, 1) . '/config/routes.php';
        $routes($router);

        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $method = $_SERVER['REQUEST_METHOD'];

        // A simple way to handle sub-directory installs
        $script_name = str_replace('/index.php', '', $_SERVER['SCRIPT_NAME']);
        $uri = str_replace($script_name, '', $uri);
        $uri = empty($uri) ? '/' : $uri;

        try {
            $router->dispatch($uri, $method);
        } catch (\Exception $e) {
            // Add proper error handling/logging here
            echo "Error: " . $e->getMessage();
        }
    }
}