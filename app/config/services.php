<?php

/**
 * Services + Dice DI wiring.
 *
 * Bootstrap (web) provides:
 *   @var \flight\Engine<object> $app
 *   @var \App\Utils\Config      $config
 *   @var string                 $projectRoot
 *   @var string                 $ds
 *   @var string                 $nonce
 *
 * Runway 1.x also requires this file after loading config.php, with $config as
 * the raw array and no $app. Skip full wiring in that CLI context.
 */

use App\Utils\Config;
use App\Utils\DatabaseFactory;
use App\Utils\EmailSender;
use Dice\Dice;
use flight\database\SimplePdo;
use flight\debug\tracy\TracyExtensionLoader;
use flight\Engine;
use flight\Session;
use Tracy\Debugger;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

// Runway loads config.php then services.php for config:get/set. No Engine yet.
if (!isset($app) || !($app instanceof Engine) || !($config instanceof Config)) {
    return;
}

// ---------------------------------------------------------------------------
// Tracy
// ---------------------------------------------------------------------------
$logDir = $projectRoot . $ds . 'app' . $ds . 'log';
if (!is_dir($logDir)) {
    mkdir($logDir, 0775, true);
}

if ($config->isDebug()) {
    Debugger::enable(Debugger::Development);
} else {
    Debugger::enable(Debugger::Production);
}
Debugger::$logDirectory = $logDir;
Debugger::$strictMode = true;

if (Debugger::$showBar === true && PHP_SAPI !== 'cli' && class_exists(TracyExtensionLoader::class)) {
    new TracyExtensionLoader($app);
}

// ---------------------------------------------------------------------------
// Database (SimplePdo) — optional if driver is empty
// ---------------------------------------------------------------------------
$db = null;
if (DatabaseFactory::isEnabled($config)) {
    $db = DatabaseFactory::create($config);
    // Optional Flight::db() for ecosystem code; app layer should inject SimplePdo
    $app->map('db', function () use ($db) {
        return $db;
    });
}

// ---------------------------------------------------------------------------
// Twig
// ---------------------------------------------------------------------------
$viewsPath = $projectRoot . $ds . 'app' . $ds . 'views';
$twigCache = $projectRoot . $ds . 'app' . $ds . 'cache' . $ds . 'twig';
if (!is_dir($twigCache)) {
    mkdir($twigCache, 0775, true);
}

$loader = new FilesystemLoader($viewsPath);
$twig = new Environment($loader, [
    'cache' => $config->isDebug() ? false : $twigCache,
    'debug' => $config->isDebug(),
    'auto_reload' => $config->isDebug(),
]);

$twig->addGlobal('csp_nonce', $nonce);
$twig->addGlobal('app_env', $config->env());
// Always trailing slash so {{ base_url }}posts joins correctly under subpaths
$twig->addGlobal('base_url', $config->baseUrl());

// Map Flight render → Twig (single documented view path)
$app->map('renderTwig', function (string $template, array $data = []) use ($app, $twig) {
    // Allow "welcome" or "welcome.twig"
    if (substr($template, -5) !== '.twig') {
        $template .= '.twig';
    }
    $app->response()->write($twig->render($template, $data));
});

// ---------------------------------------------------------------------------
// Session (flightphp/session)
// ---------------------------------------------------------------------------
$sessionOptions = [
    'prefix' => (string) $config->get('session.prefix', 'flight_sess_'),
    'auto_commit' => true,
];
$savePath = $config->get('session.save_path');
if ($savePath !== null && $savePath !== '') {
    $sessionOptions['save_path'] = (string) $savePath;
}
// Defer session start on CLI
if (PHP_SAPI === 'cli') {
    $sessionOptions['start_session'] = false;
}
$session = new Session($sessionOptions);

