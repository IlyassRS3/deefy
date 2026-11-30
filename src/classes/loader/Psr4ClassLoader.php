<?php

declare(strict_types=1);

namespace iutnc\deefy\loader;

/**
 * Autoloader conforme PSR-4 : associe un préfixe de namespace à un répertoire.
 * Utilisé si les dépendances composer ne sont pas installées.
 */
class Psr4ClassLoader
{
    private string $prefix;
    private string $baseDir;

    public function __construct(string $prefix, string $baseDir)
    {
        $this->prefix = rtrim($prefix, '\\') . '\\';
        $this->baseDir = rtrim($baseDir, '/') . '/';
    }

    public function loadClass(string $className): void
    {
        if (strncmp($className, $this->prefix, strlen($this->prefix)) !== 0) {
            return;
        }

        $relative = substr($className, strlen($this->prefix));
        $file = $this->baseDir . str_replace('\\', '/', $relative) . '.php';

        if (is_file($file)) {
            require_once $file;
        }
    }

    public function register(): void
    {
        spl_autoload_register([$this, 'loadClass']);
    }
}
