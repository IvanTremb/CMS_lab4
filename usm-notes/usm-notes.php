<?php
/**
 * Plugin Name:       USM Notes
 * Plugin URI:        https://github.com/IvanTremb/CMS_lab4
 * Description:       Добавляет на сайт раздел «Заметки» с приоритетами и датой напоминания.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            Trembach Ivan
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       usm-notes
 */

// Запрет прямого доступа к файлу
if (!defined('ABSPATH')) {
    exit;
}

// Константы плагина
define('USM_NOTES_VERSION', '1.0.0');
define('USM_NOTES_URL', plugin_dir_url(__FILE__));

/**
 * Регистрация типа записей «Заметки»
 */
function usm_notes_register_post_type() {
    $labels = array(
        'name'                  => 'Заметки',
        'singular_name'         => 'Заметка',
        'menu_name'             => 'Заметки',
        'add_new'               => 'Добавить заметку',
        'add_new_item'          => 'Добавить новую заметку',
        'edit_item'             => 'Редактировать заметку',
        'new_item'              => 'Новая заметка',
        'view_item'             => 'Просмотреть заметку',
        'view_items'            => 'Просмотреть заметки',
        'all_items'             => 'Все заметки',
        'search_items'          => 'Искать заметки',
        'not_found'             => 'Заметки не найдены',
        'not_found_in_trash'    => 'В корзине заметок нет',
        'archives'              => 'Архив заметок',
        'featured_image'        => 'Изображение заметки',
        'set_featured_image'    => 'Задать изображение',
        'remove_featured_image' => 'Удалить изображение',
    );

    $args = array(
        'labels'        => $labels,
        'public'        => true,
        'has_archive'   => true,
        'rewrite'       => array('slug' => 'notes'),
        'supports'      => array('title', 'editor', 'author', 'thumbnail'),
        'menu_icon'     => 'dashicons-sticky',
        'menu_position' => 5,
        'show_in_rest'  => true,
    );

    register_post_type('usm_note', $args);
}
add_action('init', 'usm_notes_register_post_type');

/**
 * При активации плагина: регистрируем CPT и таксономию,
 * создаём приоритеты по умолчанию и обновляем правила ссылок
 */
function usm_notes_activate() {
    usm_notes_register_post_type();
    usm_notes_register_taxonomy();

    $priorities = array(
        'high'   => 'High',
        'medium' => 'Medium',
        'low'    => 'Low',
    );
    foreach ($priorities as $slug => $name) {
        if (!term_exists($slug, 'usm_priority')) {
            wp_insert_term($name, 'usm_priority', array('slug' => $slug));
        }
    }

    flush_rewrite_rules();
}
register_activation_hook(__FILE__, 'usm_notes_activate');

/**
 * При деактивации: убираем правила ссылок плагина
 */
function usm_notes_deactivate() {
    flush_rewrite_rules();
}
register_deactivation_hook(__FILE__, 'usm_notes_deactivate');

/**
 * Регистрация таксономии «Приоритет» для заметок
 */
function usm_notes_register_taxonomy() {
    $labels = array(
        'name'              => 'Приоритеты',
        'singular_name'     => 'Приоритет',
        'menu_name'         => 'Приоритет',
        'all_items'         => 'Все приоритеты',
        'edit_item'         => 'Редактировать приоритет',
        'view_item'         => 'Просмотреть приоритет',
        'update_item'       => 'Обновить приоритет',
        'add_new_item'      => 'Добавить новый приоритет',
        'new_item_name'     => 'Название нового приоритета',
        'parent_item'       => 'Родительский приоритет',
        'parent_item_colon' => 'Родительский приоритет:',
        'search_items'      => 'Искать приоритеты',
        'not_found'         => 'Приоритеты не найдены',
    );

    $args = array(
        'labels'            => $labels,
        'hierarchical'      => true,
        'public'            => true,
        'show_admin_column' => true,
        'show_in_rest'      => true,
        'rewrite'           => array('slug' => 'priority'),
    );

    register_taxonomy('usm_priority', array('usm_note'), $args);
}
add_action('init', 'usm_notes_register_taxonomy');

/**
 * Классический экран редактирования для заметок
 * (нужен, чтобы работали проверка формы и сообщения об ошибках)
 */
