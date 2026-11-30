<?php

declare(strict_types=1);

namespace iutnc\deefy\action;

abstract class Action
{
    protected string $httpMethod;
    protected string $scriptName;

    public function __construct()
    {
        $this->httpMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $this->scriptName = $_SERVER['SCRIPT_NAME'] ?? 'index.php';
    }

    abstract public function execute(): string;

    protected static function e(string $valeur): string
    {
        return htmlspecialchars($valeur, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    protected static function message(string $texte, string $type = 'info'): string
    {
        return '<p class="message ' . $type . '">' . self::e($texte) . '</p>';
    }
}
