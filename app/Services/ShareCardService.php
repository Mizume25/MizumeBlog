<?php

namespace App\Services;

use App\Models\Media;
use App\Support\ShareCard;
use GdImage;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Dibuja la card de 1200 × 630 que enseñan las redes al compartir un enlace, y la guarda hasta que cambien sus datos.
 *
 * Se dibuja al doble de tamaño y se reduce al final: GD no suaviza las esquinas redondeadas.
 * Todas las medidas de esta clase son de la card final.
 */
class ShareCardService
{
    public const int WIDTH = 1200;
    public const int HEIGHT = 630;

    /** Subirlo al cambiar el diseño: las guardadas dejan de valer */
    private const int DESIGN = 1;

    private const int SCALE = 2;

    /** Abrir una imagen ocupa 4 bytes por píxel: por encima, la tortuga antes que quedarse sin memoria */
    private const int MAX_PIXELS = 16_000_000;
    private const int QUALITY = 86;

    private const int PANEL = 40;
    private const int IMAGE_LEFT = 80;
    private const int IMAGE_TOP = 80;
    private const int IMAGE_WIDTH = 320;
    private const int IMAGE_HEIGHT = 470;
    private const int TEXT_LEFT = 450;
    private const int TEXT_WIDTH = 660;

    /** Tamaños del título, del mayor al menor: se usa el primero con el que cabe */
    private const array TITLE_SIZES = [68, 58, 50, 44];
    private const int TITLE_HEIGHT = 250;

    /** Colores del tema claro (resources/css/app.css) */
    private const array BACKGROUND_TOP = [119, 78, 34];
    private const array BACKGROUND_BOTTOM = [44, 29, 20];
    private const array PANEL_COLOR = [243, 229, 170];
    private const array TEXT = [40, 27, 20];
    private const array ACCENT = [119, 78, 34];

    /** Ruta del JPEG. Lo dibuja si no está hecho, y borra la versión anterior */
    public function path(ShareCard $card): string
    {
        $folder = config('content.share_cards');
        $prefix = $folder . DIRECTORY_SEPARATOR . "{$card->type}-{$card->id}-" . app()->getLocale() . '-';
        $path = $prefix . self::DESIGN . "-{$card->version()}.jpg";

        if (! is_file($path)) {
            $jpeg = $this->draw($card);

            File::ensureDirectoryExists($folder);
            File::delete(File::glob($prefix . '*.jpg'));
            // Con cambio de nombre al final: otra petición no puede leer un archivo a medias
            File::replace($path, $jpeg);
        }

        return $path;
    }

    private function draw(ShareCard $card): string
    {
        $canvas = imagecreatetruecolor(self::WIDTH * self::SCALE, self::HEIGHT * self::SCALE);

        $this->background($canvas);
        $this->image($canvas, $card->image);
        $this->texts($canvas, $card);

        $final = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imagecopyresampled($final, $canvas, 0, 0, 0, 0, self::WIDTH, self::HEIGHT, self::WIDTH * self::SCALE, self::HEIGHT * self::SCALE);

        ob_start();
        imagejpeg($final, null, self::QUALITY);

        return ob_get_clean() ?: throw new RuntimeException('No se pudo crear la card.');
    }

    // --- Fondo ---

