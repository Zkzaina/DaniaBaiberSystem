<?php

namespace App\Support\Printing;

use App\Models\Branch;
use App\Support\AmmanTime;
use App\Support\SystemEnvironment;
use HeadlessChromium\BrowserFactory;
use RuntimeException;

/**
 * CMP-12: turns a PrintDocument into the A4 page, a PDF and a PNG.
 * PDF and PNG are made by headless Chrome from the same page the preview shows (team decision, EN-01d),
 * so Arabic, the fonts and the logo come out as on screen. Chrome must be installed on the server:
 * CHROME_PATH in .env, or Chrome, Edge or Chromium in their usual place (docs/SETUP.md).
 */
class Printer
{
    /** The whole page as HTML. */
    public function html(PrintDocument $doc): string
    {
        return view($doc->letterhead ? 'print.page' : 'print.sheet', [
            'doc' => $doc,
            'branch' => $doc->branch ?? Branch::orderBy('sort')->first(),
            'logo' => self::logo(),
            'issued' => AmmanTime::dateTime(now()),
        ])->render();
    }

    /** The logo inside the page itself: Chrome gets the page as text, with no address to load files from. */
    public static function logo(): string
    {
        return 'data:image/jpeg;base64,'.base64_encode((string) file_get_contents(public_path('img/logo.jpg')));
    }

    public function pdf(PrintDocument $doc): string
    {
        return $this->withPage($doc, fn ($page) => $page->pdf([
            'printBackground' => true,
            'preferCSSPageSize' => true,
            'landscape' => $doc->landscape,
        ])->getRawBinary(60000));
    }

    /** One image of the whole sheet, for reports (CMP-12 «حفظ صورة»). */
    public function png(PrintDocument $doc): string
    {
        return $this->withPage($doc, function ($page) use ($doc) {
            // The window becomes exactly the sheet, at twice the size so the text stays sharp on a phone.
            $width = $doc->landscape ? 1123 : 794;
            $size = fn () => (int) ceil($page->evaluate('document.querySelector(".a4").getBoundingClientRect().height')->getReturnValue(5000));
            $metrics = fn (int $h) => $page->setDeviceMetricsOverride(['width' => $width, 'height' => $h, 'deviceScaleFactor' => 2, 'mobile' => false])->await();
            $metrics($size());
            $metrics($size()); // once more, in case the new width moved the text

            return $page->screenshot(['format' => 'png'])->getRawBinary(60000);
        });
    }

    private function withPage(PrintDocument $doc, \Closure $make): string
    {
        $browser = (new BrowserFactory($this->chrome()))->createBrowser([
            'headless' => true,
            'noSandbox' => true,
            'windowSize' => $doc->landscape ? [1123, 794] : [794, 1123],
            'startupTimeout' => 30,
            'envVariables' => SystemEnvironment::variables() ?: null,
            'customFlags' => ['--disable-gpu', '--font-render-hinting=none'],
        ]);

        try {
            $page = $browser->createPage();
            $page->setViewport(...($doc->landscape ? [1123, 794] : [794, 1123]))->await();
            $page->setHtml($this->html($doc), 30000);
            // Wait for the Arabic fonts and the logo before taking the page, and for <x-print-pages> to deal it out to pages.
            $page->evaluate('document.fonts.ready.then(() => window.sheetReady).then(() => true)')->getReturnValue(15000);

            return $make($page);
        } finally {
            $browser->close();
        }
    }

    /** Where Chrome is: CHROME_PATH, or the usual places on Windows, Linux and macOS. */
    public function chrome(): string
    {
        $candidates = array_filter([
            config('services.chrome.path'),
            'C:\Program Files\Google\Chrome\Application\chrome.exe',
            'C:\Program Files (x86)\Google\Chrome\Application\chrome.exe',
            'C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe',
            'C:\Program Files\Microsoft\Edge\Application\msedge.exe',
            ...glob((getenv('LOCALAPPDATA') ?: '').'\ms-playwright\chromium-*\chrome-win*\chrome.exe') ?: [],
            '/usr/bin/chromium',
            '/usr/bin/chromium-browser',
            '/usr/bin/google-chrome',
            '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
        ]);

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        throw new RuntimeException('Chrome was not found. Set CHROME_PATH in .env (docs/SETUP.md).');
    }
}
