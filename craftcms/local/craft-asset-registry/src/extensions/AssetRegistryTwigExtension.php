<?php
namespace luciditylab\craftAssetRegistry\extensions;

use Craft;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class AssetRegistryTwigExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction('registerStylesheet', [$this, 'registerStylesheet']),
            new TwigFunction('registerScript', [$this, 'registerScript']),
            new TwigFunction('renderRegisteredStyles', fn() => '<!--REGISTERED_STYLES-->', ['is_safe' => ['html']]),
            new TwigFunction('renderRegisteredScripts', fn() => '<!--REGISTERED_SCRIPTS-->', ['is_safe' => ['html']]),
            new TwigFunction('assetUrl', [$this, 'assetUrl']),
            new TwigFunction('inlineStyle', [$this, 'inlineStyle'], ['is_safe' => ['html']]),
        ];
    }

    public function registerStylesheet(string $category, string $name): void
    {
        Craft::$app->plugins->getPlugin('asset-registry')->assetRegistry->registerStylesheet($category, $name);
    }

    public function registerScript(string $category, string $name): void
    {
        Craft::$app->plugins->getPlugin('asset-registry')->assetRegistry->registerScript($category, $name);
    }

    // versioned url of a built frontend file: {{ assetUrl('js/main.js') }}
    public function assetUrl(string $path): string
    {
        return Craft::$app->plugins->getPlugin('asset-registry')->assetRegistry->url($path);
    }

    // a built stylesheet inlined in the page: {{ inlineStyle('js/main.css') }}
    public function inlineStyle(string $path): string
    {
        return Craft::$app->plugins->getPlugin('asset-registry')->assetRegistry->inlineStyle($path);
    }
}