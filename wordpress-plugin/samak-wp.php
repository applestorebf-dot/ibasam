<?php
/**
 * Plugin Name:       SAMAK — Gestion du site
 * Plugin URI:        https://github.com/applestorebf-dot/ibasam
 * Description:       Gérez le contenu de votre site SAMAK (textes, images, couleurs, catégories) depuis votre tableau de bord WordPress.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            SAMAK
 * License:           GPL-2.0-or-later
 * Text Domain:       samak-wp
 */

if (!defined('ABSPATH')) { exit; }

define('SAMAK_WP_VERSION', '1.0.0');

/* ------------------------------------------------------------------ */
/*  Options : URL du site SAMAK + identifiants administrateur          */
/* ------------------------------------------------------------------ */

function samak_wp_settings_fields() {
    return array(
        'samak_wp_url'      => array('label' => 'Adresse du site SAMAK',        'placeholder' => 'https://www.votre-domaine.bf', 'type' => 'url'),
        'samak_wp_email'    => array('label' => 'E-mail administrateur SAMAK',  'placeholder' => 'admin@exemple.bf',            'type' => 'email'),
        'samak_wp_password' => array('label' => 'Mot de passe administrateur',  'placeholder' => '••••••••',                    'type' => 'password'),
    );
}

function samak_wp_content_fields() {
    return array(
        'site_name'     => array('label' => 'Nom du site',                 'type' => 'text',     'help' => 'Affiché en haut et en bas de page (défaut : SAMAK).'),
        'tagline'       => array('label' => 'Slogan',                      'type' => 'text',     'help' => 'Court slogan du site.'),
        'hero_title'    => array('label' => 'Titre de la page d’accueil',  'type' => 'textarea', 'help' => 'Le grand titre en haut de l’accueil.'),
        'hero_subtitle' => array('label' => 'Texte d’accueil',            'type' => 'textarea', 'help' => 'Le paragraphe sous le titre.'),
        'announcement'  => array('label' => 'Bandeau d’annonce',          'type' => 'text',     'help' => 'Laissez vide pour masquer le bandeau.'),
        'categories'    => array('label' => 'Catégories',                  'type' => 'textarea', 'help' => 'Séparées par des virgules, ex. : High-tech, Mode & accessoires, Maison & déco'),
        'primary_color' => array('label' => 'Couleur principale',          'type' => 'color',    'help' => 'Couleur des boutons et accents (laissez vide pour le thème par défaut).'),
        'logo_url'      => array('label' => 'URL du logo',                 'type' => 'text',     'help' => 'Adresse d’une image ; remplace le nom du site en haut de page.'),
        'footer_text'   => array('label' => 'Texte de pied de page',       'type' => 'textarea', 'help' => 'Petit texte sous le logo en bas de page.'),
    );
}

/* ------------------------------------------------------------------ */
/*  Appels vers l'API du site SAMAK                                    */
/* ------------------------------------------------------------------ */

function samak_wp_api_base() {
    return rtrim(get_option('samak_wp_url', ''), '/');
}

function samak_wp_login() {
    $base = samak_wp_api_base();
    if ($base === '') { return new WP_Error('samak', 'Veuillez d’abord renseigner l’adresse du site SAMAK dans SAMAK → Réglages.'); }
    $email    = get_option('samak_wp_email', '');
    $password = get_option('samak_wp_password', '');
    if ($email === '' || $password === '') { return new WP_Error('samak', 'Veuillez renseigner vos identifiants administrateur SAMAK dans SAMAK → Réglages.'); }

    $res = wp_remote_post($base . '/api/auth/login', array(
        'timeout' => 20,
        'headers' => array('Content-Type' => 'application/json', 'Origin' => home_url()),
        'body'    => wp_json_encode(array('email' => $email, 'password' => $password)),
    ));
    if (is_wp_error($res)) { return $res; }
    $code = wp_remote_retrieve_response_code($res);
    $body = json_decode(wp_remote_retrieve_body($res), true);
    if ($code !== 200 || empty($body['user'])) {
        $msg = !empty($body['error']) ? $body['error'] : 'Connexion refusée (code ' . $code . ').';
        return new WP_Error('samak', 'Impossible de se connecter au site SAMAK : ' . $msg);
    }
    if (($body['user']['role'] ?? '') !== 'admin') {
        return new WP_Error('samak', 'Ce compte SAMAK n’est pas administrateur.');
    }
    $cookies = wp_remote_retrieve_headers($res);
    $set = isset($cookies['set-cookie']) ? (array) $cookies['set-cookie'] : array();
    $session = '';
    foreach ($set as $c) {
        if (preg_match('/samak_session=([^;]+)/', $c, $m)) { $session = $m[1]; }
    }
    if ($session === '') { return new WP_Error('samak', 'Session SAMAK introuvable.'); }
    update_option('samak_wp_session', $session);
    return $session;
}

