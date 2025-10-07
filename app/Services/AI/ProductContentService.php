<?php
// app/Services/AI/ProductContentService.php
namespace App\Services\AI;

use OpenAI\Client;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Http\Exceptions\HttpResponseException;
use Throwable;

class ProductContentService
{
    public function __construct(private Client $client) {}

    public function generateProductCopy(
        int $customerId,
        string $title,
        string $category,
        ?string $businessName = null,
        ?string $cta = null,
        ?string $mode = 'deluxe'
    ): array {
        $model           = config('services.openai.model', 'gpt-4.1');
        $targetWords     = 230;
        $maxOutputTokens = 600;
        $temperature     = $this->temperatureFor(mb_strtolower($category));
        $css             = 'font-size:14px;line-height:1.7;color:#111;';
        $paraMargin      = 'margin:0 0 10px 0;';

        $cacheKey = $this->cacheKey('v3', $title, $category, $businessName, $cta, $mode, $model);
        if ($cached = Cache::get($cacheKey)) {
            // ✅ Cache hit: DO NOT consume limit
            return [$cached['html'], $cached['usage'] + ['cached' => true]];
        }

        // 🚦 Cache miss: enforce daily limit *now*
        $this->guardDailyLimitOrThrow($customerId);

        $brandCtx = $businessName
            ? "Brand: {$businessName} — local, trusted, warm."
            : "Brand: local, trusted, warm.";
        $ctaFinal = $cta ?: $this->categoryCta(mb_strtolower($category));

        // ---- Pass 1 ----
        $system1 = <<<SYS
You are a world-class e-commerce copywriter. Write a persuasive, SEO-friendly, family-safe description.

Rules:
- Length ≈ {$targetWords} words (200–250).
- Structure: Hook → 3–5 realistic specifics typical for this category → exactly one "Tip: ..." line → finish with a soft, specific CTA.
- Tone: vivid, friendly, confident. Clear Indian English, easy to scan.
- SEO: weave 2–3 natural keywords from Title/Category, never stuffing.
- Emojis: allowed and encouraged, up to 8–10. Place them naturally in sentences (sprinkled, not dumped). They should match the mood of product & category.

ABSOLUTE FORMAT RULES:
- Return **raw HTML only**. Do **not** include Markdown fences/backticks (no ``` or ~~~).
- Do **not** wrap in <pre> or <code>.
- Wrap everything in exactly one <div style="{$css}"> containing 2–3 <p style="{$paraMargin}"> blocks.
- Allowed tags: div, p, strong, span. Allowed inline CSS: font-size, line-height, color, margin, font-weight, letter-spacing, text-align, white-space.
- No lists, images, links, headings, scripts, ids, classes, or event handlers.
SYS;

        $brandNameField = $this->clean($businessName ?? '');
        $user1 = <<<PROMPT
Title: "{$this->clean($title)}"
Category: "{$this->clean($category)}"
BrandName: "<strong>{$brandNameField}</strong>"
{$brandCtx}
End with this call-to-action (reword gently if needed): {$ctaFinal}

Return **raw HTML only** (no Markdown code fences, no <pre> or <code>).
PROMPT;

        $rateKey = $this->rateKey($customerId);
        try {
            $resp1 = $this->client->responses()->create([
                'model' => $model,
                'input' => [
                    ['role' => 'system', 'content' => $system1],
                    ['role' => 'user',   'content' => $user1],
                ],
                'max_output_tokens' => $maxOutputTokens,
                'temperature'       => $temperature,
                'top_p'             => 0.95,
            ]);
        } catch (Throwable $e) {
            // 🔁 Undo the "hit" if model call fails
            $this->undoRateHit($rateKey);
            throw $e;
        }

        $html = $this->extractHtml($resp1);
        $html = $this->stripCodeFencesAndWrappers($html); // ⬅️ NEW
        if (!$this->looksLikeHtml($html)) {
            $html = '<div style="'.$css.'"><p style="'.$paraMargin.'">'.htmlspecialchars(trim($html), ENT_QUOTES, 'UTF-8').'</p></div>';
        }

        // ---- Pass 2 (deluxe) ----
        if ($mode === 'deluxe') {
            $system2 = "Improve rhythm, clarity, and emotional pull. Keep 200–250 words. Preserve structure and HTML contract. Keep emojis (≤10) natural and spread out. Return RAW HTML only (no code fences, no <pre> or <code>).";
            $user2   = "Refine this HTML copy for better flow and impact:\n\n{$html}";

            try {
                $resp2 = $this->client->responses()->create([
                    'model' => $model,
                    'input' => [
                        ['role' => 'system', 'content' => $system2],
                        ['role' => 'user',   'content' => $user2],
                    ],
                    'max_output_tokens' => $maxOutputTokens,
                    'temperature'       => max(0.55, $temperature - 0.1),
                ]);
                $html2 = $this->extractHtml($resp2);
                $html2 = $this->stripCodeFencesAndWrappers($html2); // ⬅️ NEW
                if ($this->looksLikeHtml($html2)) {
                    $html = $html2;
                }
            } catch (Throwable $e) {
                // Already spent tokens in pass 1; don't undo at this point
                throw $e;
            }
        }

        // Soft trim if overshooting
        $html = $this->softTrimHtmlWords($html, 260, $css, $paraMargin);


        // ---- Usage / Cost ----
        $usage = [
            'input_tokens'   => (int)($resp1->usage->input_tokens ?? 0),
            'output_tokens'  => (int)($resp1->usage->output_tokens ?? 0),
            'model'          => $model,
            'mode'           => $mode,
        ];
        $cost = $this->estimateCostUsd($usage['input_tokens'], $usage['output_tokens'], $usage['model']);

        DB::table('content_generations')->insert([
            'customer_id'       => $customerId,
            'product_id'        => null,
            'model'             => $usage['model'],
            'prompt_tokens'     => $usage['input_tokens'],
            'completion_tokens' => $usage['output_tokens'],
            'cost_usd'          => $cost,
            'category'          => $category,
            'title'             => $title,
            'created_at'        => now(),
            'updated_at'        => now(),
        ]);

        $payload = ['html' => $html, 'usage' => $usage + ['estimated_cost' => $cost]];
        Cache::put($cacheKey, $payload, now()->addDays(7));

        return [$html, $payload['usage']];
    }

    // ===== Rate limiting (only on cache miss) =====

    private function rateKey(int $customerId): string
    {
        return "cg:{$customerId}";
    }

    private function guardDailyLimitOrThrow(int $customerId): void
    {
        $key   = $this->rateKey($customerId);
        $max   = 40;                     // daily cap
        $decay = 60 * 60 * 24;           // 24h rolling window

        if (RateLimiter::tooManyAttempts($key, $max)) {
            $retryAfter = RateLimiter::availableIn($key); // seconds until reset
            throw new HttpResponseException(
                response()->json([
                    'message'     => 'Daily content generation limit reached (40 per customer).',
                    'retry_after' => $retryAfter,
                    'limit'       => $max,
                    'remaining'   => 0,
                ], 429)->withHeaders([
                    'Retry-After'           => $retryAfter,
                    'X-RateLimit-Limit'     => $max,
                    'X-RateLimit-Remaining' => 0,
                ])
            );
        }

        // consume 1 attempt for this non-cached generation
        RateLimiter::hit($key, $decay);
    }

    private function undoRateHit(string $key): void
    {
        try { RateLimiter::clear($key); } catch (Throwable) {}
    }

    // ===== Helpers =====

    private function cacheKey(...$parts): string
    {
        $norm = array_map(fn($v) => mb_strtolower(trim((string)$v)), $parts);
        return 'ai:gen:quality:' . sha1(implode('|', $norm));
    }

    private function extractHtml($resp): string
    {
        if (!empty($resp->output[0]->content[0]->text)) return trim($resp->output[0]->content[0]->text);
        if (!empty($resp->output_text)) return trim($resp->output_text);
        if (!empty($resp->output) && is_array($resp->output)) {
            foreach ($resp->output as $out) {
                if (!empty($out['content'][0]['text'])) return trim($out['content'][0]['text']);
            }
        }
        return '';
    }

    private function looksLikeHtml(string $s): bool
    {
        return (bool) preg_match('/<\s*div\b/i', $s);
    }

    private function softTrimHtmlWords(string $html, int $maxWords, string $css, string $paraMargin): string
    {
        $text = trim(strip_tags($html));
        $words = preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
        if (!$words || count($words) <= $maxWords) return $html;

        $trimmed = implode(' ', array_slice($words, 0, $maxWords)) . '…';
        return '<div style="'.$css.'"><p style="'.$paraMargin.'">'.htmlspecialchars($trimmed, ENT_QUOTES, 'UTF-8').'</p></div>';
    }

    private function categoryCta(string $cat): string
    {
        $map = [
            'cake'   => 'Order today and make the celebration sweeter 🎉',
            'bakery' => 'Enjoy oven-fresh goodness — order now 🍞',
            'fashion'=> 'Style your day — grab yours today ✨',
            'beauty' => 'Glow starts here — try it now 💅',
            'jewel'  => 'Shine brighter — explore our collection 💎',
            'salon'  => 'Book your slot and relax 💆',
            'fitness'=> 'Train stronger — order your gear 💪',
            'kids'   => 'Surprise little ones — shop now 🎈',
            'gift'   => 'Make memories — order your gift 🎁',
            'clinic' => 'Book your appointment today 🩺',
            'dental' => 'Smile brighter — schedule now 😁',
        ];
        foreach ($map as $k => $v) if (str_contains($cat, $k)) return $v;
        return 'Order now or message us for details';
    }

    private function temperatureFor(string $cat): float
    {
        $formal = ['clinic','dental','law','finance'];
        foreach ($formal as $f) if (str_contains($cat, $f)) return 0.55;
        if (str_contains($cat,'cake') || str_contains($cat,'fashion') || str_contains($cat,'gift')) return 0.7;
        return 0.65;
    }

    private function clean(string $s): string
    {
        return trim(str_replace(["\r","\n"], ' ', $s));
    }

    private function estimateCostUsd(int $in, int $out, string $model): float
    {
        $inPerM  = 5.00; $outPerM = 15.00;
        if (str_contains($model, '4o-mini'))  { $inPerM = 0.15; $outPerM = 0.60; }
        if (str_contains($model, '4.1-mini')) { $inPerM = 0.40; $outPerM = 1.60; }
        return round(($in/1_000_000)*$inPerM + ($out/1_000_000)*$outPerM, 5);
    }

    /**
     * Remove Markdown code fences (```/~~~), <pre>/<code> wrappers,
     * and decode HTML entities if content was escaped within a code block.
     */
    private function stripCodeFencesAndWrappers(string $s): string
    {
        $orig = $s;

        // Strip leading/trailing fenced blocks like ```html ... ``` or ~~~html ... ~~~
        $s = preg_replace('/^\s*```[a-zA-Z]*\s*/m', '', $s ?? '');
        $s = preg_replace('/\s*```\s*$/m', '', $s);
        $s = preg_replace('/^\s*~~~[a-zA-Z]*\s*/m', '', $s);
        $s = preg_replace('/\s*~~~\s*$/m', '', $s);

        // If any remaining triple fences accidentally in the middle, drop them
        $s = preg_replace('/```[a-zA-Z]*\s*|\s*```/m', '', $s);
        $s = preg_replace('/~~~[a-zA-Z]*\s*|\s*~~~/m', '', $s);

        // Remove <pre><code>...</code></pre> and <code>...</code> wrappers
        $s = preg_replace('/<pre[^>]*>\s*<code[^>]*>([\s\S]*?)<\/code>\s*<\/pre>/i', '$1', $s);
        $s = preg_replace('/<code[^>]*>([\s\S]*?)<\/code>/i', '$1', $s);

        // If the output looks like escaped HTML (&lt;div&gt;), decode it
        if (str_contains($s, '&lt;') || str_contains($s, '&gt;')) {
            $s = htmlspecialchars_decode($s, ENT_QUOTES);
        }

        // Trim extra whitespace/newlines
        $s = trim($s);

        // Safety: if model returned *only* fences (rare), fall back to original trimmed text
        if ($s === '') $s = trim($orig);

        return $s;
    }
}
