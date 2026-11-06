<?php

if (!defined('ABSPATH')) {
    exit;
}

$filters = array(
    '' => __('All forms', 'bakpak-forms'),
    'draft' => __('Drafts', 'bakpak-forms'),
    'published' => __('Published', 'bakpak-forms'),
    'closed' => __('Closed', 'bakpak-forms'),
    'archived' => __('Archived', 'bakpak-forms'),
);

$status_labels = array(
    'draft' => __('Draft', 'bakpak-forms'),
    'published' => __('Published', 'bakpak-forms'),
    'closed' => __('Closed', 'bakpak-forms'),
    'archived' => __('Archived', 'bakpak-forms'),
);
?>

<div class="wrap">
    <h1 class="wp-heading-inline">
        <?php esc_html_e('Forms', 'bakpak-forms'); ?>
    </h1>

    <a
        href="<?php echo esc_url(admin_url('admin.php?page=bakpak-forms&action=create')); ?>"
        class="page-title-action"
    >
        <?php esc_html_e('Create form', 'bakpak-forms'); ?>
    </a>

    <hr class="wp-header-end">

    <ul class="subsubsub">
        <?php
        $filter_links = array();

        foreach ($filters as $status => $label) {
            $url = add_query_arg(
                array(
                    'page' => 'bakpak-forms',
                    'status' => $status,
                ),
                admin_url('admin.php')
            );

            $link = sprintf(
                '<a href="%1$s" %2$s>%3$s</a>',
                esc_url($url),
                $status === $status_filter ? 'class="current"' : '',
                esc_html($label)
            );

            $filter_links[] = $link;
        }

        echo implode(' | ', $filter_links);
        ?>
    </ul>

    <div class="clear"></div>

    <?php if (empty($forms)) : ?>

        <div class="notice notice-info">
            <p>
                <?php esc_html_e('No forms found. Create your first form to get started.', 'bakpak-forms'); ?>
            </p>
        </div>

    <?php else : ?>

        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th scope="col">
                        <?php esc_html_e('Title', 'bakpak-forms'); ?>
                    </th>

                    <th scope="col">
                        <?php esc_html_e('Status', 'bakpak-forms'); ?>
                    </th>

                    <th scope="col">
                        <?php esc_html_e('Last updated', 'bakpak-forms'); ?>
                    </th>

                    <th scope="col">
                        <?php esc_html_e('Actions', 'bakpak-forms'); ?>
                    </th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($forms as $form) : ?>
                    <?php
                    $form_id = absint($form->id);

                    $edit_url = add_query_arg(
                        array(
                            'page' => 'bakpak-forms',
                            'action' => 'edit',
                            'form_id' => $form_id,
                        ),
                        admin_url('admin.php')
                    );

                    $builder_url = add_query_arg(
                        array(
                            'page' => 'bakpak-forms',
                            'action' => 'builder',
                            'form_id' => $form_id,
                        ),
                        admin_url('admin.php')
                    );

                    $public_url = home_url(
                        '/forms/' . rawurlencode($form->slug) . '/'
                    );

                    $status = $form->status;
                    ?>

                    <tr>
                        <td>
                            <strong>
                                <a href="<?php echo esc_url($edit_url); ?>">
                                    <?php echo esc_html($form->title); ?>
                                </a>
                            </strong>
                        </td>

                        <td>
                            <?php
                            echo esc_html(
                                isset($status_labels[$status])
                                    ? $status_labels[$status]
                                    : ucfirst($status)
                            );
                            ?>
                        </td>

                        <td>
                            <?php
                            echo esc_html(
                                mysql2date(
                                    get_option('date_format') . ' ' . get_option('time_format'),
                                    $form->updated_at
                                )
                            );
                            ?>
                        </td>

                        <td>
                            <a href="<?php echo esc_url($builder_url); ?>">
                                <?php esc_html_e('Build', 'bakpak-forms'); ?>
                            </a>

                            <span aria-hidden="true"> | </span>

                            <a href="<?php echo esc_url($edit_url); ?>">
                                <?php esc_html_e('Edit', 'bakpak-forms'); ?>
                            </a>

  <span aria-hidden="true"> | </span>

<?php
$responses_url = add_query_arg(
    array(
        'page' => 'bakpak-forms',
        'action' => 'submissions',
        'form_id' => $form_id,
    ),
    admin_url('admin.php')
);

$response_count = isset($submission_counts[$form_id])
    ? $submission_counts[$form_id]
    : 0;
?>
<a href="<?php echo esc_url($responses_url); ?>">
    <?php printf(esc_html__('Responses (%d)', 'bakpak-forms'), $response_count); ?>
