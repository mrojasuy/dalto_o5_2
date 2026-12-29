<?php
/**
 * Modo Daltónico - Plugin de accesibilidad para MantisBT 2.x
 *
 * Aplica filtros de corrección de color (daltonización) sobre la interfaz
 * para usuarios con protanopia, deuteranopia o tritanopia, sin modificar
 * directamente los colores de los elementos.
 *
 * @package ModoDaltonico
 * @license GPL-2.0-or-later
 */

/**
 * Clase principal del plugin.
 */
class ModoDaltonicoPlugin extends MantisPlugin
{
	/**
	 * Tipo de contraste por defecto.
	 */
	const DEFAULT_CONTRAST_TYPE = 'protanopia';

	/**
	 * Tipos de contraste admitidos.
	 *
	 * @return array
	 */
	public static function getContrastTypes()
	{
		return array('protanopia', 'deuteranopia', 'tritanopia');
	}

	/**
	 * Metadatos del plugin.
	 *
	 * @return void
	 */
	public function register()
	{
		$this->name = plugin_lang_get('nombre');
		$this->description = plugin_lang_get('descripcion');
		$this->page = 'config';

		$this->version = '1.0.0';
		$this->requires = array(
			'MantisCore' => '2.0.0',
		);

		$this->author = 'Equipo de Accesibilidad';
		$this->contact = '';
		$this->url = 'https://mantisbt.org';
	}

	/**
	 * Valores de configuración por defecto.
	 *
	 * - enabled:        ON/OFF. Activación global del plugin (RF6).
	 * - default_active: ON/OFF. Estado inicial del modo cuando el navegador
	 *                   aún no tiene preferencia guardada en localStorage.
	 * - contrast_type:  protanopia | deuteranopia | tritanopia.
	 *
	 * @return array
	 */
	public function config()
	{
		return array(
			'enabled' => ON,
			'default_active' => OFF,
			'contrast_type' => self::DEFAULT_CONTRAST_TYPE,
		);
	}

	/**
	 * El plugin no declara eventos propios.
	 *
	 * @return array
	 */
	public function events()
	{
		return array();
	}

	/**
	 * Suscripción a eventos del núcleo.
	 *
	 * @return array
	 */
	public function hooks()
	{
		return array(
			'EVENT_MENU_MAIN' => 'menuMain',
			'EVENT_LAYOUT_RESOURCES' => 'layoutResources',
		);
	}

	/**
	 * Instalación: no requiere esquema de base de datos.
	 *
	 * @return boolean
	 */
	public function install()
	{
		return true;
	}

	/**
	 * Desinstalación: elimina la configuración almacenada del plugin.
	 *
	 * @return void
	 */
	public function uninstall()
	{
		foreach (array_keys($this->config()) as $t_key) {
			plugin_config_delete($t_key);
		}
	}

	/**
	 * Enlace a la página de configuración en el menú principal.
	 *
	 * @param string $p_event Nombre del evento.
	 * @return array
	 */
	public function menuMain($p_event)
	{
		return array(
			array(
				'title' => plugin_lang_get('configuracion'),
				'access_level' => config_get('manage_plugin_threshold'),
				'url' => plugin_page('config'),
				'icon' => 'fa-eye',
			),
		);
	}

	/**
	 * Inserta CSS, JS y la configuración del cliente en el <head>.
	 *
	 * La configuración se pasa en un <meta> (data en atributo) para cumplir
	 * la CSP de MantisBT: no se emite ningún <script> sin src.
	 *
	 * @param string $p_event Nombre del evento.
	 * @return string
	 */
	public function layoutResources($p_event)
	{
		if (ON != plugin_config_get('enabled')) {
			return '';
		}

		$t_type = plugin_config_get('contrast_type');
		if (!in_array($t_type, self::getContrastTypes(), true)) {
			$t_type = self::DEFAULT_CONTRAST_TYPE;
		}

		$t_toggle_form = 'plugin_ModoDaltonico_toggle';

		$t_config = array(
			'initialActive' => ON == plugin_config_get('default_active'),
			'contrastType' => $t_type,
			'toggleUrl' => plugin_page('toggle'),
			'toggleTokenName' => $t_toggle_form . '_token',
			'toggleToken' => form_security_token($t_toggle_form),
			'activeLabel' => plugin_lang_get('modo_activo'),
			'inactiveLabel' => plugin_lang_get('modo_inactivo'),
			'strings' => array(
				'activar' => plugin_lang_get('activar'),
				'desactivar' => plugin_lang_get('desactivar'),
				'indicadorActivo' => plugin_lang_get('indicador_activo'),
				'selectorModo' => plugin_lang_get('selector_modo'),
				'ayudaBoton' => plugin_lang_get('ayuda_boton'),
				'protanopia' => plugin_lang_get('protanopia'),
				'deuteranopia' => plugin_lang_get('deuteranopia'),
				'tritanopia' => plugin_lang_get('tritanopia'),
				'widget' => plugin_lang_get('nombre'),
			),
		);

		$t_json = json_encode($t_config);

		return "\t" . '<meta name="modo-daltonico-config" content="' . string_attribute($t_json) . '" />' . "\n"
			. "\t" . '<link rel="stylesheet" type="text/css" href="'
			. string_attribute(plugin_file('modoDaltonico.css')) . '" />' . "\n"
			. "\t" . '<script type="text/javascript" src="'
			. string_attribute(plugin_file('modoDaltonico.js')) . '"></script>' . "\n";
	}
}
