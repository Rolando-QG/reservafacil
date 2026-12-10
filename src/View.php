<?php
declare(strict_types=1);

/** Capa de presentación: renderiza una vista dentro del layout maestro. */
final class View
{
    /** @var array<string,mixed> Variables disponibles en todas las vistas. */
    private static array $globals = [];

    public static function share(string $key, mixed $value): void
    {
        self::$globals[$key] = $value;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::$globals[$key] ?? $default;
    }

    /** Pinta los mensajes flash (éxito / error / info). */
    public static function obtenerFlashes(array $flashes): string
    {
        $html = '';
        foreach ($flashes as $f) {
            $tipo = in_array($f['type'], ['success', 'error', 'info'], true) ? $f['type'] : 'info';
            $html .= sprintf(
                '<div class="toast toast-%s" role="status"><span class="toast-dot"></span>%s' .
                '<button class="toast-x" type="button" aria-label="Cerrar">×</button></div>',
                $tipo,
                e($f['message'])
            );
        }
        return $html === '' ? '' : '<div class="toast-stack">' . $html . '</div>';
    }

    /**
     * Renderiza views/{template}.php dentro de views/layout.php.
     * Uso: View::render('admin/servicios', ['titulo' => 'Servicios']);
     */
    public static function render(string $template, array $vars = []): void
    {
        $archivo = __DIR__ . '/../views/' . $template . '.php';
        if (!is_file($archivo)) {
            throw new RuntimeException("Vista no encontrada: $template");
        }

        $vars = array_merge(self::$globals, $vars);

        // Contenido de la vista
        extract($vars, EXTR_SKIP);
        ob_start();
        require $archivo;
        $contenido = ob_get_clean();

        // Layout maestro
        require __DIR__ . '/../views/layout.php';
    }
}
