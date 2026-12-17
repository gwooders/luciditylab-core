<?php
namespace luciditylab\craftFormBuilder\services;

use Craft;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use luciditylab\craftFormBuilder\elements\Form;
use craft\helpers\Html;
use craft\helpers\StringHelper;
use craft\helpers\UrlHelper;
use yii\base\Component;

class FormsService extends Component
{

    private const INPUT_TYPES = [
        'formFieldText',
        'formFieldTextarea',
        'formFieldDropdown',
        'formFieldRadio',
        'formFieldCheckbox',
        'formFieldConsent',
        'formFieldFile',
        'formFieldHidden',
    ];

    // the body text style in _email/confirmation.twig
    private const EMAIL_TEXT_STYLE = "font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Helvetica, Arial, sans-serif;font-size:16px;line-height:24px;color:#1A1A1A;mso-line-height-rule:exactly;";

    public function getFieldDefinitions(Form $form): array
    {
        $definitions = [];
        $usedHandles = [];

        foreach ($form->formFields->all() as $block) {
            $type = $block->type->handle;

            // section headings carry no handle and collect nothing
            if (!in_array($type, self::INPUT_TYPES, true)) {
                $definitions[] = [
                    'type' => $type,
                    'isInput' => false,
                    'heading' => $block->heading ?? null,
                    'bodyText' => $block->bodyText ?? null,
                ];
                continue;
            }

            $handle = $this->resolveHandle($block, $usedHandles);
            $usedHandles[] = $handle;

            $definitions[] = [
                'type' => $type,
                'isInput' => true,
                'handle' => $handle,
                'label' => (string)($block->formFieldLabel ?? ''),
                'required' => (bool)($block->formFieldRequired ?? false),
                'instructions' => $block->formFieldInstructions ?? null,
                'placeholder' => $block->formFieldPlaceholder ?? null,
                // dropdown values are option objects; compare them as strings (match() is strict)
                'width' => (string)($block->formFieldWidth ?? '') ?: 'full',
                'inputType' => (string)($block->formFieldInputType ?? '') ?: 'text',
                'maxLength' => $block->formFieldMaxLength ?? null,
                'rows' => $block->formFieldRows ?? 5,
                'options' => $this->normaliseOptions($block->formFieldOptions ?? null),
                'allowMultiple' => (bool)($block->formFieldAllowMultiple ?? false),
                'optionsInRow' => (bool)($block->formFieldOptionsInRow ?? false),
                'defaultValue' => $block->formFieldDefaultValue ?? null,
                'fileTypes' => $this->normaliseFileTypes($block->formFieldAllowedFileTypes ?? null),
                'maxFileSize' => (int)($block->formFieldMaxFileSize ?? 5),
                'consentText' => $block->formFieldConsentText ?? null,
            ];
        }

        return $definitions;
    }

    private function resolveHandle($block, array $usedHandles): string
    {
        $handle = trim((string)($block->formFieldHandle ?? ''));

        if ($handle === '') {
            $handle = StringHelper::toKebabCase((string)($block->formFieldLabel ?? ''));
        } else {
            $handle = StringHelper::toKebabCase($handle);
        }

        if ($handle === '') {
            $handle = 'field-' . $block->id;
        }

        // ensure uniqueness within the form
        $base = $handle;
        $i = 2;
        while (in_array($handle, $usedHandles, true)) {
            $handle = "{$base}-{$i}";
            $i++;
        }

        return $handle;
    }

    private function normaliseOptions(?array $rows): array
    {
        if (!$rows) {
            return [];
        }

        $options = [];

        foreach ($rows as $row) {
            $label = trim((string)($row['label'] ?? ''));
            $value = trim((string)($row['value'] ?? ''));

            if ($label === '' && $value === '') {
                continue;
            }

            // let editors fill in only the label and have the value follow
            $options[] = [
                'label' => $label !== '' ? $label : $value,
                'value' => $value !== '' ? $value : $label,
                'default' => !empty($row['default']),
            ];
        }

        return $options;
    }

    private function normaliseFileTypes(?string $raw): array
    {
        if (!$raw) {
            return [];
        }

        $types = preg_split('/[\s,]+/', strtolower($raw), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_map(fn(string $t) => ltrim($t, '.'), $types));
    }

    // $html escapes the answers, so a visitor can't put links or markup in an email
    public function interpolate(string $subject, array $payload, Form $form, bool $html = false): string
    {
        return preg_replace_callback('/\{([a-z0-9\-_]+)\}/i', function(array $m) use ($payload, $form, $html) {
            $key = $m[1];

            if ($key === 'form') {
                $value = (string)$form->title;
            } else {
                // handles are stored kebab-cased (first-name), but editors write
                // them as typed in the field's settings (firstName)
                $value = $payload[$key] ?? $payload[StringHelper::toKebabCase($key)] ?? '';
                $value = is_array($value) ? implode(', ', $value) : (string)$value;
            }

            return $html ? Html::encode($value) : $value;
        }, $subject) ?? $subject;
    }