// Optional PHP view renderer for projects that use PHP templates.
$app->map('render', function (string $template, array $data = []) use ($app, $viewsPath, $db, $projectRoot, $session) {
    // User preferences (language + notifications), stored server-side.
    $locale = \App\Utils\Translator::DEFAULT_LOCALE;
    $notificationsEnabled = true;
    if ($db instanceof \flight\database\SimplePdo) {
        $userId = (int) $session->get('user_id');
        if ($userId > 0) {
            try {
                $preferences = new \App\Model\UserPreferenceModel($db);
                $locale = \App\Utils\Translator::normalize((string) ($preferences->getValue($userId, 'langue') ?? $locale));
                $notificationsEnabled = $preferences->getValue($userId, 'notifications') !== '0';
            } catch (\Throwable $exception) {
                // Table not migrated yet: fall back to defaults.
            }
        }
    }
    $data += [
        't' => \App\Utils\Translator::load($locale, $projectRoot . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'lang'),
        'locale' => $locale,
        'notificationsEnabled' => $notificationsEnabled,
    ];
    if (preg_match('#^[a-zA-Z0-9_/-]+$#', $template) !== 1 || strpos($template, '..') !== false) {
        throw new InvalidArgumentException('Invalid PHP view name: ' . $template);
    }

    $viewPath = $viewsPath . DIRECTORY_SEPARATOR . $template . '.php';
    if (!is_file($viewPath)) {
        throw new RuntimeException('PHP view not found: ' . $template);
    }

    extract($data, EXTR_SKIP);
    ob_start();
    try {
        require $viewPath;
        $html = (string) ob_get_clean();
    } catch (Throwable $exception) {
        ob_end_clean();
        throw $exception;
    }

    $app->response()
        ->header('Content-Type', 'text/html; charset=utf-8')
        ->write($html);
});

// Render a project page for URLs that do not match any route.
$app->map('notFound', function () use ($app, $config) {
    $app->response()->clearBody()->status(404);
    $app->render('clients/erreur', [
        'base_url' => $config->baseUrl(),
        'code' => 404,
        'title' => 'Page introuvable',
        'message' => 'La page demandée n’existe pas ou a été déplacée.',
        'homeUrl' => '/',
    ]);
});

// Render a generic user-friendly error page with no technical trace.
$app->map('error', function (Throwable $exception) use ($app, $config) {
    if (class_exists(Debugger::class)) {
        Debugger::log($exception, Debugger::EXCEPTION);
    } else {
        error_log($exception->getMessage());
    }

    $app->response()->clearBody()->status(500);
    $app->render('clients/erreur', [
        'base_url' => $config->baseUrl(),
        'code' => 500,
        'title' => 'Une erreur est survenue',
        'message' => 'L’opération n’a pas pu aboutir pour le moment. Veuillez réessayer ou revenir à l’accueil.',
        'homeUrl' => '/',
    ]);
});


// ---------------------------------------------------------------------------
// Dice + Engine substitutions (required — see Flight DI docs)
// ---------------------------------------------------------------------------
$container = new Dice();

// Critical: reuse the same Engine instance; do not construct a new one
$substitutions = [
    Engine::class => $app,
    Config::class => $config,
    Environment::class => $twig,
    Session::class => $session,
    EmailSender::class => new EmailSender($config),
];

if ($db instanceof SimplePdo) {
    $substitutions[SimplePdo::class] = $db;
}

$container = $container->addRule('*', [
    'substitutions' => $substitutions,
]);

// Shared rules for classes resolved by name (belt + suspenders)
$container = $container->addRule(Config::class, ['shared' => true]);
$container = $container->addRule(Environment::class, ['shared' => true]);
$container = $container->addRule(Session::class, ['shared' => true]);
$container = $container->addRule(EmailSender::class, ['shared' => true]);
if ($db instanceof SimplePdo) {
    $container = $container->addRule(SimplePdo::class, ['shared' => true]);
}

$app->registerContainerHandler(function ($class, $params) use ($container) {
    return $container->create($class, $params);
});

// Helper for non-route code: $app->make(SomeClass::class)
$app->map('make', function ($class, $params = []) use ($container) {
    return $container->create($class, $params);
});
