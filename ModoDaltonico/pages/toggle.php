<?php
/**
 * Modo Daltónico - Handler CSRF del botón flotante.
 *
 * Recibe el parámetro "activo" ('on' | 'off'), valida el token CSRF y
 * responde JSON {ok: true|false}. El estado NO se persiste en el servidor:
 * la persistencia es exclusiva del localStorage del navegador (RF8).
 * Devuelve un token nuevo para la siguiente llamada.
 *
 * @package ModoDaltonico
 */

require_api('form_api.php');
require_api('gpc_api.php');

$t_form_name = 'plugin_ModoDaltonico_toggle';

/**
 * Emite la respuesta JSON y termina.
 *
 * @param array   $p_data   Datos a serializar.
 * @param integer $p_status Código HTTP.
 * @return void
 */
function modo_daltonico_json_response(array $p_data, $p_status = 200)
{
	http_response_code($p_status);
	header('Content-Type: application/json; charset=utf-8');
	header('Cache-Control: no-store');
	echo json_encode($p_data);
	exit;
}

if ('POST' !== strtoupper($_SERVER['REQUEST_METHOD'])) {
	modo_daltonico_json_response(array('ok' => false), 405);
}

if (ON != plugin_config_get('enabled')) {
	modo_daltonico_json_response(array('ok' => false), 403);
}

$f_activo = gpc_get_string('activo', '');
if (!in_array($f_activo, array('on', 'off'), true)) {
	modo_daltonico_json_response(array('ok' => false), 400);
}

/* Lanza un error de MantisBT si el token no es válido. */
form_security_validate($t_form_name);
form_security_purge($t_form_name);

modo_daltonico_json_response(array(
	'ok' => true,
	'activo' => $f_activo,
	'token' => form_security_token($t_form_name),
));
