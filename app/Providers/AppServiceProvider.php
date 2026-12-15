<?php

namespace App\Providers;

use App\Contracts\OcrEngine;
use App\Contracts\ReceiptExtractor;
use App\Contracts\VisionReceiptExtractor;
use App\Models\Product;
use App\Services\Ocr\FakeOcrEngine;
use App\Services\Ocr\GroqReceiptExtractor;
use App\Services\Ocr\GroqVisionReceiptExtractor;
use App\Services\Ocr\NullReceiptExtractor;
use App\Services\Ocr\NullVisionReceiptExtractor;
use App\Services\Ocr\TesseractOcrEngine;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(OcrEngine::class, function (): OcrEngine {
            return config('catat_bebek.ocr.engine') === 'fake'
                ? new FakeOcrEngine
                : new TesseractOcrEngine;
        });

        $this->app->bind(ReceiptExtractor::class, function (): ReceiptExtractor {
            if (config('catat_bebek.ocr.llm.driver') !== 'groq') {
                return new NullReceiptExtractor;
            }

            return new GroqReceiptExtractor(
                apiKey: (string) config('services.groq.key'),
                model: (string) config('catat_bebek.ocr.llm.model'),
                baseUrl: (string) config('services.groq.url'),
                timeout: (int) config('catat_bebek.ocr.llm.timeout'),
                maxChars: (int) config('catat_bebek.ocr.llm.max_chars'),
            );
        });

        $this->app->bind(VisionReceiptExtractor::class, function (): VisionReceiptExtractor {
            if (config('catat_bebek.ocr.vision.driver') !== 'groq') {
                return new NullVisionReceiptExtractor;
            }

            return new GroqVisionReceiptExtractor(
                apiKey: (string) config('services.groq.key'),
                model: (string) config('catat_bebek.ocr.vision.model'),
                baseUrl: (string) config('services.groq.url'),
                timeout: (int) config('catat_bebek.ocr.vision.timeout'),
                maxImagePx: (int) config('catat_bebek.ocr.vision.max_image_px'),
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request): Limit {
            return Limit::perMinute(10)->by(
                Str::lower($request->string('email')->toString()).'|'.$request->ip()
            );
        });

        RateLimiter::for('two-factor', function (Request $request): Limit {
            return Limit::perMinute(5)->by(
                (string) $request->session()->get('login.two_factor.id').'|'.$request->ip()
            );
        });

        View::composer('components.quick-order-modal', function ($view): void {
            $view->with('produkOrder', Product::query()->orderBy('nama')->get());
        });
    }
}
