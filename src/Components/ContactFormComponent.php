<?php

declare(strict_types=1);

namespace PageCarton\Components;

use PageCarton\Theme\ThemeComponent;
use PageCarton\Theme\ThemeState;

/**
 * A contact form beside the ways to reach you. On a PageCarton site the form is PageCarton's own
 * contact form, so messages arrive in the site's inbox; the editor and the HTML5 export show the same
 * fields as a plain form (the HTML5 export sends it with the visitor's email program).
 */
final class ContactFormComponent extends AbstractComponent
{
    public function getType(): string
    {
        return 'contact-form';
    }

    public function schema(): array
    {
        return ['required' => ['heading'], 'properties' => ['heading' => 'string', 'description' => 'string', 'email' => 'string', 'phone' => 'string', 'hours' => 'string', 'button_text' => 'string']];
    }

    public function renderEditor(ThemeComponent $c, ThemeState $t): string
    {
        return $this->render($c, $t, true);
    }

    public function renderExport(ThemeComponent $c, ThemeState $t): string
    {
        return $this->render($c, $t, false);
    }

    private function render(ThemeComponent $c, ThemeState $t, bool $editor): string
    {
        $p = $this->props($c, $t);
        $email = trim((string) ($p['email'] ?? ''));

        return $this->section($c, self::layout($p, self::form($p, $email !== '' ? 'mailto:' . $email : '#')), $editor, $t);
    }

    /**
     * The heading, contact details and the form beside them.
     *
     * @param array<string,mixed> $p
     */
    public static function layout(array $p, string $form): string
    {
        $e = fn(mixed $value) => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $details = '';
        $email = trim((string) ($p['email'] ?? ''));
        $phone = trim((string) ($p['phone'] ?? ''));
        $hours = trim((string) ($p['hours'] ?? ''));
        if ($email !== '') {
            $details .= '<li><span>Email</span><a href="mailto:' . $e($email) . '">' . $e($email) . '</a></li>';
        }
        if ($phone !== '') {
            $details .= '<li><span>Phone</span><a href="tel:' . $e(preg_replace('/[^\d+]/', '', $phone)) . '">' . $e($phone) . '</a></li>';
        }
        if ($hours !== '') {
            $details .= '<li><span>Hours</span>' . $e($hours) . '</li>';
        }
        $description = trim((string) ($p['description'] ?? ''));

        return '<div class="pc-contact"><div class="pc-contact-intro"><h2>' . $e($p['heading'] ?? 'Send us a message') . '</h2>'
            . ($description !== '' ? '<p>' . $e($description) . '</p>' : '') . ($details !== '' ? '<ul class="pc-contact-details">' . $details . '</ul>' : '') . '</div>'
            . '<div class="pc-form">' . $form . '</div></div>';
    }

    /** @param array<string,mixed> $p */
    private static function form(array $p, string $action): string
    {
        $e = fn(mixed $value) => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $mail = str_starts_with($action, 'mailto:') ? ' method="post" enctype="text/plain"' : '';

        return '<form action="' . $e($action) . '"' . $mail . '>'
            . '<label>Your name<input type="text" name="name" autocomplete="name" required></label>'
            . '<label>Email address<input type="email" name="email" autocomplete="email" required></label>'
            . '<label>Phone <small>(optional)</small><input type="tel" name="phone" autocomplete="tel"></label>'
            . '<label>Message<textarea name="message" rows="5" required></textarea></label>'
            . '<button class="pc-button" type="submit">' . $e(trim((string) ($p['button_text'] ?? '')) ?: 'Send message') . '</button></form>';
    }
}
