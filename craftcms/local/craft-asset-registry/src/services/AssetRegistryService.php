<?php
namespace luciditylab\craftAssetRegistry\services;

use Craft;
use yii\base\Component;

class AssetRegistryService extends Component
{
    private array $stylesheets = [];
    private array $scripts = [];

    public function registerStylesheet(string $category, string $name): void
    {
        $this->stylesheets["{$category}:{$name}"] = "{$category}/{$name}";
    }

    public function registerScript(string $category, string $name): void
    {
        $this->scripts["{$category}:{$name}"] = "{$category}/{$name}";
    }

    public function getStylesheets(): array
    {
        return array_values($this->stylesheets);
    }

    public function getScripts(): array
    {
        return array_values($this->scripts);
    }

    // url of a built frontend file in web/assets, stamped with its build time so browsers and cdns can keep it until the next deploy, e.g. url('js/main.js')
    public function url(string $path): string
    {
        $path = ltrim($path, '/');
        $file = Craft::getAlias('@webroot/assets/' . $path);
        $version = is_file($file) ? filemtime($file) : null;

        return '/assets/' . $path . ($version ? '?v=' . $version : '');
    }
}