    private function background(GdImage $canvas): void
    {
        $height = self::HEIGHT * self::SCALE;

        for ($y = 0; $y < $height; $y++) {
            $color = array_map(
                fn(int $top, int $bottom) => (int) round($top + ($bottom - $top) * $y / $height),
                self::BACKGROUND_TOP,
                self::BACKGROUND_BOTTOM,
            );
            imageline($canvas, 0, $y, self::WIDTH * self::SCALE, $y, $this->color($canvas, $color));
        }

        [$left, $top] = [self::PANEL * self::SCALE, self::PANEL * self::SCALE];
        [$right, $bottom] = [(self::WIDTH - self::PANEL) * self::SCALE, (self::HEIGHT - self::PANEL) * self::SCALE];
        $radius = 28 * self::SCALE;
        $panel = $this->color($canvas, self::PANEL_COLOR);

        imagefilledrectangle($canvas, $left + $radius, $top, $right - $radius, $bottom, $panel);
        imagefilledrectangle($canvas, $left, $top + $radius, $right, $bottom - $radius, $panel);
        foreach ([[$left + $radius, $top + $radius], [$right - $radius, $top + $radius], [$left + $radius, $bottom - $radius], [$right - $radius, $bottom - $radius]] as [$x, $y]) {
            imagefilledellipse($canvas, $x, $y, $radius * 2, $radius * 2, $panel);
        }
    }

    // --- Imagen ---

