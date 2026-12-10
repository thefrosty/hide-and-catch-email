<?php
/**
 * Email gate form: details step.
 *
 * Override by copying this file to yourtheme/hide-and-catch-email/form-details.php.
 * Keep the field names (hace_*) and the hidden inputs; the script and server rely on them.
 *
 * @package HideAndCatchEmail
 *
 * @var array{post_id:int, gate_id:string, step:string, intro:string, action:string, message:string, is_error:bool, values:array<string, mixed>, errors:array<string, string>} $ctx
 */

defined('ABSPATH') || exit;

$hace_uid     = 'hace-' . $ctx['gate_id'];
$hace_value   = static fn(string $field): string => is_scalar($ctx['values'][$field] ?? null) ? (string) $ctx['values'][$field] : '';
$hace_error   = static fn(string $field): string => (string) ($ctx['errors'][$field] ?? '');
$hace_invalid = static fn(string $field): string => $hace_error($field) !== '' ? ' aria-invalid="true"' : '';
$hace_err_el  = static function (string $field) use ($hace_uid, $hace_error): void {
    printf(
        '<span class="hace-field__error" id="%1$s-%2$s-error" data-hace-error="%2$s"%3$s>%4$s</span>',
        esc_attr($hace_uid),
        esc_attr($field),
        $hace_error($field) === '' ? ' hidden' : '',
        esc_html($hace_error($field))
    );
};
?>
<?php if (trim($ctx['intro']) !== '') : ?>
    <div class="hace-intro"><?php echo wpautop(esc_html($ctx['intro'])); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped before wpautop. ?></div>
<?php endif; ?>

<form class="hace-form hace-form--details" method="post" action="<?php echo esc_url($ctx['action']); ?>">
    <p class="hace-message<?php echo $ctx['is_error'] ? ' is-error' : ''; ?>" role="status" aria-live="polite"<?php echo '' === $ctx['message'] ? ' hidden' : ''; ?>><?php echo esc_html($ctx['message']); ?></p>

    <p class="hace-field">
        <label for="<?php echo esc_attr($hace_uid); ?>-name"><?php esc_html_e('Your full name', 'hide-and-catch-email'); ?></label>
        <input type="text" id="<?php echo esc_attr($hace_uid); ?>-name" name="hace_name" value="<?php echo esc_attr($hace_value('name')); ?>" autocomplete="name" maxlength="100" required aria-describedby="<?php echo esc_attr($hace_uid); ?>-name-error"<?php echo $hace_invalid('name'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
        <?php $hace_err_el('name'); ?>
    </p>

    <p class="hace-field">
        <label for="<?php echo esc_attr($hace_uid); ?>-email"><?php esc_html_e('Your email', 'hide-and-catch-email'); ?></label>
        <input type="email" id="<?php echo esc_attr($hace_uid); ?>-email" name="hace_email" value="<?php echo esc_attr($hace_value('raw_email') ?: $hace_value('email')); ?>" autocomplete="email" required aria-describedby="<?php echo esc_attr($hace_uid); ?>-email-error"<?php echo $hace_invalid('email'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
        <?php $hace_err_el('email'); ?>
    </p>

    <p class="hace-field">
        <label for="<?php echo esc_attr($hace_uid); ?>-message"><?php esc_html_e('Comments', 'hide-and-catch-email'); ?></label>
        <textarea id="<?php echo esc_attr($hace_uid); ?>-message" name="hace_message" rows="5" maxlength="5000"<?php echo apply_filters('hace_require_message', true) ? ' required' : ''; ?> aria-describedby="<?php echo esc_attr($hace_uid); ?>-message-error"<?php echo $hace_invalid('message'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_textarea($hace_value('message')); ?></textarea>
        <?php $hace_err_el('message'); ?>
    </p>

    <?php if (apply_filters('hace_allow_send_copy', true, get_post($ctx['post_id']))) : ?>
        <p class="hace-field hace-field--checkbox">
            <input type="checkbox" id="<?php echo esc_attr($hace_uid); ?>-send-copy" name="hace_send_copy" value="1"<?php checked($hace_value('send_copy') !== ''); ?>>
            <label for="<?php echo esc_attr($hace_uid); ?>-send-copy"><?php esc_html_e('Send a copy of this message to my email', 'hide-and-catch-email'); ?></label>
        </p>
    <?php endif; ?>

    <div class="hace-hp" aria-hidden="true">
        <label for="<?php echo esc_attr($hace_uid); ?>-hp"><?php esc_html_e('Leave this field empty', 'hide-and-catch-email'); ?></label>
        <input type="text" id="<?php echo esc_attr($hace_uid); ?>-hp" name="hace_hp" value="" tabindex="-1" autocomplete="off">
    </div>

    <input type="hidden" name="hace_action" value="submit">
    <input type="hidden" name="hace_step" value="details">
    <input type="hidden" name="hace_post_id" value="<?php echo esc_attr((string) $ctx['post_id']); ?>">
    <input type="hidden" name="hace_gate" value="<?php echo esc_attr($ctx['gate_id']); ?>">

    <p class="hace-actions">
        <button type="submit" class="hace-submit wp-element-button"><?php esc_html_e('Submit', 'hide-and-catch-email'); ?></button>
    </p>
</form>
