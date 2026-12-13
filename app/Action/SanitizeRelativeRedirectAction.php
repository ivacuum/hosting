<?php

namespace App\Action;

use Uri\WhatWg\Url;

class SanitizeRelativeRedirectAction
{
    private const string CONTROL_CHARS = '/[\x00-\x1F\x7F]/';
    private const string SENTINEL_ORIGIN = 'http://local.invalid';

    public function execute(mixed $url): string|null
    {
        if (!is_string($url)) {
            return null;
        }

        if (!str_starts_with($url, '/') || str_starts_with($url, '//') || str_starts_with($url, '/\\')) {
            return null;
        }

        if (preg_match(self::CONTROL_CHARS, $url) === 1) {
            return null;
        }

        $base = new Url(self::SENTINEL_ORIGIN);
        $parsed = Url::parse($url, $base);

        if (
            $parsed === null
            || $parsed->getScheme() !== $base->getScheme()
            || $parsed->getAsciiHost() !== $base->getAsciiHost()
            || $parsed->getPort() !== $base->getPort()
        ) {
            return null;
        }

        $path = $parsed->getPath();

        if (!str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return null;
        }

        $query = $parsed->getQuery();
        $fragment = $parsed->getFragment();

        return $path
            . ($query !== null ? '?' . $query : '')
            . ($fragment !== null ? '#' . $fragment : '');
    }
}
