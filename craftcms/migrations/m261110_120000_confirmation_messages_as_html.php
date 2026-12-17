<?php

namespace craft\contentmigrations;

use Craft;
use craft\db\Migration;
use luciditylab\craftFormBuilder\elements\Form;
use luciditylab\craftFormBuilder\FormBuilderPlugin;

/**
 * Confirmation Message is now a rich text field, so links can go in the email.
 * Messages written as plain text become a paragraph per blank line, as the
 * email showed them, or the editor would run them together into one.
 */
class m261110_120000_confirmation_messages_as_html extends Migration
{
    public function safeUp(): bool
    {
        $forms = FormBuilderPlugin::getInstance()->forms;

        foreach (Form::find()->status(null)->all() as $form) {
            $message = trim((string)$form->confirmationMessage);
            $html = $forms->messageHtml($message);

            if ($html === $message) {
                continue;
            }

            $form->setFieldValue('confirmationMessage', $html);

            if (!Craft::$app->getElements()->saveElement($form, false)) {
                throw new \RuntimeException("Couldn’t save the confirmation message for “{$form->title}”");
            }

            echo "    > {$form->title}\n";
        }

        return true;
    }

    public function safeDown(): bool
    {
        echo "m261110_120000_confirmation_messages_as_html leaves the messages as HTML.\n";
        return true;
    }
}
