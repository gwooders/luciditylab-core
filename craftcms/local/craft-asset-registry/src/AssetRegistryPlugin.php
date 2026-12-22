<?php
namespace luciditylab\craftAssetRegistry;

use Craft;
use craft\base\Plugin;
use craft\web\View;
use craft\events\TemplateEvent;
use luciditylab\craftAssetRegistry\services\AssetRegistryService;
use luciditylab\craftAssetRegistry\extensions\AssetRegistryTwigExtension;
use yii\base\Event;

class AssetRegistryPlugin extends Plugin
{
    public function init(): void
    {
        parent::init();

        $this->setComponents([
            'assetRegistry' => AssetRegistryService::class,
        ]);

        Craft::$app->view->registerTwigExtension(new AssetRegistryTwigExtension());

        Event::on(
            View::class,
            View::EVENT_AFTER_RENDER_PAGE_TEMPLATE,
            function (TemplateEvent $event) {
                $theme = Craft::$app->getGlobals()->getSetByHandle('configuration')->theme ?? 'default';
                $registry = $this->assetRegistry;

                // inline, so no stylesheet blocks the first paint
                $styleTags = '';
                foreach ($registry->getStylesheets() as $path) {
                    $styleTags .= $registry->inlineStyle("css/themes/{$theme}/{$path}.css");
                }

                $scriptTags = '';
                foreach ($registry->getScripts() as $path) {
                    $src = $registry->url("js/{$path}.js");
                    $scriptTags .= "<script type=\"module\" src=\"{$src}\"></script>\n";
                }

                $event->output = str_replace('<!--REGISTERED_STYLES-->', $styleTags, $event->output);
                $event->output = str_replace('<!--REGISTERED_SCRIPTS-->', $scriptTags, $event->output);
            }
        );
    }
}