function usm_notes_disable_block_editor($use_block_editor, $post_type) {
    if ('usm_note' === $post_type) {
        return false;
    }
    return $use_block_editor;
}
add_filter('use_block_editor_for_post_type', 'usm_notes_disable_block_editor', 10, 2);

/**
 * Добавление метабокса «Дата напоминания»
 */
function usm_notes_add_meta_box() {
    add_meta_box(
        'usm_notes_due_date',          // ID метабокса
        'Дата напоминания',            // заголовок
        'usm_notes_render_meta_box',   // функция вывода содержимого
        'usm_note',                    // тип записей
        'side',                        // место: правая колонка
        'high'                         // приоритет: вверху колонки
    );
}
add_action('add_meta_boxes', 'usm_notes_add_meta_box');

/**
 * Вывод содержимого метабокса
 */
function usm_notes_render_meta_box($post) {
    wp_nonce_field('usm_notes_save_due_date', 'usm_notes_due_date_nonce');
    $value = get_post_meta($post->ID, '_usm_due_date', true);
    ?>
    <p>
        <label for="usm_due_date">Дата напоминания <span style="color:#d63638">*</span></label>
    </p>
    <input type="date" id="usm_due_date" name="usm_due_date"
           value="<?php echo esc_attr($value); ?>" required style="width:100%">
    <p class="description">Обязательное поле. Дата не может быть в прошлом.</p>
    <?php
}

/**
 * Сохранение даты напоминания с проверками
 */
function usm_notes_save_due_date($post_id, $post) {
    // 1. Проверка nonce: форма отправлена именно с нашей страницы
    if (!isset($_POST['usm_notes_due_date_nonce']) ||
        !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['usm_notes_due_date_nonce'])), 'usm_notes_save_due_date')) {
        return;
    }

    // 2. Автосохранение не трогаем
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    // 3. Проверка прав пользователя
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $date  = isset($_POST['usm_due_date']) ? sanitize_text_field(wp_unslash($_POST['usm_due_date'])) : '';
    $old   = get_post_meta($post_id, '_usm_due_date', true);
    $today = current_time('Y-m-d');
    $error = '';

    // 4. Валидация
    if ('' === $date) {
        $error = 'Дата напоминания обязательна для заполнения.';
    } else {
        $parsed = DateTime::createFromFormat('Y-m-d', $date);
        if (!$parsed || $parsed->format('Y-m-d') !== $date) {
            $error = 'Неверный формат даты.';
        } elseif ($date < $today && $date !== $old) {
            $error = 'Дата напоминания не может быть в прошлом.';
        }
    }

    // 5. Ошибка: дату не сохраняем, запоминаем сообщение
    if ($error) {
        if ('publish' === $post->post_status && '' === $old) {
            // У заметки нет корректной даты: снимаем с публикации
            remove_action('save_post_usm_note', 'usm_notes_save_due_date', 10);
            wp_update_post(array('ID' => $post_id, 'post_status' => 'draft'));
            add_action('save_post_usm_note', 'usm_notes_save_due_date', 10, 2);
            $error .= ' Заметка сохранена как черновик.';
        }
        set_transient('usm_notes_error_' . get_current_user_id(), $error, 60);
        return;
    }

    // 6. Всё в порядке: сохраняем
    update_post_meta($post_id, '_usm_due_date', $date);
}
add_action('save_post_usm_note', 'usm_notes_save_due_date', 10, 2);

/**
 * Вывод сообщения об ошибке после сохранения
 */
function usm_notes_admin_notice() {
    $key   = 'usm_notes_error_' . get_current_user_id();
    $error = get_transient($key);
    if ($error) {
        delete_transient($key);
        printf(
            '<div class="notice notice-error is-dismissible"><p><strong>USM Notes:</strong> %s</p></div>',
            esc_html($error)
        );
    }
}
add_action('admin_notices', 'usm_notes_admin_notice');

/**
 * Колонка «Дата напоминания» в списке заметок
 */
function usm_notes_add_columns($columns) {
    $new = array();
    foreach ($columns as $key => $label) {
        if ('date' === $key) {
            $new['usm_due_date'] = 'Дата напоминания';
        }
        $new[$key] = $label;
    }
    return $new;
}
add_filter('manage_usm_note_posts_columns', 'usm_notes_add_columns');

