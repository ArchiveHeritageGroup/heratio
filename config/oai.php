<?php

/**
 * OAI-PMH provider settings.
 *
 * repository_identifier is the domain-name part of every OAI identifier
 * (oai:{repository_identifier}:{local id}) and of the oai-identifier block in
 * Identify. Harvesters key their stored records on it, so it must not change
 * from one request to the next. It used to fall back to the request Host
 * header, which changed with the name or IP address a harvester used.
 *
 * Order: the OAI setting saved in Settings (oai_repository_identifier), then
 * OAI_REPOSITORY_IDENTIFIER, then the host of APP_URL.
 */
return [
    'repository_identifier' => env('OAI_REPOSITORY_IDENTIFIER')
        ?: (parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST) ?: 'localhost'),
];