    private function image(GdImage $canvas, ?Media $media): void
    {
        $image = $media ? $this->load($media) : null;
        $isOwn = $image !== null;
        $image ??= imagecreatefrompng(public_path('IMG/IconApp.png'));

        [$width, $height] = [imagesx($image), imagesy($image)];
        $scale = min(self::IMAGE_WIDTH / $width, self::IMAGE_HEIGHT / $height) * self::SCALE;
        [$w, $h] = [max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale))];
        $x = self::IMAGE_LEFT * self::SCALE + intdiv(self::IMAGE_WIDTH * self::SCALE - $w, 2);
        $y = self::IMAGE_TOP * self::SCALE + intdiv(self::IMAGE_HEIGHT * self::SCALE - $h, 2);

        imagecopyresampled($canvas, $image, $x, $y, 0, 0, $w, $h, $width, $height);

        if ($isOwn) {
            $this->roundCorners($canvas, $x, $y, $w, $h, 16 * self::SCALE);
        }
    }

    private function load(Media $media): ?GdImage
    {
        $contents = Storage::disk($media->disk)->get($media->getPathRelativeToRoot());

        $size = $contents ? @getimagesizefromstring($contents) : false;

        return $size && $size[0] * $size[1] <= self::MAX_PIXELS ? (@imagecreatefromstring($contents) ?: null) : null;
    }

    private function roundCorners(GdImage $canvas, int $x, int $y, int $width, int $height, int $radius): void
    {
        $panel = $this->color($canvas, self::PANEL_COLOR);
        $radius = min($radius, intdiv($width, 2), intdiv($height, 2));

        for ($i = 0; $i < $radius; $i++) {
            $inset = (int) round($radius - sqrt($radius ** 2 - ($radius - $i) ** 2));

            if ($inset < 1) {
                continue;
            }

            foreach ([$y + $i, $y + $height - 1 - $i] as $row) {
                imageline($canvas, $x, $row, $x + $inset - 1, $row, $panel);
                imageline($canvas, $x + $width - $inset, $row, $x + $width - 1, $row, $panel);
            }
        }
    }

    // --- Textos ---

    private function texts(GdImage $canvas, ShareCard $card): void
    {
        $title = $this->printable($card->title) ?: config('app.name');
        [$size, $lines] = $this->fitTitle($title);
        $lineHeight = (int) round($size * 1.22);

        $label = Str::upper($this->printable($card->label));
        $byline = $this->printable((string) $card->byline);

        // Bloque centrado en vertical sobre el pie
        $height = 50 + count($lines) * $lineHeight + ($byline === '' ? 0 : 62);
        $y = 85 + intdiv(400 - $height, 2);

        $this->write($canvas, $this->ellipsis($label, 24, true), 24, $y + 24, self::ACCENT, true);
        $y += 50;

        foreach ($lines as $line) {
            $this->write($canvas, $line, $size, $y + $size, self::TEXT, true);
            $y += $lineHeight;
        }

        if ($byline !== '') {
            $this->write($canvas, $this->ellipsis($byline, 30), 30, $y + 50, self::TEXT);
        }

        // Pie: el sitio
        $color = $this->color($canvas, self::ACCENT);
        imagefilledrectangle($canvas, self::TEXT_LEFT * self::SCALE, 500 * self::SCALE, (self::TEXT_LEFT + self::TEXT_WIDTH) * self::SCALE, 502 * self::SCALE, $color);

        $host = (string) parse_url(config('app.url'), PHP_URL_HOST);
        $this->write($canvas, $this->ellipsis(config('app.name') . ($host ? "  ·  {$host}" : ''), 24, true), 24, 543, self::ACCENT, true);
    }

    /**
     * Mayor tamaño con el que el título cabe en su hueco. Si no cabe ni con el menor, se corta con «…».
     *
     * @return array{0: int, 1: string[]}
     */
    private function fitTitle(string $title): array
    {
        foreach (self::TITLE_SIZES as $size) {
            $lines = $this->wrap($title, $size);
            $max = intdiv(self::TITLE_HEIGHT, (int) round($size * 1.22));

            if (count($lines) <= $max && max(array_map(fn(string $line) => $this->width($line, $size, true), $lines)) <= self::TEXT_WIDTH) {
                return [$size, $lines];
            }
        }

        // Lo que sobra, en la última línea: ellipsis() la corta donde deje de caber
        $last = implode(' ', array_slice($lines, $max - 1));
        $lines = [...array_slice($lines, 0, $max - 1), $last];

        return [$size, array_map(fn(string $line) => $this->ellipsis($line, $size, true), $lines)];
    }

    /** @return string[] */
    private function wrap(string $text, int $size): array
    {
        $lines = [];
        $line = '';

        foreach (explode(' ', $text) as $word) {
            $next = $line === '' ? $word : "{$line} {$word}";

            if ($line !== '' && $this->width($next, $size, true) > self::TEXT_WIDTH) {
                $lines[] = $line;
                $line = $word;
            } else {
                $line = $next;
            }
        }

        return [...$lines, $line];
    }

    private function ellipsis(string $text, int $size, bool $bold = false): string
    {
        // Un texto enorme no se mide letra a letra
        $text = mb_substr($text, 0, 200);

        if ($this->width($text, $size, $bold) <= self::TEXT_WIDTH) {
            return $text;
        }

        while ($text !== '' && $this->width("{$text}…", $size, $bold) > self::TEXT_WIDTH) {
            $text = mb_substr($text, 0, -1);
        }

        return rtrim($text, ' ,.;:') . '…';
    }

    /** Lexend solo tiene letras latinas: lo demás (japonés, emojis) saldría como cuadrados */
    private function printable(string $text): string
    {
        $text = preg_replace('/[^\x{20}-\x{7E}\x{A0}-\x{24F}\x{1E00}-\x{1EFF}\x{2010}-\x{2027}\x{20AC}]/u', ' ', $text) ?? '';

        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }

    /** @param int $baseline Altura de la línea base */
    private function write(GdImage $canvas, string $text, int $size, int $baseline, array $color, bool $bold = false): void
    {
        imagettftext($canvas, $this->points($size) * self::SCALE, 0, self::TEXT_LEFT * self::SCALE, $baseline * self::SCALE, $this->color($canvas, $color), $this->font($bold), $text);
    }

    private function width(string $text, int $size, bool $bold = false): int
    {
        $box = imagettfbbox($this->points($size), 0, $this->font($bold), $text);

        return $box[2] - $box[0];
    }

    private function points(int $pixels): float
    {
        return $pixels * 0.75;
    }

    private function font(bool $bold): string
    {
        return resource_path('fonts/lexend/Lexend-' . ($bold ? 'Bold' : 'Regular') . '.ttf');
    }

    /** @param int[] $rgb */
    private function color(GdImage $canvas, array $rgb): int
    {
        return imagecolorallocate($canvas, ...$rgb);
    }
}