function samak_wp_request($method, $path, $payload = null) {
    $base = samak_wp_api_base();
    if ($base === '') { return new WP_Error('samak', 'Adresse du site SAMAK manquante (SAMAK → Réglages).'); }
    $session = get_option('samak_wp_session', '');
    $args = array(
        'timeout' => 20,
        'method'  => $method,
        'headers' => array('Content-Type' => 'application/json', 'Origin' => home_url()),
    );
    if ($session !== '') { $args['headers']['Cookie'] = 'samak_session=' . $session; }
    if ($payload !== null) { $args['body'] = wp_json_encode($payload); }

    $res = wp_remote_request($base . $path, $args);
    if (is_wp_error($res)) { return $res; }
    $code = wp_remote_retrieve_response_code($res);
    $body = json_decode(wp_remote_retrieve_body($res), true);
    if ($code === 401 && $path !== '/api/auth/login') {
        delete_option('samak_wp_session');
        $login = samak_wp_login();
        if (is_wp_error($login)) { return $login; }
        return samak_wp_request($method, $path, $payload);
    }
    if ($code >= 400) {
        $msg = is_array($body) && !empty($body['error']) ? $body['error'] : 'Erreur HTTP ' . $code;
        return new WP_Error('samak', $msg);
    }
    return is_array($body) ? $body : array();
}

/* ------------------------------------------------------------------ */
/*  Menu d'administration                                              */
/* ------------------------------------------------------------------ */

add_action('admin_menu', function () {
    add_menu_page('SAMAK', 'SAMAK', 'manage_options', 'samak-wp', 'samak_wp_page_content', 'dashicons-store', 30);
    add_submenu_page('samak-wp', 'Contenu du site', 'Contenu du site', 'manage_options', 'samak-wp', 'samak_wp_page_content');
    add_submenu_page('samak-wp', 'Réglages', 'Réglages', 'manage_options', 'samak-wp-settings', 'samak_wp_page_settings');
});

add_action('admin_init', function () {
    foreach (samak_wp_settings_fields() as $key => $f) {
        register_setting('samak_wp_settings', $key, array('sanitize_callback' => 'sanitize_text_field'));
    }
});

/* ------------------------------------------------------------------ */
/*  Page Réglages                                                      */
/* ------------------------------------------------------------------ */

function samak_wp_page_settings() {
    if (!current_user_can('manage_options')) { return; }
    $status = '';
    if (isset($_POST['samak_wp_test']) && check_admin_referer('samak_wp_test')) {
        foreach (samak_wp_settings_fields() as $key => $f) {
            if (isset($_POST[$key])) { update_option($key, sanitize_text_field(wp_unslash($_POST[$key]))); }
        }
        delete_option('samak_wp_session');
        $login = samak_wp_login();
        $status = is_wp_error($login)
            ? '<div class="notice notice-error"><p>' . esc_html($login->get_error_message()) . '</p></div>'
            : '<div class="notice notice-success"><p>Connexion au site SAMAK réussie ✔</p></div>';
    }
    ?>
    <div class="wrap">
        <h1>SAMAK — Réglages</h1>
        <p>Connectez ce tableau de bord à votre site SAMAK. Utilisez un compte <strong>administrateur</strong> du site.</p>
        <?php echo $status; // phpcs:ignore ?>
        <form method="post">
            <?php wp_nonce_field('samak_wp_test'); ?>
            <table class="form-table" role="presentation">
                <?php foreach (samak_wp_settings_fields() as $key => $f) : ?>
                <tr>
                    <th scope="row"><label for="<?php echo esc_attr($key); ?>"><?php echo esc_html($f['label']); ?></label></th>
                    <td>
                        <input class="regular-text" type="<?php echo esc_attr($f['type']); ?>"
                               id="<?php echo esc_attr($key); ?>" name="<?php echo esc_attr($key); ?>"
                               placeholder="<?php echo esc_attr($f['placeholder']); ?>"
                               value="<?php echo esc_attr(get_option($key, '')); ?>"
                               <?php echo $f['type'] === 'password' ? 'autocomplete="new-password"' : ''; ?> />
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
            <?php submit_button('Tester la connexion et enregistrer', 'primary', 'samak_wp_test'); ?>
        </form>
    </div>
    <?php
}

