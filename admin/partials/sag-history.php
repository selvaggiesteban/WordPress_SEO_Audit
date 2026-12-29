<?php
/**
 * History partial
 */
if (!defined('ABSPATH'))
    exit;

$paged = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
$per_page = 20;

$args = array(
    'post_type' => 'post',
    'posts_per_page' => $per_page,
    'paged' => $paged,
    'meta_key' => '_sag_generated',
    'meta_value' => '1',
    'orderby' => 'date',
    'order' => 'DESC',
    'post_status' => array('publish', 'draft', 'pending'),
);

$query = new WP_Query($args);
?>
<div class="sag-wrap">
    <div class="sag-header">
        <h1><span class="dashicons dashicons-list-view"></span>
            <?php _e('Article History', 'seo-article-generator'); ?>
        </h1>
    </div>

    <div class="sag-card">
        <?php if ($query->have_posts()): ?>
            <table class="sag-history-table">
                <thead>
                    <tr>
                        <th>
                            <?php _e('Date', 'seo-article-generator'); ?>
                        </th>
                        <th>
                            <?php _e('Title', 'seo-article-generator'); ?>
                        </th>
                        <th>
                            <?php _e('Keyword', 'seo-article-generator'); ?>
                        </th>
                        <th>
                            <?php _e('Words', 'seo-article-generator'); ?>
                        </th>
                        <th>
                            <?php _e('Type', 'seo-article-generator'); ?>
                        </th>
                        <th>
                            <?php _e('Status', 'seo-article-generator'); ?>
                        </th>
                        <th>
                            <?php _e('Actions', 'seo-article-generator'); ?>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($query->have_posts()):
                        $query->the_post(); ?>
                        <tr>
                            <td>
                                <?php echo get_the_date('Y-m-d H:i'); ?>
                            </td>
                            <td><strong>
                                    <?php echo esc_html(wp_trim_words(get_the_title(), 8)); ?>
                                </strong></td>
                            <td>
                                <?php echo esc_html(get_post_meta(get_the_ID(), '_sag_focus_keyword', true)); ?>
                            </td>
                            <td>
                                <?php echo intval(get_post_meta(get_the_ID(), '_sag_word_count', true)); ?>
                            </td>
                            <td>
                                <?php echo esc_html(get_post_meta(get_the_ID(), '_sag_article_type', true)); ?>
                            </td>
                            <td>
                                <?php if (get_post_status() === 'publish'): ?>
                                    <span class="sag-badge sag-badge-success">
                                        <?php _e('Published', 'seo-article-generator'); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="sag-badge sag-badge-draft">
                                        <?php _e('Draft', 'seo-article-generator'); ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="<?php echo get_edit_post_link(); ?>" class="sag-btn sag-btn-outline"
                                    style="padding:4px 10px; font-size:12px;">
                                    <?php _e('Edit', 'seo-article-generator'); ?>
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <?php
            // Pagination
            $total_pages = $query->max_num_pages;
            if ($total_pages > 1): ?>
                <div style="margin-top:20px; text-align:center;">
                    <?php
                    echo paginate_links(array(
                        'base' => add_query_arg('paged', '%#%'),
                        'format' => '',
                        'current' => $paged,
                        'total' => $total_pages,
                    ));
                    ?>
                </div>
            <?php endif; ?>

            <?php wp_reset_postdata(); ?>

        <?php else: ?>
            <div class="sag-alert sag-alert-info">
                <span class="dashicons dashicons-info"></span>
                <?php _e('No articles generated yet. Create your first article!', 'seo-article-generator'); ?>
                <a href="<?php echo admin_url('admin.php?page=sag-create'); ?>" class="sag-btn sag-btn-primary"
                    style="margin-left:12px;">
                    <?php _e('Create Article', 'seo-article-generator'); ?>
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>