<?php

namespace craft\contentmigrations;

use Craft;
use craft\db\Migration;
use craft\fieldlayoutelements\CustomField;
use luciditylab\craftFormBuilder\elements\Form;

/**
 * Forms get a Confirmation Subject, the confirmation email's subject. The Form
 * field layout lives in the database (Forms → Settings), not project config,
 * so this puts the field just above Confirmation Message on existing sites.
 */
class m261217_120000_confirmation_subject_in_form_layout extends Migration
{
    public function safeUp(): bool
    {
        $fields = Craft::$app->getFields();
        $subject = $fields->getFieldByHandle('confirmationSubject');
        $message = $fields->getFieldByHandle('confirmationMessage');

        if (!$subject || !$message) {
            echo "    > the confirmation fields aren't installed yet; apply project config first\n";
            return false;
        }

        $layout = $fields->getLayoutByType(Form::class);

        if ($layout->getFieldById($subject->id)) {
            echo "    > the Form layout already has Confirmation Subject\n";
            return true;
        }

        foreach ($layout->getTabs() as $tab) {
            $elements = $tab->getElements();

            foreach ($elements as $i => $element) {
                if ($element instanceof CustomField && $element->getFieldUid() === $message->uid) {
                    array_splice($elements, $i, 0, [new CustomField($subject)]);
                    $tab->setElements($elements);

                    if (!$fields->saveLayout($layout)) {
                        throw new \RuntimeException('Couldn’t save the Form field layout');
                    }

                    echo "    > added Confirmation Subject above Confirmation Message\n";
                    return true;
                }
            }
        }

        echo "    > the Form layout has no Confirmation Message; add Confirmation Subject in Forms → Settings\n";
        return true;
    }

    public function safeDown(): bool
    {
        echo "m261217_120000_confirmation_subject_in_form_layout leaves the field in the layout.\n";
        return true;
    }
}
