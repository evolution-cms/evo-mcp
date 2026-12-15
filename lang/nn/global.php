<?php

return [
    'title' => 'eMCP',
    'permissions_group' => 'eMCP',
    'permission_access' => 'Tilgang til eMCP',
    'permission_manage' => 'Handsam MCP-tenarar',
    'permission_dispatch' => 'Køyr asynkrone MCP-oppgåver',
    'menu_tokens' => 'MCP-token',
    'errors' => [
        'forbidden' => 'Forbode',
        'scope_denied' => 'Scope avvist',
        'server_not_found' => 'Fann ikkje tenaren',
        'invalid_payload' => 'Ugyldig payload',
    ],
    'menu_settings' => 'MCP-innstillingar',
    'settings' => [
        'title' => 'MCP-innstillingar',
        'intro' => 'Desse brytarane gjeld for heile nettstaden og blir lagra i :path. Andre innstillingar (scopes, grenser, lister over tillatne) redigerer du direkte i fila.',
        'save' => 'Lagre innstillingar',
        'saved' => 'Innstillingane er lagra.',
        'error_write' => 'Klarte ikkje å lagre :path. Sjekk at webtenaren kan skrive til fila.',
        'fields' => [
            'enable' => ['label' => 'Slå på eMCP', 'hint' => 'Hovudbrytar for alle MCP-endepunkt.'],
            'mode_internal' => ['label' => 'Manager-endepunkt', 'hint' => 'MCP via manager-økta.'],
            'mode_api' => ['label' => 'API-endepunkt', 'hint' => 'Endepunkt med token-autentisering for eksterne agentar.'],
            'require_scopes' => ['label' => 'Krev token-scopes', 'hint' => 'Kvart kall må vere dekt av scopane til tokenet.'],
            'enable_write_tools' => ['label' => 'Tillat skriveverktøy', 'hint' => 'Agentar kan opprette og endre dokument og element (evo.write.*). Tokenet treng òg scopet mcp:write.'],
            'enable_destructive_tools' => ['label' => 'Tillat destruktive verktøy', 'hint' => 'Agentar kan kalle utvidingsverktøy som slettar data. Krev òg skriveverktøy; tokenet treng òg scopet mcp:destructive.'],
            'enable_code_tools' => ['label' => 'Tillat skriving av backend-kode', 'hint' => 'Agentar kan lagre snippets, plugins og TV-bindingar som køyrer kode på serveren (@EVAL, @SELECT, @INCLUDE). Krev òg skriveverktøy; tokenet treng òg scopet mcp:code, og eigaren løyve til å redigere snippets, plugins eller modular.'],
            'enable_extras_mutations' => ['label' => 'Tillat installering av Extras via API-et', 'hint' => 'Agentar kan setje installering og avinstallering av Extras frå Evo-katalogen i kø (admin/extras/install, admin/extras/uninstall). Installering krev òg skriveverktøy og scopet mcp:write; avinstallering krev i tillegg destruktive verktøy og scopet mcp:destructive.'],
            'self_service' => ['label' => 'Sjølvbeteningsside for token', 'hint' => 'Brukarar lagar sine eigne token i manageren.'],
            'rate_limit' => ['label' => 'Avgrensing av førespurnader', 'hint' => 'Avgrensar talet på førespurnader per minutt for kvar brukar.'],
            'audit' => ['label' => 'Revisjonslogg', 'hint' => 'Registrer kvart MCP-kall i revisjonsloggen.'],
            'stream' => ['label' => 'Straumde svar', 'hint' => 'Tillat straumde (SSE) svar.'],
        ],
    ],
];
