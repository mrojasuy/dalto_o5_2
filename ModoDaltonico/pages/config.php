<?php
/**
 * Modo Daltónico - Página de configuración global.
 *
 * GET:  muestra el formulario.
 * POST: valida el token CSRF, guarda la configuración y redirige.
 *
 * @package ModoDaltonico
 */

require_api('access_api.php');
require_api('authentication_api.php');
require_api('config_api.php');
require_api('form_api.php');
require_api('gpc_api.php');
require_api('print_api.php');
require_api('string_api.php');

auth_ensure_user_authenticated();
access_ensure_global_level(config_get('manage_plugin_threshold'));

$t_form_name = 'plugin_ModoDaltonico_config';
$t_types = ModoDaltonicoPlugin::getContrastTypes();

/*
 * Procesamiento del formulario.
 */
if (gpc_get_string('action', '') === 'save') {
	form_security_validate($t_form_name);

	$f_enabled = gpc_get_int('enabled', ON);
	$f_default_active = gpc_get_int('default_active', OFF);
	$f_contrast_type = gpc_get_string('contrast_type', ModoDaltonicoPlugin::DEFAULT_CONTRAST_TYPE);

	if (!in_array($f_enabled, array(ON, OFF), true)) {
		error_parameters('enabled');
		trigger_error(ERROR_INVALID_FIELD_VALUE, ERROR);
	}
	if (!in_array($f_default_active, array(ON, OFF), true)) {
		error_parameters('default_active');
		trigger_error(ERROR_INVALID_FIELD_VALUE, ERROR);
	}
	if (!in_array($f_contrast_type, $t_types, true)) {
		error_parameters('contrast_type');
		trigger_error(ERROR_INVALID_FIELD_VALUE, ERROR);
	}

	if (plugin_config_get('enabled') != $f_enabled) {
		plugin_config_set('enabled', $f_enabled);
	}
	if (plugin_config_get('default_active') != $f_default_active) {
		plugin_config_set('default_active', $f_default_active);
	}
	if (plugin_config_get('contrast_type') !== $f_contrast_type) {
		plugin_config_set('contrast_type', $f_contrast_type);
	}

	form_security_purge($t_form_name);
	print_header_redirect(plugin_page('config', true) . '&saved=1');
}

/*
 * Visualización.
 */
$t_enabled = (int)plugin_config_get('enabled');
$t_default_active = (int)plugin_config_get('default_active');
$t_contrast_type = plugin_config_get('contrast_type');
$t_saved = gpc_get_bool('saved', false);

layout_page_header(plugin_lang_get('configuracion'));
layout_page_begin('manage_overview_page.php');
print_manage_menu('manage_plugin_page.php');
?>

<div class="col-md-12 col-xs-12">
	<div class="space-10"></div>

	<?php if ($t_saved) { ?>
	<div class="alert alert-success" role="status">
		<?php print_icon('fa-check', 'ace-icon'); ?>
		<?php echo string_display_line(plugin_lang_get('guardado')); ?>
	</div>
	<?php } ?>

	<div class="form-container">
		<form id="modo-daltonico-config-form" method="post" action="<?php echo string_attribute(plugin_page('config')); ?>">
			<?php echo form_security_field($t_form_name); ?>
			<input type="hidden" name="action" value="save" />

			<div class="widget-box widget-color-blue2">
				<div class="widget-header widget-header-small">
					<h4 class="widget-title lighter">
						<?php print_icon('fa-eye', 'ace-icon'); ?>
						<?php echo string_display_line(plugin_lang_get('nombre') . ': ' . plugin_lang_get('configuracion')); ?>
					</h4>
				</div>

				<div class="widget-body">
					<div class="widget-main no-padding">
						<div class="table-responsive">
							<table class="table table-bordered table-condensed table-striped">
								<tbody>
									<tr>
										<th class="category width-40">
											<?php echo string_display_line(plugin_lang_get('activacion_plugin')); ?>
											<br />
											<span class="small"><?php echo string_display_line(plugin_lang_get('ayuda_activacion_plugin')); ?></span>
										</th>
										<td>
											<label class="inline">
												<input type="radio" class="ace" name="enabled" value="<?php echo ON; ?>" <?php check_checked($t_enabled, ON); ?> />
												<span class="lbl"> <?php echo string_display_line(plugin_lang_get('activar')); ?></span>
											</label>
											&nbsp;&nbsp;
											<label class="inline">
												<input type="radio" class="ace" name="enabled" value="<?php echo OFF; ?>" <?php check_checked($t_enabled, OFF); ?> />
												<span class="lbl"> <?php echo string_display_line(plugin_lang_get('desactivar')); ?></span>
											</label>
										</td>
									</tr>
									<tr>
										<th class="category">
											<?php echo string_display_line(plugin_lang_get('activacion_inicial')); ?>
											<br />
											<span class="small"><?php echo string_display_line(plugin_lang_get('ayuda_activacion_inicial')); ?></span>
										</th>
										<td>
											<label class="inline">
												<input type="radio" class="ace" name="default_active" value="<?php echo ON; ?>" <?php check_checked($t_default_active, ON); ?> />
												<span class="lbl"> <?php echo string_display_line(plugin_lang_get('activado')); ?></span>
											</label>
											&nbsp;&nbsp;
											<label class="inline">
												<input type="radio" class="ace" name="default_active" value="<?php echo OFF; ?>" <?php check_checked($t_default_active, OFF); ?> />
												<span class="lbl"> <?php echo string_display_line(plugin_lang_get('desactivado')); ?></span>
											</label>
										</td>
									</tr>
									<tr>
										<th class="category">
											<label for="modo-daltonico-contrast-type">
												<?php echo string_display_line(plugin_lang_get('tipo_contraste')); ?>
											</label>
											<br />
											<span class="small"><?php echo string_display_line(plugin_lang_get('ayuda_tipo_contraste')); ?></span>
										</th>
										<td>
											<select id="modo-daltonico-contrast-type" name="contrast_type" class="input-sm">
												<?php foreach ($t_types as $t_type) { ?>
												<option value="<?php echo string_attribute($t_type); ?>" <?php check_selected($t_contrast_type, $t_type); ?>>
													<?php echo string_display_line(plugin_lang_get($t_type)); ?>
												</option>
												<?php } ?>
											</select>
										</td>
									</tr>
								</tbody>
							</table>
						</div>
					</div>

					<div class="widget-toolbox padding-8 clearfix">
						<button type="submit" class="btn btn-primary btn-white btn-round">
							<?php echo string_display_line(plugin_lang_get('guardar')); ?>
						</button>
						<a class="btn btn-white btn-round" href="<?php echo string_attribute(helper_mantis_url('manage_plugin_page.php')); ?>">
							<?php echo string_display_line(plugin_lang_get('cancelar')); ?>
						</a>
					</div>
				</div>
			</div>
		</form>
	</div>
</div>

<?php
layout_page_end();
