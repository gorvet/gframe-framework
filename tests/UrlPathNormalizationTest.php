<?php

namespace GFrame\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

#[RunTestsInSeparateProcesses]
final class UrlPathNormalizationTest extends TestCase
{
    public static function paths(): array
    {
        return [
            'subdirectory root' => ['/demo/index.php', '/demo', [''], 'es', '', 'web'],
            'query without path' => ['/demo/index.php', '/demo?search=test', [''], 'es', '', 'web'],
            'trailing slash' => ['/demo/index.php', '/demo/', [''], 'es', '', 'web'],
            'root installation' => ['/index.php', '/', [''], 'es', '', 'web'],
            'localized route' => ['/demo/index.php', '/demo/en/products/42?sort=name', ['products', '42'], 'en', 'en products products-42', 'web'],
            'transport route' => ['/demo/index.php', '/demo/api/products?limit=10', ['api', 'products'], 'es', 'api products', 'api'],
            'malformed URL' => ['/demo/index.php', '/demohttp://:', [''], 'es', '', 'web'],
            'request without path' => ['/index.php', '?search=test', ['search=test'], 'es', 'search=test', 'web'],
        ];
    }

    #[DataProvider('paths')]
    public function testPathsPreserveRoutingAndBodyClasses(string $script, string $uri, array $segments, string $language, string $classes, string $type): void
    {
        define('SUPPORTED_LANGS', ['es', 'en']);
        $previous = $_SERVER;
        $_SERVER['SCRIPT_NAME'] = $script;
        $_SERVER['REQUEST_URI'] = $uri;
        set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
            throw new \ErrorException($message, 0, $severity, $file, $line);
        });
        try {
            $router = new \Router();
            $route = new \ReflectionMethod($router, 'getLanguageAndUri');
            self::assertSame($segments, $route->invoke($router));
            self::assertSame($language, APP_LANG);
            $transport = new \ReflectionMethod($router, 'detectIntendedType');
            self::assertSame($type, $transport->invoke($router));
            $render = (new \ReflectionClass(\Render::class))->newInstanceWithoutConstructor();
            $body = new \ReflectionMethod($render, 'buildBodyClasses');
            $params = ['templateName' => 'catalog', 'actionName' => 'index'];
            self::assertSame(($classes === '' ? ' ' : $classes . ' ') . 'tpl-catalog act-index', $body->invoke($render, $params));
            self::assertSame('tpl-error act-error404', $body->invoke($render, ['templateName' => 'error', 'actionName' => 'error404']));
        } finally {
            restore_error_handler();
            $_SERVER = $previous;
        }
    }

    public function testSelectNormalizesNullWithoutChangingColumnSelection(): void
    {
        $model = (new \ReflectionClass(UrlPathNormalizationModel::class))->newInstanceWithoutConstructor();
        $selection = new \ReflectionProperty(\ORM::class, 'select');
        set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
            throw new \ErrorException($message, 0, $severity, $file, $line);
        });
        try {
            self::assertSame($model, $model->select(null));
            self::assertSame('', $selection->getValue($model));
            $model->select(' name ', ' COUNT(*) AS total ');
            self::assertSame('name, COUNT(*) AS total', $selection->getValue($model));
            $model->select('*');
            self::assertSame('*', $selection->getValue($model));
        } finally {
            restore_error_handler();
        }
    }
}

final class UrlPathNormalizationModel extends \ORM {}
