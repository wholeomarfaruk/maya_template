<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\GreetingCardEvent;
use App\Support\GreetingCard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Public greeting card generator (home page). The card is drawn in the browser:
 * visitor photo → template PNG → name. Nothing is uploaded except inside social
 * app browsers, which can't save a canvas image (see store()).
 */
class GreetingCardController extends Controller
{
    /**
     * Social app browsers (Facebook, Messenger…) can't save a blob: image, so the page uploads
     * the finished card and gets a real URL to long-press / download. Files are deleted after
     * FILE_TTL seconds.
     */
    private const FILE_TTL = 3600;

    public function index()
    {
        $card = GreetingCard::settings();
        if (! $card['enabled']) {
            abort(404);
        }

        $card['template_url'] = GreetingCard::url($card['template']);
        $card['background_url'] = GreetingCard::url($card['background']);

        // Self-hosted fonts (php artisan greeting-card:fonts). Noto Sans Bengali is always
        // loaded too: it's the canvas fallback font.
        if (! array_key_exists($card['font_family'], config('greeting_card.fonts'))) {
            $card['font_family'] = array_key_first(config('greeting_card.fonts'));
        }
        $card['font_css'] = array_unique([
            GreetingCard::fontCssUrl($card['font_family']),
            GreetingCard::fontCssUrl('Noto Sans Bengali'),
        ]);

        $this->recordEvent(GreetingCardEvent::VISIT);

        return view('website.greeting-card.index', compact('card'));
    }

    // Called by the card page (fetch) after a card is downloaded or shared.
    public function track(Request $request)
    {
        $type = $request->input('type') === GreetingCardEvent::SHARE
            ? GreetingCardEvent::SHARE
            : GreetingCardEvent::DOWNLOAD;
        $this->recordEvent($type);

        return response()->noContent();
    }

    public function store(Request $request)
    {
        $request->validate(['card' => 'required|file|mimes:jpg,jpeg|max:8192']);

        $upload = $request->file('card');
        $info = @getimagesize($upload->getRealPath());
        if (! $info || $info[2] !== IMAGETYPE_JPEG || $info[0] > 4000 || $info[1] > 4000) {
            return response()->json(['message' => 'Invalid image.'], 422);
        }

        $dir = $this->fileDir();
        File::ensureDirectoryExists($dir);

        // Lazy cleanup instead of a cron job: drop cards older than the TTL.
        foreach (File::files($dir) as $old) {
            if ($old->getMTime() < time() - self::FILE_TTL) {
                @unlink($old->getPathname());
            }
        }

        $token = Str::random(40);
        $upload->move($dir, $token . '.jpg');

        return response()->json([
            // Opened in the phone's real browser: shows the card with download + share buttons
            'page_url' => route('greeting.card.saved', ['token' => $token]),
            'view_url' => route('greeting.card.image', ['token' => $token]),
            'download_url' => route('greeting.card.download', ['token' => $token]),
        ]);
    }

    // "Your card" page that the social app hands over to Chrome/Safari.
    public function saved(Request $request, string $token)
    {
        $available = $this->cardPath($token) !== null;
        $ua = (string) $request->userAgent();

        return response()
            ->view('website.greeting-card.saved', [
                'available' => $available,
                'viewUrl' => route('greeting.card.image', ['token' => $token]),
                'downloadUrl' => route('greeting.card.download', ['token' => $token]),
                'cardPageUrl' => route('home'),
                'fileName' => config('greeting_card.download_name') . '.jpg',
                'inApp' => GreetingCardEvent::isInAppBrowser($ua),
                'isAndroid' => stripos($ua, 'Android') !== false,
            ], $available ? 200 : 404)
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    // The card image, shown inline (long-press "Save image" works on it).
    public function image(string $token)
    {
        return $this->serve($token, false);
    }

    // The same image as a file download (Content-Disposition: attachment).
    public function download(string $token)
    {
        return $this->serve($token, true);
    }

    private function fileDir(): string
    {
        return storage_path('app/greeting-cards');
    }

    // Path of a stored card that hasn't expired yet.
    private function cardPath(string $token): ?string
    {
        if (! preg_match('/^[A-Za-z0-9]{40}$/', $token)) {
            return null;
        }
        $path = $this->fileDir() . DIRECTORY_SEPARATOR . $token . '.jpg';

        return is_file($path) && filemtime($path) >= time() - self::FILE_TTL ? $path : null;
    }

    /**
     * The URLs deliberately have no ".jpg" and send no-store: CDNs often cache *.jpg URLs as
     * static files, which would serve the cached inline image for the download link too.
     */
    private function serve(string $token, bool $download)
    {
        $path = $this->cardPath($token) ?? abort(404);

        $headers = [
            'Content-Type' => 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex, nofollow',
            'CDN-Cache-Control' => 'no-store',
        ];

        $response = $download
            ? response()->download($path, config('greeting_card.download_name') . '.jpg', $headers)
            : response()->file($path, $headers);
        // Set after creation: BinaryFileResponse marks itself "public" in its constructor.
        $response->headers->set('Cache-Control', 'no-store, private, max-age=0');

        return $response;
    }

    // Stats must never break the page (e.g. migration not run yet), so failures are only logged.
    private function recordEvent(string $type): void
    {
        try {
            GreetingCardEvent::record(request(), $type);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
