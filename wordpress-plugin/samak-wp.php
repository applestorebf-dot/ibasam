<?php
/**
 * Plugin Name:       SAMAK — Gestion du site
 * Plugin URI:        https://github.com/applestorebf-dot/ibasam
 * Description:       Gérez votre site SAMAK depuis WordPress : contenu, produits, commandes Orange Money et comptes utilisateurs.
 * Version:           2.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            SAMAK
 * License:           GPL-2.0-or-later
 * Text Domain:       samak-wp
 */

if (!defined('ABSPATH')) { exit; }

define('SAMAK_WP_VERSION', '2.0.0');

/* ================================================================== */
/*  Définitions                                                        */
/* ================================================================== */

function samak_wp_settings_fields() {
    return array(
        'samak_wp_url'      => array('label' => 'Adresse du site SAMAK',       'placeholder' => 'https://www.votre-domaine.bf', 'type' => 'url'),
        'samak_wp_email'    => array('label' => 'E-mail administrateur SAMAK', 'placeholder' => 'admin@exemple.bf',            'type' => 'email'),
        'samak_wp_password' => array('label' => 'Mot de passe administrateur', 'placeholder' => '••••••••',                    'type' => 'password'),
    );
}

function samak_wp_content_fields() {
    return array(
        'site_name'     => array('label' => 'Nom du site',                'type' => 'text',     'help' => 'Affiché en haut et en bas de page (défaut : SAMAK).'),
        'tagline'       => array('label' => 'Slogan',                     'type' => 'text',     'help' => 'Court slogan du site.'),
        'hero_title'    => array('label' => 'Titre de la page d’accueil', 'type' => 'textarea', 'help' => 'Le grand titre en haut de l’accueil.'),
        'hero_subtitle' => array('label' => 'Texte d’accueil',           'type' => 'textarea', 'help' => 'Le paragraphe sous le titre.'),
        'announcement'  => array('label' => 'Bandeau d’annonce',         'type' => 'text',     'help' => 'Laissez vide pour masquer le bandeau.'),
        'categories'    => array('label' => 'Catégories',                 'type' => 'textarea', 'help' => 'Séparées par des virgules, ex. : High-tech, Mode & accessoires, Maison & déco'),
        'primary_color' => array('label' => 'Couleur principale',         'type' => 'color',    'help' => 'Couleur des boutons et accents (laissez vide pour le thème par défaut).'),
        'logo_url'      => array('label' => 'URL du logo',                'type' => 'text',     'help' => 'Adresse d’une image ; remplace le nom du site en haut de page.'),
        'footer_text'   => array('label' => 'Texte de pied de page',      'type' => 'textarea', 'help' => 'Petit texte sous le logo en bas de page.'),
    );
}

function samak_wp_roles() {
    return array('buyer' => 'Acheteur', 'seller' => 'Vendeur', 'moderator' => 'Modérateur', 'admin' => 'Administrateur');
}

function samak_wp_statuses() {
    return array(
        'pending_payment' => 'En attente de paiement',
        'paid'            => 'Payée',
        'delivering'      => 'En livraison',
        'delivered'       => 'Livrée',
        'cancelled'       => 'Annulée',
        'failed_payment'  => 'Paiement échoué',
        'paid_demo'       => 'Payée (démo)',
        'refunded_demo'   => 'Remboursée (démo)',
    );
}

function samak_wp_conditions() {
    return array('Neuf', 'Comme neuf', 'Très bon état', 'Reconditionné');
}

function samak_wp_types() {
    return array('fixed' => 'Achat immédiat', 'auction' => 'Enchère', 'offer' => 'Prix à négocier');
}

function samak_wp_default_categories() {
    return array('High-tech', 'Mode & accessoires', 'Maison & déco', 'Collection', 'Sport & outdoor', 'Art & culture');
}

function samak_wp_money($n) {
    return number_format((float) $n, 0, ',', ' ') . ' F CFA';
}

function samak_wp_short_id($id) {
    return strtoupper(substr((string) $id, 0, 8));
}

