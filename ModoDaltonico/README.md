# Modo Daltónico — Plugin para MantisBT

## Español

### Archivos

| Ruta | Contenido |
|------|-----------|
| `ModoDaltonico.php` | Clase `ModoDaltonicoPlugin`: `register()`, `config()`, `events()`, `hooks()`, `install()`, `uninstall()`. Hooks a `EVENT_MENU_MAIN` (enlace a configuración) y `EVENT_LAYOUT_RESOURCES` (CSS, JS y configuración del cliente en un `<meta>`). |
| `pages/config.php` | Configuración global (administradores): activación del plugin, estado inicial y tipo de contraste. Formulario con CSRF. |
| `pages/toggle.php` | Handler CSRF del botón flotante. Recibe `activo=on|off` por POST y responde `{"ok": true|false}`. No guarda nada en el servidor. |
| `files/modoDaltonico.css` | Variables CSS, filtros de corrección, widget flotante `.md-toggle`, indicador, impresión. |
| `files/modoDaltonico.js` | Lee `window.ModoDaltonicoConfig`, aplica el modo, persiste en `localStorage`, sincroniza pestañas. |
| `lang/strings_english.txt` / `lang/strings_spanish.txt` | Textos con prefijo `$s_plugin_ModoDaltonico_*`. |

### Variables

| Clave | Dónde | Valores | Por defecto |
|-------|-------|---------|-------------|
| `enabled` | `plugin_config` (servidor) | `ON` / `OFF` | `ON` |
| `default_active` | `plugin_config` (servidor) | `ON` / `OFF` | `OFF` |
| `contrast_type` | `plugin_config` (servidor) | `protanopia` / `deuteranopia` / `tritanopia` | `protanopia` |
| `md_active` | `localStorage` (navegador) | `'1'` / `'0'` | valor de `default_active` |
| `md_type` | `localStorage` (navegador) | tipo de contraste | valor de `contrast_type` |

### Instalación

1. Copiar la carpeta `ModoDaltonico` en `<mantis>/plugins/`.
2. Ingresar como administrador → **Administración → Complementos** (Manage → Manage Plugins).
3. En *Complementos disponibles*, pulsar **Instalar** junto a *Modo Daltónico*.

### Configuración

- En *Complementos instalados*, pulsar el nombre **Modo Daltónico**, o usar el enlace **Modo Daltónico** del menú lateral (solo administradores).
- Opciones: *Activación del plugin* (Activar/Desactivar), *Estado inicial del modo* y *Tipo de contraste por defecto*.

### Uso

- Abajo a la derecha aparece el widget flotante:
  - **Botón** para encender/apagar el modo (`aria-pressed` indica el estado).
  - **Combo** para elegir Protanopia, Deuteranopia o Tritanopia; el cambio se ve al instante.
  - **Indicador** "Activo · tipo" visible mientras el modo está encendido.
- La elección se recuerda en el navegador (entre pestañas y sesiones) sin cookies.
- El filtro redistribuye los colores conflictivos; blancos, negros y grises no cambian, así que el texto mantiene su contraste.

### Compatibilidad

MantisBT 2.0 o superior. Google Chrome, Microsoft Edge y Safari en sus versiones recientes.
Si el CSS o el JS no cargan, la página se muestra con sus colores originales (fallback seguro).

### Personalización

El tema puede sobrescribir las variables `--md-*` (posición, colores del widget, `z-index`, espacio reservado) sin editar el plugin.

---

## English

### Installation

1. Copy the `ModoDaltonico` folder into `<mantis>/plugins/`.
2. Log in as administrator → **Manage → Manage Plugins**.
3. Under *Available Plugins*, click **Install** next to *Color Blind Mode*.

### Configuration

- In *Installed Plugins*, click the **Color Blind Mode** name, or use the **Color Blind Mode** link in the sidebar (administrators only).
- Options: *Plugin activation* (Enable/Disable), *Initial state of the mode*, *Default contrast type*.

### Usage

- A floating widget appears at the bottom right:
  - **Button** to turn the mode on/off (`aria-pressed` reflects the state).
  - **Dropdown** to pick Protanopia, Deuteranopia or Tritanopia; applied immediately.
  - **Indicator** "Active · type" shown while the mode is on.
- The choice is stored in the browser (`localStorage`), across tabs and sessions, with no cookies.

### Compatibility

MantisBT 2.0+. Latest Google Chrome, Microsoft Edge and Safari.
If CSS or JS fail to load, pages keep their original colors (safe fallback).
