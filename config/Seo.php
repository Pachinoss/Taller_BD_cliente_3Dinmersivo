<?php

final class Seo {
    private const PAGES = [
        'home' => ['Taller mecánico en Moraleja de Enmedio | JADRIAN Motor Performance', 'Mantenimiento, reparación y diagnóstico electrónico de coches en Moraleja de Enmedio (Madrid). Solicita cita online o llama al 919 515 580.', ''],
        'servicios' => ['Servicios de taller mecánico en Moraleja de Enmedio | JADRIAN', 'Consulta los servicios de mantenimiento, reparación mecánica y diagnóstico electrónico para coches en JADRIAN Motor Performance, Moraleja de Enmedio.', 'servicios'],
        'cita' => ['Pedir cita en el taller | JADRIAN Motor Performance', 'Solicita una cita para mantenimiento, reparación o diagnóstico de tu coche en Moraleja de Enmedio. Elige el problema y una fecha preferida.', 'cita'],
        'contacto' => ['Contacto y ubicación del taller | JADRIAN Motor Performance', 'Contacta con JADRIAN Motor Performance en Avenida Fuenlabrada 34, Nave 33, Moraleja de Enmedio. Teléfono: 919 515 580.', 'contacto'],
        'faq' => ['Preguntas frecuentes sobre citas y diagnóstico | JADRIAN Motor Performance', 'Respuestas sobre citas, vehículos, códigos DTC, diagnóstico y contacto con el taller de Moraleja de Enmedio.', 'faq'],
        'privacidad' => ['Política de privacidad | JADRIAN Motor Performance', 'Consulta cómo tratamos los datos de tu cuenta, vehículos, citas y consultas, y cómo ejercer tus derechos.', 'privacidad'],
        'cookies' => ['Política de cookies | JADRIAN Motor Performance', 'Información sobre la cookie técnica de sesión utilizada por la web y cómo gestionarla en tu navegador.', 'cookies'],
        'proteccion-datos' => ['Protección de datos | JADRIAN Motor Performance', 'Información sobre el tratamiento de datos en cuentas, citas y formularios del taller.', 'proteccion-datos'],
        'terminos' => ['Términos y condiciones | JADRIAN Motor Performance', 'Condiciones de uso de la web y de las solicitudes de cita para servicios del taller.', 'terminos'],
        'reembolsos' => ['Cancelaciones y reembolsos | JADRIAN Motor Performance', 'Información sobre cancelación de citas, presupuestos y posibles reembolsos de servicios del taller.', 'reembolsos'],
        'aviso-legal' => ['Aviso legal | JADRIAN Motor Performance', 'Datos del titular e información legal de la web de JADRIAN Motor Performance.', 'aviso-legal'],
    ];

    public static function page(string $action): array {
        return self::PAGES[$action === '' ? 'home' : $action] ?? ['', '', ''];
    }

    public static function publicOrigin(): ?string {
        if (strtolower((string) Environment::get('APP_ENV', 'local')) !== 'production') return null;
        $origin = rtrim((string) Environment::get('APP_PUBLIC_URL', ''), '/');
        if (!preg_match('~^https://[a-z0-9.-]+(?::[0-9]{1,5})?$~i', $origin)) return null;
        $parts = parse_url($origin);
        if (!$parts || empty($parts['host'])) return null;
        $requestHost = strtolower(explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0]);
        if ($requestHost !== strtolower($parts['host'])) return null;
        return $origin;
    }

    public static function url(string $path = ''): ?string {
        $origin = self::publicOrigin();
        return $origin === null ? null : $origin . app_url($path);
    }

    public static function isIndexable(string $action): bool {
        return array_key_exists($action === '' ? 'home' : $action, self::PAGES) && self::publicOrigin() !== null;
    }

    public static function sitemapPaths(): array {
        return array_map(static fn(array $page): string => $page[2], self::PAGES);
    }

    public static function businessJsonLd(): ?string {
        $url = self::url();
        if ($url === null) return null;
        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'AutoRepair',
            '@id' => $url . '#taller',
            'name' => 'JADRIAN MOTOR PERFORMANCE',
            'legalName' => 'JADRIAN MOTOR PERFORMANCE',
            'taxID' => 'B93828846',
            'url' => $url,
            'telephone' => '+34919515580',
            'email' => 'motorperformancemp@icloud.com',
            'openingHoursSpecification' => [
                ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'], 'opens' => '09:30', 'closes' => '14:00'],
                ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'], 'opens' => '16:00', 'closes' => '18:00'],
            ],
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => 'Avenida Fuenlabrada 34, Nave 33',
                'addressLocality' => 'Moraleja de Enmedio',
                'addressRegion' => 'Madrid',
                'addressCountry' => 'ES',
            ],
            'sameAs' => [
                'https://www.tiktok.com/@jadrian.naranjo',
                'https://www.facebook.com/jaimeadrian.naranjoanchundia',
                'https://www.instagram.com/jadrian.motor',
            ],
        ];
        return json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
    }
}
