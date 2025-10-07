<?php
// app/Http/Controllers/API/V1/Customer/ProductContentController.php
namespace App\Http\Controllers\API\V1\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\AI\ProductContentService;
use App\Models\Product;
use Mews\Purifier\Facades\Purifier;

class ProductContentController extends Controller
{
    public function generate(Request $req, ProductContentService $ai)
    {
        $data = $req->validate([
            'title'         => ['required','string','max:160'],
            'category'      => ['required','string','max:100'],
            'business_name' => ['nullable','string','max:120'],
            'cta'           => ['nullable','string','max:120'],
        ]);

        $customerId = $req->user('customer')->id;

        if (!empty($data['product_id'])) {
            $owns = Product::where('id', $data['product_id'])
                ->where('customer_id', $customerId)->exists();
            abort_unless($owns, 403, 'You do not own this product.');
        }

        [$htmlRaw, $usage] = $ai->generateProductCopy(
            customerId: $customerId,
            title: $data['title'],
            category: $data['category'],
            businessName: $data['business_name'] ?? null,
            cta: $data['cta'] ?? null,
        );

        // **Sanitize** strictly before returning / saving
        $htmlRaw = preg_replace('#<img\b[^>]*>#i', '', $htmlRaw);
        $htmlClean = Purifier::clean($htmlRaw, 'uxd_ai_html');

        return response()->json([
            'content' => $htmlClean,
            'usage'   => $usage,
        ]);
    }
}