    // A confirmation message as HTML. A rich text field's value already is; plain
    // text (a site whose field is still plain text) gets a paragraph per blank line
    public function messageHtml(string $message): string
    {
        $message = trim($message);

        if ($message === '' || preg_match('/<(p|ul|ol|div|h[1-6]|blockquote)[\s>]/i', $message)) {
            return $message;
        }

        $paragraphs = preg_split('/\R\s*\R/', $message, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return implode('', array_map(
            fn(string $paragraph) => '<p>' . nl2br(Html::encode(trim($paragraph)), false) . '</p>',
            $paragraphs
        ));
    }

    // Inline styles on the message's HTML, as email clients drop <style> rules,
    // matching confirmation.twig. Links starting with "/" get the site's address
    // (here and in htmlToText), as a relative link goes nowhere from an inbox
    public function emailHtml(string $html): string
    {
        $body = $this->htmlBody($html);
        $first = true;

        foreach ($body->childNodes as $block) {
            if (!$block instanceof DOMElement) {
                continue;
            }

            $margin = $first ? '20px' : '16px';
            $first = false;
            $padding = in_array($block->tagName, ['ul', 'ol'], true) ? 'padding:0 0 0 24px;' : '';
            $block->setAttribute('class', 't-ink');
            $block->setAttribute('style', "margin:$margin 0 0;$padding" . self::EMAIL_TEXT_STYLE);
        }

        foreach ($body->getElementsByTagName('li') as $item) {
            $item->setAttribute('style', 'margin:4px 0 0;');
        }

        foreach ($body->getElementsByTagName('a') as $link) {
            $link->setAttribute('href', $this->absoluteUrl($link->getAttribute('href')));
            $link->setAttribute('class', 't-ink');
            $link->setAttribute('style', 'color:#1A1A1A;text-decoration:underline;');
        }

        $out = '';

        foreach ($body->childNodes as $node) {
            $out .= $body->ownerDocument->saveHTML($node);
        }

        return $out;
    }

    // The plain text part of an email: a blank line between paragraphs, lists as
    // "- " or "1. ", and each link's address after its words
    public function htmlToText(string $html): string
    {
        $text = $this->nodeText($this->htmlBody($html));

        return trim(preg_replace(['/[ \t]*\n[ \t]*/', '/\n{3,}/'], ["\n", "\n\n"], $text));
    }

    private function absoluteUrl(string $href): string
    {
        return str_starts_with($href, '/') && !str_starts_with($href, '//')
            ? rtrim(UrlHelper::siteUrl(), '/') . $href
            : $href;
    }

    private function htmlBody(string $html): DOMElement
    {
        $doc = new DOMDocument();
        // the encoding hint stops UTF-8 (’, é) being read as Latin-1
        $doc->loadHTML('<?xml encoding="UTF-8"><body>' . $html . '</body>', LIBXML_NOERROR | LIBXML_NOWARNING);

        return $doc->getElementsByTagName('body')->item(0);
    }

    private function nodeText(DOMNode $node): string
    {
        $text = '';
        $number = 0;

        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMText) {
                $text .= preg_replace('/\s+/', ' ', $child->textContent);
                continue;
            }

            if (!$child instanceof DOMElement) {
                continue;
            }

            $inner = $this->nodeText($child);
            $href = $child->tagName === 'a' ? $this->absoluteUrl($child->getAttribute('href')) : '';

            $text .= match ($child->tagName) {
                'br' => "\n",
                'p', 'div', 'ul', 'ol' => "\n\n" . trim($inner) . "\n\n",
                'li' => "\n" . ($node instanceof DOMElement && $node->tagName === 'ol' ? ++$number . '. ' : '- ') . trim($inner),
                'a' => $href !== '' && preg_replace('/^mailto:/i', '', $href) !== trim($inner) ? "$inner ($href)" : $inner,
                default => $inner,
            };
        }

        return $text;
    }

    public function getRecipients(Form $form): array
    {
        $raw = (string)($form->recipients ?? '');
        $lines = preg_split('/[\r\n,;]+/', $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $valid = [];

        foreach ($lines as $line) {
            $address = trim($line);

            if ($address !== '' && filter_var($address, FILTER_VALIDATE_EMAIL)) {
                $valid[] = $address;
            } elseif ($address !== '') {
                Craft::warning("Form Builder: skipping invalid recipient \"{$address}\" on form {$form->id}", __METHOD__);
            }
        }

        return array_values(array_unique($valid));
    }
}