/* ================================================================== */
/*  Appels vers l'API du site SAMAK                                    */
/* ================================================================== */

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
        'headers' => array('Content-Type' => 'application/json', 'Origin' => $base),
        'body'    => wp_json_encode(array('email' => $email, 'password' => $password)),
    ));
    if (is_wp_error($res)) { return $res; }
    $code = wp_remote_retrieve_response_code($res);
    $body = json_decode(wp_remote_retrieve_body($res), true);
    if ($code !== 200 || empty($body['user'])) {
        $msg = !empty($body['error']) ? $body['error'] : 'Connexion refusée (code ' . $code . ').';
        return new WP_Error('samak', 'Impossible de se connecter au site SAMAK : ' . $msg);
    }
    if (!in_array($body['user']['role'] ?? '', array('admin', 'moderator'), true)) {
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
        'headers' => array('Content-Type' => 'application/json', 'Origin' => $base),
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

function samak_wp_notice($res, $ok_message = '') {
    if (is_wp_error($res)) {
        return '<div class="notice notice-error"><p>' . esc_html($res->get_error_message()) . '</p></div>';
    }
    return $ok_message !== '' ? '<div class="notice notice-success"><p>' . esc_html($ok_message) . '</p></div>' : '';
}

function samak_wp_require_config() {
    if (samak_wp_api_base() === '') {
        echo '<div class="wrap"><h1>SAMAK</h1><div class="notice notice-warning"><p>Commencez par configurer la connexion dans <a href="' . esc_url(admin_url('admin.php?page=samak-wp-settings')) . '">SAMAK → Réglages</a>.</p></div></div>';
        return false;
    }
    return true;
}

/* ================================================================== */
/*  Menu d'administration                                              */
/* ================================================================== */

add_action('admin_menu', function () {
    add_menu_page('SAMAK', 'SAMAK', 'manage_options', 'samak-wp', 'samak_wp_page_content', 'dashicons-store', 30);
    add_submenu_page('samak-wp', 'Contenu du site', 'Contenu du site', 'manage_options', 'samak-wp', 'samak_wp_page_content');
    add_submenu_page('samak-wp', 'Produits', 'Produits', 'manage_options', 'samak-wp-products', 'samak_wp_page_products');
    add_submenu_page('samak-wp', 'Commandes', 'Commandes', 'manage_options', 'samak-wp-orders', 'samak_wp_page_orders');
    add_submenu_page('samak-wp', 'Comptes', 'Comptes', 'manage_options', 'samak-wp-users', 'samak_wp_page_users');
    add_submenu_page('samak-wp', 'Réglages', 'Réglages', 'manage_options', 'samak-wp-settings', 'samak_wp_page_settings');
});

add_action('admin_init', function () {
    foreach (samak_wp_settings_fields() as $key => $f) {
        register_setting('samak_wp_settings', $key, array('sanitize_callback' => 'sanitize_text_field'));
    }
});

/* ================================================================== */
/*  Page Réglages                                                      */
/* ================================================================== */

function samak_wp_page_settings() {
    if (!current_user_can('manage_options')) { return; }
    $status = '';
    if (isset($_POST['samak_wp_test']) && check_admin_referer('samak_wp_test')) {
        foreach (samak_wp_settings_fields() as $key => $f) {
            if (isset($_POST[$key])) { update_option($key, sanitize_text_field(wp_unslash($_POST[$key]))); }
        }
        delete_option('samak_wp_session');
        $login = samak_wp_login();
        $status = samak_wp_notice($login, 'Connexion au site SAMAK réussie ✔');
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

/* ================================================================== */
/*  Page Contenu du site                                               */
/* ================================================================== */

function samak_wp_page_content() {
    if (!current_user_can('manage_options')) { return; }
    if (!samak_wp_require_config()) { return; }
    $status = '';
    $values = array();

    if (isset($_POST['samak_wp_save']) && check_admin_referer('samak_wp_save')) {
        foreach (samak_wp_content_fields() as $key => $f) {
            $raw = isset($_POST['samak_' . $key]) ? wp_unslash($_POST['samak_' . $key]) : '';
            $values[$key] = ($f['type'] === 'textarea') ? sanitize_textarea_field($raw) : sanitize_text_field($raw);
        }
        $res = samak_wp_request('PUT', '/api/admin/settings', $values);
        $status = samak_wp_notice($res, 'Contenu enregistré sur le site SAMAK ✔ — rechargez le site pour voir les changements.');
    }

    $current = samak_wp_request('GET', '/api/settings');
    if (!is_wp_error($current) && isset($current['settings'])) {
        foreach ($current['settings'] as $k => $v) { if (!isset($values[$k])) { $values[$k] = $v; } }
    } elseif (is_wp_error($current) && $status === '') {
        $status = samak_wp_notice($current);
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

/* ================================================================== */
/*  Page Produits                                                      */
/* ================================================================== */

function samak_wp_page_products() {
    if (!current_user_can('manage_options')) { return; }
    if (!samak_wp_require_config()) { return; }
    $status = '';

    /* --- actions --- */
    if (isset($_POST['samak_product_create']) && check_admin_referer('samak_product')) {
        $res = samak_wp_request('POST', '/api/seller/product', array(
            'title'       => sanitize_text_field(wp_unslash($_POST['title'] ?? '')),
            'description' => sanitize_textarea_field(wp_unslash($_POST['description'] ?? '')),
            'category'    => sanitize_text_field(wp_unslash($_POST['category'] ?? '')),
            'brand'       => sanitize_text_field(wp_unslash($_POST['brand'] ?? '')),
            'condition'   => sanitize_text_field(wp_unslash($_POST['condition'] ?? 'Neuf')),
            'location'    => sanitize_text_field(wp_unslash($_POST['location'] ?? '')),
            'price'       => (int) ($_POST['price'] ?? 0),
            'stock'       => (int) ($_POST['stock'] ?? 1),
            'shipping'    => (int) ($_POST['shipping'] ?? 0),
            'type'        => sanitize_text_field(wp_unslash($_POST['type'] ?? 'fixed')),
            'image'       => esc_url_raw(wp_unslash($_POST['image'] ?? '')),
            'duration'    => (int) ($_POST['duration'] ?? 24),
            'reserve'     => (int) ($_POST['reserve'] ?? 0),
        ));
        $status = samak_wp_notice($res, 'Produit publié sur le site ✔');
    }
    if (isset($_POST['samak_product_update']) && check_admin_referer('samak_product')) {
        $res = samak_wp_request('PUT', '/api/seller/product', array(
            'id'          => sanitize_text_field(wp_unslash($_POST['id'] ?? '')),
            'title'       => sanitize_text_field(wp_unslash($_POST['title'] ?? '')),
            'description' => sanitize_textarea_field(wp_unslash($_POST['description'] ?? '')),
            'category'    => sanitize_text_field(wp_unslash($_POST['category'] ?? '')),
            'brand'       => sanitize_text_field(wp_unslash($_POST['brand'] ?? '')),
            'condition'   => sanitize_text_field(wp_unslash($_POST['condition'] ?? 'Neuf')),
            'location'    => sanitize_text_field(wp_unslash($_POST['location'] ?? '')),
            'price'       => (int) ($_POST['price'] ?? 0),
            'stock'       => (int) ($_POST['stock'] ?? 0),
            'shipping'    => (int) ($_POST['shipping'] ?? 0),
            'image'       => esc_url_raw(wp_unslash($_POST['image'] ?? '')),
        ));
        $status = samak_wp_notice($res, 'Produit mis à jour ✔');
    }
    if (isset($_POST['samak_product_status']) && check_admin_referer('samak_product_status')) {
        $res = samak_wp_request('POST', '/api/admin/moderate', array(
            'id'     => sanitize_text_field(wp_unslash($_POST['id'] ?? '')),
            'status' => sanitize_text_field(wp_unslash($_POST['status'] ?? 'paused')),
        ));
        $status = samak_wp_notice($res, 'Statut du produit mis à jour ✔');
    }
    if (isset($_POST['samak_shop_save']) && check_admin_referer('samak_shop')) {
        $res = samak_wp_request('POST', '/api/seller/shop', array(
            'shop' => sanitize_text_field(wp_unslash($_POST['shop'] ?? '')),
            'name' => sanitize_text_field(wp_unslash($_POST['name'] ?? '')),
        ));
        $status = samak_wp_notice($res, 'Boutique enregistrée ✔');
    }

    /* --- données --- */
    $data = samak_wp_request('GET', '/api/admin');
    if (is_wp_error($data)) { echo '<div class="wrap"><h1>SAMAK — Produits</h1>' . samak_wp_notice($data) . '</div>'; return; }
    $products = $data['products'] ?? array();
    $users    = $data['users'] ?? array();

    $settings = samak_wp_request('GET', '/api/settings');
    $cats = samak_wp_default_categories();
    if (!is_wp_error($settings) && !empty($settings['settings']['categories'])) {
        $parsed = array_values(array_filter(array_map('trim', explode(',', $settings['settings']['categories']))));
        if ($parsed) { $cats = $parsed; }
    }

    $editing = null;
    $edit_id = sanitize_text_field(wp_unslash($_GET['edit'] ?? ''));
    if ($edit_id !== '') {
        foreach ($products as $p) { if (($p['id'] ?? '') === $edit_id) { $editing = $p; break; } }
    }

    /* boutique du compte connecté */
    $my_shop = null;
    $my_name = '';
    foreach ($users as $u) {
        if (strcasecmp((string) ($u['email'] ?? ''), (string) get_option('samak_wp_email', '')) === 0) {
            $my_shop = $u['shop'] ?? null; $my_name = $u['name'] ?? '';
        }
    }
    ?>
    <div class="wrap">
        <h1>SAMAK — Produits</h1>
        <?php echo $status; // phpcs:ignore ?>

        <?php if (!$my_shop) : ?>
        <div class="notice notice-info"><p>Votre compte SAMAK n’a pas encore de boutique : créez-en une pour pouvoir publier des produits.</p></div>
        <form method="post" style="background:#fff;padding:12px 16px;border:1px solid #ccd0d4;max-width:520px;">
            <?php wp_nonce_field('samak_shop'); ?>
            <p><label>Nom de la boutique<br/><input class="regular-text" type="text" name="shop" required /></label></p>
            <p><label>Nom affiché (vendeur)<br/><input class="regular-text" type="text" name="name" value="<?php echo esc_attr($my_name); ?>" required /></label></p>
            <?php submit_button('Créer ma boutique', 'primary', 'samak_shop_save', false); ?>
        </form>
        <hr/>
        <?php endif; ?>

        <h2><?php echo $editing ? 'Modifier le produit' : 'Ajouter un produit'; ?></h2>
        <form method="post" style="background:#fff;padding:12px 16px;border:1px solid #ccd0d4;max-width:640px;">
            <?php wp_nonce_field('samak_product'); ?>
            <?php if ($editing) : ?><input type="hidden" name="id" value="<?php echo esc_attr($editing['id']); ?>" /><?php endif; ?>
            <p><label>Titre<br/><input class="regular-text" type="text" name="title" required value="<?php echo esc_attr($editing['title'] ?? ''); ?>" /></label></p>
            <p><label>Description (20 caractères minimum)<br/><textarea class="large-text" rows="4" name="description" required><?php echo esc_textarea($editing['description'] ?? ''); ?></textarea></label></p>
            <p><label>Catégorie
                <select name="category">
                    <?php foreach ($cats as $c) : $sel = (($editing['category'] ?? '') === $c) ? 'selected' : ''; ?>
                        <option value="<?php echo esc_attr($c); ?>" <?php echo $sel; // phpcs:ignore ?>><?php echo esc_html($c); ?></option>
                    <?php endforeach; ?>
                </select></label></p>
            <p><label>Marque<br/><input class="regular-text" type="text" name="brand" value="<?php echo esc_attr($editing['brand'] ?? ''); ?>" /></label></p>
            <p><label>État
                <select name="condition">
                    <?php foreach (samak_wp_conditions() as $c) : $sel = (($editing['condition'] ?? 'Neuf') === $c) ? 'selected' : ''; ?>
                        <option value="<?php echo esc_attr($c); ?>" <?php echo $sel; // phpcs:ignore ?>><?php echo esc_html($c); ?></option>
                    <?php endforeach; ?>
                </select></label></p>
            <p><label>Localisation<br/><input class="regular-text" type="text" name="location" value="<?php echo esc_attr($editing['location'] ?? 'Ouagadougou, Burkina Faso'); ?>" /></label></p>
            <p><label>Prix (F CFA)<br/><input type="number" min="0" step="5" name="price" required value="<?php echo esc_attr($editing['price'] ?? ''); ?>" /></label></p>
            <p><label>Stock<br/><input type="number" min="1" max="999" name="stock" required value="<?php echo esc_attr($editing['stock'] ?? 1); ?>" /></label></p>
            <p><label>Livraison (F CFA, 0 = offerte)<br/><input type="number" min="0" name="shipping" value="<?php echo esc_attr($editing['shipping'] ?? 0); ?>" /></label></p>
            <p><label>URL de l’image (HTTPS — copiez l’adresse depuis la Médiathèque)<br/><input class="large-text" type="url" name="image" required value="<?php echo esc_attr($editing['image'] ?? ''); ?>" /></label></p>
            <?php if (!$editing) : ?>
            <p><label>Type de vente
                <select name="type">
                    <?php foreach (samak_wp_types() as $k => $label) : ?>
                        <option value="<?php echo esc_attr($k); ?>"><?php echo esc_html($label); ?></option>
                    <?php endforeach; ?>
                </select></label></p>
            <p><label>Durée de l’enchère (heures, 1 à 168)<br/><input type="number" min="1" max="168" name="duration" value="24" /></label></p>
            <p><label>Prix de réserve (0 = aucun)<br/><input type="number" min="0" name="reserve" value="0" /></label></p>
            <?php endif; ?>
            <?php submit_button($editing ? 'Enregistrer les modifications' : 'Publier le produit', 'primary', $editing ? 'samak_product_update' : 'samak_product_create', false); ?>
            <?php if ($editing) : ?><a class="button" href="<?php echo esc_url(admin_url('admin.php?page=samak-wp-products')); ?>">Annuler la modification</a><?php endif; ?>
        </form>

        <h2>Catalogue (<?php echo count($products); ?> produits)</h2>
        <table class="wp-list-table widefat fixed striped">
            <thead><tr><th style="width:9%;">ID</th><th>Titre</th><th style="width:14%;">Boutique</th><th style="width:13%;">Catégorie</th><th style="width:10%;">Prix</th><th style="width:6%;">Stock</th><th style="width:10%;">Type</th><th style="width:9%;">Statut</th><th style="width:16%;">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($products as $p) : ?>
                <tr>
                    <td><?php echo esc_html(samak_wp_short_id($p['id'] ?? '')); ?></td>
                    <td><strong><?php echo esc_html($p['title'] ?? ''); ?></strong></td>
                    <td><?php echo esc_html($p['shop'] ?? '—'); ?></td>
                    <td><?php echo esc_html($p['category'] ?? ''); ?></td>
                    <td><?php echo esc_html(samak_wp_money($p['price'] ?? 0)); ?></td>
                    <td><?php echo esc_html($p['stock'] ?? 0); ?></td>
                    <td><?php echo esc_html(samak_wp_types()[$p['type'] ?? 'fixed'] ?? $p['type']); ?></td>
                    <td><?php echo esc_html($p['status'] ?? ''); ?></td>
                    <td>
                        <a class="button button-small" href="<?php echo esc_url(admin_url('admin.php?page=samak-wp-products&edit=' . rawurlencode($p['id']))); ?>">Modifier</a>
                        <?php $st = ($p['status'] ?? 'active') === 'active' ? 'paused' : 'active'; ?>
                        <form method="post" style="display:inline;">
                            <?php wp_nonce_field('samak_product_status'); ?>
                            <input type="hidden" name="id" value="<?php echo esc_attr($p['id']); ?>" />
                            <input type="hidden" name="status" value="<?php echo esc_attr($st); ?>" />
                            <button class="button button-small" name="samak_product_status" value="1"><?php echo $st === 'paused' ? 'Suspendre' : 'Activer'; ?></button>
                        </form>
                        <?php if (($p['status'] ?? '') !== 'removed') : ?>
                        <form method="post" style="display:inline;" onsubmit="return confirm('Retirer définitivement ce produit du site ?');">
                            <?php wp_nonce_field('samak_product_status'); ?>
                            <input type="hidden" name="id" value="<?php echo esc_attr($p['id']); ?>" />
                            <input type="hidden" name="status" value="removed" />
                            <button class="button button-small button-link-delete" name="samak_product_status" value="1">Retirer</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}

/* ================================================================== */
/*  Page Commandes                                                     */
/* ================================================================== */

function samak_wp_page_orders() {
    if (!current_user_can('manage_options')) { return; }
    if (!samak_wp_require_config()) { return; }
    $status = '';

    if (isset($_POST['samak_order_action']) && check_admin_referer('samak_order')) {
        $payload = array(
            'orderId' => sanitize_text_field(wp_unslash($_POST['orderId'] ?? '')),
            'action'  => sanitize_text_field(wp_unslash($_POST['action'] ?? '')),
        );
        if (!empty($_POST['tracking'])) {
            $payload['tracking'] = sanitize_text_field(wp_unslash($_POST['tracking']));
        }
        $res = samak_wp_request('POST', '/api/order/status', $payload);
        $status = samak_wp_notice($res, 'Commande mise à jour ✔');
    }
    if (isset($_POST['samak_order_retry']) && check_admin_referer('samak_order')) {
        $res = samak_wp_request('POST', '/api/payments/retry', array('orderId' => sanitize_text_field(wp_unslash($_POST['orderId'] ?? ''))));
        if (is_wp_error($res)) {
            $status = samak_wp_notice($res);
        } else {
            $url = esc_url($res['paymentUrl'] ?? '');
            $status = '<div class="notice notice-success"><p>Lien de paiement Orange Money : <a href="' . $url . '" target="_blank" rel="noopener">' . $url . '</a> — transmettez-le à l’acheteur.</p></div>';
        }
    }
    if (isset($_POST['samak_order_refund']) && check_admin_referer('samak_order')) {
        $res = samak_wp_request('POST', '/api/admin/refund', array('orderId' => sanitize_text_field(wp_unslash($_POST['orderId'] ?? ''))));
        $status = samak_wp_notice($res, 'Remboursement enregistré ✔');
    }

    $data = samak_wp_request('GET', '/api/admin');
    if (is_wp_error($data)) { echo '<div class="wrap"><h1>SAMAK — Commandes</h1>' . samak_wp_notice($data) . '</div>'; return; }
    $orders   = $data['orders'] ?? array();
    $items    = $data['items'] ?? array();
    $ships    = $data['shipments'] ?? array();
    $users    = $data['users'] ?? array();
    $statuses = samak_wp_statuses();

    $user_map = array();
    foreach ($users as $u) { $user_map[$u['id']] = $u; }
    $items_by_order = array();
    foreach ($items as $it) { $items_by_order[$it['order_id']][] = $it; }
    $ships_by_order = array();
    foreach ($ships as $sh) { $ships_by_order[$sh['order_id']][] = $sh; }
    ?>
    <div class="wrap">
        <h1>SAMAK — Commandes (<?php echo count($orders); ?>)</h1>
        <?php echo $status; // phpcs:ignore ?>
        <table class="wp-list-table widefat fixed striped">
            <thead><tr><th style="width:8%;">ID</th><th style="width:11%;">Date</th><th style="width:15%;">Client</th><th>Articles</th><th style="width:10%;">Total</th><th style="width:12%;">Statut</th><th style="width:25%;">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($orders as $o) :
                $buyer  = $user_map[$o['user_id']] ?? null;
                $oid    = $o['id'] ?? '';
                $statut = $o['status'] ?? '';
                $titles = array();
                foreach (($items_by_order[$oid] ?? array()) as $it) { $titles[] = ($it['title'] ?? 'Article') . ' ×' . ($it['quantity'] ?? 1); }
                $track = '';
                foreach (($ships_by_order[$oid] ?? array()) as $sh) { if (!empty($sh['tracking'])) { $track = $sh['tracking']; } }
                ?>
                <tr>
                    <td><strong><?php echo esc_html(samak_wp_short_id($oid)); ?></strong></td>
                    <td><?php echo esc_html(date('d/m/Y H:i', (int) (($o['created'] ?? 0) / 1000))); ?></td>
                    <td><?php echo esc_html($buyer['name'] ?? '?'); ?><br/><small><?php echo esc_html($buyer['email'] ?? ''); ?></small></td>
                    <td><small><?php echo esc_html(implode(', ', $titles)); ?></small><?php if ($track) : ?><br/><small>🚚 <?php echo esc_html($track); ?></small><?php endif; ?></td>
                    <td><?php echo esc_html(samak_wp_money($o['total'] ?? 0)); ?></td>
                    <td><strong><?php echo esc_html($statuses[$statut] ?? $statut); ?></strong></td>
                    <td>
                        <?php if ($statut === 'pending_payment') : ?>
                            <form method="post" style="display:inline;"><?php wp_nonce_field('samak_order'); ?>
                                <input type="hidden" name="orderId" value="<?php echo esc_attr($oid); ?>" />
                                <button class="button button-small" name="samak_order_retry" value="1">Renvoyer le lien</button>
                            </form>
                            <form method="post" style="display:inline;" onsubmit="return confirm('Annuler cette commande ?');"><?php wp_nonce_field('samak_order'); ?>
                                <input type="hidden" name="orderId" value="<?php echo esc_attr($oid); ?>" />
                                <input type="hidden" name="action" value="cancelled" />
                                <button class="button button-small" name="samak_order_action" value="1">Annuler</button>
                            </form>
                        <?php elseif ($statut === 'paid') : ?>
                            <form method="post" style="display:inline;"><?php wp_nonce_field('samak_order'); ?>
                                <input type="hidden" name="orderId" value="<?php echo esc_attr($oid); ?>" />
                                <input type="hidden" name="action" value="delivering" />
                                <input type="text" name="tracking" placeholder="Livreur · téléphone" style="width:150px;" />
                                <button class="button button-small button-primary" name="samak_order_action" value="1">En livraison</button>
                            </form>
                            <form method="post" style="display:inline;" onsubmit="return confirm('Annuler cette commande payée ?');"><?php wp_nonce_field('samak_order'); ?>
                                <input type="hidden" name="orderId" value="<?php echo esc_attr($oid); ?>" />
                                <input type="hidden" name="action" value="cancelled" />
                                <button class="button button-small" name="samak_order_action" value="1">Annuler</button>
                            </form>
                        <?php elseif ($statut === 'delivering') : ?>
                            <form method="post" style="display:inline;"><?php wp_nonce_field('samak_order'); ?>
                                <input type="hidden" name="orderId" value="<?php echo esc_attr($oid); ?>" />
                                <input type="hidden" name="action" value="delivered" />
                                <button class="button button-small button-primary" name="samak_order_action" value="1">Marquer livrée</button>
                            </form>
                            <form method="post" style="display:inline;" onsubmit="return confirm('Annuler cette commande ?');"><?php wp_nonce_field('samak_order'); ?>
                                <input type="hidden" name="orderId" value="<?php echo esc_attr($oid); ?>" />
                                <input type="hidden" name="action" value="cancelled" />
                                <button class="button button-small" name="samak_order_action" value="1">Annuler</button>
                            </form>
                        <?php elseif (in_array($statut, array('paid', 'delivered'), true)) : ?>
                            <form method="post" style="display:inline;" onsubmit="return confirm('Rembourser cette commande ?');"><?php wp_nonce_field('samak_order'); ?>
                                <input type="hidden" name="orderId" value="<?php echo esc_attr($oid); ?>" />
                                <button class="button button-small button-link-delete" name="samak_order_refund" value="1">Rembourser</button>
                            </form>
                        <?php else : ?>
                            <span style="color:#888;">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <p class="description">Cycle de vie : En attente de paiement → Payée → En livraison → Livrée. Les actions « Annuler » remettent le stock en vente.</p>
    </div>
    <?php
}

/* ================================================================== */
/*  Page Comptes                                                       */
/* ================================================================== */

function samak_wp_page_users() {
    if (!current_user_can('manage_options')) { return; }
    if (!samak_wp_require_config()) { return; }
    $status = '';

    if (isset($_POST['samak_user_role']) && check_admin_referer('samak_user')) {
        $res = samak_wp_request('POST', '/api/admin/user', array(
            'id'       => sanitize_text_field(wp_unslash($_POST['id'] ?? '')),
            'role'     => sanitize_text_field(wp_unslash($_POST['role'] ?? 'buyer')),
            'verified' => empty($_POST['verified']) ? 0 : 1,
        ));
        $status = samak_wp_notice($res, 'Compte mis à jour ✔');
    }
    if (isset($_POST['samak_user_create']) && check_admin_referer('samak_user')) {
        $name  = sanitize_text_field(wp_unslash($_POST['name'] ?? ''));
        $email = sanitize_email(wp_unslash($_POST['email'] ?? ''));
        $pass  = (string) wp_unslash($_POST['password'] ?? '');
        $role  = sanitize_text_field(wp_unslash($_POST['role'] ?? 'buyer'));
        $res = samak_wp_request('POST', '/api/auth/register', array('name' => $name, 'email' => $email, 'password' => $pass));
        if (is_wp_error($res)) {
            $status = samak_wp_notice($res);
        } else {
            $new_id = $res['user']['id'] ?? '';
            if ($role !== 'buyer' && $new_id) {
                $res2 = samak_wp_request('POST', '/api/admin/user', array('id' => $new_id, 'role' => $role));
                $status = samak_wp_notice($res2, 'Compte créé avec le rôle « ' . (samak_wp_roles()[$role] ?? $role) . ' » ✔');
            } else {
                $status = '<div class="notice notice-success"><p>Compte créé ✔</p></div>';
            }
        }
    }

    $data = samak_wp_request('GET', '/api/admin');
    if (is_wp_error($data)) { echo '<div class="wrap"><h1>SAMAK — Comptes</h1>' . samak_wp_notice($data) . '</div>'; return; }
    $users = $data['users'] ?? array();
    ?>
    <div class="wrap">
        <h1>SAMAK — Comptes (<?php echo count($users); ?>)</h1>
        <?php echo $status; // phpcs:ignore ?>

        <h2>Créer un compte</h2>
        <form method="post" style="background:#fff;padding:12px 16px;border:1px solid #ccd0d4;max-width:560px;">
            <?php wp_nonce_field('samak_user'); ?>
            <p><label>Nom<br/><input class="regular-text" type="text" name="name" required /></label></p>
            <p><label>E-mail<br/><input class="regular-text" type="email" name="email" required /></label></p>
            <p><label>Mot de passe (10 caractères minimum)<br/><input class="regular-text" type="text" name="password" required minlength="10" /></label></p>
            <p><label>Rôle
                <select name="role">
                    <?php foreach (samak_wp_roles() as $k => $label) : ?>
                        <option value="<?php echo esc_attr($k); ?>"><?php echo esc_html($label); ?></option>
                    <?php endforeach; ?>
                </select></label></p>
            <?php submit_button('Créer le compte', 'primary', 'samak_user_create', false); ?>
        </form>

        <h2>Tous les comptes</h2>
        <table class="wp-list-table widefat fixed striped">
            <thead><tr><th>Nom</th><th style="width:22%;">E-mail</th><th style="width:14%;">Boutique</th><th style="width:10%;">Inscrit le</th><th style="width:13%;">Rôle</th><th style="width:10%;">Vérifié</th><th style="width:10%;">Action</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u) : ?>
                <tr>
                    <td><form method="post" id="uf-<?php echo esc_attr($u['id']); ?>"><?php wp_nonce_field('samak_user'); ?><input type="hidden" name="id" value="<?php echo esc_attr($u['id']); ?>" /><strong><?php echo esc_html($u['name'] ?? ''); ?></strong></form></td>
                    <td><?php echo esc_html($u['email'] ?? ''); ?></td>
                    <td><?php echo esc_html($u['shop'] ?? '—'); ?></td>
                    <td><small><?php echo esc_html(date('d/m/Y', (int) (($u['created'] ?? 0) / 1000))); ?></small></td>
                    <td>
                        <select name="role" form="uf-<?php echo esc_attr($u['id']); ?>">
                            <?php foreach (samak_wp_roles() as $k => $label) : $sel = (($u['role'] ?? 'buyer') === $k) ? 'selected' : ''; ?>
                                <option value="<?php echo esc_attr($k); ?>" <?php echo $sel; // phpcs:ignore ?>><?php echo esc_html($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td><label><input type="checkbox" name="verified" value="1" form="uf-<?php echo esc_attr($u['id']); ?>" <?php checked(!empty($u['verified'])); ?> /> Vérifié</label></td>
                    <td><button class="button button-small" name="samak_user_role" value="1" form="uf-<?php echo esc_attr($u['id']); ?>">Enregistrer</button></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <p class="description">« Vérifié » affiche le badge de confiance sur le site. Un administrateur ne peut pas rétrograder son propre compte.</p>
    </div>
    <?php
}
