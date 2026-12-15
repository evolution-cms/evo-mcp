<?php

return [
    'title' => 'eMCP',
    'permissions_group' => 'eMCP',
    'permission_access' => 'Acceso a eMCP',
    'permission_manage' => 'Gestionar servidores MCP',
    'permission_dispatch' => 'Ejecutar tareas MCP asíncronas',
    'menu_tokens' => 'Tokens MCP',
    'errors' => [
        'forbidden' => 'Prohibido',
        'scope_denied' => 'Scope denegado',
        'server_not_found' => 'Servidor no encontrado',
        'invalid_payload' => 'Payload no válido',
    ],
    'menu_settings' => 'Ajustes de MCP',
    'settings' => [
        'title' => 'Ajustes de MCP',
        'intro' => 'Estos interruptores se aplican a todo el sitio y se guardan en :path. Las demás opciones (scopes, límites, listas permitidas) se editan directamente en ese archivo.',
        'save' => 'Guardar ajustes',
        'saved' => 'Ajustes guardados.',
        'error_write' => 'No se pudo guardar :path. Compruebe que el servidor web puede escribir en él.',
        'fields' => [
            'enable' => ['label' => 'Activar eMCP', 'hint' => 'Interruptor general de todos los endpoints MCP.'],
            'mode_internal' => ['label' => 'Endpoint del manager', 'hint' => 'MCP a través de la sesión del manager.'],
            'mode_api' => ['label' => 'Endpoint de API', 'hint' => 'Endpoint autenticado por token para agentes externos.'],
            'require_scopes' => ['label' => 'Exigir scopes del token', 'hint' => 'Cada llamada debe estar cubierta por los scopes de su token.'],
            'enable_write_tools' => ['label' => 'Permitir herramientas de escritura', 'hint' => 'Los agentes pueden crear y modificar documentos y elementos (evo.write.*). El token también necesita el scope mcp:write.'],
            'enable_destructive_tools' => ['label' => 'Permitir herramientas destructivas', 'hint' => 'Los agentes pueden llamar a herramientas de extensiones que eliminan datos. Requiere también las herramientas de escritura; el token también necesita el scope mcp:destructive.'],
            'enable_code_tools' => ['label' => 'Permitir escribir código de backend', 'hint' => 'Los agentes pueden guardar snippets, plugins y vinculaciones de TV que ejecutan código en el servidor (@EVAL, @SELECT, @INCLUDE). Requiere también las herramientas de escritura; el token también necesita el scope mcp:code, y su propietario, un permiso para editar snippets, plugins o módulos.'],
            'enable_extras_mutations' => ['label' => 'Permitir instalar Extras a través de la API', 'hint' => 'Los agentes pueden poner en cola la instalación y desinstalación de Extras del catálogo de Evo (admin/extras/install, admin/extras/uninstall). La instalación requiere también las herramientas de escritura y el scope mcp:write; la desinstalación requiere además las herramientas destructivas y el scope mcp:destructive.'],
            'self_service' => ['label' => 'Página de autoservicio de tokens', 'hint' => 'Los usuarios crean sus propios tokens en el manager.'],
            'rate_limit' => ['label' => 'Límite de peticiones', 'hint' => 'Limita las peticiones por minuto de cada usuario.'],
            'audit' => ['label' => 'Registro de auditoría', 'hint' => 'Registrar cada llamada MCP en el registro de auditoría.'],
            'stream' => ['label' => 'Respuestas en streaming', 'hint' => 'Permitir respuestas en streaming (SSE).'],
        ],
    ],
];
