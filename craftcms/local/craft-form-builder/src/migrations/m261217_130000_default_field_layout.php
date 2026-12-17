<?php
namespace luciditylab\craftFormBuilder\migrations;

use craft\db\Migration;
use luciditylab\craftFormBuilder\FormBuilderPlugin;

/**
 * Sites installed before the plugin created a default Form layout get it now,
 * unless they already have one.
 */
class m261217_130000_default_field_layout extends Migration
{
    public function safeUp(): bool
    {
        echo FormBuilderPlugin::getInstance()->forms->ensureDefaultFieldLayout()
            ? "    > created the default Form field layout\n"
            : "    > kept the existing Form field layout (or the form fields aren't installed yet)\n";

        return true;
    }

    public function safeDown(): bool
    {
        echo "m261217_130000_default_field_layout leaves the Form field layout in place.\n";
        return true;
    }
}
