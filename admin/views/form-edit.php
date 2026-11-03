<?php

if (!defined('ABSPATH')) {
    exit;
}

$is_edit = $form !== null;

$page_title = $is_edit
    ? __('Edit form', 'bakpak-forms')
    : __('Create form', 'bakpak-forms');

$action = $is_edit
    ? 'bpf_update_form'
    : 'bpf_create_form';

$nonce_action = $is_edit
    ? 'bpf_update_form_' . absint($form->id)
    : 'bpf_create_form';

$cancel_url = admin_url('admin.php?page=bakpak-forms');
?>

<div class="wrap">
    <h1><?php echo esc_html($page_title); ?></h1>

    <form
        method="post"
        action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
    >
        <input
            type="hidden"
            name="action"
            value="<?php echo esc_attr($action); ?>"
        >

        <?php if ($is_edit) : ?>
            <input
                type="hidden"
                name="form_id"
                value="<?php echo esc_attr($form->id); ?>"
            >
        <?php endif; ?>

        <?php wp_nonce_field($nonce_action); ?>

        <table class="form-table">
            <tbody>
                <tr>
                    <th scope="row">
                        <label for="bpf-title">
                            <?php esc_html_e('Form title', 'bakpak-forms'); ?>
                        </label>
                    </th>

                    <td>
                        <input
                            type="text"
                            id="bpf-title"
                            name="title"
                            class="regular-text"
                            value="<?php echo $is_edit ? esc_attr($form->title) : ''; ?>"
                            required
                            maxlength="255"
                        >

                        <p class="description">
                            <?php esc_html_e('Enter a name for your form.', 'bakpak-forms'); ?>
                        </p>
                    </td>
                </tr>

                <?php if ($is_edit) : ?>

                    <tr>
                        <th scope="row">
                            <label for="bpf-slug">
                                <?php esc_html_e('Slug', 'bakpak-forms'); ?>
                            </label>
                        </th>

                        <td>
                            <input
                                type="text"
                                id="bpf-slug"
                                name="slug"
                                class="regular-text"
                                value="<?php echo esc_attr($form->slug); ?>"
                            >

                            <p class="description">
                                <?php esc_html_e('A unique identifier for the form.', 'bakpak-forms'); ?>
                            </p>
                        </td>
                    </tr>

                <?php endif; ?>

                <tr>
                    <th scope="row">
                        <label for="bpf-description">
                            <?php esc_html_e('Description', 'bakpak-forms'); ?>
                        </label>
                    </th>

                    <td>
                        <textarea
                            id="bpf-description"
                            name="description"
                            rows="5"
                            class="large-text"
                        ><?php echo $is_edit ? esc_textarea($form->description) : ''; ?></textarea>

                        <p class="description">
                            <?php esc_html_e('Optional description of this form.', 'bakpak-forms'); ?>
                        </p>
                    </td>
                </tr>
            </tbody>
        </table>

        <?php
        submit_button(
            $is_edit
                ? __('Save changes', 'bakpak-forms')
                : __('Create form', 'bakpak-forms')
        );
        ?>

        <a href="<?php echo esc_url($cancel_url); ?>" class="button button-secondary">
            <?php esc_html_e('Cancel', 'bakpak-forms'); ?>
        </a>
    </form>
</div>
