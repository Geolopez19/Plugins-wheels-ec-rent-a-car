<?php
/**
 * Plugin Name: Wheels Car Rental Connect - Pro con Emails
 * Description: Sistema completo con notificaciones por correo al cliente y a la sucursal.
 * Version: 6.2
 * Author: Geovanni Lopez
 */

if (!defined('ABSPATH')) {
    exit;
}

class Wheels_Connect_System
{

    private $default_base_url = 'https://endpoint.wheelsys.io/';
    private $placeholders = array();

    public function __construct()
    {
        // Shortcode para el frontend
        add_shortcode('wheels_booking', array($this, 'controller'));
        add_shortcode('wheels_fleet', array($this, 'render_fleet_shortcode'));
        // V7.1: Search Widget Shortcode
        add_shortcode('wheels_search', array($this, 'render_search_widget'));

        // Configuración y Panel Admin
        add_action('admin_menu', array($this, 'add_plugin_menu'));
        add_action('admin_init', array($this, 'register_settings'));

        // CSS Global del plugin (prioridad 999 = carga DESPUÉS de Elementor)
        add_action('wp_head', array($this, 'enqueue_global_styles'), 999);
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_scripts'));
    }

    public function enqueue_frontend_scripts()
    {
        wp_enqueue_style('dashicons');
    }

    public function enqueue_global_styles()
    {
        ?>
        <style id="wheels-connect-global">
            /* ============================================
                                                                                                                                                                                                                                                                               WHEELS CONNECT - CSS PROTEGIDO vs ELEMENTOR
                                                                                                                                                                                                                                                                               Todos los estilos van dentro de .wheels-booking-wrap
                                                                                                                                                                                                                                                                               para ganar en especificidad a cualquier tema/plugin
                                                                                                                                                                                                                                                                               ============================================ */

            /* Reset de elementos HTML que Elementor suele sobreescribir */
            .wheels-booking-wrap *,
            .wheels-booking-wrap *::before,
            .wheels-booking-wrap *::after {
                box-sizing: border-box;
            }

            .wheels-booking-wrap input,
            .wheels-booking-wrap select,
            .wheels-booking-wrap textarea {
                width: 100%;
                font-family: inherit;
                font-size: inherit;
                line-height: inherit;
                margin: 0;
            }

            .wheels-booking-wrap button {
                cursor: pointer;
                font-family: inherit;
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }

            .wheels-booking-wrap a {
                text-decoration: none;
            }

            .wheels-booking-wrap img {
                max-width: 100%;
                height: auto;
                display: block;
            }

            .wheels-booking-wrap h1,
            .wheels-booking-wrap h2,
            .wheels-booking-wrap h3,
            .wheels-booking-wrap h4,
            .wheels-booking-wrap h5 {
                margin-top: 0;
                line-height: 1.3;
            }

            .wheels-booking-wrap p {
                margin-top: 0;
            }

            .wheels-booking-wrap form {
                margin: 0;
                padding: 0;
            }
        </style>
        <?php
    }

    public function render_search_widget($atts)
    {
        ob_start();
        $target_url = get_option('wheels_booking_page_url');
        echo '<div class="wheels-booking-wrap">';
        $this->render_search_form($target_url);
        echo '</div>'; // end .wheels-booking-wrap
        return ob_get_clean();
    }

    // ==========================================
    // 1. CONFIGURACIÓN (BACKEND)
    // ==========================================
    public function add_plugin_menu()
    {
        add_menu_page('Configuración Wheels', 'Wheels Rental', 'manage_options', 'wheels-connect-settings', array($this, 'render_settings_page'), 'dashicons-car', 50);
    }

    public function register_settings()
    {
        register_setting('wheels_options_group', 'wheels_account_no');
        register_setting('wheels_options_group', 'wheels_link_code');
        register_setting('wheels_options_group', 'wheels_agent_code');
        register_setting('wheels_options_group', 'wheels_admin_email');
        register_setting('wheels_options_group', 'wheels_test_mode');

        // V7.1 Redirection Settings
        register_setting('wheels_options_group', 'wheels_booking_page_url');

        // V7.2 Backend Settings (Node.js Integration)
        register_setting('wheels_options_group', 'wheels_backend_url');
        register_setting('wheels_options_group', 'wheels_backend_token');

        // Configuración de Correos v5.1
        register_setting('wheels_options_group', 'wheels_client_subject');
        register_setting('wheels_options_group', 'wheels_client_body');
        register_setting('wheels_options_group', 'wheels_admin_subject');
        register_setting('wheels_options_group', 'wheels_admin_body');
    }

    public function render_settings_page()
    {
        $active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'general';
        ?>
        <div class="wrap">
            <h1>Wheels Connect - Sistema de Reservas</h1>
            <h2 class="nav-tab-wrapper">
                <a href="?page=wheels-connect-settings&tab=general"
                    class="nav-tab <?php echo $active_tab == 'general' ? 'nav-tab-active' : ''; ?>">Configuración General</a>
                <a href="?page=wheels-connect-settings&tab=emails"
                    class="nav-tab <?php echo $active_tab == 'emails' ? 'nav-tab-active' : ''; ?>">Conf. Correos</a>
                <a href="?page=wheels-connect-settings&tab=stations"
                    class="nav-tab <?php echo $active_tab == 'stations' ? 'nav-tab-active' : ''; ?>">Estaciones</a>
                <a href="?page=wheels-connect-settings&tab=testing"
                    class="nav-tab <?php echo $active_tab == 'testing' ? 'nav-tab-active' : ''; ?>">Probador de Conexión</a>
                <a href="?page=wheels-connect-settings&tab=templates"
                    class="nav-tab <?php echo $active_tab == 'templates' ? 'nav-tab-active' : ''; ?>">Plantillas de Reserva</a>
                <a href="?page=wheels-connect-settings&tab=logs"
                    class="nav-tab <?php echo $active_tab == 'logs' ? 'nav-tab-active' : ''; ?>">Logs del Sistema</a>
                <a href="?page=wheels-connect-settings&tab=extras"
                    class="nav-tab <?php echo $active_tab == 'extras' ? 'nav-tab-active' : ''; ?>"
                    style="background:<?php echo $active_tab == 'extras' ? '#ff8000' : ''; ?>;color:<?php echo $active_tab == 'extras' ? '#fff' : ''; ?>;">🌐
                    Extras / Traducciones</a>
            </h2>

            <?php
            if ($active_tab == 'general') {
                $this->render_general_settings();
            } elseif ($active_tab == 'emails') {
                $this->render_emails_page();
            } elseif ($active_tab == 'stations') {
                $this->render_stations_page();
            } elseif ($active_tab == 'testing') {
                $this->render_testing_page();
            } elseif ($active_tab == 'templates') {
                $this->render_templates_page();
            } elseif ($active_tab == 'logs') {
                $this->render_logs_page();
            } elseif ($active_tab == 'extras') {
                $this->render_extras_admin();
            }
            ?>
        </div>
        <?php
    }

    private function render_emails_page()
    {
        ?>
        <form method="post" action="options.php">
            <?php settings_fields('wheels_options_group'); ?>
            <h3>Configuración de Correos</h3>
            <p>Utiliza los siguientes códigos para insertar datos dinámicos:
                <code>{irn}</code>, <code>{name}</code>, <code>{vehicle}</code>, <code>{group}</code>,
                <code>{pickup}</code>, <code>{dropoff}</code>, <code>{price}</code>.
            </p>

            <div style="background:#fff; padding:20px; border:1px solid #ccd0d4; margin-bottom:20px;">
                <h4>Correo Confirmación al Cliente</h4>
                <p>
                    <label>Asunto:</label><br>
                    <input type="text" name="wheels_client_subject"
                        value="<?php echo esc_attr(get_option('wheels_client_subject', 'Confirmación de Reserva #{irn}')); ?>"
                        class="regular-text" style="width:100%;">
                </p>
                <p><label>Cuerpo del Mensaje:</label></p>
                <?php
                $content = get_option('wheels_client_body', 'Hola {name}, tu reserva #{irn} está confirmada.');
                wp_editor($content, 'wheels_client_body', array('textarea_rows' => 10));
                ?>
            </div>

            <div style="background:#fff; padding:20px; border:1px solid #ccd0d4;">
                <h4>Notificación a la Sucursal</h4>
                <p>
                    <label>Asunto:</label><br>
                    <input type="text" name="wheels_admin_subject"
                        value="<?php echo esc_attr(get_option('wheels_admin_subject', 'Nueva Reserva Web #{irn}')); ?>"
                        class="regular-text" style="width:100%;">
                </p>
                <p><label>Cuerpo del Mensaje:</label></p>
                <?php
                $content_admin = get_option('wheels_admin_body', 'Nueva reserva recibida. IRN: {irn}. Cliente: {name}.');
                wp_editor($content_admin, 'wheels_admin_body', array('textarea_rows' => 10));
                ?>
            </div>

            <?php submit_button(); ?>
        </form>
        <?php
    }

    private function render_stations_page()
    {
        if (isset($_POST['sync_stations'])) {
            $response = $this->call_api('stations');
            if ($response && isset($response['Stations'])) {
                update_option('wheels_stations_cache', $response['Stations']);
                echo '<div class="notice notice-success is-dismissible"><p>Sincronización Completada. ' . count($response['Stations']) . ' estaciones guardadas en caché.</p></div>';
            } else {
                echo '<div class="notice notice-error is-dismissible"><p>Error al sincronizar. Revisa los logs.</p></div>';
            }
        }

        $cached_stations = get_option('wheels_stations_cache', array());
        ?>
        <h3>Gestión de Estaciones</h3>
        <p>Para mejorar la velocidad del sitio, las estaciones se guardan localmente. Por favor, <strong>sincroniza
                manualmente</strong> si agregas nuevas oficinas en Wheels.</p>

        <form method="post">
            <button type="submit" name="sync_stations" class="button button-primary">Sincronizar Estaciones Ahora</button>
        </form>

        <br>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Nombre</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($cached_stations)): ?>
                    <?php foreach ($cached_stations as $s): ?>
                        <tr>
                            <td><?php echo esc_html($s['Code']); ?></td>
                            <td><?php echo esc_html($s['Name']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="2">No hay estaciones sincronizadas. Dale click al botón de arriba.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
        <?php
    }

    private function render_general_settings()
    {
        ?>
        <form method="post" action="options.php">
            <?php settings_fields('wheels_options_group');
            do_settings_sections('wheels_options_group'); ?>
            <table class="form-table">
                <!-- Redirection Settings (V7.1) -->
                <tr style="background:#e8f5e9;">
                    <th scope="row"><strong>Booking Page URL (Redirección)</strong></th>
                    <td>
                        <input type="text" name="wheels_booking_page_url"
                            value="<?php echo esc_attr(get_option('wheels_booking_page_url')); ?>" class="regular-text"
                            style="width:100%;" />
                        <p class="description">
                            URL donde está el shortcode <code>[wheels_booking]</code>.<br>
                            El shortcode <code>[wheels_search]</code> redirigirá aquí.
                        </p>
                    </td>
                </tr>

                <!-- API Connection Settings (Direct - V6.1) -->
                <tr>
                    <th scope="row">Account Number</th>
                    <td><input type="text" name="wheels_account_no"
                            value="<?php echo esc_attr(get_option('wheels_account_no', '10568')); ?>" class="regular-text" />
                    </td>
                </tr>
                <tr>
                    <th scope="row">Link Code</th>
                    <td><input type="text" name="wheels_link_code"
                            value="<?php echo esc_attr(get_option('wheels_link_code')); ?>" class="regular-text" /></td>
                </tr>
                <tr>
                    <th scope="row">Agent Code</th>
                    <td><input type="text" name="wheels_agent_code"
                            value="<?php echo esc_attr(get_option('wheels_agent_code')); ?>" class="regular-text" /></td>
                </tr>

                <!-- Backend Integration Settings -->
                <tr style="background:#e3f2fd;">
                    <th scope="row"><strong>Node.js Backend URL</strong></th>
                    <td>
                        <input type="text" name="wheels_backend_url"
                            value="<?php echo esc_attr(get_option('wheels_backend_url')); ?>" class="regular-text"
                            style="width:100%;" placeholder="http://localhost:3000 o https://tu-vps.com" />
                        <p class="description">URL base de tu servidor Node.js (carpeta <code>backend</code>).</p>
                    </td>
                </tr>
                <tr style="background:#e3f2fd;">
                    <th scope="row">Backend Token</th>
                    <td>
                        <input type="password" name="wheels_backend_token"
                            value="<?php echo esc_attr(get_option('wheels_backend_token')); ?>" class="regular-text" />
                        <p class="description">Debe coincidir con <code>API_TOKEN</code> en el archivo <code>.env</code>.</p>
                    </td>
                </tr>

                <tr>
                    <th scope="row">Email de la Sucursal</th>
                    <td>
                        <input type="email" name="wheels_admin_email"
                            value="<?php echo esc_attr(get_option('wheels_admin_email')); ?>" class="regular-text" />
                        <p class="description">A este correo llegarán las notificaciones de nuevas reservas.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Modo de Pruebas</th>
                    <td>
                        <input type="checkbox" name="wheels_test_mode" value="1" <?php checked(1, get_option('wheels_test_mode'), true); ?> />
                        <label for="wheels_test_mode">Activar para ver errores detallados en el frontend.</label>
                    </td>
                </tr>
            </table>
            <?php submit_button(); ?>
        </form>
        <?php
    }

