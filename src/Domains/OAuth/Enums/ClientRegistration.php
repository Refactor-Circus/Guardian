<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Enums;

/**
 * How a client came to Guardian: registered by staff, by itself through
 * dynamic client registration (RFC 7591), by its Client ID Metadata
 * Document (the URL is its client id), or adopted from an existing
 * Passport client.
 */
enum ClientRegistration: string
{
    case Staff = 'staff';
    case Dynamic = 'dynamic';
    case MetadataDocument = 'metadata_document';
    case Adopted = 'adopted';
}