/* ------------------------------------------------------------------ */
/*  Page Contenu du site                                               */
/* ------------------------------------------------------------------ */

function samak_wp_page_content() {
    if (!current_user_can('manage_options')) { return; }
    $status = '';
    $values = array();

    if (isset($_POST['samak_wp_save']) && check_admin_referer('samak_wp_save')) {
        foreach (samak_wp_content_fields() as $key => $f) {
            $raw = isset($_POST['samak_' . $key]) ? wp_unslash($_POST['samak_' . $key]) : '';
            $values[$key] = ($f['type'] === 'textarea') ? sanitize_textarea_field($raw) : sanitize_text_field($raw);
        }
        $res = samak_wp_request('PUT', '/api/admin/settings', $values);
        if (is_wp_error($res)) {
            $status = '<div class="notice notice-error"><p>' . esc_html($res->get_error_message()) . '</p></div>';
        } else {
            $status = '<div class="notice notice-success"><p>Contenu enregistré sur le site SAMAK ✔ — rechargez le site pour voir les changements.</p></div>';
        }
    }

    $current = samak_wp_request('GET', '/api/settings');
    if (!is_wp_error($current) && isset($current['settings'])) {
        foreach ($current['settings'] as $k => $v) { if (isset($values[$k]) === false) { $values[$k] = $v; } }
    } elseif (is_wp_error($current) && $status === '') {
        $status = '<div class="notice notice-warning"><p>' . esc_html($current->get_error_message()) . '</p></div>';
    }

    $defaults = array('site_name' => 'SAMAK', 'hero_title' => 'Les belles trouvailles commencent ici.');
    ?>
    <div class="wrap">
        <h1>SAMAK — Contenu du site</h1>
        <p>Modifiez les textes, la couleur et les catégories de votre site. Les changements sont en ligne dès l’enregistrement.</p>
        <?php echo $status; // phpcs:ignore ?>
        <form method="post">
            <?php wp_nonce_field('samak_wp_save'); ?>
            <table class="form-table" role="presentation">
                <?php foreach (samak_wp_content_fields() as $key => $f) : ?>
                <tr>
                    <th scope="row"><label for="samak_<?php echo esc_attr($key); ?>"><?php echo esc_html($f['label']); ?></label></th>
                    <td>
                        <?php $val = isset($values[$key]) ? $values[$key] : ($defaults[$key] ?? ''); ?>
                        <?php if ($f['type'] === 'textarea') : ?>
                            <textarea class="large-text" rows="3" id="samak_<?php echo esc_attr($key); ?>"
                                      name="samak_<?php echo esc_attr($key); ?>"><?php echo esc_textarea($val); ?></textarea>
                        <?php elseif ($f['type'] === 'color') : ?>
                            <input type="text" class="small-text" id="samak_<?php echo esc_attr($key); ?>"
                                   name="samak_<?php echo esc_attr($key); ?>" value="<?php echo esc_attr($val); ?>"
                                   placeholder="#8b5cf6" pattern="#[0-9a-fA-F]{3,8}" />
                        <?php else : ?>
                            <input class="regular-text" type="text" id="samak_<?php echo esc_attr($key); ?>"
                                   name="samak_<?php echo esc_attr($key); ?>" value="<?php echo esc_attr($val); ?>" />
                        <?php endif; ?>
                        <p class="description"><?php echo esc_html($f['help']); ?></p>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
            <?php submit_button('Enregistrer sur le site', 'primary', 'samak_wp_save'); ?>
        </form>
    </div>
    <?php
}