    private function render_reservations_page()
    {
        // Handle Cancellation
        if (isset($_POST['cancel_irn'])) {
            $irn_to_cancel = sanitize_text_field($_POST['cancel_irn']);
            $res = $this->call_api('cancel-res', array('irn' => $irn_to_cancel));

            if ($res && isset($res['Reservation']['Status']) && $res['Reservation']['Status'] == 'CNC') {
                echo '<div class="notice notice-success is-dismissible"><p>Reserva #' . esc_html($irn_to_cancel) . ' Cancelada con éxito.</p></div>';
            } else {
                echo '<div class="notice notice-error is-dismissible"><p>Error al cancelar reserva. Revisa los logs.</p></div>';
            }
        }

        // Fetch List
        $data = $this->call_api('reslist'); // Endpoint reslist_{LinkCode}.html
        $reservations = isset($data['Reservations']) ? $data['Reservations'] : array();

        ?>
        <h3>Listado de Reservas (V6.0)</h3>
        <p>Aquí puedes ver todas las reservas activas asociadas a tu código de agente.</p>

        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>Referencia (IRN)</th>
                    <th>Cliente</th>
                    <th>Vehículo</th>
                    <th>Fechas</th>
                    <th>Status</th>
                    <th>Total</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($reservations)): ?>
                    <?php foreach ($reservations as $r): ?>
                        <tr>
                            <td><?php echo esc_html($r['Irn']); ?></td>
                            <td><?php echo esc_html($r['CustomerName']); ?></td>
                            <td><?php echo esc_html($r['VehicleGroup']); ?></td>
                            <td><?php echo esc_html($r['PickupDate'] . ' - ' . $r['ReturnDate']); ?></td>
                            <td><?php echo esc_html($r['Status']); ?></td>
                            <td><?php echo esc_html($r['TotalRate']); ?></td>
                            <td>
                                <?php if ($r['Status'] != 'CNC' && $r['Status'] != 'CAN'): ?>
                                    <form method="post" onsubmit="return confirm('¿Estás seguro de cancelar esta reserva?');">
                                        <input type="hidden" name="cancel_irn" value="<?php echo esc_attr($r['Irn']); ?>">
                                        <button type="submit" class="button button-small button-link-delete">Cancelar</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7">No se encontraron reservas.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
        <?php
    }
    // ─────────────────────────────────────────────────────────────────────────
    // EXTRAS ADMIN: Gestión dinámica de traducciones de extras
    // ─────────────────────────────────────────────────────────────────────────
    private function render_extras_admin()
    {
        // Íconos disponibles (selección de dashicons relevantes)
        $available_icons = array(
            'dashicons-shield' => '🛡️  Escudo (CDW/LDW)',
            'dashicons-shield-alt' => '🛡️  Escudo Alt',
            'dashicons-lock' => '🔒  Candado (TP)',
            'dashicons-heart' => '❤️  Corazón (Seguro Personal)',
            'dashicons-groups' => '👥  Grupo (Responsabilidad Civil)',
            'dashicons-suitcase' => '🧳  Maleta (Efectos Pers.)',
            'dashicons-location-alt' => '📍  GPS / Ubicación',
            'dashicons-location' => '📍  Ubicación',
            'dashicons-businessman' => '👤  Persona (Silla Niño)',
            'dashicons-admin-users' => '👤  Usuario (Conductor)',
            'dashicons-car' => '🚗  Auto',
            'dashicons-dashboard' => '⛽  Dashboard (Combustible)',
            'dashicons-clock' => '⏰  Reloj (Horario)',
            'dashicons-image-filter' => '🎿  Portaesquís',
            'dashicons-plus-alt' => '➕  Genérico',
            'dashicons-star-filled' => '⭐  Destacado',
            'dashicons-info' => 'ℹ️  Información',
        );

        $defaults = array(
            'CDW' => array('name' => 'Cobertura por Daños al Vehículo', 'desc' => 'Reduce tu responsabilidad en caso de colisión o vuelco.', 'icon' => 'dashicons-shield', 'color' => '#1d4ed8'),
            'LDW' => array('name' => 'Cobertura Completa por Daños', 'desc' => 'Cobertura total que incluye CDW y protección adicional.', 'icon' => 'dashicons-shield-alt', 'color' => '#1d4ed8'),
            'TP' => array('name' => 'Protección contra Robo', 'desc' => 'Cubre el robo total o parcial del vehículo.', 'icon' => 'dashicons-lock', 'color' => '#7c3aed'),
            'SLI' => array('name' => 'Seguro de Responsabilidad Civil', 'desc' => 'Cubre daños a terceros y vehículos adjuntos.', 'icon' => 'dashicons-groups', 'color' => '#0891b2'),
            'PAI' => array('name' => 'Seguro Personal de Accidentes', 'desc' => 'Cobertura médica para el conductor y pasajeros.', 'icon' => 'dashicons-heart', 'color' => '#dc2626'),
            'PEC' => array('name' => 'Seguro de Efectos Personales', 'desc' => 'Protege tus pertenencias en caso de robo.', 'icon' => 'dashicons-suitcase', 'color' => '#7c3aed'),
            'GPS' => array('name' => 'Navegador GPS', 'desc' => 'Unidad de navegación portátil para orientarte fácilmente.', 'icon' => 'dashicons-location-alt', 'color' => '#059669'),
            'CHD' => array('name' => 'Silla para Bebé', 'desc' => 'Asiento homologado para niños hasta 13 kg.', 'icon' => 'dashicons-businessman', 'color' => '#d97706'),
            'CBS' => array('name' => 'Silla para Niño', 'desc' => 'Asiento elevador para niños de 13 a 36 kg.', 'icon' => 'dashicons-businessman', 'color' => '#d97706'),
            'FPP' => array('name' => 'Combustible Prepagado', 'desc' => 'Recibe el auto con tanque lleno, devuélvelo vacío.', 'icon' => 'dashicons-dashboard', 'color' => '#ea580c'),
            'AAD' => array('name' => 'Conductor Adicional', 'desc' => 'Permite que otra persona conduzca el vehículo.', 'icon' => 'dashicons-admin-users', 'color' => '#0891b2'),
            'YDR' => array('name' => 'Cargo por Conductor Joven', 'desc' => 'Tarifa para conductores menores de 25 años.', 'icon' => 'dashicons-admin-users', 'color' => '#9333ea'),
        );

        // ── Guardar traducciones ──────────────────────────────────────────────
        if (isset($_POST['save_extras_translations']) && check_admin_referer('wheels_extras_nonce')) {
            $translations = array();
            if (isset($_POST['extras_data']) && is_array($_POST['extras_data'])) {
                foreach ($_POST['extras_data'] as $code => $data) {
                    $code = strtoupper(sanitize_text_field($code));
                    if ($code) {
                        $translations[$code] = array(
                            'name' => sanitize_text_field(isset($data['name']) ? $data['name'] : ''),
                            'desc' => sanitize_text_field(isset($data['desc']) ? $data['desc'] : ''),
                            'icon' => sanitize_text_field(isset($data['icon']) ? $data['icon'] : 'dashicons-plus-alt'),
                            'color' => sanitize_hex_color(isset($data['color']) ? $data['color'] : '#ff8000'),
                            'hidden' => isset($data['hidden']) ? '1' : '0',
                        );
                    }
                }
            }
            update_option('wheels_extras_translations', $translations);
            echo '<div class="notice notice-success is-dismissible"><p>✅ Traducciones de extras guardadas correctamente.</p></div>';
        }

        // ── Cargar datos actuales ─────────────────────────────────────────────
        $saved = get_option('wheels_extras_translations', array());

        // Obtener catálogo desde la API (con caché 30 min)
        $catalog = $this->call_api('options', array());
        $api_codes = array();
        // Intentar múltiples combinaciones de claves que puede devolver la API
        $candidates = array();
        if (!empty($catalog)) {
            foreach (array('Options', 'options', 'ExtraOptions', 'extras', 'Items', 'items', 'EquipmentAndServices') as $key) {
                if (isset($catalog[$key]) && is_array($catalog[$key])) {
                    $candidates = $catalog[$key];
                    break;
                }
            }
            // Si la respuesta es un array plano de objetos directamente
            if (empty($candidates) && isset($catalog[0])) {
                $candidates = $catalog;
            }
        }
        foreach ($candidates as $opt) {
            if (!is_array($opt))
                continue;
            $code = strtoupper(isset($opt['Code']) ? $opt['Code'] : (isset($opt['code']) ? $opt['code'] : (isset($opt['Type']) ? $opt['Type'] : '')));
            $api_name = isset($opt['Name']) ? $opt['Name'] : (isset($opt['name']) ? $opt['name'] : (isset($opt['Description']) ? $opt['Description'] : $code));
            if ($code) {
                $api_codes[$code] = $api_name;
            }
        }

        // Mostrar debug colapsable para el admin
        $catalog_debug = json_encode($catalog, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        // Si la API no devolvió extras, mostrar debug y salir
        if (empty($api_codes)) {
            echo '<div class="notice notice-warning"><p>⚠️ La API no devolvió extras. Revisa la respuesta cruda abajo para identificar la clave correcta.</p></div>';
            echo '<details style="margin-top:12px;"><summary style="cursor:pointer;font-weight:600;">Ver respuesta completa de la API ▾</summary>';
            echo '<pre style="background:#1e1e1e;color:#d4d4d4;padding:16px;border-radius:6px;overflow:auto;max-height:400px;font-size:0.8rem;">' . esc_html($catalog_debug) . '</pre>';
            echo '</details>';
            echo '</div>'; // close max-width div
            return;
        }
        $all_codes = array_keys($api_codes);
        sort($all_codes);

        ?>
        <style>
            .extras-admin-table th {
                background: #f1f5f9;
                font-weight: 600;
                padding: 10px 12px;
                text-align: left;
            }

            .extras-admin-table td {
                padding: 8px 12px;
                vertical-align: middle;
                border-bottom: 1px solid #e5e7eb;
            }

            .extras-admin-table tr:hover td {
                background: #fafafa;
            }

            .extras-admin-table input[type=text] {
                width: 100%;
            }

            .extras-icon-preview {
                width: 32px;
                height: 32px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                border-radius: 6px;
            }

            .code-badge {
                background: #1e293b;
                color: #f8fafc;
                font-family: monospace;
                padding: 2px 8px;
                border-radius: 4px;
                font-size: 0.85rem;
                letter-spacing: 0.05em;
            }

            .api-badge {
                background: #dcfce7;
                color: #16a34a;
                font-size: 0.75rem;
                padding: 1px 6px;
                border-radius: 999px;
                margin-left: 4px;
            }
        </style>

        <div style="max-width:1200px; margin-top:20px;">
            <h2 style="display:flex;align-items:center;gap:8px;">
                🌐 Gestión de Extras / Servicios Adicionales
            </h2>
            <p style="color:#475569;">
                Aquí puedes personalizar cómo se muestran los servicios adicionales en el paso 3 del checkout.
                Los extras marcados con <span class="api-badge">API</span> son los que actualmente devuelve la API.
                Los demás son entradas predeterminadas que puedes usar como plantilla si la API los activa en el futuro.
            </p>
            <p style="background:#fff3cd; border-left:4px solid #d97706; padding:10px 14px; border-radius:4px;">
                Haz clic en "Guardar Traducciones" para aplicar los cambios en el sitio web.
            </p>

            <form method="post">
                <?php wp_nonce_field('wheels_extras_nonce'); ?>
                <table class="wp-list-table widefat fixed striped extras-admin-table" style="margin-top:16px;">
                    <thead>
                        <tr>
                            <th style="width:90px;">Código</th>
                            <th style="width:220px;">Nombre en Español</th>
                            <th>Descripción</th>
                            <th style="width:200px;">Ícono</th>
                            <th style="width:100px;">Color</th>
                            <th style="width:80px;">Preview</th>
                            <th style="width:100px;text-align:center;">Ocultar Web</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($all_codes as $code):
                            $api_label = ''; // todos son de la API
                
                            // Prioridad: guardado en DB > default hardcodeado > vacío
                            $current_name = isset($saved[$code]['name']) ? $saved[$code]['name'] : (isset($defaults[$code]['name']) ? $defaults[$code]['name'] : (isset($api_codes[$code]) ? $api_codes[$code] : ''));
                            $current_desc = isset($saved[$code]['desc']) ? $saved[$code]['desc'] : (isset($defaults[$code]['desc']) ? $defaults[$code]['desc'] : '');
                            $current_icon = isset($saved[$code]['icon']) ? $saved[$code]['icon'] : (isset($defaults[$code]['icon']) ? $defaults[$code]['icon'] : 'dashicons-plus-alt');
                            $current_color = isset($saved[$code]['color']) ? $saved[$code]['color'] : (isset($defaults[$code]['color']) ? $defaults[$code]['color'] : '#ff8000');
                            $current_hidden = isset($saved[$code]['hidden']) && $saved[$code]['hidden'] == '1';
                            ?>
                            <tr>
                                <td>
                                    <span class="code-badge"><?php echo esc_html($code); ?></span>
                                    <?php echo $api_label; ?>
                                </td>
                                <td>
                                    <input type="text" name="extras_data[<?php echo esc_attr($code); ?>][name]"
                                        value="<?php echo esc_attr($current_name); ?>" placeholder="Nombre visible al cliente">
                                </td>
                                <td>
                                    <input type="text" name="extras_data[<?php echo esc_attr($code); ?>][desc]"
                                        value="<?php echo esc_attr($current_desc); ?>" placeholder="Descripción breve (opcional)">
                                </td>
                                <td>
                                    <select name="extras_data[<?php echo esc_attr($code); ?>][icon]"
                                        onchange="updatePreview('<?php echo esc_js($code); ?>', this.value, document.getElementById('color_<?php echo esc_js($code); ?>').value)"
                                        style="width:100%;">
                                        <?php foreach ($available_icons as $icon_class => $icon_label): ?>
                                            <option value="<?php echo esc_attr($icon_class); ?>" <?php selected($current_icon, $icon_class); ?>>
                                                <?php echo esc_html($icon_label); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td>
                                    <input type="color" id="color_<?php echo esc_attr($code); ?>"
                                        name="extras_data[<?php echo esc_attr($code); ?>][color]"
                                        value="<?php echo esc_attr($current_color); ?>"
                                        onchange="updatePreview('<?php echo esc_js($code); ?>', document.querySelector('select[name=\'extras_data[<?php echo esc_js($code); ?>][icon]\']').value, this.value)"
                                        style="width:50px;height:38px;padding:2px;border:1px solid #ddd;cursor:pointer;">
                                </td>
                                <td>
                                    <div id="preview_<?php echo esc_attr($code); ?>" class="extras-icon-preview"
                                        style="background:<?php echo esc_attr($current_color); ?>22;">
                                        <span class="dashicons <?php echo esc_attr($current_icon); ?>"
                                            style="color:<?php echo esc_attr($current_color); ?>;font-size:20px;width:20px;height:20px;"></span>
                                    </div>
                                </td>
                                <td style="text-align:center;">
                                    <input type="checkbox" name="extras_data[<?php echo esc_attr($code); ?>][hidden]" value="1"
                                        <?php checked($current_hidden, true); ?>
                                        title="Marcar para ocultar este servicio en la web">
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div style="margin-top:20px; display:flex; gap:12px; align-items:center;">
                    <button type="submit" name="save_extras_translations" class="button button-primary"
                        style="background:#ff8000;border-color:#e67300;padding:8px 24px;font-size:0.95rem;">
                        💾 Guardar Traducciones
                    </button>
                    <span style="color:#6b7280;font-size:0.85rem;">
                        Los cambios se reflejan de inmediato en el frontend.
                    </span>
                </div>
            </form>
        </div>

        <script>
            function updatePreview(code, iconClass, color) {
                const preview = document.getElementById('preview_' + code);
                if (!preview) return;
                preview.style.background = color + '22';
                const span = preview.querySelector('span');
                if (span) {
                    span.className = 'dashicons ' + iconClass;
                    span.style.color = color;
                }
            }
        </script>
        <?php
    }

    private function render_testing_page()
    {

        if (isset($_POST['test_connection'])) {
            $res = $this->call_api('stations');
            $status = ($res && isset($res['Stations'])) ? 'success' : 'error';
            $msg = ($status == 'success') ? 'Conexión Exitosa. Estaciones encontradas: ' . count($res['Stations']) : 'Falló la conexión.';
            echo "<div class='notice notice-$status is-dismissible'><p>$msg</p></div>";
            if ($status == 'success') {
                echo '<pre style="max-height: 200px; overflow: auto;">';
                print_r($res);
                echo '</pre>';
            }
        }

        if (isset($_POST['test_availability'])) {
            // Usar datos de plantilla o default
            $template = get_option('wheels_test_template');
            $pickup = isset($template['pickup']) ? $template['pickup'] : '';
            if ($pickup) {
                // Fechas dinámicas: Mañana y Pasado mañana
                $date_from = date('d/m/Y', strtotime('+1 day'));
                $date_to = date('d/m/Y', strtotime('+3 days'));
                $params = array(
                    'date_from' => $date_from,
                    'date_to' => $date_to,
                    'time_from' => '10:00',
                    'time_to' => '10:00',
                    'pickup_station' => $pickup,
                    'return_station' => $pickup
                );
                $res = $this->call_api('price-quote', $params);

                $status = ($res && isset($res['Rates']) && !empty($res['Rates'])) ? 'success' : 'error';

                $msg = '';
                if ($status == 'success') {
                    $msg = "Cotización Exitosa. Tarifas encontradas: " . count($res['Rates']);
                } else {
                    $msg = 'Falló la cotización.';
                    if (isset($res['Errors']) && is_array($res['Errors'])) {
                        foreach ($res['Errors'] as $err) {
                            $msg .= ' <br><strong>API Error:</strong> ' . esc_html($err['Value']) . ' (' . esc_html($err['Code']) . ')';
                        }
                    }
                }

                echo "<div class='notice notice-$status is-dismissible'><p>$msg</p></div>";
                if ($status == 'success') {
                    echo '<pre style="max-height: 200px; overflow: auto;">';
                    print_r($res['Rates'][0]);
                    echo '</pre>';
                } else {
                    // Mostrar respuesta completa para debug
                    echo '<pre style="max-height: 200px; overflow: auto;">';
                    print_r($res);
                    echo '</pre>';
                }

            } else {
                echo "<div class='notice notice-warning is-dismissible'><p>Primero configura una Plantilla de Reserva con una estación válida.</p></div>";
            }
        }

        if (isset($_POST['test_reservation'])) {
            $template = get_option('wheels_test_template');
            $pickup = isset($template['pickup']) ? $template['pickup'] : '';

            if ($pickup) {
                $voucher_no = 'TEST-' . time();
                $date_from = date('d/m/Y', strtotime('+1 day'));
                $date_to = date('d/m/Y', strtotime('+3 days'));

                $api_params = array(
                    'date_from' => $date_from,
                    'time_from' => '10:00',
                    'date_to' => $date_to,
                    'time_to' => '10:00',
                    'pickup_station' => $pickup,
                    'return_station' => $pickup,
                    'group' => isset($template['group']) ? $template['group'] : 'A',
                    'custfirst_name' => isset($template['fname']) ? $template['fname'] : 'Test',
                    'custlast_name' => isset($template['lname']) ? $template['lname'] : 'User',
                    'customer_email' => isset($template['email']) ? $template['email'] : 'test@example.com',
                    'customer_phone' => '1234567890',
                    'pickup_info' => 'TEST-FLIGHT',
                    'voucherno' => $voucher_no,
                    'quoteref' => ''
                );

                $res = $this->call_api('new-res', $api_params);

                $status = ($res && isset($res['Reservation']) && $res['Reservation']['Status'] == 'OK') ? 'success' : 'error';
                $msg = ($status == 'success') ? "Reserva Exitosa. IRN: " . $res['Reservation']['Irn'] : 'Falló la creación de reserva.';

                echo "<div class='notice notice-$status is-dismissible'><p>$msg</p></div>";
                echo '<pre style="max-height: 200px; overflow: auto;">';
                print_r($res);
                echo '</pre>';

            } else {
                echo "<div class='notice notice-warning is-dismissible'><p>Configura la Plantilla primero.</p></div>";
            }
        }
        ?>
        <h3>Pruebas de Conexión</h3>
        <p>Utiliza estas herramientas para verificar que la integración con Wheels está funcionando correctamente.</p>

        <form method="post">
            <table class="form-table">
                <tr>
                    <th>Prueba Básica</th>
                    <td>
                        <button type="submit" name="test_connection" class="button button-primary">Probar Conexión
                            (Stations)</button>
                        <p class="description">Verifica que las credenciales son correctas y descarga la lista de estaciones.
                        </p>
                    </td>
                </tr>
                <tr>
                    <th>Prueba de Disponibilidad</th>
                    <td>
                        <button type="submit" name="test_availability" class="button button-secondary">Probar Cotización (Price
                            Quote)</button>
                        <p class="description">Utiliza la estación definida en "Plantillas" para buscar vehículos disponibles
                            para mañana.</p>
                    </td>
                </tr>
                <tr>
                    <th>Prueba de Reserva</th>
                    <td>
                        <button type="submit" name="test_reservation" class="button button-secondary"
                            onclick="return confirm('¿Estás seguro? Esto creará una reserva real en el sistema.');">Crear
                            Reserva de Prueba</button>
                        <p class="description" style="color: red;">¡ADVERTENCIA! Esto enviará una solicitud de reserva real
                            usando los datos de la Plantilla.</p>
                    </td>
                </tr>
            </table>
        </form>
        <?php
    }

    private function render_templates_page()
    {
        if (isset($_POST['save_template'])) {
            $template_data = array(
                'pickup' => sanitize_text_field($_POST['tpl_pickup']),
                'group' => sanitize_text_field($_POST['tpl_group']),
                'fname' => sanitize_text_field($_POST['tpl_fname']),
                'lname' => sanitize_text_field($_POST['tpl_lname']),
                'email' => sanitize_email($_POST['tpl_email']),
            );
            update_option('wheels_test_template', $template_data);
            echo "<div class='notice notice-success is-dismissible'><p>Plantilla guardada.</p></div>";
        }

        $tpl = get_option('wheels_test_template', array());
        ?>
        <h3>Plantilla para Pruebas</h3>
        <p>Define datos por defecto para usarlos en el "Probador de Conexión" y realizar pruebas rápidas.</p>
        <form method="post">
            <table class="form-table">
                <tr>
                    <th>Estación (Código)</th>
                    <td><input type="text" name="tpl_pickup"
                            value="<?php echo esc_attr(isset($tpl['pickup']) ? $tpl['pickup'] : ''); ?>" class="regular-text">
                    </td>
                </tr>
                <tr>
                    <th>Grupo Vehículo</th>
                    <td><input type="text" name="tpl_group"
                            value="<?php echo esc_attr(isset($tpl['group']) ? $tpl['group'] : ''); ?>" class="regular-text">
                    </td>
                </tr>
                <tr>
                    <th>Nombre Cliente</th>
                    <td><input type="text" name="tpl_fname"
                            value="<?php echo esc_attr(isset($tpl['fname']) ? $tpl['fname'] : 'Test'); ?>" class="regular-text">
                    </td>
                </tr>
                <tr>
                    <th>Apellido Cliente</th>
                    <td><input type="text" name="tpl_lname"
                            value="<?php echo esc_attr(isset($tpl['lname']) ? $tpl['lname'] : 'User'); ?>" class="regular-text">
                    </td>
                </tr>
                <tr>
                    <th>Email Cliente</th>
                    <td><input type="email" name="tpl_email"
                            value="<?php echo esc_attr(isset($tpl['email']) ? $tpl['email'] : 'test@example.com'); ?>"
                            class="regular-text"></td>
                </tr>
            </table>
            <button type="submit" name="save_template" class="button button-primary">Guardar Plantilla</button>
        </form>
        <?php
    }

    private function render_logs_page()
    {
        if (isset($_POST['clear_logs'])) {
            delete_option('wheels_api_logs');
            echo "<div class='notice notice-success is-dismissible'><p>Logs borrados.</p></div>";
        }
        $logs = get_option('wheels_api_logs', array());
        $logs = array_reverse($logs); // Mostrar más recientes primero
        ?>
        <h3>Logs del Sistema</h3>
        <form method="post" style="margin-bottom: 20px;">
            <button type="submit" name="clear_logs" class="button button-secondary">Borrar Logs</button>
        </form>
        <div style="background: #fff; border: 1px solid #ccd0d4; padding: 10px; max-height: 500px; overflow-y: scroll;">
            <?php if (empty($logs)): ?>
                <p>No hay logs registrados.</p>
            <?php else: ?>
                <?php foreach ($logs as $log): ?>
                    <div style="border-bottom: 1px solid #eee; padding: 10px 0;">
                        <strong>[<?php echo esc_html($log['time']); ?>]</strong>
                        <span style="color: #0073aa; font-weight: bold;"><?php echo esc_html($log['endpoint']); ?></span>
                        <br>
                        <small>Params: <?php echo esc_html(json_encode($log['params'])); ?></small>
                        <br>
                        <details>
                            <summary style="cursor: pointer; color: #555;">Ver Respuesta</summary>
                            <pre
                                style="background: #f0f0f1; padding: 5px; font-size: 11px; overflow-x: auto;"><?php echo esc_html(print_r($log['response'], true)); ?></pre>
                        </details>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <?php
    }

    private function log_api_call($endpoint, $params, $response)
    {
        $logs = get_option('wheels_api_logs', array());
        if (!is_array($logs))
            $logs = array();

        $new_log = array(
            'time' => current_time('mysql'),
            'endpoint' => $endpoint,
            'params' => $params,
            'response' => $response
        );

        // Mantener solo los últimos 20 logs
        array_push($logs, $new_log);
        if (count($logs) > 20) {
            array_shift($logs);
        }

        update_option('wheels_api_logs', $logs);
    }

    private function call_api($endpoint_type, $params = array())
    {
        // 1. Configuración Base
        $account = get_option('wheels_account_no', '10568');
        $link_code = get_option('wheels_link_code');
        $agent_code = get_option('wheels_agent_code');

        if (empty($link_code) || empty($agent_code)) {
            return false;
        }

        // 2. Construcción de URL Dinámica
        // Endpoint structure: https://endpoint.wheelsys.io/10568/link/v3/{TYPE}_{LINKCODE}.html
        $base_url = "https://endpoint.wheelsys.io/$account/link/v3/";
        $full_url = $base_url . $endpoint_type . '_' . $link_code . '.html';

        // 3. Parámetros Globales
        $default_params = array(
            'agent' => $agent_code,
            'format' => 'json'
        );
        $final_params = array_merge($default_params, $params);

        // 4. Caching (Solo lectura para datos estáticos)
        $transient_key = 'wheels_v6_' . $endpoint_type . '_' . md5(json_encode($final_params));
        if (in_array($endpoint_type, array('stations', 'groups', 'options'))) {
            if ($cached = get_transient($transient_key))
                return $cached;
        }

        // 5. Llamada API
        $response = wp_remote_get(add_query_arg($final_params, $full_url), array('timeout' => 45, 'sslverify' => true));

        if (is_wp_error($response)) {
            $this->log_api_call($endpoint_type, $full_url, 'WP Error: ' . $response->get_error_message());
            return false;
        }

        $data = json_decode(wp_remote_retrieve_body($response), true);

        // 6. Log y Guardado de Cache
        $this->log_api_call($endpoint_type, $final_params, $data);

        if (in_array($endpoint_type, array('stations', 'groups', 'options'))) {
            set_transient($transient_key, $data, 30 * MINUTE_IN_SECONDS);
        }

        return $data;
    }

    // 3. ENVÍO DE CORREOS (V6.1 - WP Mail)
    // ==========================================
    private function send_notifications($reservation_data, $client_data)
    {
        $admin_email = get_option('wheels_admin_email');
        $client_email = $client_data['email'];
        $irn = $reservation_data['Irn'];

        // Fetch Extras Names
        $data_extras = $this->call_api('options');
        $extras_map = array();
        if (isset($data_extras['Options']) && is_array($data_extras['Options'])) {
            foreach ($data_extras['Options'] as $opt) {
                $extras_map[$opt['Code']] = $opt['Name'];
            }
        }

        // Format Extras
        $extras_ul = '';
        if (isset($client_data['extras']) && is_array($client_data['extras']) && !empty($client_data['extras'])) {
            $extras_ul = '<h3>Extras Seleccionados:</h3><ul>';
            foreach ($client_data['extras'] as $code => $val) {
                if ($val == 1) { // Only selected
                    $name = isset($extras_map[$code]) ? $extras_map[$code] : $code;
                    $extras_ul .= '<li>' . esc_html($name) . '</li>';
                }
            }
            $extras_ul .= '</ul>';
        }

        // Datos para reemplazar
        $this->placeholders = array(
            '{irn}' => $irn,
            '{name}' => $client_data['fname'] . ' ' . $client_data['lname'],
            '{vehicle}' => $client_data['model'],
            '{group}' => $client_data['group'],
            '{pickup}' => $client_data['pickup_station'] . ' (' . $client_data['date_from'] . ' ' . $client_data['time_from'] . ')',
            '{dropoff}' => $client_data['return_station'] . ' (' . $client_data['date_to'] . ' ' . $client_data['time_to'] . ')',
            '{price}' => $client_data['price_display'],
            '{extras}' => $extras_ul
        );

        // 1. Prepare Email Content
        $subj_client = get_option('wheels_client_subject', 'Confirmación de Reserva #{irn}');
        $body_client = get_option('wheels_client_body', 'Hola {name}, tu reserva #{irn} está confirmada.');

        $subj_client = $this->parse_template($subj_client);
        $body_client = $this->parse_template($body_client);
        $final_body_client = $this->wrap_email_html($body_client);

        // 2. Check for Node Backend
        $backend_url = get_option('wheels_backend_url');
        $backend_token = get_option('wheels_backend_token');

        if (!empty($backend_url) && !empty($backend_token)) {
            // ---> SEND VIA NODE BACKEND
            $this->send_email_via_node($backend_url, $backend_token, $client_email, $subj_client, $final_body_client);

            if (!empty($admin_email)) {
                $subj_admin = get_option('wheels_admin_subject', 'Nueva Reserva Web #{irn}');
                $body_admin = get_option('wheels_admin_body', 'Nueva reserva recibida. IRN: {irn}. Cliente: {name}.');

                $subj_admin = $this->parse_template($subj_admin);
                $body_admin = $this->parse_template($body_admin);
                $final_body_admin = $this->wrap_email_html($body_admin);

                $this->send_email_via_node($backend_url, $backend_token, $admin_email, $subj_admin, $final_body_admin);
            }

        } else {
            // ---> FALLBACK TO WP_MAIL
            wp_mail($client_email, $subj_client, $final_body_client, array('Content-Type: text/html; charset=UTF-8'));

            if (!empty($admin_email)) {
                $subj_admin = get_option('wheels_admin_subject', 'Nueva Reserva Web #{irn}');
                $body_admin = get_option('wheels_admin_body', 'Nueva reserva recibida. IRN: {irn}. Cliente: {name}.');

                $subj_admin = $this->parse_template($subj_admin);
                $body_admin = $this->parse_template($body_admin);
                $final_body_admin = $this->wrap_email_html($body_admin);

                wp_mail($admin_email, $subj_admin, $final_body_admin, array('Content-Type: text/html; charset=UTF-8'));
            }
        }
    }

    private function send_email_via_node($url, $token, $to, $subject, $body)
    {
        // Ensure standard URL structure
        $endpoint = rtrim($url, '/') . '/api/send-email';

        $args = array(
            'headers' => array(
                'Content-Type' => 'application/json',
                'x-api-token' => $token
            ),
            'body' => json_encode(array(
                'to' => $to,
                'subject' => $subject,
                'body' => $body,
                'is_htm' => true
            )),
            'timeout' => 15
        );

        $response = wp_remote_post($endpoint, $args);

        if (is_wp_error($response)) {
            $this->log_api_call('node_email_error', $endpoint, $response->get_error_message());
            // Fallback? Maybe not automatically to avoid duplicates if it was a timeout but sent.
            // For now, just log.
        } else {
            $code = wp_remote_retrieve_response_code($response);
            $body_res = wp_remote_retrieve_body($response);
            if ($code != 200) {
                $this->log_api_call('node_email_fail', $endpoint, "Code: $code | Body: $body_res");
            }
        }
    }

    private function parse_template($content)
    {
        foreach ($this->placeholders as $key => $val) {
            $content = str_replace($key, $val, $content);
        }
        return $content;
    }

    private function wrap_email_html($content)
    {
        return '
        <html>
        <body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
            <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
                ' . wpautop($content) . '
            </div>
            <p style="text-align:center; font-size:0.8em; color:#777; margin-top:20px;">Powered by Wheels Connect</p>
        </body>
        </html>';
    }

    // ==========================================
    // 4. CONTROLADOR DE VISTAS
    // ==========================================
    public function controller()
    {
        if (!get_option('wheels_account_no'))
            return '<p>Error: Configura el plugin primero.</p>';

        ob_start();

        // .wheels-booking-wrap: contenedor raíz que protege todo el CSS
        // del plugin contra sobreescrituras de Elementor y otros temas.
        echo '<div class="wheels-booking-wrap">';

        if (isset($_POST['step_confirm_reservation'])) {
            $this->process_reservation();
        } elseif (isset($_POST['step_customer_data'])) {
            $this->render_customer_form();
        } elseif (isset($_POST['step_extras'])) {
            $this->render_extras_step();
        } elseif (isset($_POST['step_search'])) {
            $this->process_search();
        } else {
            $this->render_search_form();
        }

        echo '</div>'; // end .wheels-booking-wrap

        return ob_get_clean();
    }

    // VISTA 1: BUSCADOR
    private function render_search_form($target_url = null)
    {
        // INTENTO 1: Obtener de caché permanente (Sincronizado)
        $stations = get_option('wheels_stations_cache');

        // INTENTO 2: Si está vacío, llamar API en tiempo real
        if (empty($stations)) {
            $api_res = $this->call_api('stations');
            if ($api_res && isset($api_res['Stations'])) {
                $stations = $api_res['Stations'];
            }
        }

        $opts = '';
        if (!empty($stations)) {
            foreach ($stations as $s)
                $opts .= "<option value='" . esc_attr($s['Code']) . "'>" . esc_html($s['Name']) . "</option>";
        }

        // Determine Form Action
        $form_action = '';
        if (!empty($target_url)) {
            $form_action = 'action="' . esc_url($target_url) . '"';
        }
        ?>
        <style>
            :root {
                --w-primary: #ff8000;
                --w-secondary: #004283;
                --w-text: #333;
                --w-bg-light: #f8f9fa;
                --w-border: #e0e0e0;
                --w-radius: 8px;
                --w-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            }

            .w-search-widget .w-box {
                background: #fff;
                padding: 25px;
                border: 1px solid var(--w-border);
                border-radius: var(--w-radius);
                max-width: 100%;
                margin: 0 auto;
                font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
                box-shadow: var(--w-shadow);
            }

            .w-search-widget .w-grid {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 20px;
                margin-bottom: 20px;
            }

            .w-search-widget label {
                display: block;
                font-weight: 600;
                margin-bottom: 8px;
                color: var(--w-secondary);
                font-size: 0.9em;
                text-transform: uppercase;
                letter-spacing: 0.5px;
            }

            .w-search-widget select,
            .w-search-widget input {
                width: 100%;
                padding: 8px 15px;
                border: 1px solid #ccc;
                border-radius: 6px;
                box-sizing: border-box;
                font-size: 15px;
                transition: border-color 0.3s, box-shadow 0.3s;
                background-color: #fcfcfc;
            }

            /* Responsive Adjustments & Select Fixes */
            @media(max-width:768px) {
                .w-search-widget .w-grid {
                    grid-template-columns: 1fr;
                    gap: 15px;
                }

                .w-search-widget .w-box {
                    padding: 15px;
                }

                .w-search-widget select,
                .w-search-widget input {
                    font-size: 16px !important;
                    /* Prevent iOS zoom */
                }
            }

            .w-search-widget select {
                appearance: none;
                -webkit-appearance: none;
                -moz-appearance: none;
                background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23004283' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
                background-repeat: no-repeat;
                background-position: right 10px center;
                background-size: 16px;
                padding-right: 35px !important;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            .w-search-widget select:focus,
            .w-search-widget input:focus {
                border-color: var(--w-primary);
                outline: none;
                box-shadow: 0 0 0 3px rgba(255, 128, 0, 0.15);
                background-color: #fff;
            }

            .w-search-widget .w-btn {
                width: 100%;
                padding: 16px;
                background: var(--w-primary);
                color: #fff;
                border: none;
                border-radius: var(--w-radius);
                font-weight: 700;
                cursor: pointer;
                font-size: 16px;
                text-transform: uppercase;
                letter-spacing: 1px;
                transition: transform 0.2s, background 0.3s, box-shadow 0.3s;
                box-shadow: 0 4px 6px rgba(255, 128, 0, 0.2);
            }

            .w-search-widget .w-btn:hover {
                background: #e67300;
                transform: translateY(-2px);
                box-shadow: 0 6px 12px rgba(255, 128, 0, 0.3);
            }
        </style>

        <div class="w-search-widget">
            <div class="w-box">
                <h3 style="margin-top:0; color:var(--w-secondary); font-size: 1.5em; text-align: center; margin-bottom: 25px;">
                    Reservar Vehículo</h3>
                <form method="post" <?php echo $form_action; ?>>
                    <div class="w-grid">
                        <div class="w-field"><label>Recogida</label><select name="pickup_station"><?php echo $opts; ?></select>
                        </div>
                        <div class="w-field"><label>Devolución</label><select name="return_station">
                                <option value="">Igual que recogida</option><?php echo $opts; ?>
                            </select></div>
                    </div>
                    <div class="w-grid">
                        <div class="w-field"><label>Fecha Inicio</label><input type="date" name="date_from"
                                min="<?php echo date('Y-m-d'); ?>" required></div>
                        <div class="w-field"><label>Hora</label><input type="time" name="time_from" value="10:00" required>
                        </div>
                    </div>
                    <div class="w-grid">
                        <div class="w-field"><label>Fecha Fin</label><input type="date" name="date_to"
                                min="<?php echo date('Y-m-d'); ?>" required></div>
                        <div class="w-field"><label>Hora</label><input type="time" name="time_to" value="10:00" required></div>
                    </div>
                    <button type="submit" name="step_search" class="w-btn">VER PRECIOS</button>
                </form>
            </div>
        </div>
        <?php
    }

    // VISTA 2: RESULTADOS
    private function process_search()
    {
        // FIX v6.2: Robust Date Parsing (Handles Y-m-d from HTML5 input AND d/m/Y from internal/filters)
        $raw_date_from = sanitize_text_field($_POST['date_from']);
        $raw_date_to = sanitize_text_field($_POST['date_to']);

        // Helper to convert to API format (d/m/Y) and Standard format (Y-m-d)
        // Function defined inline for scope simplicity or just logic here
        $convert_date = function ($date_str) {
            // Try Y-m-d first (HTML5 standard)
            $d = DateTime::createFromFormat('Y-m-d', $date_str);
            if ($d && $d->format('Y-m-d') === $date_str) {
                return [
                    'api' => $d->format('d/m/Y'),
                    'std' => $d->format('Y-m-d'),
                    'ts' => $d->getTimestamp()
                ];
            }
            // Try d/m/Y (Internal/Display)
            $d = DateTime::createFromFormat('d/m/Y', $date_str);
            if ($d && $d->format('d/m/Y') === $date_str) {
                return [
                    'api' => $d->format('d/m/Y'), // Already correct
                    'std' => $d->format('Y-m-d'),
                    'ts' => $d->getTimestamp()
                ];
            }
            // Fallback (strtotime can be tricky with d/m/y vs m/d/y, but let's try)
            // If it contains slashes, assume d/m/Y for our region (CR/Latam/Europe)
            if (strpos($date_str, '/') !== false) {
                $d = DateTime::createFromFormat('d/m/Y', $date_str);
                if ($d)
                    return [
                        'api' => $d->format('d/m/Y'),
                        'std' => $d->format('Y-m-d'),
                        'ts' => $d->getTimestamp()
                    ];
            }

            // Last resort
            $ts = strtotime($date_str);
            if ($ts) {
                return [
                    'api' => date('d/m/Y', $ts),
                    'std' => date('Y-m-d', $ts),
                    'ts' => $ts
                ];
            }

            return false; // Invalid
        };

        $date_from_parsed = $convert_date($raw_date_from);
        $date_to_parsed = $convert_date($raw_date_to);

        if (!$date_from_parsed || !$date_to_parsed) {
            echo '<div class="notice notice-error"><p>Error: Formato de fecha no válido. Use el calendario.</p></div>';
            return;
        }

        $params = array(
            'date_from' => $date_from_parsed['api'], // Send d/m/Y to API
            'date_to' => $date_to_parsed['api'],     // Send d/m/Y to API
            'time_from' => sanitize_text_field($_POST['time_from']),
            'time_to' => sanitize_text_field($_POST['time_to']),
            'pickup_station' => sanitize_text_field($_POST['pickup_station']),
            'return_station' => sanitize_text_field($_POST['return_station']) ?: sanitize_text_field($_POST['pickup_station']),
            'driver_age' => 30
        );

        if ($date_to_parsed['ts'] < $date_from_parsed['ts']) {
            echo '<div style="padding:20px; background:#ffebee; border:1px solid #ef9a9a; border-radius:8px; margin-bottom:20px; text-align:center;">';
            echo '<h3 style="color:#c62828;">⚠️ Error en Fechas</h3>';
            echo '<p>La fecha de devolución no puede ser anterior a la fecha de recogida.</p>';
            echo '<a href="" class="w-btn" style="display:inline-block; width:auto; background:#c62828;">&larr; Corregir Fechas</a>';
            echo '</div>';
            return;
        }

        $data = $this->call_api('price-quote', $params);

        // Check for API Errors (e.g. Stop Sale)
        if (isset($data['Errors']) && !empty($data['Errors'])) {
            $error_msg = $data['Errors'][0]['Value']; // Receive: There is a stop sale...

            echo '<div style="padding:20px; background:#ffebee; border:1px solid #ef9a9a; border-radius:8px; margin-bottom:20px; text-align:center;">';
            echo '<h3 style="color:#c62828; margin-top:0;">⚠️ No disponible</h3>';
            echo '<p style="font-size:1.1em;">Lo sentimos, ' . esc_html($error_msg) . '</p>';
            echo '<p>Por favor, intente con <strong>otras fechas</strong> o una <strong>oficina diferente</strong>.</p>';
            echo '<a href="" class="w-btn" style="display:inline-block; width:auto; background:#c62828;">&larr; Volver a Buscar</a>';
            echo '</div>';
            return;
        }

        if (!$data || !isset($data['Rates']) || empty($data['Rates'])) {
            echo '<div style="padding:20px; background:#fff3e0; border:1px solid #ffe0b2; border-radius:8px; text-align:center;">';
            echo '<h3 style="color:#ef6c00;">No se encontraron resultados</h3>';
            echo '<p>No hay vehículos disponibles para los criterios seleccionados.</p>';
            echo '<a href="" class="w-btn" style="display:inline-block; width:auto; background:#ef6c00;">&larr; Volver a Buscar</a>';
            echo '</div>';
            return;
        }

        $quote_ref = isset($data['Id']) ? $data['Id'] : '';

        // Estilos modernos para resultados
        echo '<style>
            /* Prefixed with .wheels-booking-wrap for higher CSS specificity vs Elementor */
            .wheels-booking-wrap .w-results-grid {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
                gap: 25px;
                margin-top: 20px;
            }
            .wheels-booking-wrap .w-car-card {
                border: 1px solid var(--w-border);
                background: #fff;
                border-radius: var(--w-radius);
                overflow: hidden;
                transition: transform 0.3s, box-shadow 0.3s;
                display: flex;
                flex-direction: column;
                box-shadow: var(--w-shadow);
            }
            .wheels-booking-wrap .w-car-card:hover {
                transform: translateY(-5px);
                box-shadow: 0 12px 24px rgba(0,0,0,0.12);
            }
            .wheels-booking-wrap .w-car-img {
                height: 200px;
                background: #f4f6f8;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 15px;
            }
            .wheels-booking-wrap .w-car-img img {
                max-width: 100%;
                max-height: 100%;
                object-fit: contain;
                transition: transform 0.3s;
            }
            .wheels-booking-wrap .w-car-card:hover .w-car-img img {
                transform: scale(1.05);
            }
            .wheels-booking-wrap .w-car-body {
                padding: 20px;
                display: flex;
                flex-direction: column;
                flex-grow: 1;
            }
            .wheels-booking-wrap .w-car-title {
                margin: 0 0 5px;
                color: var(--w-secondary);
                font-size: 1.3em;
                font-weight: 700;
            }
            .wheels-booking-wrap .w-car-group {
                color: #777;
                font-size: 0.9em;
                margin-bottom: 15px;
                display: inline-block;
                background: #f0f2f5;
                padding: 4px 8px;
                border-radius: 4px;
            }
            .wheels-booking-wrap .w-car-price {
                font-size: 1.6em;
                font-weight: 800;
                color: var(--w-primary);
                margin-bottom: 15px;
            }
            .wheels-booking-wrap .w-car-features {
                display: flex;
                gap: 15px;
                margin-bottom: 20px;
                font-size: 0.9em;
                color: #555;
            }
            .wheels-booking-wrap .w-btn-select {
                margin-top: auto;
                background: var(--w-secondary);
                color: #fff;
                width: 100%;
                padding: 12px;
                border: none;
                border-radius: 6px;
                font-weight: 600;
                cursor: pointer;
                transition: background 0.3s;
                text-transform: uppercase;
                font-size: 0.95em;
            }
            .wheels-booking-wrap .w-btn-select:hover {
                background: #003366;
            }
        </style>';

        // CSS MODERNO "STITCH STYLE" (Con Tailwind)
        echo '<script src="https://cdn.tailwindcss.com?plugins=forms,typography"></script>';
        echo '<script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        primary: "#F97316",
                        "background-light": "#F3F4F6",
                        "background-dark": "#111827",
                        "card-light": "#FFFFFF",
                        "card-dark": "#1F2937",
                        "text-main-light": "#1F2937",
                        "text-main-dark": "#F9FAFB",
                        "text-sec-light": "#6B7280",
                        "text-sec-dark": "#9CA3AF",
                        accent: "#F97316",
                    },
                    fontFamily: {
                        display: ["Inter", "sans-serif"],
                        sans: ["Inter", "sans-serif"],
                    }
                }
            }
        };
        </script>';
        echo '<style>
        .wheels-booking-wrap input[type=range]::-webkit-slider-thumb {
            -webkit-appearance: none; height: 16px; width: 16px; border-radius: 50%;
            background: #F97316; cursor: pointer; margin-top: -6px;
        }
        .wheels-booking-wrap input[type=range]::-webkit-slider-runnable-track {
            width: 100%; height: 4px; cursor: pointer; background: #E5E7EB; border-radius: 2px;
        }
        </style>';

        echo '<div class="font-sans text-text-main-light">';

        // Progress Bar (from design, adapted)
        echo '
        <div class="bg-card-light dark:bg-card-dark border-b border-gray-200 dark:border-gray-700 py-4 mb-4 rounded-xl shadow-sm">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between sm:justify-center items-center w-full px-2 sm:px-0">
                    <div class="flex items-center flex-shrink-0">
                        <div class="flex flex-col items-center">
                            <div class="w-8 h-8 rounded-full text-white flex items-center justify-center text-sm font-bold shadow-md" style="background:#ff8000;">
                                <span class="dashicons dashicons-yes" style="line-height: inherit;"></span>
                            </div>
                            <span class="mt-2 text-xs font-semibold hidden sm:block" style="color:#ff8000;">Búsqueda</span>
                        </div>
                        <div class="w-6 sm:w-16 h-1 mx-2 sm:mx-4 rounded" style="background:#ff8000;"></div>
                    </div>
                    <div class="flex items-center flex-shrink-0">
                        <div class="flex flex-col items-center relative">
                            <div class="w-8 h-8 rounded-full bg-primary text-white flex items-center justify-center text-sm font-bold shadow-md ring-4 ring-orange-100">2</div>
                            <span class="mt-2 text-xs font-bold text-primary hidden sm:block">Selección</span>
                        </div>
                        <div class="w-6 sm:w-16 h-1 bg-gray-200 mx-3 sm:mx-4 rounded"></div>
                    </div>
                    <div class="flex items-center flex-shrink-0">
                        <div class="flex flex-col items-center">
                            <div class="w-8 h-8 rounded-full bg-gray-200 text-gray-500 flex items-center justify-center text-sm font-bold">3</div>
                            <span class="mt-2 text-xs font-medium text-text-sec-light hidden sm:block">Extras</span>
                        </div>
                        <div class="w-6 sm:w-16 h-1 bg-gray-200 mx-2 sm:mx-4 rounded"></div>
                    </div>
                    <div class="flex flex-col items-center flex-shrink-0">
                        <div class="w-8 h-8 rounded-full bg-gray-200 text-gray-500 flex items-center justify-center text-sm font-bold">4</div>
                        <span class="mt-2 text-xs font-medium text-text-sec-light hidden sm:block">Confirmación</span>
                    </div>
                </div>
            </div>
        </div>';

        echo '<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">';

        echo '
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8 gap-4">
            <div>
                <p class="text-sm font-medium text-text-sec-light uppercase tracking-wide">Mostrando <span class="text-text-main-light font-bold">Resultados Disponibles</span></p>
                <h1 class="text-2xl font-bold text-text-main-light mt-1">Elige tu vehículo ideal</h1>
            </div>
            <a href="?clear=1" class="text-primary hover:text-orange-600 font-medium flex items-center transition-colors text-decoration-none">
                <span class="dashicons dashicons-arrow-left-alt" style="margin-right: 4px;"></span> Cambiar Fechas
            </a>
        </div>';

        echo '<div class="grid grid-cols-1 lg:grid-cols-4 gap-8">';

        // 1. SIDEBAR (Filters)
        echo '<aside class="lg:col-span-1 space-y-6">';
        echo '<form method="post" id="w-filter-form">';
        foreach ($params as $k => $v) {
            echo '<input type="hidden" name="' . esc_attr($k) . '" value="' . esc_attr($v) . '">';
        }

        $cats = [
            'Económico' => ['Compact', 'Economy', 'Mini', 'Small'],
            'Sedan' => ['Sedan', 'Standard', 'Intermediate', 'Compact', 'Fullsize'],
            'SUV' => ['SUV', 'Crossover', '4x4', 'Jeep'],
            'Pickup' => ['Pick Up', 'Truck'],
            'Van' => ['Van', 'Minivan', 'Microbus']
        ];
        $selected_cats = isset($_POST['filter_cats']) ? $_POST['filter_cats'] : array_keys($cats);
        if (!isset($_POST['step_search']) && !isset($_POST['filter_cats'])) {
            $selected_cats = array_keys($cats);
        }

        echo '
        <div class="bg-card-light rounded-xl shadow-sm p-6 border border-gray-100 mb-6">
            <h3 class="text-lg font-bold text-text-main-light mb-4 border-b pb-2 border-gray-100">Categorías</h3>
            <div class="space-y-3">';
        foreach ($cats as $label => $keywords) {
            $checked = (in_array($label, $selected_cats)) ? 'checked' : '';
            echo '
                <label class="flex items-center space-x-3 cursor-pointer group">
                    <input type="checkbox" name="filter_cats[]" value="' . esc_attr($label) . '" class="form-checkbox h-5 w-5 text-primary rounded border-gray-300 focus:ring-primary" ' . $checked . '>
                    <span class="text-text-main-light group-hover:text-primary transition-colors">' . esc_html($label) . '</span>
                </label>';
        }
        echo '</div></div>';

        $min_price = isset($_POST['price_min']) ? intval($_POST['price_min']) : 0;
        $max_price = isset($_POST['price_max']) ? intval($_POST['price_max']) : 5000;

        echo '
        <div class="bg-card-light rounded-xl shadow-sm p-6 border border-gray-100">
            <h3 class="text-lg font-bold text-text-main-light mb-4 border-b pb-2 border-gray-100">Rango de Precio</h3>
            <div class="flex items-center gap-2 mb-4">
                <input type="number" name="price_min" value="' . $min_price . '" class="w-1/2 rounded-md border-gray-300 bg-gray-50 text-sm py-2 px-3 focus:border-primary focus:ring-primary" placeholder="Min">
                <span class="text-gray-400">-</span>
                <input type="number" name="price_max" value="' . $max_price . '" class="w-1/2 rounded-md border-gray-300 bg-gray-50 text-sm py-2 px-3 focus:border-primary focus:ring-primary" placeholder="Max">
            </div>
            <p class="text-xs text-text-sec-light text-center mb-4">Filtrar por total estimado</p>
            <button type="submit" class="w-full bg-gray-800 hover:bg-black text-white font-bold py-3 px-4 rounded-lg transition-colors duration-200 shadow-md">
                Aplicar Filtros
            </button>
        </div>';
        echo '</form>';
        echo '</aside>';


        // 2. RESULTS AREA
        echo '<div class="lg:col-span-3 space-y-6">';

        $found_rates = 0;
        $groups_data = $this->call_api('groups');
        $groups_map = array();
        if (isset($groups_data['Groups'])) {
            foreach ($groups_data['Groups'] as $g) {
                $groups_map[$g['Code']] = $g;
            }
        }

        $fallback_groups = [
            'A' => ['Name' => 'Económico Manual', 'Passengers' => 5, 'Bags' => 2, 'Trans' => 'Manual'],
            'B' => ['Name' => 'Económico Automático', 'Passengers' => 5, 'Bags' => 2, 'Trans' => 'Auto'],
            'C' => ['Name' => 'Compacto Manual', 'Passengers' => 5, 'Bags' => 2, 'Trans' => 'Manual'],
            'D' => ['Name' => 'Compacto Automático', 'Passengers' => 5, 'Bags' => 2, 'Trans' => 'Auto'],
            'F' => ['Name' => 'Intermedio SUV Manual', 'Passengers' => 5, 'Bags' => 3, 'Trans' => 'Manual'],
            'G' => ['Name' => 'Intermedio SUV Auto', 'Passengers' => 5, 'Bags' => 3, 'Trans' => 'Auto'],
            'H' => ['Name' => 'Minivan', 'Passengers' => 7, 'Bags' => 4, 'Trans' => 'Auto'],
            'I' => ['Name' => 'Pick Up 4x4 Doble', 'Passengers' => 5, 'Bags' => 4, 'Trans' => 'Manual'],
            'J' => ['Name' => 'SUV 4x4 Manual', 'Passengers' => 5, 'Bags' => 3, 'Trans' => 'Manual'],
            'K' => ['Name' => 'SUV 4x4 Auto', 'Passengers' => 5, 'Bags' => 3, 'Trans' => 'Auto'],
            'L' => ['Name' => 'Lujo', 'Passengers' => 5, 'Bags' => 3, 'Trans' => 'Auto'],
            'M' => ['Name' => 'SUV Premium', 'Passengers' => 7, 'Bags' => 4, 'Trans' => 'Auto'],
            'N' => ['Name' => 'Microbus 12 Pas', 'Passengers' => 12, 'Bags' => 6, 'Trans' => 'Manual'],
            'O' => ['Name' => 'Microbus 15 Pas', 'Passengers' => 15, 'Bags' => 8, 'Trans' => 'Manual'],
            'P' => ['Name' => 'Pick Up Lujo', 'Passengers' => 5, 'Bags' => 4, 'Trans' => 'Auto'],
        ];

        if (empty($data['Rates'])) {
            echo '<div class="text-center p-10 bg-white rounded-xl shadow-sm border border-gray-100">';
            echo '<h3 class="text-xl font-bold text-gray-500">No hay vehículos disponibles</h3>';
            echo '<p class="text-gray-400 mt-2">Intente cambiar las fechas o los filtros.</p>';
            echo '</div>';
        } else {
            $filter_cats = isset($_POST['filter_cats']) ? $_POST['filter_cats'] : null;
            $min_price_filter = isset($_POST['price_min']) ? floatval($_POST['price_min']) : 0;
            $max_price_filter = isset($_POST['price_max']) ? floatval($_POST['price_max']) : 999999;

            foreach ($data['Rates'] as $rate) {
                if (isset($rate['Availability']) && strcasecmp($rate['Availability'], 'AVAILABLE') == 0) {

                    $rate_total = $rate['TotalRate'] / 100;
                    if ($rate_total < $min_price_filter || $rate_total > $max_price_filter) {
                        continue;
                    }

                    if ($filter_cats && is_array($filter_cats) && !empty($filter_cats)) {
                        $match_cat = false;
                        $rate_cat_str = isset($rate['Category']) ? $rate['Category'] : '';
                        $rate_model_str = isset($rate['SampleModel']) ? $rate['SampleModel'] : '';

                        foreach ($filter_cats as $fc) {
                            if (isset($cats[$fc])) {
                                foreach ($cats[$fc] as $kw) {
                                    if (stripos($rate_cat_str, $kw) !== false || stripos($rate_model_str, $kw) !== false) {
                                        $match_cat = true;
                                        break 2;
                                    }
                                }
                            }
                        }

                        if (!$match_cat)
                            continue;
                    }

                    $found_rates++;

                    $group_code = $rate['GroupCode'];
                    if (isset($groups_map[$group_code])) {
                        $group_name = $groups_map[$group_code]['Name'];
                        $passengers = $groups_map[$group_code]['Passengers'];
                        $bags = $groups_map[$group_code]['Bags'];
                        $trans = "Auto/Man";
                    } elseif (isset($fallback_groups[$group_code])) {
                        $group_name = $fallback_groups[$group_code]['Name'];
                        $passengers = $fallback_groups[$group_code]['Passengers'];
                        $bags = $fallback_groups[$group_code]['Bags'];
                        $trans = isset($fallback_groups[$group_code]['Trans']) ? $fallback_groups[$group_code]['Trans'] : 'Auto/Man';
                    } else {
                        $group_name = $rate['SampleModel'];
                        $passengers = 5;
                        $bags = 2;
                        $trans = "Auto";
                    }

                    $total_price = $rate['TotalRate'] / 100;
                    $days = 1;
                    if (isset($data['Duration']) && is_numeric($data['Duration']) && $data['Duration'] > 0) {
                        $days = $data['Duration'];
                    } else {
                        $d_from = DateTime::createFromFormat('d/m/Y', $params['date_from']);
                        $d_to = DateTime::createFromFormat('d/m/Y', $params['date_to']);
                        if ($d_from && $d_to) {
                            $diff = $d_to->getTimestamp() - $d_from->getTimestamp();
                            $days = ceil($diff / (60 * 60 * 24));
                        } else {
                            $diff = strtotime($params['date_to']) - strtotime($params['date_from']);
                            $days = ceil($diff / (60 * 60 * 24));
                        }
                    }

                    if ($days < 1)
                        $days = 1;
                    $daily_price = $total_price / $days;
                    $img = !empty($rate['ImageUrl']) ? $rate['ImageUrl'] : 'https://via.placeholder.com/300x200?text=Auto';

                    ?>
                    <div
                        class="bg-card-light rounded-xl shadow-sm hover:shadow-md transition-shadow border border-gray-100 overflow-hidden flex flex-col md:flex-row">
                        <div class="w-full md:w-1/3 bg-gray-50 p-6 flex items-center justify-center relative">
                            <span
                                class="absolute top-4 left-4 bg-primary text-white text-xs font-bold px-3 py-1 rounded-full shadow-sm z-10">MEJOR
                                PRECIO</span>
                            <img alt="<?php echo esc_attr($rate['SampleModel']); ?>"
                                class="w-full h-auto object-contain mix-blend-multiply rounded-lg transform hover:scale-105 transition-transform duration-300"
                                src="<?php echo esc_url($img); ?>" />
                        </div>
                        <div class="flex-1 p-6 flex flex-col justify-between">
                            <div>
                                <div class="flex flex-col sm:flex-row justify-between items-start mb-2">
                                    <div>
                                        <h2 class="text-xl font-bold text-text-main-light"><?php echo esc_html($group_name); ?></h2>
                                        <p class="text-sm text-text-sec-light flex items-center mt-1">
                                            <span class="dashicons dashicons-info"
                                                style="font-size: 16px; margin-right: 4px; line-height: 1;"></span>
                                            <?php echo esc_html($rate['SampleModel']); ?> o similar
                                        </p>
                                    </div>
                                    <div class="text-left mt-3 sm:mt-0 sm:text-right">
                                        <p class="text-xs text-text-sec-light uppercase font-semibold">Tarifa Diaria</p>
                                        <p class="text-3xl font-bold text-primary"><?php echo number_format($daily_price, 2); ?> <span
                                                class="text-sm text-text-sec-light font-medium"><?php echo esc_html($data['CurrencyCode']); ?></span>
                                        </p>
                                    </div>
                                </div>
                                <div class="flex flex-wrap gap-2 mt-4">
                                    <span
                                        class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-orange-50 text-orange-700 border border-orange-100">
                                        <span class="dashicons dashicons-groups"
                                            style="font-size: 14px; margin-right: 4px; line-height: 1.2;"></span>
                                        <?php echo esc_html($passengers); ?> Pasajeros
                                    </span>
                                    <span
                                        class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-orange-50 text-orange-700 border border-orange-100">
                                        <span class="dashicons dashicons-portfolio"
                                            style="font-size: 14px; margin-right: 4px; line-height: 1.2;"></span>
                                        <?php echo esc_html($bags); ?> Equipaje
                                    </span>
                                    <span
                                        class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-orange-50 text-orange-700 border border-orange-100">
                                        <span class="dashicons dashicons-admin-generic"
                                            style="font-size: 14px; margin-right: 4px; line-height: 1.2;"></span>
                                        <?php echo esc_html($trans); ?>
                                    </span>
                                </div>
                            </div>
                            <div class="mt-6 flex flex-col md:flex-row items-center justify-between border-t border-gray-100 pt-4 gap-4">
                                <div class="text-center md:text-left w-full md:w-auto text-text-main-light">
                                    <p class="text-xs text-text-sec-light font-medium">EST. TOTAL (<?php echo esc_html($days); ?> Días)</p>
                                    <p class="text-2xl font-bold"><?php echo number_format($total_price, 2); ?>
                                        <?php echo esc_html($data['CurrencyCode']); ?>
                                    </p>
                                </div>
                                <form method="post" class="w-full md:w-auto m-0 p-0">
                                    <?php foreach ($params as $k => $v): ?>
                                        <input type="hidden" name="<?php echo $k; ?>" value="<?php echo esc_attr($v); ?>">
                                    <?php endforeach; ?>
                                    <input type="hidden" name="group_code" value="<?php echo esc_attr($rate['GroupCode']); ?>">
                                    <input type="hidden" name="model_name" value="<?php echo esc_attr($rate['SampleModel']); ?>">
                                    <input type="hidden" name="price_display"
                                        value="<?php echo number_format($total_price, 2) . ' ' . $data['CurrencyCode']; ?>">
                                    <input type="hidden" name="quote_ref" value="<?php echo esc_attr($quote_ref); ?>">
                                    <input type="hidden" name="car_image_url" value="<?php echo esc_attr($img); ?>">
                                    <button type="submit" name="step_extras"
                                        class="w-full md:w-auto bg-primary hover:bg-orange-600 text-white font-bold py-3 px-8 rounded-lg shadow-lg shadow-orange-500/30 flex items-center justify-center transition-all transform active:scale-95 group">
                                        SELECCIONAR
                                        <span class="dashicons dashicons-arrow-right-alt2" style="margin-left:8px; line-height:1.2;"></span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php
                }
            }

            if ($found_rates == 0) {
                echo '<div class="text-center p-10 bg-white rounded-xl shadow-sm border border-gray-100">';
                echo '<h3 class="text-xl font-bold text-gray-500">Ningún vehículo cumple con los filtros</h3>';
                echo '<p class="text-gray-400 mt-2">Intente quitar algunos filtros de categoría o ampliar el precio.</p>';
                echo '</div>';
            }
        }

        echo '</div>'; // End Results Area
        echo '</div>'; // End Grid
        echo '</div>'; // End Layout Container
        echo '</div>'; // End font-sans
    }

    // VISTA 3: EXTRAS Y SEGUROS (Paso 3)
    private function render_extras_step()
    {
        $model = isset($_POST['model_name']) ? sanitize_text_field($_POST['model_name']) : '';
        $group_code = isset($_POST['group_code']) ? sanitize_text_field($_POST['group_code']) : '';
        $price_display = isset($_POST['price_display']) ? sanitize_text_field($_POST['price_display']) : '';

        // Parse Price
        $total_base_price = floatval(preg_replace('/[^0-9.]/', '', $price_display));
        $currency = preg_replace('/[^a-zA-Z]/', '', $price_display);
        if (!$currency)
            $currency = 'USD';

        $img = isset($_POST['car_image_url']) ? esc_url($_POST['car_image_url']) : 'https://via.placeholder.com/300x200?text=Auto';
        $date_from = isset($_POST['date_from']) ? sanitize_text_field($_POST['date_from']) : '';
        $date_to = isset($_POST['date_to']) ? sanitize_text_field($_POST['date_to']) : '';
        $time_from = isset($_POST['time_from']) ? sanitize_text_field($_POST['time_from']) : '';
        $time_to = isset($_POST['time_to']) ? sanitize_text_field($_POST['time_to']) : '';
        $pickup = isset($_POST['pickup_station']) ? sanitize_text_field($_POST['pickup_station']) : '';
        $return = isset($_POST['return_station']) ? sanitize_text_field($_POST['return_station']) : '';
        $driver_age = isset($_POST['driver_age']) ? sanitize_text_field($_POST['driver_age']) : '30';

        // Calculate Days
        $d_from = DateTime::createFromFormat('d/m/Y', $date_from);
        $d_to = DateTime::createFromFormat('d/m/Y', $date_to);
        $days = 1;
        if ($d_from && $d_to) {
            $diff = $d_to->getTimestamp() - $d_from->getTimestamp();
            $days = ceil($diff / (60 * 60 * 24));
        } else {
            $diff = strtotime($date_to) - strtotime($date_from);
            $days = ceil($diff / (60 * 60 * 24));
        }
        if ($days < 1)
            $days = 1;

        $daily_price = $total_base_price / $days;

        // ---------------------------------------------------------------
        // FETCH EXTRAS: merge de dos fuentes según doc Wheelsys
        //   1. options endpoint  → catálogo con Code + Name (sin precios)
        //   2. price-quote       → Options por Rate con code + rate reales
        // ---------------------------------------------------------------
        $quote_ref = isset($_POST['quote_ref']) ? sanitize_text_field($_POST['quote_ref']) : '';
        $extras_list = array();

        // PASO 1: catálogo de nombres desde endpoint options
        $catalog_params = $quote_ref ? array('quoteRef' => $quote_ref) : array();
        $options_data = $this->call_api('options', $catalog_params);
        $name_map = array(); // [UPPERCASE_CODE => ['Name' => ..., 'Description' => ...]]
        if (isset($options_data['Options']) && is_array($options_data['Options'])) {
            foreach ($options_data['Options'] as $opt) {
                $c = strtoupper(isset($opt['Code']) ? $opt['Code'] : (isset($opt['code']) ? $opt['code'] : ''));
                if ($c) {
                    $name_map[$c] = array(
                        'Name' => isset($opt['Name']) ? $opt['Name'] : (isset($opt['name']) ? $opt['name'] : $c),
                        'Description' => isset($opt['Description']) ? $opt['Description'] : (isset($opt['description']) ? $opt['description'] : ''),
                    );
                }
            }
        }

        // PASO 2: precios reales del price-quote para el grupo seleccionado
        $price_map = array(); // [UPPERCASE_CODE => price data]
        $pq_params = array(
            'date_from' => $date_from,
            'date_to' => $date_to,
            'time_from' => $time_from,
            'time_to' => $time_to,
            'pickup_station' => $pickup,
            'return_station' => $return,
            'driver_age' => $driver_age,
        );
        $pq_data = $this->call_api('price-quote', $pq_params);
        if (isset($pq_data['Rates']) && is_array($pq_data['Rates'])) {
            foreach ($pq_data['Rates'] as $pq_rate) {
                if (isset($pq_rate['GroupCode']) && $pq_rate['GroupCode'] === $group_code) {
                    if (isset($pq_rate['Options']) && is_array($pq_rate['Options'])) {
                        foreach ($pq_rate['Options'] as $opt) {
                            $c = strtoupper(isset($opt['code']) ? $opt['code'] : (isset($opt['Code']) ? $opt['Code'] : ''));
                            if ($c) {
                                $price_map[$c] = array(
                                    'Price' => isset($opt['rate']) ? intval($opt['rate']) : (isset($opt['Rate']) ? intval($opt['Rate']) : 0),
                                    'Inclusive' => (bool) (isset($opt['inclusive']) ? $opt['inclusive'] : (isset($opt['Inclusive']) ? $opt['Inclusive'] : false)),
                                    'Mandatory' => (bool) (isset($opt['mandatory']) ? $opt['mandatory'] : (isset($opt['Mandatory']) ? $opt['Mandatory'] : false)),
                                    'ChargeType' => isset($opt['chargeType']) ? $opt['chargeType'] : 'FLAT',
                                );
                            }
                        }
                    }
                    break;
                }
            }
        }

        // PASO 3: merge — price_map define qué extras aplican; name_map aporta los nombres
        if (!empty($price_map)) {
            foreach ($price_map as $code => $pdata) {
                $extras_list[] = array(
                    'Code' => $code,
                    'Name' => isset($name_map[$code]['Name']) ? $name_map[$code]['Name'] : $code,
                    'Description' => isset($name_map[$code]['Description']) ? $name_map[$code]['Description'] : '',
                    'Price' => $pdata['Price'],
                    'Inclusive' => $pdata['Inclusive'],
                    'Mandatory' => $pdata['Mandatory'],
                    'ChargeType' => $pdata['ChargeType'],
                );
            }
        } elseif (!empty($name_map)) {
            // price-quote no trajo opciones para este grupo → mostrar catálogo con nombres, precio 0
            foreach ($name_map as $code => $ndata) {
                $extras_list[] = array(
                    'Code' => $code,
                    'Name' => $ndata['Name'],
                    'Description' => $ndata['Description'],
                    'Price' => 0,
                    'Inclusive' => false,
                    'Mandatory' => false,
                    'ChargeType' => 'FLAT',
                );
            }
        }

        // Debug (descomentar en development):
        // error_log('[Extras] name_map: ' . json_encode($name_map));
        // error_log('[Extras] price_map ' . $group_code . ': ' . json_encode($price_map));






        echo '<div class="font-sans text-text-main-light pb-20">';

        // Progress Bar
        echo '
        <div class="bg-card-light dark:bg-card-dark border-b border-gray-200 dark:border-gray-700 py-4 mb-4 rounded-xl shadow-sm sticky top-0 z-30">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between sm:justify-center items-center w-full px-2 sm:px-0">
                    <div class="flex items-center flex-shrink-0">
                        <div class="flex flex-col items-center">
                            <div class="w-8 h-8 rounded-full text-white flex items-center justify-center text-sm font-bold shadow-md" style="background:#ff8000;">
                                <span class="dashicons dashicons-yes" style="line-height: inherit;"></span>
                            </div>
                            <span class="mt-2 text-xs font-semibold hidden sm:block" style="color:#ff8000;">Búsqueda</span>
                        </div>
                        <div class="w-6 sm:w-16 h-1 mx-2 sm:mx-4 rounded" style="background:#ff8000;"></div>
                    </div>
                    <div class="flex items-center flex-shrink-0">
                        <div class="flex flex-col items-center">
                            <div class="w-8 h-8 rounded-full text-white flex items-center justify-center text-sm font-bold shadow-md" style="background:#ff8000;">
                                <span class="dashicons dashicons-yes" style="line-height: inherit;"></span>
                            </div>
                            <span class="mt-2 text-xs font-semibold hidden sm:block" style="color:#ff8000;">Selección</span>
                        </div>
                        <div class="w-6 sm:w-16 h-1 mx-3 sm:mx-4 rounded" style="background:#ff8000;"></div>
                    </div>
                    <div class="flex items-center flex-shrink-0">
                        <div class="flex flex-col items-center relative">
                            <div class="w-8 h-8 rounded-full text-white flex items-center justify-center text-sm font-bold shadow-md" style="background:#ff8000; outline:4px solid rgba(255,128,0,0.2); outline-offset:2px;">3</div>
                            <span class="mt-2 text-xs font-bold hidden sm:block" style="color:#ff8000;">Extras</span>
                        </div>
                        <div class="w-6 sm:w-16 h-1 bg-gray-200 mx-3 sm:mx-4 rounded"></div>
                    </div>
                    <div class="flex flex-col items-center flex-shrink-0">
                        <div class="w-8 h-8 rounded-full bg-gray-200 text-gray-500 flex items-center justify-center text-sm font-bold">4</div>
                        <span class="mt-2 text-xs font-medium text-text-sec-light hidden sm:block">Confirmación</span>
                    </div>
                </div>
            </div>
        </div>';

        echo '<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">';

        echo '<form method="post" id="extras-form">';

        // Pass previous steps data
        foreach ($_POST as $k => $v) {
            if ($k !== 'step_extras' && $k !== 'extras' && $k !== 'insurance') {
                if (is_array($v)) {
                    foreach ($v as $k2 => $v2) {
                        echo '<input type="hidden" name="' . esc_attr($k) . '[' . esc_attr($k2) . ']" value="' . esc_attr($v2) . '">';
                    }
                } else {
                    echo '<input type="hidden" name="' . esc_attr($k) . '" value="' . esc_attr($v) . '">';
                }
            }
        }

        echo '<div class="flex flex-col lg:flex-row gap-8">';

        // LEFT COLUMN (Extras selection)
        echo '<div class="w-full lg:w-2/3 space-y-8">';
        echo '
        <div>
            <h1 style="font-size:1.5rem; font-weight:700; color:#111827; margin:0 0 8px;">Personaliza tu viaje</h1>
            <p style="color:#6b7280; margin:0;">Selecciona las coberturas y servicios adicionales que necesites.</p>
        </div>';

        // Seguros / Proteccion (Hardcoded visuals as per design, but logic can be wired later)
        // Wait, the user wants us to map these dynamically if possible. If not, use generic boxes.
        // Let\'s create a generic list of Extras, perhaps split by type or just all in one section.

        echo '
        <section>
            <h2 style="font-size:1.1rem; font-weight:600; color:#1f2937; margin:0 0 16px; display:flex; align-items:center; gap:8px;">
                <span class="dashicons dashicons-shield" style="color:#ff8000;"></span>
                Servicios Adicionales
            </h2>
            <div class="grid md:grid-cols-2 gap-4">';

        // ── Traducciones: primero desde admin (DB), luego defaults ─────────────
        $extras_es_defaults = array(
            'CDW' => array('name' => 'Cobertura por Daños al Vehículo', 'desc' => 'Reduce tu responsabilidad en caso de colisión o vuelco.', 'icon' => 'dashicons-shield', 'color' => '#1d4ed8'),
            'LDW' => array('name' => 'Cobertura Completa por Daños', 'desc' => 'Cobertura total que incluye CDW y protección adicional.', 'icon' => 'dashicons-shield-alt', 'color' => '#1d4ed8'),
            'TP' => array('name' => 'Protección contra Robo', 'desc' => 'Cubre el robo total o parcial del vehículo.', 'icon' => 'dashicons-lock', 'color' => '#7c3aed'),
            'SLI' => array('name' => 'Seguro de Responsabilidad Civil', 'desc' => 'Cubre daños a terceros y vehículos adjuntos.', 'icon' => 'dashicons-groups', 'color' => '#0891b2'),
            'PAI' => array('name' => 'Seguro Personal de Accidentes', 'desc' => 'Cobertura médica para el conductor y pasajeros.', 'icon' => 'dashicons-heart', 'color' => '#dc2626'),
            'PEC' => array('name' => 'Seguro de Efectos Personales', 'desc' => 'Protege tus pertenencias en caso de robo.', 'icon' => 'dashicons-suitcase', 'color' => '#7c3aed'),
            'GPS' => array('name' => 'Navegador GPS', 'desc' => 'Unidad de navegación portátil para orientarte fácilmente.', 'icon' => 'dashicons-location-alt', 'color' => '#059669'),
            'CHD' => array('name' => 'Silla para Bebé', 'desc' => 'Asiento homologado para niños hasta 13 kg.', 'icon' => 'dashicons-businessman', 'color' => '#d97706'),
            'CBS' => array('name' => 'Silla para Niño', 'desc' => 'Asiento elevador para niños de 13 a 36 kg.', 'icon' => 'dashicons-businessman', 'color' => '#d97706'),
            'BBS' => array('name' => 'Silla Elevadora', 'desc' => 'Silla elevadora para niños mayores.', 'icon' => 'dashicons-businessman', 'color' => '#d97706'),
            'SKI' => array('name' => 'Portaesquís', 'desc' => 'Rack para transportar equipos de esquí en el techo.', 'icon' => 'dashicons-image-filter', 'color' => '#0284c7'),
            'ROOF' => array('name' => 'Portaequipajes', 'desc' => 'Soporte para carga adicional en el techo.', 'icon' => 'dashicons-car', 'color' => '#0284c7'),
            'FPP' => array('name' => 'Combustible Prepagado', 'desc' => 'Recibe el auto con tanque lleno, devuélvelo vacío.', 'icon' => 'dashicons-dashboard', 'color' => '#ea580c'),
            'FO' => array('name' => 'Opción de Combustible', 'desc' => 'Paga el combustible al retirar con precio garantizado.', 'icon' => 'dashicons-dashboard', 'color' => '#ea580c'),
            'AAD' => array('name' => 'Conductor Adicional', 'desc' => 'Permite que otra persona conduzca el vehículo.', 'icon' => 'dashicons-admin-users', 'color' => '#0891b2'),
            'YDR' => array('name' => 'Cargo por Conductor Joven', 'desc' => 'Tarifa para conductores menores de 25 años.', 'icon' => 'dashicons-admin-users', 'color' => '#9333ea'),
            'DLV' => array('name' => 'Entrega en Ubicación Especial', 'desc' => 'Entrega del vehículo en una dirección personalizada.', 'icon' => 'dashicons-location', 'color' => '#16a34a'),
            'RET' => array('name' => 'Devolución en Ubicación Especial', 'desc' => 'Recogida del vehículo en la dirección que elijas.', 'icon' => 'dashicons-location', 'color' => '#16a34a'),
            'OLTF' => array('name' => 'Cargo por Entrega Fuera de Horario', 'desc' => 'Servicio de entrega/devolución fuera de horario normal.', 'icon' => 'dashicons-clock', 'color' => '#b45309'),
        );
        $extras_saved = get_option('wheels_extras_translations', array());
        $extras_es = !empty($extras_saved) ? $extras_saved : $extras_es_defaults;

        if (!empty($extras_list)) {
            foreach ($extras_list as $extra) {
                $e_code = strtoupper($extra['Code']);
                $e_id = esc_attr($extra['Code']);
                $e_inclusive = !empty($extra['Inclusive']);
                $e_mandatory = !empty($extra['Mandatory']);
                $e_price = isset($extra['Price']) ? floatval($extra['Price']) / 100 : 0;
                $e_charge_type = isset($extra['ChargeType']) ? $extra['ChargeType'] : 'FLAT';

                // Si está marcado como oculto en la BD de traducciones, lo saltamos por completo
                if (isset($extras_es[$e_code]['hidden']) && $extras_es[$e_code]['hidden'] === '1') {
                    continue;
                }

                // Traducción: prioridad al mapa ES, fallback al nombre de la API, fallback al código
                if (isset($extras_es[$e_code])) {
                    $e_name = $extras_es[$e_code]['name'];
                    $e_desc = !empty($extra['Description']) ? esc_html($extra['Description']) : $extras_es[$e_code]['desc'];
                    $e_icon = $extras_es[$e_code]['icon'];
                    $e_color = $extras_es[$e_code]['color'];
                } else {
                    $e_name = !empty($extra['Name']) ? esc_html($extra['Name']) : $e_code;
                    $e_desc = isset($extra['Description']) ? esc_html($extra['Description']) : '';
                    $e_icon = 'dashicons-plus-alt';
                    $e_color = '#ff8000';
                }

                $price_display = ($e_price > 0) ? number_format($e_price, 2) . ' ' . $currency : 'Incluido';
                $suffix = '';
                if ($e_price > 0) {
                    if (strpos($e_charge_type, 'DAY') !== false)
                        $suffix = '<span style="font-size:0.7rem;font-weight:400;color:#9ca3af;">/día</span>';
                    elseif (strpos($e_charge_type, 'WEEK') !== false)
                        $suffix = '<span style="font-size:0.7rem;font-weight:400;color:#9ca3af;">/sem.</span>';
                    else
                        $suffix = '<span style="font-size:0.7rem;font-weight:400;color:#9ca3af;">/total</span>';
                }

                // Badges
                $badges = '';
                if ($e_inclusive)
                    $badges .= '<span style="display:inline-block;background:#dcfce7;color:#16a34a;font-size:0.68rem;font-weight:600;padding:2px 7px;border-radius:999px;margin-left:6px;">Incluido</span>';
                if ($e_mandatory)
                    $badges .= '<span style="display:inline-block;background:#fee2e2;color:#dc2626;font-size:0.68rem;font-weight:600;padding:2px 7px;border-radius:999px;margin-left:4px;">Obligatorio</span>';

                // Toggle switch vs texto fijo cuando es mandatory/inclusive
                if ($e_mandatory || $e_inclusive) {
                    $toggle_html = '<span style="font-size:0.75rem;color:#6b7280;font-style:italic;">' . ($e_inclusive ? 'Ya incluido' : 'Requerido') . '</span>';
                    // Incluir en calculadora: hidden con data-* para que JS sume el costo
                    $input_html = '<input type="hidden" name="extras[]" value="' . $e_id . '"
                        data-price="' . $e_price . '" data-type="' . esc_attr($e_charge_type) . '"
                        data-name="' . esc_attr($e_name) . '" class="extra-mandatory-input">';
                } else {
                    $toggle_html = '
                        <label style="position:relative;display:inline-flex;align-items:center;cursor:pointer;">
                            <input type="checkbox" name="extras[]" value="' . $e_id . '" class="sr-only peer extra-checkbox"
                                   data-price="' . $e_price . '" data-type="' . esc_attr($e_charge_type) . '" data-name="' . esc_attr($e_name) . '">
                            <div style="width:44px;height:24px;background:#e5e7eb;border-radius:999px;position:relative;transition:background 0.2s;"
                                 onclick="this.style.background=this.previousElementSibling.checked?\'#e5e7eb\':\'#ff8000\'">
                                <div style="position:absolute;top:2px;left:2px;width:20px;height:20px;background:#fff;border-radius:50%;transition:transform 0.2s;box-shadow:0 1px 3px rgba(0,0,0,0.2);"
                                     class="toggle-knob"></div>
                            </div>
                        </label>';
                    $input_html = '';
                }

                echo '
                <div class="extras-item-container" style="background:#fff;border:1.5px solid #e5e7eb;border-radius:14px;padding:16px;display:flex;flex-direction:column;transition:border-color 0.2s, box-shadow 0.2s;"
                     onmouseover="this.style.borderColor=\'' . $e_color . '33\';this.style.boxShadow=\'0 4px 16px ' . $e_color . '22\'"
                     onmouseout="this.style.borderColor=\'#e5e7eb\';this.style.boxShadow=\'none\'">
                    ' . $input_html . '
                    <div style="display:flex;align-items:flex-start;gap:12px;flex-wrap:wrap;">
                        <div style="background:' . $e_color . '18;padding:10px;border-radius:10px;color:' . $e_color . ';flex-shrink:0;min-width:40px;text-align:center;">
                            <span class="dashicons ' . $e_icon . '" style="font-family: \'dashicons\';font-size:20px;line-height:1;"></span>
                        </div>
                        <div style="flex:1;min-width:180px;">
                            <div style="display:flex;align-items:center;flex-wrap:wrap;margin-bottom:4px;gap:4px;">
                                <h4 style="margin:0;font-weight:700;color:#111827;font-size:0.9rem;">' . $e_name . '</h4>
                                ' . $badges . '
                            </div>
                            ' . ($e_desc ? '<p style="margin:0;font-size:0.78rem;color:#6b7280;line-height:1.4;">' . $e_desc . '</p>' : '') . '
                        </div>
                    </div>
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-top:14px;padding-top:12px;border-top:1px solid #f3f4f6;flex-wrap:wrap;gap:8px;">
                        <span style="font-size:1rem;font-weight:700;color:' . ($e_price > 0 ? '#1f2937' : '#16a34a') . ';">' . $price_display . ' ' . $suffix . '</span>
                        ' . $toggle_html . '
                    </div>
                </div>';
            }
        } else {
            echo '<p class="text-gray-500">No hay servicios adicionales disponibles para esta selección.</p>';
        }

        echo '</div></section>';

        echo '</div>'; // End Left Col

        // RIGHT COLUMN (Summary Sidebar)
        echo '<div class="w-full lg:w-1/3">';
        echo '
        <div class="sticky top-24 space-y-4">
            <div class="bg-white dark:bg-card-dark rounded-xl shadow-lg border border-gray-200 dark:border-gray-700 overflow-hidden">
                <div class="bg-gray-50 dark:bg-gray-800 p-4 border-b border-gray-200 dark:border-gray-700">
                    <h3 class="font-bold text-lg text-gray-800 dark:text-white">Resumen de Reserva</h3>
                </div>
                <div class="p-5">
                    <div class="flex gap-4 mb-6 pb-6 border-b border-gray-100 dark:border-gray-700">
                        <img alt="Vehicle" class="w-20 h-20 object-cover rounded-lg bg-gray-100" src="' . $img . '"/>
                        <div>
                            <h4 class="font-bold text-gray-900 dark:text-white leading-tight">' . esc_html($group_code) . '</h4>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">' . esc_html($model) . ' o Similar</p>
                        </div>
                    </div>
                    
                    <div style="margin-bottom:24px;">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start; font-size:0.875rem; margin-bottom:10px;">
                            <div style="color:#6b7280;">Recogida</div>
                            <div style="text-align:right; font-weight:500; color:#1f2937;">
                                <div>' . esc_html($date_from) . '</div>
                                <div style="font-size:0.75rem; color:#9ca3af;">' . esc_html($pickup) . '</div>
                            </div>
                        </div>
                        <div style="display:flex; justify-content:space-between; align-items:flex-start; font-size:0.875rem; margin-bottom:10px;">
                            <div style="color:#6b7280;">Devolución</div>
                            <div style="text-align:right; font-weight:500; color:#1f2937;">
                                <div>' . esc_html($date_to) . '</div>
                                <div style="font-size:0.75rem; color:#9ca3af;">' . esc_html($return) . '</div>
                            </div>
                        </div>
                        <div style="display:flex; justify-content:space-between; align-items:center; font-size:0.875rem; padding-top:10px; font-weight:600; color:#ff8000;">
                            <span>Duración</span>
                            <span>' . $days . ' Días</span>
                        </div>
                    </div>

                    <div style="margin-bottom:24px; padding-top:16px; border-top:1px solid #f3f4f6;" id="summary-breakdown">
                        <div style="display:flex; justify-content:space-between; font-size:0.875rem;">
                            <span style="color:#4b5563;">Tarifa Base (' . $days . ' x ' . number_format($daily_price, 2) . ')</span>
                            <span style="font-weight:500; color:#111827;" id="base-price-display" data-base="' . $total_base_price . '">' . number_format($total_base_price, 2) . '</span>
                        </div>
                        <div id="extras-breakdown-list" style="margin-top:8px;"></div>
                    </div>
                    
                    <div style="background:#004283; margin:-20px -20px -20px; padding:20px; border-radius:0 0 12px 12px; margin-top:16px;">
                        <div style="display:flex; justify-content:space-between; align-items:flex-end; gap:10px; flex-wrap:wrap; margin-bottom:4px;">
                            <span style="font-size:0.85rem; font-weight:600; color:rgba(255,255,255,0.8);">Gran Total Estimado</span>
                            <span style="font-size:1.9rem; font-weight:800; color:#fff; line-height:1;"><span id="grand-total-display">' . number_format($total_base_price, 2) . '</span> <span style="font-size:0.85rem; font-weight:500; color:rgba(255,255,255,0.7);">' . $currency . '</span></span>
                        </div>
                        <p style="font-size:0.75rem; color:rgba(255,255,255,0.6); text-align:right; margin:0 0 16px;">Monto total estimado a pagar</p>
                        
                        <input type="hidden" name="price_display" id="final_price_input" value="' . $price_display . '">
                        
                        <button type="submit" name="step_customer_data" style="width:100%; background:#ff8000; color:#fff; font-weight:700; padding:14px 16px; border-radius:8px; border:none; cursor:pointer; font-size:1rem; display:flex; align-items:center; justify-content:center; gap:8px; box-shadow:0 4px 14px rgba(255,128,0,0.4); transition:background 0.2s, transform 0.1s;" onmouseover="this.style.background=\'#e67300\'" onmouseout="this.style.background=\'#ff8000\'" onmousedown="this.style.transform=\'scale(0.97)\'" onmouseup="this.style.transform=\'scale(1)\'">
                            CONTINUAR <span class="dashicons dashicons-arrow-right-alt2" style="font-size:inherit;"></span>
                        </button>
                    </div>
                </div>
            </div>
            
            <form method="post" style="margin-top:16px;">
                <input type="hidden" name="step_search" value="1">
                <input type="hidden" name="date_from" value="' . esc_attr($date_from) . '">
                <input type="hidden" name="date_to" value="' . esc_attr($date_to) . '">
                <input type="hidden" name="time_from" value="' . esc_attr($time_from) . '">
                <input type="hidden" name="time_to" value="' . esc_attr($time_to) . '">
                <input type="hidden" name="pickup_station" value="' . esc_attr($pickup) . '">
                <input type="hidden" name="return_station" value="' . esc_attr($return) . '">
                <input type="hidden" name="driver_age" value="' . esc_attr($driver_age) . '">
                <button type="submit" style="width:100%; background:#fff; border:1px solid #d1d5db; color:#374151; font-weight:500; padding:12px 16px; border-radius:8px; cursor:pointer; font-size:0.95rem; display:flex; align-items:center; justify-content:center; gap:8px; transition:background 0.2s;" onmouseover="this.style.background=\'#f9fafb\'" onmouseout="this.style.background=\'#fff\'">
                    <span class="dashicons dashicons-arrow-left-alt2"></span> Volver
                </button>
            </form>
        </div>';

        echo '</div>'; // End Right Col
        echo '</div>'; // End Grid
        echo '</form>';
        echo '</main>';

        echo '
        <script>
        document.addEventListener("DOMContentLoaded", function() {
            const checkboxes = document.querySelectorAll(".extra-checkbox");
            const basePrice = parseFloat(document.getElementById("base-price-display").getAttribute("data-base") || 0);
            const rDays = ' . intval($days) . ';

            // Sincronizar toggle visual con el estado del checkbox
            checkboxes.forEach(cb => {
                const label = cb.closest("label");
                if (!label) return;
                const track = label.querySelector("div[style*=\'border-radius:999px\']");
                const knob  = label.querySelector(".toggle-knob");

                cb.addEventListener("change", function() {
                    if (track) track.style.background = cb.checked ? "#ff8000" : "#e5e7eb";
                    if (knob)  knob.style.transform   = cb.checked ? "translateX(20px)" : "translateX(0)";
                    updateCalculator();
                });
            });

            function updateCalculator() {
                let extrasTotal = 0;
                let breakdownHTML = "";

                checkboxes.forEach(cb => {
                    if(cb.checked) {
                        const price = parseFloat(cb.getAttribute("data-price"));
                        const type  = (cb.getAttribute("data-type") || "").toUpperCase();
                        const name  = cb.closest(".extras-item-container").querySelector("h4").innerText;

                        let lineTotal = 0;
                        if(type.includes("DAY")) {
                            lineTotal = price * rDays;
                            breakdownHTML += `<div style="display:flex;justify-content:space-between;font-size:0.82rem;margin-bottom:4px;"><span style="color:#6b7280;">${name} (${rDays}x ${price.toFixed(2)})</span><span style="font-weight:500;color:#111827;">${lineTotal.toFixed(2)}</span></div>`;
                        } else if (type.includes("WEEK")) {
                            const weeks = Math.ceil(rDays / 7);
                            lineTotal = price * weeks;
                            breakdownHTML += `<div style="display:flex;justify-content:space-between;font-size:0.82rem;margin-bottom:4px;"><span style="color:#6b7280;">${name} (${weeks} sem.)</span><span style="font-weight:500;color:#111827;">${lineTotal.toFixed(2)}</span></div>`;
                        } else {
                            lineTotal = price;
                            breakdownHTML += `<div style="display:flex;justify-content:space-between;font-size:0.82rem;margin-bottom:4px;"><span style="color:#6b7280;">${name}</span><span style="font-weight:500;color:#111827;">${lineTotal.toFixed(2)}</span></div>`;
                        }
                        extrasTotal += lineTotal;
                    }
                });

                // ======= SERVICIOS OBLIGATORIOS / INCLUIDOS =======
                const mandatoryInputs = document.querySelectorAll(".extra-mandatory-input");
                mandatoryInputs.forEach(inp => {
                    const price = parseFloat(inp.getAttribute("data-price") || 0);
                    const type  = (inp.getAttribute("data-type") || "").toUpperCase();
                    const name  = inp.getAttribute("data-name") || inp.value;
                    const isIncluded = inp.previousElementSibling && inp.previousElementSibling.innerText && inp.previousElementSibling.innerText.includes("incluido");
                    const badgeText = isIncluded ? "Incluido" : "Oblig.";

                    let lineTotal = 0;
                    if(type.includes("DAY")) {
                        lineTotal = price * rDays;
                    } else if (type.includes("WEEK")) {
                        const weeks = Math.ceil(rDays / 7);
                        lineTotal = price * weeks;
                    } else {
                        lineTotal = price;
                    }

                    if (price > 0) {
                        const badgeColor = isIncluded ? \'#16a34a\' : \'#dc2626\';
                        breakdownHTML += `<div style="display:flex;justify-content:space-between;font-size:0.82rem;margin-bottom:4px;border-left:3px solid ${badgeColor};padding-left:6px;">
                            <span style="color:${badgeColor};">${name} (${badgeText})</span>
                            <span style="font-weight:500;color:#111827;">${lineTotal.toFixed(2)}</span>
                        </div>`;
                        extrasTotal += lineTotal;
                    }
                });

                document.getElementById("extras-breakdown-list").innerHTML = breakdownHTML;
                const grandTotal = basePrice + extrasTotal;
                document.getElementById("grand-total-display").innerText = grandTotal.toFixed(2);
                document.getElementById("final_price_input").value = grandTotal.toFixed(2) + " ' . esc_js($currency) . '";
            }

            // Llamada inicial para reflejar los extras obligatorios/incluidos desde el inicio
            updateCalculator();
        });
        </script>
        ';



        echo '</div>'; // end font-sans wrapper
    }

    // VISTA 4: DATOS CLIENTE
    private function render_customer_form()
    {
        $model = isset($_POST['model_name']) ? sanitize_text_field($_POST['model_name']) : '';
        $group_code = isset($_POST['group_code']) ? sanitize_text_field($_POST['group_code']) : '';
        $price_display = isset($_POST['price_display']) ? sanitize_text_field($_POST['price_display']) : '';
        $img = isset($_POST['car_image_url']) ? esc_url($_POST['car_image_url']) : 'https://via.placeholder.com/300x200?text=Auto';

        $date_from = isset($_POST['date_from']) ? sanitize_text_field($_POST['date_from']) : '';
        $date_to = isset($_POST['date_to']) ? sanitize_text_field($_POST['date_to']) : '';
        $pickup = isset($_POST['pickup_station']) ? sanitize_text_field($_POST['pickup_station']) : '';
        $return = isset($_POST['return_station']) ? sanitize_text_field($_POST['return_station']) : '';

        // Calculate Days
        $d_from = DateTime::createFromFormat('d/m/Y', $date_from);
        $d_to = DateTime::createFromFormat('d/m/Y', $date_to);
        $days = 1;
        if ($d_from && $d_to) {
            $diff = $d_to->getTimestamp() - $d_from->getTimestamp();
            $days = ceil($diff / (60 * 60 * 24));
        } else {
            $diff = strtotime($date_to) - strtotime($date_from);
            $days = ceil($diff / (60 * 60 * 24));
        }
        if ($days < 1)
            $days = 1;

        $currency = preg_replace('/[^a-zA-Z]/', '', $price_display);
        if (!$currency)
            $currency = 'USD';

        echo '<div class="font-sans text-text-main-light pb-20">';

        // Progress Bar
        echo '
        <div class="bg-card-light dark:bg-card-dark border-b border-gray-200 dark:border-gray-700 py-4 mb-4 rounded-xl shadow-sm sticky top-0 z-30">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-center items-center w-full overflow-x-auto">
                    <div class="flex items-center flex-shrink-0">
                        <div class="flex flex-col items-center">
                            <div class="w-8 h-8 rounded-full text-white flex items-center justify-center text-sm font-bold shadow-md" style="background:#ff8000;">
                                <span class="dashicons dashicons-yes" style="line-height: inherit;"></span>
                            </div>
                            <span class="mt-2 text-xs font-semibold hidden sm:block" style="color:#ff8000;">Búsqueda</span>
                        </div>
                        <div class="w-4 sm:w-16 h-1 mx-1 sm:mx-2 rounded" style="background:#ff8000;"></div>
                    </div>
                    <div class="flex items-center flex-shrink-0">
                        <div class="flex flex-col items-center">
                            <div class="w-8 h-8 rounded-full text-white flex items-center justify-center text-sm font-bold shadow-md" style="background:#ff8000;">
                                <span class="dashicons dashicons-yes" style="line-height: inherit;"></span>
                            </div>
                            <span class="mt-2 text-xs font-semibold hidden sm:block" style="color:#ff8000;">Selección</span>
                        </div>
                        <div class="w-4 sm:w-16 h-1 mx-1 sm:mx-2 rounded" style="background:#ff8000;"></div>
                    </div>
                    <div class="flex items-center flex-shrink-0">
                        <div class="flex flex-col items-center">
                            <div class="w-8 h-8 rounded-full text-white flex items-center justify-center text-sm font-bold shadow-md" style="background:#ff8000;">
                                <span class="dashicons dashicons-yes" style="line-height: inherit;"></span>
                            </div>
                            <span class="mt-2 text-xs font-semibold hidden sm:block" style="color:#ff8000;">Extras</span>
                        </div>
                        <div class="w-4 sm:w-16 h-1 mx-1 sm:mx-2 rounded" style="background:#ff8000;"></div>
                    </div>
                    <div class="flex flex-col items-center flex-shrink-0">
                        <div class="w-8 h-8 rounded-full bg-primary text-white flex items-center justify-center text-sm font-bold shadow-md ring-4 ring-orange-100">4</div>
                        <span class="mt-2 text-xs font-bold text-primary hidden sm:block">Confirmación</span>
                    </div>
                </div>
            </div>
        </div>';

        echo '<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">';

        echo '<form method="post" id="customer-form">';

        // Pass previous steps data
        foreach ($_POST as $k => $v) {
            if ($k !== 'step_customer_data') {
                if (is_array($v)) {
                    foreach ($v as $k2 => $v2) {
                        echo '<input type="hidden" name="' . esc_attr($k) . '[' . esc_attr($k2) . ']" value="' . esc_attr($v2) . '">';
                    }
                } else {
                    echo '<input type="hidden" name="' . esc_attr($k) . '" value="' . esc_attr($v) . '">';
                }
            }
        }

        echo '<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">';

        // LEFT COLUMN (Customer details & Payment)
        echo '<div class="lg:col-span-2 space-y-6">';

        // Personal Data Block
        echo '
        <div class="bg-card-light dark:bg-card-dark rounded-xl shadow-sm p-6 border border-gray-200 dark:border-gray-700">
            <h2 class="text-2xl font-bold text-gray-800 dark:text-gray-100 mb-6 flex items-center">
                <span class="dashicons dashicons-admin-users mr-2 text-primary"></span> Datos Personales
            </h2>
            <div class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1" for="cust_fname">Nombre *</label>
                        <input class="w-full rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 shadow-sm focus:border-primary focus:ring-primary" id="cust_fname" name="cust_fname" placeholder="Ej. Juan" type="text" required />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1" for="cust_lname">Apellidos *</label>
                        <input class="w-full rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 shadow-sm focus:border-primary focus:ring-primary" id="cust_lname" name="cust_lname" placeholder="Ej. Pérez" type="text" required />
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1" for="cust_email">Correo Electrónico *</label>
                        <input class="w-full rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 shadow-sm focus:border-primary focus:ring-primary" id="cust_email" name="cust_email" placeholder="juan@ejemplo.com" type="email" required />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1" for="cust_phone">Teléfono Móvil *</label>
                        <input class="w-full rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 shadow-sm focus:border-primary focus:ring-primary" id="cust_phone" name="cust_phone" placeholder="+34 600 000 000" type="tel" required />
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1" for="flight_no">Notas Adicionales / Vuelo (Opcional)</label>
                    <textarea class="w-full rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 shadow-sm focus:border-primary focus:ring-primary" id="flight_no" name="flight_no" placeholder="Información de vuelo, peticiones especiales..." rows="3"></textarea>
                </div>
            </div>
        </div>';

        // Payment Details Block (Hardcoded for now as "Pagar en Mostrador")
        echo '
        <div class="bg-card-light dark:bg-card-dark rounded-xl shadow-sm p-6 border border-gray-200 dark:border-gray-700 opacity-90">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-bold text-gray-800 dark:text-gray-100 flex items-center">
                    <span class="dashicons dashicons-cart mr-2 text-primary"></span> Método de Pago
                </h2>
                <span class="text-xs font-semibold bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200 px-2 py-1 rounded">Pago en Mostrador</span>
            </div>
            <div class="space-y-4">
                <div class="flex items-center space-x-4 p-4 border rounded-lg border-primary bg-orange-50 dark:bg-orange-900/10 cursor-pointer">
                    <input checked class="h-4 w-4 text-primary focus:ring-primary border-gray-300" id="payCounter" name="payment_method" value="counter" type="radio"/>
                    <div class="flex-1">
                        <label class="block text-sm font-medium text-gray-900 dark:text-gray-100" for="payCounter">Pagar al retirar</label>
                        <p class="text-xs text-gray-500 dark:text-gray-400">No se requiere tarjeta de crédito ahora.</p>
                    </div>
                    <span class="dashicons dashicons-store" style="color:#aaa;"></span>
                </div>
            </div>
        </div>';

        // Terms and Confirmation Block
        echo '
        <div class="bg-card-light dark:bg-card-dark rounded-xl shadow-sm p-6 border border-gray-200 dark:border-gray-700">
            <div class="flex items-start mb-6">
                <div class="flex items-center h-5">
                    <input class="focus:ring-primary h-5 w-5 text-primary border-gray-300 rounded" id="terms" name="terms" type="checkbox" required />
                </div>
                <div class="ml-3 text-sm">
                    <label class="font-medium text-gray-700 dark:text-gray-300" for="terms">Acepto los <a class="text-primary hover:underline" href="#">Términos y Condiciones</a> y la <a class="text-primary hover:underline" href="#">Política de Privacidad</a>.</label>
                    <p class="text-gray-500 dark:text-gray-400 mt-1">Al reservar, confirmas que tienes la edad legal para conducir y una licencia válida.</p>
                </div>
            </div>
            <button type="submit" name="step_confirm_reservation" class="w-full bg-primary hover:bg-orange-600 text-white font-bold py-4 px-6 rounded-lg shadow-lg transform transition hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary text-lg flex justify-center items-center">
                FINALIZAR RESERVA
                <span class="dashicons dashicons-yes-alt" style="margin-left: 8px;"></span>
            </button>
        </div>';

        echo '</div>'; // End Left Col

        // RIGHT COLUMN (Summary Sidebar)
        echo '<div class="lg:col-span-1">';
        echo '
        <div class="bg-card-light dark:bg-card-dark rounded-xl shadow-lg border border-gray-200 dark:border-gray-700 sticky top-24 overflow-hidden">
            <div class="bg-gray-50 dark:bg-gray-800 px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white">Resumen de Reserva</h3>
            </div>
            <div class="p-6 space-y-6">
                <div>
                    <div class="relative mb-4">
                        <span class="absolute top-0 left-0 bg-primary text-white text-xs font-bold px-2 py-1 rounded z-10">' . esc_html($group_code) . '</span>
                        <img alt="Vehicle" class="w-full h-32 object-contain object-center rounded-md relative z-0" src="' . $img . '"/>
                    </div>
                    <h4 class="font-bold text-gray-800 dark:text-gray-100 text-lg leading-tight">' . esc_html($model) . '</h4>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">o similar</p>
                </div>
                <hr class="border-gray-200 dark:border-gray-700"/>
                <div class="space-y-3 text-sm">
                    <div class="flex justify-between items-start">
                        <div class="flex flex-col">
                            <span class="text-xs text-gray-500 dark:text-gray-400 uppercase font-semibold">Recogida</span>
                            <span class="font-medium text-gray-800 dark:text-gray-200">' . esc_html($pickup) . '</span>
                            <span class="text-gray-600 dark:text-gray-400">' . esc_html($date_from) . '</span>
                        </div>
                    </div>
                    <div class="flex justify-between items-start mt-2">
                        <div class="flex flex-col">
                            <span class="text-xs text-gray-500 dark:text-gray-400 uppercase font-semibold">Devolución</span>
                            <span class="font-medium text-gray-800 dark:text-gray-200">' . esc_html($return) . '</span>
                            <span class="text-gray-600 dark:text-gray-400">' . esc_html($date_to) . '</span>
                        </div>
                    </div>
                </div>
                <hr class="border-gray-200 dark:border-gray-700"/>
                
                <div class="flex justify-between items-end mt-4">
                    <span class="text-base font-bold text-gray-800 dark:text-gray-100">Total Estimado</span>
                    <div class="text-right">
                        <span class="block text-3xl font-bold text-primary">' . esc_html($price_display) . '</span>
                    </div>
                </div>
            </div>
            <div class="bg-gray-50 dark:bg-gray-800 px-6 py-3 border-t border-gray-200 dark:border-gray-700 text-center">
                <button type="button" onclick="history.back();" class="text-sm text-primary font-medium hover:underline flex items-center justify-center mx-auto bg-transparent border-0 cursor-pointer">
                    <span class="dashicons dashicons-edit" style="font-size: 16px; margin-right: 4px; margin-top:2px;"></span> Modificar reserva
                </button>
            </div>
        </div>
        
        <div class="mt-6 grid grid-cols-2 gap-4">
            <div class="flex flex-col items-center text-center p-3 rounded-lg bg-white dark:bg-card-dark shadow-sm border border-gray-200 dark:border-gray-700">
                <span class="dashicons dashicons-lock text-green-500 mb-1"></span>
                <span class="text-xs font-medium text-gray-600 dark:text-gray-300">Pago Seguro</span>
            </div>
            <div class="flex flex-col items-center text-center p-3 rounded-lg bg-white dark:bg-card-dark shadow-sm border border-gray-200 dark:border-gray-700">
                <span class="dashicons dashicons-thumbs-up text-blue-500 mb-1"></span>
                <span class="text-xs font-medium text-gray-600 dark:text-gray-300">Mejor Precio</span>
            </div>
        </div>';

        echo '</div>'; // End Right Col

        echo '</div>'; // End Grid
        echo '</form>';
        echo '</main>';

        echo '</div>'; // end font-sans wrapper
    }

    // VISTA 4: PROCESAR + ENVIAR CORREOS
    private function process_reservation()
    {
        $voucher_no = 'WEB-' . time();

        // Recopilar datos del cliente para el correo y la API
        $client_data = array(
            'fname' => sanitize_text_field($_POST['cust_fname']),
            'lname' => sanitize_text_field($_POST['cust_lname']),
            'email' => sanitize_email($_POST['cust_email']),
            'phone' => sanitize_text_field($_POST['cust_phone']),
            'flight' => sanitize_text_field($_POST['flight_no']),
            'model' => sanitize_text_field($_POST['model_name']),
            'group' => sanitize_text_field($_POST['group_code']),
            'price_display' => sanitize_text_field($_POST['price_display']),
            'date_from' => $_POST['date_from'],
            'time_from' => $_POST['time_from'],
            'date_to' => $_POST['date_to'],
            'time_to' => $_POST['time_to'],
            'pickup_station' => $_POST['pickup_station'],
            'return_station' => $_POST['return_station'],
            'extras' => isset($_POST['extras']) ? $_POST['extras'] : array()
        );

        $api_params = array(
            'date_from' => $_POST['date_from'],
            'time_from' => $_POST['time_from'],
            'date_to' => $_POST['date_to'],
            'time_to' => $_POST['time_to'],
            'pickup_station' => $_POST['pickup_station'],
            'return_station' => $_POST['return_station'],
            'group' => $_POST['group_code'],
            'custfirst_name' => $client_data['fname'],
            'custlast_name' => $client_data['lname'],
            'customer_email' => $client_data['email'],
            'customer_phone' => $client_data['phone'],
            'pickup_info' => $client_data['flight'],
            'voucherno' => $voucher_no,
            'quoteref' => $_POST['quote_ref']
        );

        $res = $this->call_api('new-res', $api_params);

        echo '<div class="w-box" style="text-align:center;">';

        // Verificar éxito (Verificar PDF Sección 7 Response)
        if ($res && isset($res['Reservation']) && $res['Reservation']['Status'] == 'OK') {
            $irn = $res['Reservation']['Irn'];

            // ÉXITO: ENVIAR CORREOS
            // Añadimos el IRN a los datos antes de enviar el mail
            $res['Reservation']['Irn'] = $irn;
            $this->send_notifications($res['Reservation'], $client_data);

            ?>
            <div style="color:green; font-size:4em; margin-bottom:10px;">✔</div>
            <h2>¡Reserva Confirmada!</h2>
            <p>Su código de reserva es: <strong><?php echo esc_html($irn); ?></strong></p>
            <p>Hemos enviado los detalles a su correo electrónico.</p>
            <a href="" class="w-btn" style="display:inline-block; width:auto; margin-top:20px;">Volver al Inicio</a>
            <?php
        } else {
            echo '<div style="color:red; font-size:4em; margin-bottom:10px;">✘</div>';
            echo '<h2>No se pudo procesar</h2>';
            echo '<p>Verifique los datos o intente nuevamente.</p>';
            if (isset($res['Reservation']['Status'])) {
                echo '<p>Error API: ' . esc_html($res['Reservation']['Status']) . '</p>';
            }
        }
        echo '</div>';
    }
    // ==========================================
    // 5. SHORTCODE FLOTA [wheels_fleet] (V6.1)
    // ==========================================
    public function render_fleet_shortcode()
    {
        // 1. Obtener Grupos (Vehículos) desde API
        $data = $this->call_api('groups');
        $groups = isset($data['Groups']) ? $data['Groups'] : array();

        if (empty($groups)) {
            return '<p>No hay vehículos disponibles en este momento.</p>';
        }

        ob_start();
        ?>
        <div class="wheels-fleet-grid"
            style="display:grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap:20px;">
            <?php foreach ($groups as $g): ?>
                <div class="wheels-car-card"
                    style="border:1px solid var(--w-border); border-radius:var(--w-radius); overflow:hidden; background:#fff; transition:transform 0.3s, box-shadow 0.3s; display:flex; flex-direction:column; box-shadow: var(--w-shadow);">
                    <div
                        style="height:200px; display:flex; align-items:center; justify-content:center; background:#f4f6f8; padding: 15px;">
                        <?php if (!empty($g['ImageUrl'])): ?>
                            <img src="<?php echo esc_url($g['ImageUrl']); ?>" alt="<?php echo esc_attr($g['Name']); ?>"
                                style="max-height:100%; max-width:100%; object-fit:contain; transition: transform 0.3s;">
                        <?php else: ?>
                            <span style="color:#ccc;">Sin Imagen</span>
                        <?php endif; ?>
                    </div>
                    <div style="padding:20px; text-align:center; flex-grow:1; display:flex; flex-direction:column;">
                        <h3 style="margin:0 0 10px; font-size:1.3em; color: var(--w-secondary); font-weight: 700;">
                            <?php echo esc_html($g['Name']); ?>
                        </h3>
                        <p
                            style="font-size:0.9em; color:#666; margin-bottom:20px; background: #f0f2f5; padding: 5px 10px; border-radius: 20px; align-self: center; display: inline-block;">
                            <?php echo esc_html($g['Code']); ?>
                        </p>
                        <div style="display:flex; justify-content:center; gap:15px; margin-bottom:20px; color:#555;">
                            <span title="Pasajeros" style="display:flex; align-items:center; gap:5px;"><span
                                    style="font-size:1.2em;">👤</span>
                                <?php echo isset($g['Passengers']) ? $g['Passengers'] : '5'; ?></span>
                            <span title="Maletas" style="display:flex; align-items:center; gap:5px;"><span
                                    style="font-size:1.2em;">🧳</span> <?php echo isset($g['Bags']) ? $g['Bags'] : '2'; ?></span>
                        </div>

                        <!-- Botón que lleva al buscador -->
                        <div style="margin-top:auto;">
                            <a href="javascript:void(0);"
                                onclick="document.querySelector('.w-search-widget') ? document.querySelector('.w-search-widget').scrollIntoView({behavior: 'smooth'}) : window.location.href='/reservas';"
                                style="display:block; width:100%; background:var(--w-secondary); color:#fff; padding:12px; border-radius:6px; text-decoration:none; font-weight:bold; text-transform:uppercase; transition: background 0.3s;">
                                Cotizar Ahora
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <style>
            .wheels-car-card:hover {
                transform: translateY(-5px);
                box-shadow: 0 12px 24px rgba(0, 0, 0, 0.15) !important;
            }

            .wheels-car-card:hover img {
                transform: scale(1.05);
            }

            .wheels-car-card a:hover {
                background: #003366 !important;
            }
        </style>
        <?php
        return ob_get_clean();
    }
}

new Wheels_Connect_System();