function usm_notes_render_column($column, $post_id) {
    if ('usm_due_date' === $column) {
        $date = get_post_meta($post_id, '_usm_due_date', true);
        echo $date ? esc_html(date_i18n(get_option('date_format'), strtotime($date))) : '—';
    }
}
add_action('manage_usm_note_posts_custom_column', 'usm_notes_render_column', 10, 2);

/**
 * Сортировка списка по дате напоминания
 */
function usm_notes_sortable_columns($columns) {
    $columns['usm_due_date'] = 'usm_due_date';
    return $columns;
}
add_filter('manage_edit-usm_note_sortable_columns', 'usm_notes_sortable_columns');

function usm_notes_sort_by_due_date($query) {
    if (is_admin() && $query->is_main_query() && 'usm_due_date' === $query->get('orderby')) {
        $query->set('meta_key', '_usm_due_date');
        $query->set('orderby', 'meta_value');
    }
}
add_action('pre_get_posts', 'usm_notes_sort_by_due_date');

/**
 * Регистрация стилей плагина (подключаются только там, где есть шорткод)
 */
function usm_notes_register_assets() {
    wp_register_style(
        'usm-notes',
        USM_NOTES_URL . 'assets/usm-notes.css',
        array(),
        USM_NOTES_VERSION
    );
}
add_action('wp_enqueue_scripts', 'usm_notes_register_assets');

/**
 * Шорткод [usm_notes priority="high" before_date="2027-01-31"]
 */
function usm_notes_shortcode($atts) {
    $atts = shortcode_atts(
        array(
            'priority'    => '',
            'before_date' => '',
        ),
        $atts,
        'usm_notes'
    );

    wp_enqueue_style('usm-notes');

    // Базовый запрос: все опубликованные заметки, по возрастанию даты напоминания
    $args = array(
        'post_type'      => 'usm_note',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'meta_key'       => '_usm_due_date',
        'orderby'        => 'meta_value',
        'order'          => 'ASC',
    );

    // Фильтр по приоритету (слаг термина: high, medium, low)
    if ('' !== $atts['priority']) {
        $args['tax_query'] = array(
            array(
                'taxonomy' => 'usm_priority',
                'field'    => 'slug',
                'terms'    => sanitize_title($atts['priority']),
            ),
        );
    }

    // Фильтр по дате: заметки с напоминанием не позже указанной даты
    if ('' !== $atts['before_date']) {
        $date = DateTime::createFromFormat('Y-m-d', $atts['before_date']);
        if (!$date || $date->format('Y-m-d') !== $atts['before_date']) {
            return '<p class="usm-notes-empty">Неверный формат before_date. Используйте ГГГГ-ММ-ДД.</p>';
        }
        $args['meta_query'] = array(
            array(
                'key'     => '_usm_due_date',
                'value'   => $atts['before_date'],
                'compare' => '<=',
                'type'    => 'DATE',
            ),
        );
    }

    $notes = new WP_Query($args);

    if (!$notes->have_posts()) {
        return '<p class="usm-notes-empty">Нет заметок с заданными параметрами</p>';
    }

    ob_start();
    echo '<ul class="usm-notes">';

    while ($notes->have_posts()) {
        $notes->the_post();
        $terms    = get_the_terms(get_the_ID(), 'usm_priority');
        $priority = ($terms && !is_wp_error($terms)) ? $terms[0] : null;
        $due      = get_post_meta(get_the_ID(), '_usm_due_date', true);
        ?>
        <li class="usm-note<?php echo $priority ? ' usm-note--' . esc_attr($priority->slug) : ''; ?>">
            <div class="usm-note__header">
                <a class="usm-note__title" href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                <?php if ($priority) : ?>
                    <span class="usm-note__badge"><?php echo esc_html($priority->name); ?></span>
                <?php endif; ?>
            </div>
            <p class="usm-note__date">
                Напоминание: <?php echo esc_html(date_i18n(get_option('date_format'), strtotime($due))); ?>
            </p>
            <div class="usm-note__excerpt"><?php the_excerpt(); ?></div>
        </li>
        <?php
    }

    echo '</ul>';
    wp_reset_postdata();

    return ob_get_clean();
}
add_shortcode('usm_notes', 'usm_notes_shortcode');