<?php

namespace Tests\Support;

/**
 * Small files for the photo tests: files that only carry the name of a picture, and the way a phone's HEIC photo
 * begins (a HEIC picture cannot be made here, and the system reads only its beginning).
 */
final class Samples
{
    /** A web page with script in it. */
    public const PAGE = '<!doctype html><html><body><script>document.title = "x"</script></body></html>';

    /** A drawing (SVG) with script in it: a browser runs it when the drawing is opened by itself. */
    public const DRAWING = '<svg xmlns="http://www.w3.org/2000/svg"><script>document.title = "x"</script></svg>';

    /** The first box of a HEIC file names its format: «ftyp», then «heic» and the formats it also follows. */
    public static function heic(string $brand = 'heic'): string
    {
        return "\0\0\0\x18ftyp".$brand."\0\0\0\0mif1heic".str_repeat("\0", 64);
    }
}
