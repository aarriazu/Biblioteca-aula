<?php

$SUPPORTED_LANGS = ['es', 'ca'];

//Lenguaje actual, por defecto español
$lang = $_SESSION['lang'] ?? 'es';
if (!in_array($lang, $SUPPORTED_LANGS, true)) { $lang = 'es'; }

$TR = [];
$baseDir = __DIR__ . '/../lang';

$loadLang = function(string $code) use ($baseDir): array {
    $file = $baseDir . '/' . $code . '.php';
    if (is_file($file)) {
        $data = include $file;
        if (is_array($data)) { return $data; }
    }
    return [];
};

$TR['es'] = $loadLang('es');
$TR['ca'] = $loadLang('ca');

//Función de traduccion
function trad(string $key, array $vars = []): string {
    global $TR, $lang;
    $text = $TR[$lang][$key] ?? $TR['es'][$key] ?? $key;
    if ($vars) {
        $text = strtr($text, $vars);
    }
    return $text;
}