</a>

                            <?php if ($status === 'published' || $status === 'closed') : ?>
                                <span aria-hidden="true"> | </span>

                                <a
                                    href="<?php echo esc_url($public_url); ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    <?php esc_html_e('View form', 'bakpak-forms'); ?>
                                </a>
                            <?php endif; ?>

                            <span aria-hidden="true"> | </span>

                            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="bpf-inline-action">
                                <input type="hidden" name="action" value="bpf_duplicate_form">
                                <input type="hidden" name="form_id" value="<?php echo esc_attr($form_id); ?>">
                                <?php wp_nonce_field('bpf_duplicate_form_' . $form_id); ?>

                                <button type="submit" class="button-link">
                                    <?php esc_html_e('Duplicate', 'bakpak-forms'); ?>
                                </button>
                            </form>

                            <?php if ($status === 'draft') : ?>

                                <span aria-hidden="true"> | </span>

                                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="bpf-inline-action">
                                    <input type="hidden" name="action" value="bpf_publish_form">
                                    <input type="hidden" name="form_id" value="<?php echo esc_attr($form_id); ?>">
                                    <?php wp_nonce_field('bpf_publish_form_' . $form_id); ?>

                                    <button type="submit" class="button-link">
                                        <?php esc_html_e('Publish', 'bakpak-forms'); ?>
                                    </button>
                                </form>

                            <?php elseif ($status === 'published') : ?>

                                <span aria-hidden="true"> | </span>

                                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="bpf-inline-action">
                                    <input type="hidden" name="action" value="bpf_close_form">
                                    <input type="hidden" name="form_id" value="<?php echo esc_attr($form_id); ?>">
                                    <?php wp_nonce_field('bpf_close_form_' . $form_id); ?>

                                    <button type="submit" class="button-link">
                                        <?php esc_html_e('Close form', 'bakpak-forms'); ?>
                                    </button>
                                </form>

                                <span aria-hidden="true"> | </span>

                                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="bpf-inline-action">
                                    <input type="hidden" name="action" value="bpf_unpublish_form">
                                    <input type="hidden" name="form_id" value="<?php echo esc_attr($form_id); ?>">
                                    <?php wp_nonce_field('bpf_unpublish_form_' . $form_id); ?>

                                    <button type="submit" class="button-link">
                                        <?php esc_html_e('Unpublish', 'bakpak-forms'); ?>
                                    </button>
                                </form>

                            <?php elseif ($status === 'closed') : ?>

                                <span aria-hidden="true"> | </span>

                                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="bpf-inline-action">
                                    <input type="hidden" name="action" value="bpf_reopen_form">
                                    <input type="hidden" name="form_id" value="<?php echo esc_attr($form_id); ?>">
                                    <?php wp_nonce_field('bpf_reopen_form_' . $form_id); ?>

                                    <button type="submit" class="button-link">
                                        <?php esc_html_e('Reopen', 'bakpak-forms'); ?>
                                    </button>
                                </form>

                                <span aria-hidden="true"> | </span>

                                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="bpf-inline-action">
                                    <input type="hidden" name="action" value="bpf_unpublish_form">
                                    <input type="hidden" name="form_id" value="<?php echo esc_attr($form_id); ?>">
                                    <?php wp_nonce_field('bpf_unpublish_form_' . $form_id); ?>

                                    <button type="submit" class="button-link">
                                        <?php esc_html_e('Unpublish', 'bakpak-forms'); ?>
                                    </button>
                                </form>

                            <?php endif; ?>

                            <span aria-hidden="true"> | </span>

                            <?php if ($status === 'archived') : ?>

                                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="bpf-inline-action">
                                    <input type="hidden" name="action" value="bpf_restore_form">
                                    <input type="hidden" name="form_id" value="<?php echo esc_attr($form_id); ?>">
                                    <?php wp_nonce_field('bpf_restore_form_' . $form_id); ?>

                                    <button type="submit" class="button-link">
                                        <?php esc_html_e('Restore', 'bakpak-forms'); ?>
                                    </button>
                                </form>

                            <?php else : ?>

                                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="bpf-inline-action">
                                    <input type="hidden" name="action" value="bpf_archive_form">
                                    <input type="hidden" name="form_id" value="<?php echo esc_attr($form_id); ?>">
                                    <?php wp_nonce_field('bpf_archive_form_' . $form_id); ?>

                                    <button type="submit" class="button-link">
                                        <?php esc_html_e('Archive', 'bakpak-forms'); ?>
                                    </button>
                                </form>

                            <?php endif; ?>

                            <span aria-hidden="true"> | </span>

                            <form
                                method="post"
                                action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
                                class="bpf-inline-action"
                                onsubmit="return confirm('<?php echo esc_attr(__('Permanently delete this form and all its submissions?', 'bakpak-forms')); ?>');"
                            >
                                <input type="hidden" name="action" value="bpf_delete_form">
                                <input type="hidden" name="form_id" value="<?php echo esc_attr($form_id); ?>">
                                <?php wp_nonce_field('bpf_delete_form_' . $form_id); ?>

                                <button type="submit" class="button-link submitdelete">
                                    <?php esc_html_e('Delete', 'bakpak-forms'); ?>
                                </button>
                            </form>
                        </td>
                                        </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <?php endif; ?>
</div>
