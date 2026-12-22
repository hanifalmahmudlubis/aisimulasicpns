<?php

namespace Database\Seeders\Support;

/**
 * Pembangun SVG untuk soal TIU figural. Semua bentuk digambar dalam sel 100x100 berpusat di (50, 50).
 * Isian hanya putih, abu, hitam, atau arsiran agar tidak bergantung pada kemampuan membedakan warna.
 */
final class Figure
{
    public const BLACK = '#16213E';

    public const GREY = '#AAB3C8';

    public const WHITE = '#FFFFFF';

    public const HATCH = 'url(#arsir)';

    private const HATCH_DEF = '<defs><pattern id="arsir" width="8" height="8" patternUnits="userSpaceOnUse" patternTransform="rotate(45)">'
        .'<rect width="8" height="8" fill="#FFFFFF"/><rect width="3" height="8" fill="#16213E"/></pattern></defs>';

    // Bentuk

    public static function circle(float $x, float $y, float $r, string $fill = self::WHITE): string
    {
        return "<circle cx=\"$x\" cy=\"$y\" r=\"$r\" fill=\"$fill\"/>";
    }

    public static function dot(float $x, float $y): string
    {
        return self::circle($x, $y, 5, self::BLACK);
    }

    /** Persegi panjang dengan pusat (x, y). */
    public static function rect(float $x, float $y, float $w, float $h, string $fill = self::WHITE): string
    {
        return '<rect x="'.($x - $w / 2).'" y="'.($y - $h / 2)."\" width=\"$w\" height=\"$h\" fill=\"$fill\"/>";
    }

    public static function square(float $x, float $y, float $side, string $fill = self::WHITE): string
    {
        return self::rect($x, $y, $side, $side, $fill);
    }

    public static function polygon(string $points, string $fill = self::WHITE): string
    {
        return "<polygon points=\"$points\" fill=\"$fill\"/>";
    }

    /** Segitiga sama sisi menghadap ke atas, r = jarak pusat ke titik sudut. */
    public static function triangle(float $x, float $y, float $r, string $fill = self::WHITE): string
    {
        $half = round($r * 0.866, 1);
        $base = $y + $r / 2;

        return self::polygon("$x,".($y - $r).' '.($x + $half).",$base ".($x - $half).",$base", $fill);
    }

    public static function line(float $x1, float $y1, float $x2, float $y2): string
    {
        return "<line x1=\"$x1\" y1=\"$y1\" x2=\"$x2\" y2=\"$y2\"/>";
    }

    /** Panah menghadap ke atas dengan pusat (x, y). */
    public static function arrow(float $x, float $y, float $length): string
    {
        $top = $y - $length / 2;

        return self::line($x, $y + $length / 2, $x, $top + 8)
            .self::polygon("$x,$top ".($x + 10).','.($top + 16).' '.($x - 10).','.($top + 16), self::BLACK);
    }

    /** Sebaris n bentuk yang rata tengah; $draw menerima koordinat x tiap bentuk. */
    public static function row(int $n, callable $draw, float $gap = 15): string
    {
        return implode('', array_map(fn (int $i) => $draw(50 + ($i - ($n - 1) / 2) * $gap), $n ? range(0, $n - 1) : []));
    }

    /** Kisi 3x3; $black berisi nomor kotak hitam, 0 = kiri atas sampai 8 = kanan bawah. */
    public static function grid(array $black = []): string
    {
        $cells = array_map(fn (int $i) => self::square(18 + $i % 3 * 32, 18 + intdiv($i, 3) * 32, 32, self::BLACK), $black);

        return implode('', $cells).self::line(34, 2, 34, 98).self::line(66, 2, 66, 98).self::line(2, 34, 98, 34).self::line(2, 66, 98, 66);
    }

    // Transformasi

    /** Putar searah jarum jam. */
    public static function rotate(string $shape, float $degrees, float $x = 50, float $y = 50): string
    {
        return "<g transform=\"rotate($degrees $x $y)\">$shape</g>";
    }

    /** Cermin kiri-kanan. */
    public static function mirror(string $shape): string
    {
        return "<g transform=\"translate(100 0) scale(-1 1)\">$shape</g>";
    }

    /** Cermin atas-bawah. */
    public static function flip(string $shape): string
    {
        return "<g transform=\"translate(0 100) scale(1 -1)\">$shape</g>";
    }

    // Penyusun gambar jadi

    public static function option(string $shape): string
    {
        return self::svg(100, 100, self::cell(0, 0, $shape));
    }

    /** Deret kotak yang ditutup kotak "?". */
    public static function series(array $shapes): string
    {
        $cells = '';
        foreach ([...$shapes, self::symbol('?')] as $i => $shape) {
            $cells .= self::cell(8 + $i * 116, 8, $shape);
        }

        return self::svg(116 * (count($shapes) + 1), 116, $cells);
    }

    /** gambar1 : gambar2 = gambar3 : ? */
    public static function analogy(string $first, string $second, string $third): string
    {
        $parts = self::cell(8, 8, $first).self::place(108, 8, self::symbol(':', 20))
            .self::cell(148, 8, $second).self::place(248, 8, self::symbol('=', 20))
            .self::cell(288, 8, $third).self::place(388, 8, self::symbol(':', 20))
            .self::cell(428, 8, self::symbol('?'));

        return self::svg(536, 116, $parts);
    }

    /** Matriks 3x3 dari 8 gambar, dibaca per baris; kotak kanan bawah berisi "?". */
    public static function matrix(array $shapes): string
    {
        $cells = '';
        foreach ([...$shapes, self::symbol('?')] as $i => $shape) {
            $cells .= self::cell(8 + $i % 3 * 112, 8 + intdiv($i, 3) * 112, $shape);
        }

        return self::svg(340, 340, $cells);
    }

    private static function symbol(string $text, float $x = 50): string
    {
        return "<text x=\"$x\" y=\"66\" font-family=\"Arial, sans-serif\" font-size=\"46\" font-weight=\"bold\" text-anchor=\"middle\" fill=\"".self::BLACK."\" stroke=\"none\">$text</text>";
    }

    private static function cell(float $x, float $y, string $shape): string
    {
        return self::place($x, $y, $shape.self::rect(50, 50, 97, 97, 'none'));
    }

    private static function place(float $x, float $y, string $shape): string
    {
        return "<g transform=\"translate($x $y)\">$shape</g>";
    }

    private static function svg(int $width, int $height, string $body): string
    {
        $defs = str_contains($body, self::HATCH) ? self::HATCH_DEF : '';

        return "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 $width $height\" width=\"$width\" height=\"$height\">$defs"
            ."<rect width=\"$width\" height=\"$height\" fill=\"#FFFFFF\"/>"
            .'<g stroke="'.self::BLACK."\" stroke-width=\"3\" stroke-linecap=\"round\" stroke-linejoin=\"round\" fill=\"none\">$body</g></svg>";
    }
}
