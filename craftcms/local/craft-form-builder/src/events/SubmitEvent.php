<?php
namespace luciditylab\craftFormBuilder\events;

use luciditylab\craftFormBuilder\elements\Form;
use luciditylab\craftFormBuilder\models\Submission;
use yii\base\Event;

/**
 * A visitor's submission passed validation and the spam check, and has been
 * saved. Sites listen for it to pass submissions on (analytics, a CRM)
 * without changing the plugin.
 */
class SubmitEvent extends Event
{
    public Form $form;

    public Submission $submission;

    /**
     * @var array Submitted values, keyed by field handle
     */
    public array $payload = [];

    /**
     * @var array The form's field definitions, e.g. for finding its email field
     */
    public array $definitions = [];
}
